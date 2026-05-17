# Changelog

All notable changes to `banulakwin/laravel-seo-engine` will be documented in this file.

## 1.1.0 — 2026-05-18

### Added

- `$seoKeywordsAttribute` and `$seoCanonicalUrlAttribute` on models (`string` or `list<string>`), same pattern as `$seoTitleAttribute`.
- Inertia helpers: `inertia_head_from_seo_engine_array`, `inertia_seo`, `inertia_seo_page`.
- `InertiaSeoImageResolver` for storage/public image URLs without depending on other Banulakwin packages.
- Config keys under `seo.inertia_image` for image resolution.

### Changed

- `generateDefault()` resolves keywords and canonical from model attributes when set.

### Removed (breaking)

- Automatic `request()->url()` canonical discovery in `generateDefault()`.
  Use `$seoCanonicalUrlAttribute` on models or set `canonical_url` in `seo_meta` / admin UI.
  `config('seo.fallback_canonical_url')` is only used when the model provides no canonical attribute value (not as a substitute for live request URLs).

## 1.0.0 — 2026-05-17

### Added

- `seo_meta` migration with string `model_type` / `model_id` (supports static page keys).
- `php artisan seo:sync` — `firstOrCreate` for keys in `config('seo.pages')`; never overwrites existing rows.
- `config('seo.static_page_model_type')` — polymorphic type string for static pages.
- `seoPage(string $key)` helper returns the `SeoMeta` row for a static page key.
- `SeoService::forStaticPage(string $key)` — DB row if present, else virtual array from config.
- `Seoable` trait with auto-creation on model `created` event.
- Polymorphic `SeoMeta` model with soft deletes.
- Publish tags: `seo-engine-config`, `seo-engine-migrations`.
- PHPUnit test suite with Orchestra Testbench.
- GitHub Actions CI workflow (tests, Pint, PHPStan).
- Laravel Pint code style configuration.
- PHPStan static analysis (level max).
