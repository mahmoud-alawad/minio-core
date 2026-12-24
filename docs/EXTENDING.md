# Extending Minio CMS

Minio gives a host application (or another package) two ways to customize how
the CMS behaves, without editing the package or replacing its controllers:

| You want to… | Use | Can change the outcome? |
| --- | --- | --- |
| Be told that something happened (send a webhook, clear a cache, log it) | A Laravel **event** listener | No |
| Change a value before the CMS uses it, or stop the operation | A **filter** (`Cms::filter()`) | Yes |

Both are registered from your own code, typically in
`App\Providers\AppServiceProvider::boot()`.

> **Status:** the admin CRUD (pages, users, roles, menus, forms, email templates,
> field groups, block types…) and media storage are extensible today — see the
> catalogue at the end. Form submissions on the public site, page publishing and
> the site rendering get their hooks in later phases; until then they have none.

## Filters

A filter receives a value, may change it, and must return it. The CMS passes
the value through every registered callback, in priority order.

```php
use Minio\Facades\Cms;

Cms::filter('page.saving', function (array $data, $context) {
    $data['robots'] ??= 'index,follow';

    return $data;
});
```

- **Signature:** `function (mixed $value, mixed ...$context): mixed`. The first
  argument is the value being filtered; the rest is read-only context the CMS
  documents per hook. Always return the value, even when you did not change it.
- **Priority:** an integer, default `10`; lower runs first. Callbacks with the
  same priority run in registration order.
  `Cms::filter('page.saving', $callback, 5)` runs before the default ones.
- **Callbacks:** a closure, any PHP callable, or the class name of an
  invokable class, which is resolved from the container when it runs:
  `Cms::filter('page.saving', NormalizeSeoFields::class)`.
- **Vetoing:** throw an exception from a filter to abort the operation. The CMS
  does not swallow exceptions raised by filters; a `ValidationException` is the
  natural choice for user-facing errors.
- **Removing:** `Cms::removeFilter($hook, $callback)`, or
  `Cms::removeFilter($hook)` to clear the whole hook.
  `Cms::hasFilter($hook)` tells you whether anything is registered.

### Kill switch

Set `CMS_HOOKS_ENABLED=false` (config key `cms.hooks.enabled`) to turn every
filter into a no-op while keeping the registrations. It is meant for
diagnosing a misbehaving extension: if the problem disappears, a filter is
involved. It does not affect Laravel events.

## Events

CMS events extend `Minio\Events\CmsEvent`, so they dispatch like any Laravel
event and can be listened to, queued and faked as usual:

```php
use Illuminate\Support\Facades\Event;

Event::listen(PageSaved::class, SyncPageToSearchIndex::class); // may implement ShouldQueue
```

To observe **every** CMS event at once, listen to the marker interface. (Laravel
does not deliver events to listeners registered on a parent *class*, which is
why the interface exists.)

```php
use Minio\Events\CmsEventInterface;

Event::listen(CmsEventInterface::class, function (CmsEventInterface $event) {
    logger()->debug('CMS event', ['event' => $event::class]);
});
```

In tests, `Event::fake([PageSaved::class])` works as with any event.

## Conventions for adding hooks to the CMS

These apply to anyone adding a new extension point to the package.

- **Filter names** are lowercase, dot-separated: `{resource}.{stage}`
  (`page.saving`, `media.path`, `form.submitting`). Keep them stable: a hook name
  is public API.
- **Event names** are past tense for what happened (`PageSaved`) and present
  continuous for the moment just before (`PageSaving`).
- **One hook, one documented contract.** Add every new hook to the catalogue
  below with its value, context arguments and a typical use, and cover it with a
  test that registers a filter (or fakes the event) and asserts the effect.
- **Pass models and plain values** in event payloads, so listeners can be queued.
- **Never apply a filter inside a loop over many records** without a clear need;
  prefer one call per operation.

## Hook catalogue

### Admin CRUD

Every admin resource that extends `AdminController` shares the same pipeline
and the same set of hooks. `{key}` is the resource's key, derived from its
permission base or route name and singularized: `page`, `user`, `menu`,
`email_template`, `field_group`… A controller can pick another name by setting
`protected ?string $resourceKey`.

Resources that do **not** extend `AdminController` — media, form submissions,
form fields, custom fields, block fields, profile and mail settings — have no
CRUD hooks. Media has its own, described below.

The save pipeline, in order (create and update behave the same unless noted):

1. `{key}.fields` — field definitions are resolved (also used to render the form)
2. validation
3. **`{key}.validated`** — the validated input
4. uploads, translatable merge, custom fields and relations are extracted
5. the controller's `beforeSave()` (deprecated, see below)
6. **`{key}.saving`** — the attributes about to be written
7. the record is created/updated, then relations and custom fields are stored
8. **`ResourceSaved`** event

#### Filters

All receive a `Minio\Hooks\ResourceContext` as the last argument: the resource
key, the model class, the request, the active locale and `item` (the record being
edited; `null` when creating). `isCreating()` is a shortcut for `item === null`.

| Hook | Value (and what to return) | Typical use |
| --- | --- | --- |
| `{key}.fields` | Array of field definitions, keyed by field name | Add a field; make one required; hide one. A field added here is validated, stored and rendered like a built-in one |
| `{key}.columns` | Array of list column definitions | Add, remove or reorder list columns |
| `{key}.query` | The list's Eloquent `Builder` | Scope what the list shows (e.g. only the current tenant's records) |
| `{key}.validated` | Array: the validated input, before uploads are processed | Normalize input; derive one value from another |
| `{key}.saving` | Array: the attributes about to be written | Last chance to set or override a column |
| `{key}.deleting` | `true`; return `false` to block the deletion | Protect system records; enforce a business rule |

Notes:

- `{key}.fields`, `{key}.columns`, `{key}.validated` and `{key}.saving` must return
  an array and `{key}.query` a query builder; anything else (for example a
  callback that forgot to `return`) throws an `UnexpectedValueException` that
  names the hook.
- `{key}.deleting` is lenient on purpose: only an explicit `false` blocks. A
  callback that forgets to return its value does not silently lock deletion.
- `{key}.query` shapes what the **list** shows. It is not an authorization layer:
  a record can still be reached by its id. Use permissions or `{key}.deleting`
  to forbid actions.
- To make a save fail with a message, throw a `ValidationException` from
  `{key}.validated` or `{key}.saving`. Any exception aborts the save before the
  record is written. `{key}.validated` runs before uploads are processed, so it
  leaves nothing behind; by the time `{key}.saving` runs, files uploaded in this
  request are already stored and are **not** removed if the filter then throws.
  Prefer `{key}.validated` for checks.

```php
// Make an existing field required (this is what the test suite exercises).
Cms::filter('page.fields', function (array $fields) {
    $fields['meta_title']['rules'] = ['required', 'string', 'max:70'];

    return $fields;
});

// Protect the site owner's account from deletion.
Cms::filter('user.deleting', fn (bool $allowed, ResourceContext $c) => $allowed && $c->item->email !== config('app.owner_email'));
```

A field added through `{key}.fields` needs somewhere to live: a column on the
model's table (and the attribute in the model's `$fillable`), or a custom field.
A definition follows the shape of the built-in ones (`type`, `label` as a
translation key, `rules`, `tab`, `width`, `translatable`…); look at the
controller's `$fields` for examples.

#### Events

| Event | Payload | When |
| --- | --- | --- |
| `Minio\Events\ResourceSaved` | `resource` (key), `model`, `wasCreated` | After a record is created or updated **and** its relations and custom fields are stored. Prefer it to the Eloquent `saved` event, which fires before those are written |
| `Minio\Events\ResourceDeleted` | `resource` (key), `model` | After a record is deleted (soft-deleted when the model uses `SoftDeletes`), once per record, bulk deletes included. Not dispatched for records a `{key}.deleting` filter blocked |

Both have an `is('page')` helper to filter by resource inside a generic listener.
They are only dispatched by saves and deletes made through the admin panel: code
that calls `$model->save()` directly does not dispatch them.

```php
Event::listen(ResourceSaved::class, function (ResourceSaved $event) {
    if ($event->is('page')) {
        Cache::tags('pages')->flush();
    }
});
```

#### Behavior changes worth knowing

- **Bulk delete now loads and deletes records one by one.** It used to run a
  single `DELETE` query, which skips Eloquent model events, so observers and
  `deleting`/`deleted` model listeners never ran for a bulk delete. They now do,
  at the cost of one query per record.
- A bulk delete where some records were blocked reports both a success and an
  error message; one where everything was blocked reports only the error.
- **`beforeSave()` still works** and runs just before `{key}.saving`, so existing
  subclasses keep working. New code should use the filters; `beforeSave()` will be
  removed in a future major version.
- **Do not name a controller method like one of the `AdminController` helpers**
  (`resourceKey`, `hookContext`, `resolvedFields`, `resolvedColumns`,
  `scopeIndexQuery`, `destroyRecord`): PHP refuses to load a class whose method
  signature clashes with its parent's.

### Media and storage

Every file the CMS stores goes through one service, `Minio\Services\MediaStorage`:
uploads from the media library **and** from the image/file fields of any form
(including custom fields, galleries and repeaters). Each stored file is also
registered in the media library.

An upload runs in this order:

1. extension check against `media.allowed_mimes`
2. optional MIME check against `media.mime_map` (the media library only)
3. **`media.directory`** and **`media.filename`** decide where and under what name
4. duplicate names get a `-(1)`, `-(2)` suffix
5. **`MediaUploading`** event — last chance to process the file or refuse it
6. SVG sanitization
7. the file is written and the media record created
8. **`MediaUploaded`** event

#### Filters

| Hook | Value (and what to return) | Context | Typical use |
| --- | --- | --- | --- |
| `media.allowed_mimes` | Array of allowed file **extensions** (the name follows the `cms.uploads.media_mimes` setting). An empty array means no restriction | `UploadedFile` or `null` | Allow or forbid a type |
| `media.mime_map` | Array `extension => MIME type` the file must be detected as | `UploadedFile` | Relax or extend the media library's MIME check |
| `media.directory` | The directory on the disk, e.g. `uploads/media` | `UploadedFile`, disk | Date-based folders; a per-tenant prefix |
| `media.filename` | The original file name; the result is made unique afterwards | `UploadedFile`, disk, directory | Slugify names; generate random ones |
| `media.deleting` | `true`; return `false` to block deleting a media item | the `Media` model | Protect items that are in use |
| `media.disk` | The disk name from `cms.media_disk` | — | A different disk per tenant |
| `media.url` | The public URL of a stored file | path, disk | Serve through a CDN; signed URLs |

Notes:

- `media.filename` runs **before** the duplicate check, so the final name is
  still unique. Only the file name is used from what it returns: any directory
  part is dropped, so a filter cannot write outside the directory.
- `media.disk` is read by `media_disk()`, which both uploads and URL generation
  use, so they stay consistent. A form field stores only a file's **path**, not
  its disk: if you change the disk later, existing field values resolve against
  the new one. A library item keeps its own disk (`Media::disk`).
- `media.deleting` is lenient like `{key}.deleting`: only an explicit `false`
  blocks.
- `media.allowed_mimes`, `media.mime_map`, `media.directory`, `media.filename`,
  `media.disk` and `media.url` must return the type described above, otherwise an
  `UnexpectedValueException` names the hook.

#### Events

| Event | Payload | When |
| --- | --- | --- |
| `Minio\Events\MediaUploading` | `file` (`UploadedFile`), `disk`, `directory`, `name` | Just before the file is stored. A listener can rewrite `$file->getRealPath()` in place (resize, recompress, strip EXIF) and the processed file is what gets stored, or throw to refuse the upload. SVGs are sanitized afterwards. It carries an `UploadedFile`, so its listeners must be synchronous |
| `Minio\Events\MediaUploaded` | `media` | After the file is stored and the record created. Can be queued: generate thumbnails, push to a CDN |
| `Minio\Events\MediaDeleted` | `media` | After a library item was deleted (file and record), once per item. Typical use: purge a CDN. Not dispatched for items a `media.deleting` filter blocked |

`MediaUploaded` is not dispatched when a field is filled by *picking* an existing
library item, and `MediaDeleted` is not dispatched when a form field's previous
file is removed because the field was replaced or cleared (the file is deleted
from the disk, the library record is left alone).

```php
// Store uploads in one folder per month, with web-friendly names.
Cms::filter('media.directory', fn (string $dir) => $dir.'/'.now()->format('Y/m'));
Cms::filter('media.filename', fn (string $name) => Str::slug(pathinfo($name, PATHINFO_FILENAME)).'.'.pathinfo($name, PATHINFO_EXTENSION));

// Serve everything from a CDN.
Cms::filter('media.url', fn (string $url, string $path) => 'https://cdn.example.com/'.$path);

// Recompress JPEGs before they are stored (optimize_jpeg() stands for your own code).
Event::listen(MediaUploading::class, function (MediaUploading $event) {
    if (in_array(strtolower($event->file->getClientOriginalExtension()), ['jpg', 'jpeg'], true)) {
        optimize_jpeg($event->file->getRealPath());
    }
});
```

#### In views

Print the URL of a stored file with `media_url($path)` instead of
`Storage::disk(...)->url($path)`, so `media.disk` and `media.url` apply. For a
`Media` model use `$media->url()`, which uses the disk stored on the record.

#### Behavior changes worth knowing

- The media library and the form fields used to have two copies of the upload
  code. They now share one, and **keep their previous strictness**: only the
  media library requires the detected MIME type to match the extension (the
  form fields never did), and `MediaStorage::store()` takes `verifyMime` to
  choose. Aligning them is a separate decision.
- Duplicate-name detection is now scoped to the disk for the media library too
  (form fields already did it). It only differs when two disks hold a file with
  the same name and size.
- If the disk cannot write the file, a `RuntimeException` is thrown instead of
  failing later on a database error.

### Public forms

What happens when a visitor submits a form (`POST /forms/{key}`):

1. **Guards** run, in the order of `cms.forms.guards`. The default is the
   honeypot (the hidden `website` field). A guard returning `false` rejects the
   submission as spam: the visitor sees the normal success message, nothing is
   stored, no mail is sent, and `FormSubmissionBlocked` is dispatched. A guard
   can instead throw a `ValidationException` to show a real error (a failed
   captcha).
2. Validation, with the rules after the `forms.rules` filter.
3. `forms.data` filter on the validated data, then `FormSubmitting`.
4. Files are stored and the submission saved.
5. `FormSubmitted` is dispatched. The notification mail is a listener of it.

| Hook | Type | What it does |
| --- | --- | --- |
| `cms.forms.guards` | config | List of `Minio\Forms\Guards\FormGuard` classes (resolved from the container). Remove the honeypot or append a captcha. |
| `forms.rules` | filter | `(array $rules, Form $form)` change the validation rules. |
| `forms.data` | filter | `(array $data, Form $form, Request $request)` change the validated data before it is stored. |
| `forms.recipients` | filter | `(array $addresses, Form $form, FormSubmission $submission)` change who gets the notification mail. |
| `FormSubmissionBlocked` | event | A guard rejected a submission. Carries `form`, `request`, `guard`. |
| `FormSubmitting` | event | Before storing. Carries `form`, `request`, `data`. Runs in the request. |
| `FormSubmitted` | event | After storing. Carries `form`, `submission` only, so listeners can be queued (push to a CRM, Slack, a webhook). |

```php
// A captcha guard
class TurnstileGuard implements FormGuard
{
    public function passes(Request $request, Form $form): bool
    {
        if (! verify_turnstile($request->input('cf-turnstile-response'))) {
            throw ValidationException::withMessages(['captcha' => 'Captcha failed.']);
        }

        return true;
    }
}

// config/cms.php
'forms' => ['guards' => [HoneypotGuard::class, TurnstileGuard::class]],
```

#### The notification mail: sync or queue

The mail to the form's `notify_email` is sent by the `SendFormNotification`
listener of `FormSubmitted`.

- By default it is **synchronous**: it is sent during the visitor's request,
  exactly as before. This is the behaviour even though `QUEUE_CONNECTION` is
  `database` in `.env.example`: the CMS never used the queue before.
- `CMS_FORMS_MAIL_QUEUE=true` (`cms.forms.queue`) puts it on the queue. It
  needs a running worker (`php artisan queue:work`), otherwise mails pile up.
- `CMS_FORMS_NOTIFY=false` (`cms.forms.notify`) turns the mail off, to handle
  `FormSubmitted` yourself.

Behaviour change: when the mail is sent synchronously and the mail server
fails, the error is now logged and reported, and the visitor still gets the
success message. Before it was a 500 page, although the submission had already
been saved.

Not covered: the admin-panel test mail and `TemplateMail` are untouched.

### Pages and publishing

The status values live in the `Minio\Enums\PageStatus` enum (`draft`,
`published`, `private`; the column is still a string). Two query scopes replace
the copies of the status/date check that were spread around the code:

- `Page::published()`: status published and publication date reached (what
  the homepage, the navigation and the menu builder list).
- `Page::viewable()`: published and private, date reached (what a URL can
  reach; private pages are reachable by link but not listed).

| Hook | Type | What it does |
| --- | --- | --- |
| `PageStatusChanged` | event | A page was created (`from` is null) or saved with another status. Carries `page`, `from`, `to`. |
| `PagePublished` | event | The page went live, once. See below. |
| `PageUnpublished` | event | A published page was saved as draft or private. |
| `site.pages.query` | filter | `(Builder $query, string $purpose)`; `$purpose` is `home` or `show`. Narrow which pages the site can see (multi-tenant, A/B...). |
| `site.page` | filter | `(?Page $page, string $path, string $locale)` swap or hide (`null` gives a 404) the page found for a URL. |
| `site.page.view` / `site.home.view` | filter | `(string $view, array $data)` use another Blade template. |
| `site.page.data` / `site.home.data` | filter | `(array $data, string $view)` add variables to the view. |

**Scheduled publishing.** A page with status published and a future
`published_at` is already invisible until the date, with no job needed. What
did not exist is something to react to the moment it goes live: the package
now schedules `minio:publish-scheduled` every minute (the host app needs the
usual `schedule:run` cron entry), which dispatches `PagePublished` for pages
whose date has passed. `PagePublished` fires once per publication: when the
save that publishes a page is already live, it fires immediately; a new
column `pages.published_announced_at` records it, and is cleared when the page
is unpublished so a republish fires again. The migration marks the pages that
are live today as already announced, so nothing fires for them.

Changes in behaviour: the menu builder's page list now also hides pages
scheduled in the future, like the rest of the site (it did not check the date).

The block types registry is planned for the next phase (runtime registries).

### Registries

Things that used to be fixed in config or in a class can now be extended at
runtime, from a service provider's `boot()`.

| What | Register | Filter |
| --- | --- | --- |
| Block types of the page builder | `app(BlockRegistry::class)->register($key, $label, $fields)` | `blocks.types` `(array $definitions)`, each `['key', 'label', 'fields']` |
| Models linkable from the menu builder | `MenuItemTypes::register($type, $definition)` | `menus.item_types` `(array $types)` |
| Menu locations (header, footer...) | `cms.menu_locations` config | `menus.locations` `(array $locations)`, `key => label` |
| Admin sidebar | `admin.navigation` config | `admin.navigation` `(array $sections)` before the permission/module checks; `admin.menu` `(array $sections)` on the final result |

```php
// A block type defined in code
app(BlockRegistry::class)->register('hero', 'Hero', [
    'title' => ['type' => 'text', 'translatable' => true],
]);

// A sidebar section for your own module
Cms::filter('admin.navigation', function (array $nav) {
    $nav[] = ['label' => 'Shop', 'items' => [
        ['label' => 'Orders', 'icon' => 'circle', 'url' => '/admin/orders', 'route' => ['admin.orders.*']],
    ]];

    return $nav;
});
```

Notes:

- Blocks registered in code show up in the page builder but cannot be edited
  or deleted in the admin. If a registered key matches a block type created in
  the admin, the registered one wins. Rendering a block on the site stays up
  to the host app's views, as before.
- Items added through `admin.navigation` go through the same module and
  permission checks as the built-in ones (`module`, `permission` keys). The
  `admin.menu` filter runs after them, so it is not permission-filtered.
- `MenuItemTypes::register()` keeps its types for the life of the process.

### Themes

The package ships no public site templates: the public site is rendered by a
theme, so the look lives in the host application, not in the package. A theme
is a folder in `themes/` (config `cms.themes.path`):

```
themes/
  base/
    theme.json
    resources/
      views/site/layout.blade.php
      css/theme.css
      js/theme.js
```

```json
{
    "title": "Base",
    "version": "1.0.0",
    "parent": "other-theme",
    "vite": ["resources/css/theme.css", "resources/js/theme.js"]
}
```

`parent` and `vite` are optional; `vite` entries are relative to the theme
folder and replace `cms.frontend.vite` while the theme is active.

Turn a theme on with `CMS_THEME=base` (config `cms.themes.active`). Its views
are put in front of the host's, and a theme with a `parent` only has to provide
what it changes. The templates the package renders are:

| View | Used for |
| --- | --- |
| `site.layout` | Layout the other views extend (`cms.frontend.layout`); must `@yield('content')` and `@stack('meta')` |
| `site.home` | Homepage, receives `$pages` |
| `site.show` | A page (and the admin preview), receives `$page` |
| `site.forms.show` | A public form, receives `$form` |
| `site.components.header`, `site.components.footer` | Included by the layout; the package registers view composers for them |
| `blocks.{type}` | A block of the page builder (`blocks.hero` ships with the package) |

The `x-site.menu` and `x-site.form` components stay in the package for themes to
use.

| What | How |
| --- | --- |
| Choose the theme at runtime (per tenant, per domain) | Filter `theme.active` `(?string $name)` |
| List or inspect themes | `Theme::all()`, `Theme::find($name)`, `Theme::active()` |
| Switch from code | `Theme::activate($name)`, `Theme::deactivate()` |

A theme named in the config that does not exist is ignored (a warning is
logged); without an active theme the public routes cannot find `site.home` and
fail, while the admin and the API keep working. Themes are activated once every
provider has booted, so register the `theme.active` filter in a provider's
`boot()`.

### Other hooks

None yet: the admin UI slots and JavaScript events are covered in the next phase.
