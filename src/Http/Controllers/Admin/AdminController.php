<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Minio\Events\ResourceDeleted;
use Minio\Events\ResourceSaved;
use Minio\Facades\Cms;
use Minio\Hooks\ResourceContext;
use Minio\Http\Controllers\Controller;
use Minio\Services\Admin\AdminApiPresenter;
use Minio\Services\Admin\CustomFieldService;
use Minio\Services\Admin\FieldConfigService;
use Minio\Services\Admin\RelationService;
use Minio\Services\Admin\UploadService;
use Minio\Services\Admin\ValidationService;
use UnexpectedValueException;

abstract class AdminController extends Controller
{
    /**
     * Eloquent model class.
     *
     * @var class-string<Model>
     */
    protected string $model;

    /**
     * Page title.
     */
    protected string $title = 'Records';

    /**
     * Resource route name.
     */
    protected string $routeName;

    /**
     * Permission key prefix used to gate the CRUD actions
     * (e.g. "users" -> users.view / users.create / ...).
     */
    protected ?string $permissionBase = null;

    /**
     * Row-level access: name of the column holding the creator's user id. When
     * set, anyone holding "{permissionBase}.only_own" (and not a super admin)
     * sees, edits and deletes only the records they created.
     */
    protected ?string $ownerColumn = null;

    /**
     * Read-only resources (e.g. the activity log) expose no create/update/
     * delete abilities to the UI.
     */
    protected bool $readOnly = false;

    /**
     * Key identifying this resource in the extension hooks ("page" in
     * "page.saving"). Null (the default) derives it from the permission base
     * or route name, singularized: "pages" -> "page", "email_templates" ->
     * "email_template". Set it on a subclass to pick a different name.
     */
    protected ?string $resourceKey = null;

    /**
     * Table columns.
     */
    protected array $columns = [];

    /**
     * Form fields configuration.
     */
    protected array $fields = [];

    /**
     * Number of records displayed per page. Null (the default) defers to
     * config('cms.pagination.per_page') — set an explicit value on a
     * subclass only when that resource genuinely needs a different count.
     */
    protected ?int $perPage = null;

    protected function perPage(): int
    {
        $options = (array) config('cms.pagination.options', [15, 25, 50, 100]);

        $requested = request()->query('per_page');

        if ($requested !== null && in_array((int) $requested, $options, true)) {
            return (int) $requested;
        }

        return $this->perPage ?? (int) config('cms.pagination.per_page', 15);
    }

    /**
     * Fully-qualified class name of the resource model.
     *
     * Resolved through a method so subclasses that manage the host
     * application's own models (e.g. the User) can return a
     * config-driven class name instead of a hard-coded package model.
     */
    protected function model(): string
    {
        return $this->model;
    }

    public function __construct(
        private readonly CustomFieldService $customFields,
        private readonly FieldConfigService $fieldConfig,
        private readonly RelationService $relations,
        private readonly UploadService $uploads,
        private readonly ValidationService $validation,
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Extension hooks
    |--------------------------------------------------------------------------
    |
    | The CRUD pipeline exposes these extension points (see
    | docs/EXTENDING.md). {key} is resourceKey(), e.g. "page":
    |
    |   Filters
    |     {key}.fields     the form field definitions (array)
    |     {key}.columns    the list column definitions (array)
    |     {key}.query      the list query (Eloquent builder)
    |     {key}.validated  the validated input, before uploads are processed
    |     {key}.saving     the attributes about to be written
    |     {key}.deleting   whether a record may be deleted (bool; false blocks)
    |
    |   Events
    |     ResourceSaved    after a record and its relations/custom fields are stored
    |     ResourceDeleted  after a record was deleted
    |
    */

    /**
     * The key this resource goes by in hook names.
     */
    protected function resourceKey(): string
    {
        if ($this->resourceKey !== null) {
            return $this->resourceKey;
        }

        $base = $this->permissionBase
            ?? str_replace('-', '_', Str::afterLast($this->routeName, '.'));

        return Str::singular($base);
    }

    /**
     * Describes the current operation for filters.
     */
    protected function hookContext(?Model $item = null): ResourceContext
    {
        return new ResourceContext(
            $this->resourceKey(),
            $this->model(),
            request(),
            $this->currentLocale(),
            $item,
        );
    }

    /**
     * Form field definitions after the "{key}.fields" filter. Everything
     * that reads the field configuration (validation, uploads, rendering)
     * goes through this, so a field added by a filter is validated, stored
     * and shown exactly like a built-in one.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function resolvedFields(?Model $item = null): array
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $fields = collect($this->filterArray('fields', $this->fields, $item))
            ->filter(fn (array $field) => ! isset($field['permission']) || ($user?->hasPermission((string) $field['permission']) ?? false))
            ->map(function (array $field) {
                unset($field['permission']);

                return $field;
            })
            ->all();

        return $fields;
    }

    /**
     * List column definitions after the "{key}.columns" filter.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function resolvedColumns(): array
    {
        return $this->filterArray('columns', $this->columns);
    }

    /**
     * Runs the "{key}.query" filter over a list query. Controllers that
     * build their own list query (instead of using the default index())
     * pass it through here so extensions can scope every list the same way.
     *
     * This only shapes what the list shows; it is not an authorization
     * layer (a record can still be reached by its id), so use permissions,
     * policies or the "{key}.deleting" filter to forbid actions.
     */
    protected function scopeIndexQuery(Builder $query): Builder
    {
        $query = $this->restrictToOwn($query);

        $scoped = Cms::applyFilters("{$this->resourceKey()}.query", $query, $this->hookContext());

        if (! $scoped instanceof Builder) {
            throw new UnexpectedValueException(
                "The [{$this->resourceKey()}.query] filter must return an Eloquent query builder."
            );
        }

        return $scoped;
    }

    /**
     * Applies a filter whose value and result are arrays, failing with a
     * readable message when a callback forgets to return the value.
     *
     * @param  array<string|int, mixed>  $value
     * @return array<string|int, mixed>
     */
    private function filterArray(string $stage, array $value, ?Model $item = null): array
    {
        $hook = "{$this->resourceKey()}.{$stage}";

        $result = Cms::applyFilters($hook, $value, $this->hookContext($item));

        if (! is_array($result)) {
            throw new UnexpectedValueException("The [{$hook}] filter must return an array.");
        }

        return $result;
    }

    /**
     * Deletes one record unless a "{key}.deleting" filter blocks it, and
     * announces it with ResourceDeleted. Returns whether it was deleted.
     */
    protected function destroyRecord(Model $item): bool
    {
        $allowed = Cms::applyFilters(
            "{$this->resourceKey()}.deleting",
            true,
            $this->hookContext($item),
        );

        if ($allowed === false) {
            return false;
        }

        $item->delete();

        ResourceDeleted::dispatch($this->resourceKey(), $item);

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | CRUD
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): JsonResponse
    {
        $query = $this->scopeIndexQuery($this->model()::query());

        // Global search.
        if ($search = $request->input('search')) {
            $searchableColumns = $this->searchableColumns();

            if (! empty($searchableColumns)) {
                $query->where(function ($query) use ($search, $searchableColumns) {
                    foreach ($searchableColumns as $column) {
                        $query->orWhere(
                            $column,
                            'like',
                            "%{$search}%"
                        );
                    }
                });
            }
        }

        $filters = $this->applyFilters($query, $request->query());

        $sort = $request->input('sort');
        $direction = $request->input('direction', 'asc');
        $columns = $this->resolvedColumns();

        if (
            $sort &&
            \array_key_exists($sort, $columns) &&
            ($columns[$sort]['sortable'] ?? false)
        ) {
            $query->orderBy(
                $sort,
                $direction === 'desc' ? 'desc' : 'asc'
            );
        } else {
            $query->latest();
        }

        $items = $query
            ->paginate($this->perPage())
            ->withQueryString();

        return $this->respondIndex($items, [
            'search' => $search,
            'filters' => $filters,
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function create(): JsonResponse
    {
        return $this->respondForm();
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $fields = $this->resolvedFields();

        $data = $this->validation->validated($request, $fields, $this->model(), $this->currentLocale());
        $data = $this->filterArray('validated', $data);
        $data = $this->uploads->process($data, $fields, $this->model(), null, $request);
        $data = $this->mergeTranslatableFields($data);
        $customFields = $this->customFields->extractInput($data, $fields, $this->model());
        $customFields = $this->uploads->processCustom($customFields, $this->customFields->definitions($this->model()), null, $request);
        $relations = $this->relations->extract($data, $fields);
        $data = $this->beforeSave($data, null);
        $data = $this->filterArray('saving', $data);

        if ($this->ownerColumn !== null && Auth::check()) {
            $data[$this->ownerColumn] = Auth::id();
        }

        $item = $this->model()::create($data);

        $this->relations->sync($item, $relations);
        $this->customFields->save($item, $customFields, $fields, $this->model());

        ResourceSaved::dispatch($this->resourceKey(), $item, true);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('admin.created'),
                'id' => $item->getKey(),
            ], 201);
        }

        return redirect()
            ->route("{$this->routeName}.edit", $item)
            ->with('success', __('admin.created'));
    }

    public function show(int|string $id): JsonResponse
    {
        return $this->respondForm($this->findModel($id));
    }

    public function edit(int|string $id): JsonResponse
    {
        return $this->respondForm($this->findModel($id));
    }

    public function update(
        Request $request,
        int|string $id
    ): RedirectResponse|JsonResponse {
        $item = $this->findModel($id);
        $fields = $this->resolvedFields($item);

        $data = $this->validation->validated($request, $fields, $this->model(), $this->currentLocale(), $item);
        $data = $this->filterArray('validated', $data, $item);
        $data = $this->uploads->process($data, $fields, $this->model(), $item, $request);
        $data = $this->mergeTranslatableFields($data, $item);
        $customFields = $this->customFields->extractInput($data, $fields, $this->model(), $item);
        $customFields = $this->uploads->processCustom($customFields, $this->customFields->definitions($this->model(), $item), $item, $request);
        $data = $this->prepareUpdateData($data, $item);
        $relations = $this->relations->extract($data, $fields);
        $data = $this->beforeSave($data, $item);
        $data = $this->filterArray('saving', $data, $item);

        $item->update($data);

        $this->relations->sync($item, $relations);
        $this->customFields->save($item, $customFields, $fields, $this->model());

        ResourceSaved::dispatch($this->resourceKey(), $item, false);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('admin.updated'),
                'id' => $item->getKey(),
            ]);
        }

        return redirect()
            ->route("{$this->routeName}.edit", $item)
            ->with('success', __('admin.updated'));
    }

    public function destroy(int|string $id): RedirectResponse|JsonResponse
    {
        $item = $this->findModel($id);

        if (! $this->destroyRecord($item)) {
            if (request()->expectsJson()) {
                return response()->json(['message' => __('admin.delete_blocked')], 409);
            }

            return redirect()
                ->route("{$this->routeName}.index")
                ->with('error', __('admin.delete_blocked'));
        }

        if (request()->expectsJson()) {
            return response()->json(['message' => __('admin.deleted')]);
        }

        return redirect()
            ->route("{$this->routeName}.index")
            ->with('success', __('admin.deleted'));
    }

    /**
     * Delete multiple records.
     *
     * Records are loaded and deleted one by one (not with a single query
     * DELETE) so that model events, the "{key}.deleting" filter and the
     * ResourceDeleted event run for every record, exactly as for a single
     * delete.
     */
    public function bulkDestroy(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        $items = $this->restrictToOwn($this->model()::query())
            ->whereIn((new ($this->model()))->getKeyName(), $validated['ids'])
            ->get();

        $deleted = 0;
        $blocked = 0;

        foreach ($items as $item) {
            $this->destroyRecord($item) ? $deleted++ : $blocked++;
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $blocked > 0 && $deleted === 0
                    ? __('admin.delete_blocked')
                    : __('admin.bulk_deleted'),
                'deleted' => $deleted,
                'blocked' => $blocked,
            ], $blocked > 0 && $deleted === 0 ? 409 : 200);
        }

        $redirect = redirect()->route("{$this->routeName}.index");

        if ($deleted > 0 || $blocked === 0) {
            $redirect->with('success', __('admin.bulk_deleted'));
        }

        if ($blocked > 0) {
            $redirect->with('error', __('admin.delete_blocked'));
        }

        return $redirect;
    }

    /*
    |--------------------------------------------------------------------------
    | Responses
    |--------------------------------------------------------------------------
    |
    | The admin is a React app talking to these endpoints: a request
    | for JSON receives the screen data, so
    | permissions, validation and the extension hooks behave identically.
    |
    */

    /**
     * The list response as JSON.
     *
     * @param  array<string, mixed>  $data  search, filters, sort, direction
     */
    protected function respondIndex(LengthAwarePaginator $items, array $data): JsonResponse
    {
        $viewData = $this->viewData([...$data, 'items' => $items]);

        return response()->json(app(AdminApiPresenter::class)->list($viewData, $items, [
            'search' => $data['search'] ?? null,
            'sort' => $data['sort'] ?? null,
            'direction' => $data['direction'] ?? 'asc',
            'filters' => $data['filters']['values'] ?? [],
        ]));
    }

    /**
     * The create/edit form as JSON.
     *
     * @param  array<string, mixed>  $extra  extra data only the view needs
     */
    protected function respondForm(?Model $item = null, array $extra = []): JsonResponse
    {
        $viewData = $this->viewData($item ? ['item' => $item, ...$extra] : $extra);

        return response()->json(app(AdminApiPresenter::class)->form($viewData, $item));
    }

    /*
    |--------------------------------------------------------------------------
    | View Data
    |--------------------------------------------------------------------------
    */

    /**
     * Returns the current administration locale.
     */
    protected function currentLocale(): string
    {
        $locale = session(
            'admin_locale',
            config('app.locale')
        );

        $supportedLocales = $this->supportedLocales();

        return \in_array(
            $locale,
            $supportedLocales,
            true
        )
            ? $locale
            : config('app.fallback_locale');
    }

    /**
     * Returns the locales supported by the application.
     */
    protected function supportedLocales(): array
    {
        return \array_keys(config(
            'localization.supportedLocales'
        ));
    }

    /**
     * Returns the data shared across CRUD views.
     *
     * Handles automatically:
     *
     * - translated labels
     * - translated placeholders
     * - current admin locale
     * - available locales
     * - translatable fields
     */
    protected function viewData(array $data = []): array
    {
        $locale = $this->currentLocale();

        /*
        |--------------------------------------------------------------------------
        | Columns
        |--------------------------------------------------------------------------
        */

        $columns = $this->resolvedColumns();

        foreach ($columns as &$column) {
            if (isset($column['label'])) {
                $column['label'] = __($column['label']);
            }
        }

        unset($column);

        /*
        |--------------------------------------------------------------------------
        | Fields
        |--------------------------------------------------------------------------
        */

        $fields = $this->resolvedFields($data['item'] ?? null);

        foreach ($fields as &$field) {
            /*
            |--------------------------------------------------------------------------
            | Label
            |--------------------------------------------------------------------------
            */

            if (isset($field['label'])) {
                $field['label'] = __($field['label']);
            }

            /*
            |--------------------------------------------------------------------------
            | Placeholder
            |--------------------------------------------------------------------------
            */

            if (isset($field['placeholder'])) {
                $field['placeholder'] = __($field['placeholder']);
            }

            /*
            |--------------------------------------------------------------------------
            | Translatable
            |--------------------------------------------------------------------------
            |
            | Any field flagged as translatable (regardless of its underlying
            | input type: text, textarea, url, image, ...) receives the list
            | of supported locales and the currently active admin locale, so
            | the form can render one input per language.
            |
            */

            if (($field['translatable'] ?? false) === true) {
                $field['locale'] = $locale;
                $field['locales'] = $this->supportedLocales();
            }

            /*
            |--------------------------------------------------------------------------
            | Options
            |--------------------------------------------------------------------------
            |
            | Select options can contain translation keys.
            |
            */

            if (! empty($field['options']) && is_array($field['options'])) {
                foreach ($field['options'] as $value => $label) {
                    $field['options'][$value] = __($label);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Description
            |--------------------------------------------------------------------------
            */

            if (isset($field['description'])) {
                $field['description'] = __($field['description']);
            }

            /*
            |--------------------------------------------------------------------------
            | Panel
            |--------------------------------------------------------------------------
            |
            | Sidebar panel titles may be translation keys; resolve them here so
            | the edit view can render them directly without re-translating.
            | Plain literal titles (e.g. "Settings") pass through unchanged.
            |
            */

            if (isset($field['panel'])) {
                $field['panel'] = __($field['panel']);
            }
        }

        unset($field);

        /*
        |--------------------------------------------------------------------------
        | Custom fields
        |--------------------------------------------------------------------------
        |
        | Fields coming from the ACF-style field groups are appended to the
        | form under their own tab. Values are resolved from the custom
        | fields storage (not the model attributes) and handed to the form
        | through $customFieldValues.
        |
        */

        $merged = $this->fieldConfig->mergeCustomFields(
            $fields,
            $this->model(),
            $data['item'] ?? null,
            $locale,
            $this->supportedLocales()
        );

        $fields = $merged['fields'];
        $customFieldValues = $merged['customFieldValues'];

        /*
        |--------------------------------------------------------------------------
        | Return
        |--------------------------------------------------------------------------
        */

        return [
            'title' => __($this->title),

            'columns' => $columns,

            'fields' => $fields,

            'customFieldValues' => $customFieldValues,

            'routeName' => $this->routeName,

            'permissionBase' => $this->permissionBase,
            'readOnly' => $this->readOnly,

            'locale' => $locale,

            'locales' => $this->supportedLocales(),

            ...$data,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Search
    |--------------------------------------------------------------------------
    */

    /**
     * Returns the columns used for global search.
     */
    protected function searchableColumns(): array
    {
        return \array_keys(
            \array_filter(
                $this->resolvedColumns(),
                fn ($column) => \is_array($column)
                    && ($column['searchable'] ?? false) === true
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Filters
    |--------------------------------------------------------------------------
    */

    /**
     * The columns that expose a list filter, keyed by column name. Each
     * entry is the column definition plus any declared "filter" metadata:
     *
     *   'type'    => 'select' (default) | 'boolean'
     *   'options' => associative value => label map (select)
     *   'label'   => falls back to the column label
     *
     * @return array<string, array<string, mixed>>
     */
    protected function filterColumns(): array
    {
        return \array_filter(
            $this->resolvedColumns(),
            fn ($column) => \is_array($column)
                && ($column['filterable'] ?? false) === true
        );
    }

    /**
     * Applies the currently selected filters to the index query and returns
     * the filter metadata (columns + active values) for the toolbar.
     *
     * @return array{columns: array<string, array<string, mixed>>, values: array<string, mixed>}
     */
    protected function applyFilters($query, array $queryParams): array
    {
        $columns = $this->filterColumns();
        $values = [];

        foreach ($columns as $name => $config) {
            $value = $queryParams[$name] ?? null;

            if ($value === '' || $value === null) {
                continue;
            }

            $values[$name] = $value;

            $type = $config['filter']['type'] ?? 'select';

            if ($type === 'boolean') {
                $query->where($name, $this->truthy($value));
            } else {
                $query->whereIn($name, (array) $value);
            }
        }

        return [
            'columns' => $columns,
            'values' => $values,
        ];
    }

    protected function truthy(mixed $value): bool
    {
        return \in_array($value, [1, '1', 'true', 'yes', 'on'], true);
    }

    /*
    |--------------------------------------------------------------------------
    | Translatable fields
    |--------------------------------------------------------------------------
    */

    /**
     * Merges the submitted (single-locale) translatable value into the
     * full translations array, preserving whatever was already stored for
     * every other locale.
     *
     * The admin only ever shows/submits one locale at a time (the one
     * currently active in the header language switcher), so without this
     * step saving a record in Italian would silently wipe out its English
     * and Arabic translations.
     */
    protected function mergeTranslatableFields(array $data, ?Model $existing = null): array
    {
        foreach ($this->resolvedFields($existing) as $name => $field) {
            if (($field['translatable'] ?? false) !== true) {
                continue;
            }

            if (\in_array($field['type'] ?? null, ['image', 'file'], true)) {
                continue;
            }

            if (! \array_key_exists($name, $data)) {
                continue;
            }

            $existingTranslations = ($existing && method_exists($existing, 'getTranslations'))
                ? $existing->getTranslations($name)
                : [];

            $submitted = \is_array($data[$name]) ? $data[$name] : [];

            $data[$name] = array_merge($existingTranslations, $submitted);
        }

        return $data;
    }

    /**
     * Last chance to transform the data right before create()/update() is
     * called (after uploads/translatable merging/relation extraction).
     * A no-op by default; controllers with composite fields the generic
     * pipeline doesn't know about (e.g. Page's block-builder content)
     * override this to resolve them.
     */
    protected function beforeSave(array $data, ?Model $existing): array
    {
        return $data;
    }

    /**
     * Adjusts the validated data right before it is written to the database.
     *
     * By default, password fields left blank keep the previously stored
     * value instead of wiping the password with a null/empty string.
     */
    protected function prepareUpdateData(array $data, Model $item): array
    {
        foreach ($this->resolvedFields($item) as $name => $field) {
            if (
                ($field['type'] ?? null) === 'password'
                && empty($data[$name])
                && \array_key_exists($name, $data)
            ) {
                unset($data[$name]);
            }
        }

        return $data;
    }

    /*
    |--------------------------------------------------------------------------
    | Model
    |--------------------------------------------------------------------------
    */

    /**
     * Finds a model by its primary key.
     */
    protected function findModel(int|string $id): Model
    {
        return $this->restrictToOwn($this->model()::query())->findOrFail($id);
    }

    protected function restrictToOwn(Builder $query): Builder
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if ($this->ownerColumn === null || ! $user || $user->hasRole('super-admin') || ! $user->hasPermission("{$this->permissionBase}.only_own")) {
            return $query;
        }

        return $query->where($this->ownerColumn, $user->getAuthIdentifier());
    }
}
