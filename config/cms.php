<?php

use Minio\Forms\Guards\HoneypotGuard;

return [

    /*
    |--------------------------------------------------------------------------
    | Admin route prefix
    |--------------------------------------------------------------------------
    |
    | The URL prefix (and, correspondingly, the login-gated area) the admin
    | panel lives under. Route *names* stay "admin.*" regardless — only the
    | URL segment changes.
    */
    'admin_prefix' => env('CMS_ADMIN_PREFIX', 'admin'),

    /*
    |--------------------------------------------------------------------------
    | Admin modules
    |--------------------------------------------------------------------------
    |
    | Toggle entire sidebar sections/features on or off, independently of
    | per-user permissions — e.g. to ship a build of the CMS without the
    | block builder for a client who only needs plain pages.
    */
    'modules' => [
        'pages' => true,
        'media' => true,
        'menus' => true,
        'email_templates' => true,
        'mail' => true,
        'field_groups' => true,
        'block_types' => true,
        'forms' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Menu locations
    |--------------------------------------------------------------------------
    |
    | Where a Menu can be assigned to be rendered on the frontend (see
    | <x-site.menu location="..."> and Admin\MenuController's "location"
    | field). Add an entry here to make a new placement selectable in the
    | admin — no controller/migration change needed.
    */
    'menu_locations' => [
        'header' => 'menus.locations.header',
        'footer' => 'menus.locations.footer',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */
    'pagination' => [
        'per_page' => (int) env('CMS_PER_PAGE', 15),

        /*
        | Selectable "rows per page" choices in the admin list toolbar.
        */
        'options' => [15, 25, 50, 100],
    ],

    /*
    |--------------------------------------------------------------------------
    | Media disk
    |--------------------------------------------------------------------------
    |
    | The default filesystem disk (see config/filesystems.php) built-in
    | image/file fields and the media library store to and read from.
    */
    'media_disk' => env('CMS_MEDIA_DISK', 'public'),

    /*
    |--------------------------------------------------------------------------
    | Uploads
    |--------------------------------------------------------------------------
    |
    | Site-wide upload limits. Individual fields can still override
    | "max_size"/"mimes" in their own definition for a stricter policy.
    */
    'uploads' => [
        'max_size' => (int) env('CMS_UPLOAD_MAX_SIZE', 10240), // KB, generic files
        'image_max_size' => (int) env('CMS_IMAGE_MAX_SIZE', 5120), // KB
        'image_mimes' => array_filter(explode(',', env('CMS_IMAGE_MIMES', 'jpg,jpeg,png,webp,avif,gif,svg'))),

        /*
        | Accepted MIME types for the media library upload.
        | Covers common image, document, video and audio formats.
        */
        'media_mimes' => array_filter(explode(',', env('CMS_MEDIA_MIMES',
            'jpg,jpeg,png,gif,webp,avif,svg,'
            .'pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,'
            .'mp4,webm,ogg,mp3,wav'))),

        /*
        | Files accepted by public form "file" fields. Keep active content
        | (html, svg, scripts) out of this list. Stored on a private disk.
        */
        'form_mimes' => array_filter(explode(',', env('CMS_FORM_MIMES',
            'jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,ppt,pptx,odt,ods,txt,csv'))),
        'form_max_size' => (int) env('CMS_FORM_MAX_SIZE', 5120), // KB
        'form_disk' => env('CMS_FORM_DISK', 'local'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Date/time display format
    |--------------------------------------------------------------------------
    |
    | PHP date() format used to display dates/datetimes across the admin
    | (record tables, detail views).
    */
    'date_format' => env('CMS_DATE_FORMAT', 'd/m/Y'),
    'datetime_format' => env('CMS_DATETIME_FORMAT', 'd/m/Y H:i'),

    /*
    |--------------------------------------------------------------------------
    | Content builder
    |--------------------------------------------------------------------------
    */
    'content_builder' => [
        // 0 = unlimited.
        'max_blocks' => (int) env('CMS_MAX_BLOCKS', 0),
    ],

    /*
    |--------------------------------------------------------------------------
    | Public forms
    |--------------------------------------------------------------------------
    |
    | "guards": checks run, in order, before a submission is validated and
    | stored; a guard returning false rejects it as spam (see
    | Minio\Forms\Guards\FormGuard). Add a captcha by appending your class.
    |
    | "notify": send the notification mail to the form's notify_email. Turn it
    | off to handle FormSubmitted yourself.
    |
    | "queue": put the notification mail on the queue instead of sending it
    | during the request. Needs a running queue worker. Off by default.
    */
    'forms' => [
        'guards' => [
            HoneypotGuard::class,
        ],
        'notify' => (bool) env('CMS_FORMS_NOTIFY', true),
        'queue' => (bool) env('CMS_FORMS_MAIL_QUEUE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Extension hooks
    |--------------------------------------------------------------------------
    |
    | Filters registered through the Cms facade (see docs/EXTENDING.md) let
    | host applications and packages change data as the CMS processes it.
    | Set "enabled" to false to make every filter a no-op without removing
    | the registrations — handy to check whether a misbehaving extension is
    | the cause of a problem. Laravel events are not affected by this switch.
    */
    'hooks' => [
        'enabled' => (bool) env('CMS_HOOKS_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Public frontend routes
    |--------------------------------------------------------------------------
    |
    | The package serves the published pages ("/{slug}", the locale-prefixed
    | variants, "/" and sitemap.xml). Turn this off when the application owns
    | those URLs and only the admin panel and the API are wanted.
    */
    'frontend' => [
        'enabled' => (bool) env('CMS_FRONTEND_ENABLED', true),

        /*
        | Blade layout the theme's public views extend. It must yield "content"
        | and stack "meta".
        */
        'layout' => 'site.layout',

        /*
        | Vite entry points of the host application loaded by the theme's
        | layout when the active theme declares none of its own. Entries whose file does not exist are skipped, and nothing
        | is loaded until the assets are built or the dev server runs, so the
        | site still renders on a fresh install.
        */
        'vite' => ['resources/css/app.css', 'resources/js/app.js'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Themes
    |--------------------------------------------------------------------------
    |
    | The package ships no public site templates: the site is rendered by a
    | theme. A theme is a folder inside "path" with a theme.json manifest and,
    | in resources/views, its templates (site/layout.blade.php,
    | site/home.blade.php, site/show.blade.php, site/forms/show.blade.php,
    | site/components/header.blade.php, site/components/footer.blade.php and
    | any blocks/*.blade.php). Templates a theme does not provide are looked
    | up in its parent theme and then in the host application's views.
    |
    | "active" is the folder name of the theme that renders the public site. The "theme.active" filter can
    | change it at runtime (per tenant, per domain).
    */
    'themes' => [
        'path' => base_path('themes'),
        'active' => env('CMS_THEME'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Plugins
    |--------------------------------------------------------------------------
    |
    | Classes implementing Minio\Plugins\Plugin to enable. A package can also
    | enable its own plugin from its service provider with Cms::plugin(...).
    | "disabled_plugins" turns plugins off by name or class without removing
    | them.
    */
    'plugins' => [],

    /*
    | Classes dropped into these directories are registered without any
    | provider or config entry: collections implementing CollectionDefinition
    | (see `minio:make-collection`) and plugins implementing Plugin. Set a path
    | to null to switch its discovery off. A Minio\Events\CmsBooting listener
    | is the other provider-free way to register them.
    */
    'discover' => [
        'collections' => app_path('Cms/Collections'),
        'plugins' => app_path('Cms/Plugins'),
    ],

    'disabled_plugins' => [],

    /*
    |--------------------------------------------------------------------------
    | Revisions & activity log
    |--------------------------------------------------------------------------
    |
    | "keep" is how many past versions are retained per record (oldest are
    | pruned); "autosave_seconds" is the editor's draft autosave delay.
    */
    'revisions' => [
        'keep' => (int) env('CMS_REVISIONS_KEEP', 50),
        'autosave_seconds' => (int) env('CMS_AUTOSAVE_SECONDS', 4),
    ],

    /*
    |--------------------------------------------------------------------------
    | Content API
    |--------------------------------------------------------------------------
    |
    | Read-only JSON API for headless front ends (see routes/api.php).
    */
    'api' => [
        'enabled' => (bool) env('CMS_API_ENABLED', true),
        'prefix' => env('CMS_API_PREFIX', 'api/cms/v1'),
        'rate_limit' => env('CMS_API_RATE_LIMIT', '60,1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhooks
    |--------------------------------------------------------------------------
    |
    | Targets resolving to private or reserved addresses are refused unless
    | "allow_private_targets" is turned on (for local development).
    */
    'webhooks' => [
        'allow_private_targets' => (bool) env('CMS_WEBHOOKS_ALLOW_PRIVATE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Media image variants
    |--------------------------------------------------------------------------
    |
    | Resized copies generated on upload (GD). "crop" fills width x height
    | around the focal point. Leave empty to disable.
    */
    'media' => [
        'variants' => [
            'thumb' => ['width' => 320, 'height' => 320, 'crop' => true],
            'medium' => ['width' => 800],
            'large' => ['width' => 1600],
        ],
    ],

];
