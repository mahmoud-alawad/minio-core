# Collection view conventions

Public collection templates use a predictable Blade view name:

\`collections.{collection}.{action}\`

For example:

- \`collections.pages.index\`
- \`collections.pages.show\`
- \`collections.articles.index\`
- \`collections.articles.show\`

Place these files in the active theme's \`resources/views/collections/{collection}/\`
directory. Laravel's normal view lookup order still applies, so a child theme can
override a parent theme and the host application can provide a fallback.

## Current page route

The built-in public page route resolves a page as the \`pages\` collection and
requests the \`show\` action. It first looks for \`collections.pages.show\`; if
that view is absent, it falls back to the existing \`site.show\` template. This
keeps existing themes working while they migrate.

The homepage remains \`site.home\`: it is a site-level view rather than a
collection detail action.

## Filters

Two filters can customize the selected template:

- \`site.collection.{collection}.{action}.view\` receives
  \`(string $view, string $fallback)\`.
- \`site.collection.view\` receives
  \`(string $view, string $collection, string $action, string $fallback)\`.

The existing \`site.page.view\` filter is still applied afterwards by the page
controller, preserving the previous extension point.

Example:

\`\`\`php
use Minio\Facades\Cms;

Cms::filter(
    'site.collection.pages.show.view',
    fn (string $view) => 'collections.pages.detail',
);
\`\`\`

This convention establishes view naming and resolution; it does not by itself
create public routes or query arbitrary collection records. Each collection
still needs a public resolver/controller and an explicit route policy before
its \`index\` or \`show\` view can be reached.
