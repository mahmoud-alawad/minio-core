<p align="center">
  <img src="docs/logo.svg" alt="Minio" width="320">
</p>

<p align="center">
  The modular foundation for building CMS features and extensions on Laravel.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Laravel-11%20%7C%2012%20%7C%2013-FF2D20?logo=laravel&logoColor=white" alt="Laravel 11, 12, 13">
  <img src="https://img.shields.io/badge/license-MIT-green" alt="MIT License">
</p>

---

**Minio Core** is the shared Laravel package for the Minio ecosystem. Its responsibility is to provide stable extension points and infrastructure that independent feature packages can build on.

The original CMS implementation is being separated into a small core and independently installable modules. This repository is the source of truth for the core package; the runnable integration/example application will live in a separate repository.

## Package

- Composer package: `minio/core`
- Laravel service provider: `Minio\\MinioServiceProvider`
- PHP: 8.3+
- Laravel: 11, 12 and 13

## Architecture direction

The core should own cross-cutting infrastructure only:

- stable contracts and extension APIs;
- module/plugin registration and lifecycle;
- hooks, filters and event integration;
- shared admin extension points such as navigation and permissions;
- configuration and localization primitives used by modules.

Feature packages should own their own domain logic, persistence, routes, controllers, views, assets and migrations. Forms, pages, media and other CMS features must not become hard dependencies of the core.

> **Extraction status:** this repository currently contains the first CMS implementation while the package boundaries are being established. The feature extraction is incremental; do not assume every existing directory is already part of the final core API.

## Installation

Add the Git repository to the consuming Laravel application's `composer.json`:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/mahmoud-alawad/minio-core"
        }
    ],
    "require": {
        "minio/core": "dev-main"
    }
}
```

Then run:

```bash
composer update minio/core
```

The Laravel service provider is registered through Composer package auto-discovery.

## Development

This is a Composer library, not a standalone Laravel application. Tests use Orchestra Testbench.

```bash
composer install
composer test
composer format
```

## Related repositories

- [Minio Core](https://github.com/mahmoud-alawad/minio-core) — shared framework and extension APIs.
- [Minio Example](https://github.com/mahmoud-alawad/minio-example) — planned runnable Laravel application demonstrating the core and feature packages.

## License

MIT
