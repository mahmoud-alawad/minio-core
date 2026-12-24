<p align="center">
  <img src="docs/logo.svg" alt="Minio CMS" width="320">
</p>

<p align="center">
  A self-contained, module-based content management system for Laravel.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Laravel-11%20%7C%2012%20%7C%2013-FF2D20?logo=laravel&logoColor=white" alt="Laravel 11, 12, 13">
  <img src="https://img.shields.io/badge/license-MIT-green" alt="MIT License">
</p>

---

`minio/cms` is a Composer package that adds a complete CMS to an existing Laravel
application: a React admin panel, a multilingual public website, pages, media, menus,
forms, email templates, users, roles and permissions. Everything is stored in your own
database.

This branch (`core`) contains **only the package**. For a ready-to-run Laravel application
that installs it, see the [`example`](https://github.com/mahmoud-alawad/minio-cms/tree/example)
branch.

## Features

- **Pages** with nested hierarchy, translated titles and slugs, SEO metadata, drafts,
  scheduled publishing, revisions and trash.
- **Two content modes per page**: rich text (Editor.js) or a block builder with configurable
  block types.
- **Collections**: code-defined content types with 12 field types, generated admin CRUD and
  JSON API.
- **Media library** with folders, a reusable picker and SVG sanitization.
- **Menus**, **forms** (with submissions inbox, CSV export and notifications), **email
  templates** and database-stored **mail settings**.
- **Users, roles and permissions**, two-factor authentication and API tokens.
- **Redirects, webhooks, sitemap and activity log**.
- **Localization**: English, Italian and Arabic (RTL), locale-prefixed URLs and `hreflang`.
- **Hooks, filters and plugins** to customize the CMS without editing it — see
  [docs/EXTENDING.md](docs/EXTENDING.md).

## Requirements

- PHP 8.3+
- Laravel 11, 12 or 13
- A database supported by Laravel (SQLite, MySQL, MariaDB, PostgreSQL)

## Installation

### 1. Require the package

While the package is not on Packagist, add the GitHub repository to your application's
`composer.json` and require the `core` branch:

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/mahmoud-alawad/minio-cms" }
    ],
    "require": {
        "minio/cms": "dev-core"
    }
}
```

```bash
composer update minio/cms
```

The service provider is auto-discovered.

### 2. Prepare the user model

The admin panel checks roles and permissions on your user model. Add the `HasCmsRoles`
trait and the `CmsUser` contract:

```php
use Illuminate\Foundation\Auth\User as Authenticatable;
use Minio\Contracts\CmsUser;
use Minio\Traits\HasCmsRoles;

class User extends Authenticatable implements CmsUser
{
    use HasCmsRoles;
}
```

The CMS uses the model configured in `auth.providers.users.model`.

### 3. Run the installer

```bash
php artisan minio:install
```

The installer:

1. publishes the configuration and the prebuilt admin assets to `public/vendor/minio`;
2. runs the migrations (CMS tables, plus the extra account columns on `users`);
3. seeds the default roles, permissions and email templates;
4. links `public/storage`;
5. creates the first super admin (asked interactively, or pass `--email`, `--password`
   and `--name`).

Options: `--no-admin`, `--no-publish`, `--force`.

Open `/admin` and sign in.

### 4. Public site theme

The package does not ship public site templates: the site is rendered by a theme, a
folder in `themes/` with a `theme.json` and its views in `resources/views`. Set
`CMS_THEME=your-theme` to activate it (see `docs/EXTENDING.md`, "Themes"). A theme provides
at least `site.layout`, `site.home`, `site.show` and `site.forms.show`; the `x-site.menu`
and `x-site.form` components and the `blocks.hero` view come with the package.

Without an active theme the public routes fail with a "View [site.home] not found" error
while the admin and the API keep working. To serve only the admin and the API, set
`CMS_FRONTEND_ENABLED=false`. To use another layout, set `cms.frontend.layout` (it must
`@yield('content')` and `@stack('meta')`).

### Updating

After `composer update minio/cms`, republish the admin assets:

```bash
php artisan vendor:publish --tag=minio-assets --force
php artisan migrate
```

## Configuration

Publish the configuration to override the defaults:

```bash
php artisan vendor:publish --tag=minio-config   # config/admin.php, cms.php, localization.php
php artisan vendor:publish --tag=minio-lang     # translations
```

| Variable | Default | Description |
| --- | --- | --- |
| `CMS_ADMIN_PREFIX` | `admin` | URL prefix of the admin panel |
| `CMS_FRONTEND_ENABLED` | `true` | Serve the public pages, sitemap and forms |
| `CMS_PER_PAGE` | `15` | Rows per page in admin lists |
| `CMS_MEDIA_DISK` | `public` | Filesystem disk for media and file fields |
| `CMS_UPLOAD_MAX_SIZE` | `10240` | Upload limit in KB |
| `CMS_IMAGE_MAX_SIZE` | `5120` | Image upload limit in KB |
| `CMS_MAX_BLOCKS` | `0` | Maximum blocks per page (`0` = unlimited) |

Every admin module can be switched off in `config/cms.php` (`modules`). Locales and URL
behaviour are in `config/localization.php`.

### Overriding views

Package views are registered both as `minio::` and as a fallback location, so a file with
the same name in your `resources/views` wins. For example, create
`resources/views/blocks/{type}.blade.php` for a block type. The public site pages
(`site.*`) belong to the active theme.

## Commands

| Command | Description |
| --- | --- |
| `php artisan minio:install` | Install or repair the CMS |
| `php artisan minio:make-collection` | Generate a collection definition |
| `php artisan minio:sync-collections` | Create permissions for registered collections |
| `php artisan minio:publish-scheduled` | Publish scheduled pages (scheduled every minute) |

The scheduler must run (`php artisan schedule:work` locally, cron in production) for
scheduled publishing.

## Developing the package

```bash
git clone -b core https://github.com/mahmoud-alawad/minio-cms minio-cms-core
cd minio-cms-core
composer install
npm ci
```

| Command | Description |
| --- | --- |
| `composer test` | Run the test suite (Orchestra Testbench) |
| `composer format` | Format PHP with Pint |
| `npm run dev` | Vite dev server for the admin (hot file in `public/hot`) |
| `npm run build` | Build the admin into `public/build` — commit the result |
| `npm run typecheck` | Type-check the React admin |

To work on the package inside an application, point the application at your local
checkout with a `path` repository; in the `local` environment the provider links
`public/vendor/minio` to the package's `public/` directory, so rebuilds appear immediately.

## Layout

```
config/                 admin.php, cms.php, localization.php
database/migrations/    CMS tables
docs/                   EXTENDING.md and other notes
lang/                   en, it, ar
public/build/           Prebuilt admin assets (published to public/vendor/minio)
resources/js/react/     React admin SPA
resources/views/        Admin shell, mail views, site components and block views
routes/                 admin.php, api.php, web.php
src/                    Service provider, models, controllers, services, hooks, plugins
tests/                  Testbench feature and unit tests
```

## License

MIT
