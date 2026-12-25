# Core vs Plugin Boundaries — Repository Audit

**Audit target:** `main`  
**Scope:** source tree, service provider, configuration, routes, migrations, admin React views, and extension documentation.  
**Purpose:** recommend boundaries before moving implementation code. This document does not move or disable any feature.

## Executive summary

Minio Core already has a meaningful extension foundation: plugin discovery/lifecycle, hooks and Laravel events, collection registration, generic admin CRUD, permissions, theme resolution, and route bootstrapping. The main opportunity is not to extract those foundations; it is to move optional business capabilities that currently ship as first-party Core modules behind stable extension contracts.

**Recommendation:** keep the framework and generic CMS primitives in Core; extract optional feature verticals in small, dependency-aware stages. Do not start by moving files. First make feature registration, route/menu/permission registration, migrations, dashboard widgets, and admin navigation composable by plugins.

## Classification

Legend:

- **KEEP** — belongs in the required CMS runtime.
- **EXTRACT** — a good candidate for an optional first-party plugin.
- **SPLIT** — keep the reusable abstraction in Core; move the product feature/UI/implementation to a plugin.
- **REVIEW** — decision depends on product positioning or missing dependency analysis.

| Area / current code | Decision | Proposed boundary | Notes and dependencies |
|---|---|---|---|
| Plugin lifecycle and discovery — `src/Plugins/*`, `config/cms.php` | **KEEP** | Plugin discovery, dependency checks, boot lifecycle and enable/disable contract stay in Core. | This is the foundation that makes extraction possible. |
| Hooks and CMS events — `src/Hooks/*`, `src/Events/*`, `docs/EXTENDING.md` | **KEEP** | Stable public actions, filters and event contracts stay in Core. | Keep generic resource/media/page lifecycle events; feature plugins subscribe to them. |
| Collection engine — `src/Collections/*`, `src/Support/Collections.php`, `src/Support/AdminCrud.php`, `CollectionController` | **KEEP** | Collection definitions, registry, generic persistence/CRUD, field metadata and permission integration stay in Core. | Plugins should declare collections and get generic admin CRUD without implementing React per resource. |
| Admin SPA shell and generic views — `resources/js/react/App.tsx`, `views/ListView.tsx`, `views/DocumentView.tsx`, shell components | **KEEP** | Authentication shell, routing, generic list/document/form primitives and plugin extension points stay in Core. | Feature-specific screens can be registered by plugins; avoid embedding analytics, SEO or commerce screens in the shell. |
| Authentication, users, roles, permissions, 2FA, API tokens | **KEEP** | Identity, authorization middleware, permission primitives and baseline user management stay in Core. | Shared security boundary used by every plugin. |
| Routing and middleware foundation — `MinioServiceProvider`, `routes/*`, `src/Http/Middleware/*` | **KEEP / SPLIT** | Keep route registration abstractions, middleware aliases and route-group conventions. Feature routes should be registered by their plugin providers. | Current `routes/admin.php` owns many feature-specific endpoints; progressively move those registrations with their features. |
| Pages and publishing — `Page`, `PageController`, page resolver, status/publishing services, page API | **KEEP** | Basic pages, public rendering contract, page lifecycle and publishing remain core CMS functionality. | Advanced editorial workflow may be a separate plugin later, but do not extract basic Pages. |
| Themes — `src/Themes/*`, theme facade, theme view resolver | **KEEP** | Theme discovery, activation, inheritance and view resolution stay in Core. | Themes are presentation packages, not feature plugins. |
| Localization foundation — `LocalizationManager`, localization middleware/facade/config | **KEEP / REVIEW** | Locale negotiation, URL helpers and RTL metadata stay in Core. | Advanced translation workflow, translation vendors and per-content translation management could be optional; first inspect `HasTranslations` usage and schema coupling. |
| Storage abstraction and upload pipeline — `MediaStorage`, `media_url()`, upload validation, storage filters/events | **KEEP** | Generic storage/upload services and secure file handling stay in Core. | Other modules need file/image fields even when the full library UI is disabled. |
| Media library product — `MediaController`, `MediaView.tsx`, folders, media browsing/admin routes | **SPLIT** | Keep storage contract and minimal media model/API needed by fields; move optional library UI, folder management and advanced workflows to `minio-media`. | Must preserve picker compatibility for core image/file fields and plugin-defined fields. Decide whether media records are a core primitive or plugin-owned resource before moving migrations. |
| Image variants / image processing — `ImageProcessor`, `SvgSanitizer`, variants config | **SPLIT / REVIEW** | Keep safe SVG handling and basic image metadata required by uploads; make configurable resizing/optimization an optional media capability. | Image processing may be a dependency of media plugin and should expose a processor contract. |
| Analytics / page visit tracking — `PageVisit`, `TrackPageVisit`, `AnalyticsService`, dashboard analytics | **EXTRACT** | `minio-analytics`: visit tracking, aggregation, charts, dashboard widgets and related migrations. | Core should expose page/request events and dashboard widget registration. Tracking should be opt-in and privacy/configuration aware. |
| Webhooks — `Webhook`, `WebhookController`, `DeliverWebhook`, `DispatchWebhooks`, webhook event classes/config/migration | **EXTRACT** | `minio-webhooks`: endpoint management, signing, delivery/retries, logs and webhook admin UI. | Keep generic resource/page events in Core; plugin listens and delivers. Do not move generic event contracts. |
| Redirect manager — `Redirect`, `RedirectController`, `RedirectRecorder`, redirect middleware/lookup, migration | **EXTRACT / SPLIT** | `minio-redirects`: redirect CRUD, automatic redirect recording, hit counters and redirect lookup. | Core page resolver should expose a not-found / slug-changed extension point; avoid hard dependency from PageController on Redirect model. |
| SEO — sitemap and advanced SEO tooling | **SPLIT** | Keep basic page metadata/canonical support where it is part of page rendering; move sitemap generation, redirect integration, schema/SEO analysis and SEO admin tooling to `minio-seo` or separate SEO/redirect plugins. | Inspect `SitemapController` and route dependencies before assigning sitemap ownership. Avoid coupling SEO plugin to a specific theme. |
| Email templates and mail settings — `EmailTemplate`, controller, `TemplateMail`, `MailSettingsService`, seeder/routes/translations | **EXTRACT / SPLIT** | `minio-mail`: template management, sender/SMTP admin settings, preview/test UI and template-specific persistence. | Core may retain a tiny mail transport abstraction only if other core services require it. Laravel Mail itself does not need a CMS-owned abstraction. |
| Activity log — `ActivityLog`, `RecordActivity`, controller/service, migration | **REVIEW / EXTRACT** | Keep generic resource events in Core; move audit log persistence, retention and admin history UI to `minio-activity` if optional deployments are a goal. | Security-sensitive installations may expect audit logs by default. Consider shipping it as an official enabled-by-default plugin. |
| Menus — `Menu`, `MenuItem`, menu builder/controller/API/component | **KEEP** | Basic navigation menus and rendering integration remain in Core. | Themes and most CMS sites depend on navigation; keep menu item type registration extensible. |
| Custom fields / field groups | **KEEP / REVIEW** | Generic field definitions, field renderer contract and custom-field storage remain core. | The generic extension mechanism is foundational; a visual field-group builder UI could be optional if Core can still consume definitions. |
| Block/content builder — block registry, content strategies, block field management, React builder | **SPLIT / REVIEW** | Keep content serialization/rendering contracts and block registry API; consider moving visual builder/admin authoring UI and bundled block catalogue into `minio-builder`. | Pages must remain renderable without the builder plugin; stored content formats need backward compatibility. |
| Search — search controller/services and admin search UI | **REVIEW** | Keep a minimal search contract if used by the admin shell; move provider-specific indexing and advanced site search to plugins. | Separate admin command-palette search from public content search before deciding ownership. |
| Console install / collection sync commands | **KEEP** | Core installation, collection sync and generic scaffolding commands stay in Core. | Plugin-specific install/migrate commands belong to plugin providers. |
| Forms | **NOT PRESENT IN CURRENT TREE** | Do not classify as an existing Core module based only on documentation. | `docs/EXTENDING.md` describes public forms and form events, but the audited `main` source tree has no matching Forms namespace, models, controllers, routes or migrations. Reconcile documentation with implementation before planning a forms plugin. |

## Recommended target package layout

| Package | Responsibility |
|---|---|
| `minio-core` | Runtime foundation, plugin engine, hooks/events, collections, generic CRUD/Admin SPA, auth/permissions, pages, themes, localization foundation, menus, storage/upload contracts. |
| `minio-analytics` | Page visit tracking, reports, analytics dashboard widgets and related storage. |
| `minio-webhooks` | Webhook endpoint CRUD, event mapping, signing, delivery, retries and logs. |
| `minio-redirects` | Redirect rules, automatic slug-change redirects, hit tracking and admin UI. |
| `minio-mail` | Email template CRUD, sender settings and mail administration. |
| `minio-media` | Full media library UI, folders and advanced media workflows; depends on Core storage contracts. |
| `minio-builder` (optional) | Visual page/block builder UI and bundled blocks; depends on Core content/block contracts. |
| `minio-seo` (optional) | Sitemap, structured data and advanced SEO tooling; may depend on redirects. |
| `minio-activity` (optional) | Audit log storage, UI, retention and exports. |

Package names are proposals, not existing repositories.

## Required Core extension APIs before extraction

Before moving the feature modules, Core should provide stable, documented registration APIs for:

1. **Routes:** plugin-owned web/admin/API route groups with the same middleware, prefix and naming guarantees as Core routes.
2. **Admin navigation:** register/remove menu sections and items, including labels, icons, route, permission and module state.
3. **Permissions:** register permission definitions and seed/sync them idempotently; uninstall must not silently leave orphaned permissions.
4. **Dashboard widgets:** register cards/charts/actions independently of the Core dashboard implementation.
5. **Settings:** register plugin settings schemas, validation, defaults and admin UI entry points.
6. **Migrations and lifecycle:** predictable plugin migration loading, install/upgrade/disable/uninstall semantics, and dependency ordering.
7. **Admin UI extensions:** register React routes/views, field types, list actions and dashboard widgets without editing Core's `App.tsx`.
8. **Events/contracts:** stable page, resource, media and user lifecycle events; avoid plugin-to-plugin direct model coupling.
9. **Public frontend routes/views:** plugin route registration and view namespace conventions, with collision-safe route names.
10. **Capabilities:** plugin dependency/version compatibility and explicit capability checks for optional services.

The existing generic collection API is a good starting point, but it does not by itself replace bespoke controllers, custom routes or custom React screens.

## Suggested extraction order

### Phase 0 — Stabilize extension contracts

- Document and test plugin boot order and dependency resolution.
- Add plugin route groups, admin navigation, permission and dashboard widget registration.
- Add React extension registration (routes/views/actions/field renderers) with a safe fallback when a plugin UI is absent.
- Define plugin migration loading and disable/uninstall behavior.
- Add integration tests proving a sample plugin can register one collection, one route, one menu item, one permission and one dashboard widget.

### Phase 1 — Low-coupling feature modules

1. **Analytics** — remove visit tracking and analytics widgets from Core; keep generic page/request events.
2. **Webhooks** — move delivery/endpoint management to a plugin; keep generic resource/page events.
3. **Redirects** — introduce a Core resolver hook, then move redirect lookup and management.

### Phase 2 — Content-adjacent modules

4. **Mail administration** — move template/settings UI and persistence while preserving any Core-required notification contract.
5. **Media library** — split the storage/upload foundation from the library UI and folders.
6. **Builder UI** — only after content serialization and rendering contracts are stable.

### Phase 3 — Optional capabilities

7. **SEO advanced tools**, **activity log**, provider-specific search and translation workflow.

Do not extract Pages, basic menus, generic collection CRUD, permissions, theme resolution or the generic React admin shell as part of this exercise.

## Risks and migration safeguards

- **No big-bang extraction.** Move one feature at a time behind a compatibility release.
- **Database ownership:** define which package owns each table and migration before moving models. Never let Core and a plugin both create or alter the same table.
- **Route compatibility:** preserve existing route names/URLs during at least one transition release, or provide redirects/deprecation notices.
- **Permission compatibility:** preserve permission keys and make plugin enable/disable synchronization idempotent.
- **Admin compatibility:** generic CRUD should continue to work when feature-specific screens are absent; React extensions must fail gracefully.
- **Data uninstall policy:** disabling a plugin must not delete user data. Data deletion must require an explicit destructive uninstall/migration.
- **Event compatibility:** keep existing Core event names stable; plugin extraction should change subscribers, not break publishers.
- **Dependency direction:** Core must not import plugin classes/models. Plugins may depend on Core contracts.
- **Default installation:** decide which official plugins the standard Minio CMS distribution enables by default, separately from what the Core package requires.

## Audit limitations / follow-up verification

This is a repository-structure and source-ownership audit, not a runtime dependency graph or a tested extraction. Before implementing each phase, verify:

- all references to candidate classes in PHP, Blade, React, routes, config, translations and tests;
- migration ownership and fresh-install/upgrade behavior;
- Composer package dependency direction and plugin auto-discovery;
- dashboard and sidebar registration paths;
- public route and API compatibility;
- feature tests with the plugin enabled and disabled.

The current tree includes the relevant candidate files under `src/Models`, `src/Http/Controllers/Admin`, `src/Services`, `src/Jobs`, `src/Listeners`, `routes`, `config`, `database/migrations` and `resources/js/react`. This document intentionally recommends boundaries rather than moving code before those dependencies are mapped.
