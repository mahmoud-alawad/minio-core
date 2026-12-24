<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Minio\Facades\Cms;
use Minio\Models\Menu;
use Minio\Models\MenuItem;
use Minio\Services\Admin\CustomFieldService;
use Minio\Services\Admin\FieldConfigService;
use Minio\Services\Admin\RelationService;
use Minio\Services\Admin\UploadService;
use Minio\Services\Admin\ValidationService;
use Minio\Support\MenuItemTypes;

class MenuController extends AdminController
{
    protected string $model = Menu::class;

    protected string $title = 'menus.title';

    protected string $routeName = 'admin.menus';

    protected ?string $permissionBase = 'menus';

    protected array $columns = [
        'id' => ['label' => 'ID', 'sortable' => true],
        'name' => ['label' => 'menus.fields.name', 'searchable' => true, 'sortable' => true],
        'slug' => ['label' => 'menus.fields.slug', 'searchable' => true, 'sortable' => true],
        'location' => ['label' => 'menus.fields.location', 'sortable' => true],
        'items_count' => ['label' => 'menus.fields.items', 'sortable' => false],
        'created_at' => ['label' => 'menus.fields.created_at', 'sortable' => true],
    ];

    protected array $fields = [
        'name' => [
            'type' => 'text',
            'label' => 'menus.fields.name',
            'placeholder' => 'menus.placeholders.name',
            'translatable' => true,
            'tab' => 'admin.tabs.content',
            'width' => 50,
            'rules' => [
                'required',
                'string',
                'max:255',
            ],
        ],

        'slug' => [
            'type' => 'text',
            'label' => 'menus.fields.slug',
            'placeholder' => 'menus.placeholders.slug',
            'translatable' => false,
            'tab' => 'admin.tabs.content',
            'width' => 50,
            'slugify_from' => 'name',
            'rules' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                'unique:menus,slug',
            ],
        ],

        'location' => [
            'type' => 'select',
            'label' => 'menus.fields.location',
            'tab' => 'admin.tabs.content',
            'options' => [],
            'rules' => ['nullable', 'string'],
        ],
    ];

    public function __construct(
        CustomFieldService $customFields,
        FieldConfigService $fieldConfig,
        RelationService $relations,
        UploadService $uploads,
        ValidationService $validation,
    ) {
        parent::__construct($customFields, $fieldConfig, $relations, $uploads, $validation);

        $locations = Cms::applyFilters('menus.locations', (array) config('cms.menu_locations', []));

        if (! is_array($locations)) {
            throw new \UnexpectedValueException('The [menus.locations] filter must return an array of location => label.');
        }

        $this->fields['location']['options'] = $locations;
        $this->fields['location']['rules'] = ['nullable', 'string', Rule::in(array_keys($locations))];
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->applySlugRule();

        return parent::store($request);
    }

    public function update(Request $request, int|string $id): RedirectResponse|JsonResponse
    {
        $this->applySlugRule((int) $id);

        return parent::update($request, $id);
    }

    private function applySlugRule(?int $ignoreId = null): void
    {
        $this->fields['slug']['rules'] = [
            'required',
            'string',
            'max:255',
            'alpha_dash',
            Rule::unique('menus', 'slug')->ignore($ignoreId),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $query = $this->scopeIndexQuery(Menu::withCount('items'));

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('slug', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $sort = $request->input('sort', 'created_at');
        $direction = $request->input('direction', 'desc');
        $query->orderBy($sort, $direction === 'desc' ? 'desc' : 'asc');

        $items = $query->paginate($this->perPage())->withQueryString();

        return $this->respondIndex($items, [
            'search' => $search,
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function edit(int|string $id): JsonResponse
    {
        $item = $this->findModel($id);

        return $this->manage($item);
    }

    /**
     * Name, slug and location of the menu, for the builder's settings panel.
     */
    public function settings(int|string $id): JsonResponse
    {
        return $this->respondForm($this->findModel($id));
    }

    /**
     * Visual menu builder.
     *
     * The "linkable" side (page picker today, other models like a future
     * "product" tomorrow) is entirely driven by MenuItemTypes — this
     * controller and its view never hardcode a specific model.
     */
    public function manage(Menu $menu): JsonResponse
    {
        $menu->load(['items' => function ($query) {
            $query->whereNull('parent_id')->with('children');
        }]);

        $locale = $this->currentLocale();

        $itemTypes = collect(MenuItemTypes::definitions())
            ->map(fn (array $definition, string $key) => [
                'key' => $key,
                'label' => __($definition['label']),
                'items' => ($definition['items'])($locale),
            ])
            ->values()
            ->all();

        return response()->json([
            'menu' => [
                'id' => $menu->getKey(),
                'name' => $menu->name,
                'slug' => $menu->slug,
                'location' => $menu->location,
            ],
            'itemTypes' => $itemTypes,
            'locales' => $this->supportedLocales(),
            'locale' => $locale,
            'items' => $this->getItems($menu)->getData(true)['items'],
        ]);
    }

    /**
     * AJAX: Add a menu item.
     *
     * The label is saved under the admin's own current locale (never a
     * client-supplied one) — mirroring every other CRUD in the admin, and
     * avoiding a mismatch with the frontend locale that made new items
     * render as "#" (their label existed only under whichever locale
     * happened to be first in config/localization.php).
     */
    public function addItem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'menu_id' => 'required|exists:menus,id',
            'parent_id' => 'nullable|exists:menu_items,id',
            'label' => 'required|string|max:255',
            'type' => ['required', Rule::in([...MenuItemTypes::keys(), 'url'])],
            'item_id' => 'nullable|integer',
            'url' => 'nullable|string|max:500',
            'target' => 'nullable|string|in:_self,_blank',
        ]);

        $locale = $this->currentLocale();

        $maxOrder = MenuItem::where('menu_id', $validated['menu_id'])
            ->where('parent_id', $validated['parent_id'] ?? null)
            ->max('order');

        $label = [$locale => $validated['label']];
        unset($validated['label']);

        $item = MenuItem::create([
            ...$this->clearIrrelevantLinkFields($validated),
            'label' => $label,
            'order' => ($maxOrder ?? 0) + 1,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'item' => $this->formatItem($item, $locale),
        ]);
    }

    /**
     * AJAX: Update a menu item.
     *
     * The edit panel shows one label input per supported locale and lets
     * the admin fill several at once — "label" here is the full
     * locale => text map, not a single string. Sending just one locale
     * per request (the previous behavior) silently discarded whatever the
     * admin typed into every other language's input.
     *
     * The parameter MUST be named $menuItem, matching the route's
     * {menuItem} wildcard — Laravel's implicit route-model binding
     * matches by parameter name, not position. With a mismatched name
     * (the previous $item) binding silently fails and the container hands
     * this method a brand-new, empty MenuItem instead of the real row, so
     * update() below would INSERT an orphan row instead of updating the
     * one being edited.
     */
    public function updateItem(Request $request, MenuItem $menuItem): JsonResponse
    {
        $validated = $request->validate([
            'label' => 'required|array',
            'label.*' => 'nullable|string|max:255',
            'type' => ['required', Rule::in([...MenuItemTypes::keys(), 'url'])],
            'item_id' => 'nullable|integer',
            'url' => 'nullable|string|max:500',
            'target' => 'nullable|string|in:_self,_blank',
            'is_active' => 'nullable|boolean',
        ]);

        $submittedLabel = array_intersect_key($validated['label'], array_flip($this->supportedLocales()));
        $label = array_merge($menuItem->getTranslations('label'), $submittedLabel);
        unset($validated['label']);

        $menuItem->update([
            ...$this->clearIrrelevantLinkFields($validated),
            'label' => $label,
        ]);

        return response()->json([
            'success' => true,
            'item' => $this->formatItem($menuItem->fresh(['children']), $this->currentLocale()),
        ]);
    }

    /**
     * A "url" item has no item_id, and a linked-type item has no free-form
     * url — without this, switching an item's type in the edit panel would
     * silently carry over the previous type's now-irrelevant field.
     */
    private function clearIrrelevantLinkFields(array $data): array
    {
        if (! isset($data['type'])) {
            return $data;
        }

        if ($data['type'] === 'url') {
            $data['item_id'] = null;
        } else {
            $data['url'] = null;
        }

        return $data;
    }

    /**
     * AJAX: Delete a menu item (and its children).
     *
     * Same {menuItem}-vs-$item name requirement as updateItem() above:
     * a mismatched parameter name meant this got an empty, never-persisted
     * MenuItem — delete() on that is a silent no-op (Eloquent skips the
     * query when the model doesn't exist), so the row was never actually
     * removed and reappeared on the next reload.
     */
    public function deleteItem(MenuItem $menuItem): JsonResponse
    {
        $menuItem->delete();

        return response()->json(['success' => true]);
    }

    /**
     * AJAX: Reorder items (handles nesting via parent_id).
     */
    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:menu_items,id',
            'items.*.parent_id' => 'nullable|exists:menu_items,id',
            'items.*.order' => 'required|integer|min:0',
        ]);

        foreach ($validated['items'] as $entry) {
            MenuItem::where('id', $entry['id'])->update([
                'parent_id' => $entry['parent_id'],
                'order' => $entry['order'],
            ]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * AJAX: Get all items for a menu.
     */
    public function getItems(Menu $menu): JsonResponse
    {
        $locale = $this->currentLocale();

        $items = $menu->items()
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->orderBy('order')])
            ->orderBy('order')
            ->get()
            ->map(fn ($item) => $this->formatItem($item, $locale));

        return response()->json(['items' => $items]);
    }

    /**
     * Format an item for the frontend builder.
     */
    protected function formatItem(MenuItem $item, string $locale): array
    {
        return [
            'id' => $item->id,
            'menu_id' => $item->menu_id,
            'parent_id' => $item->parent_id,
            'label' => $item->getTranslation('label', $locale) ?? $item->getTranslation('label', config('app.fallback_locale')) ?? '',
            'label_translations' => $item->getTranslations('label'),
            'type' => $item->type,
            'item_id' => $item->item_id,
            'url' => $item->url,
            'order' => $item->order,
            'target' => $item->target,
            'css_class' => $item->css_class,
            'is_active' => $item->is_active,
            'children' => $item->children->map(fn ($child) => $this->formatItem($child, $locale)),
        ];
    }
}
