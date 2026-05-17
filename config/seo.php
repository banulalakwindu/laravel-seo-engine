<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Register package migrations
    |--------------------------------------------------------------------------
    |
    | When true, migrations load from the package via loadMigrationsFrom() and
    | run with `php artisan migrate`. Set false if you published migration files
    | into database/migrations (tag: seo-engine-migrations) so they are not registered twice.
    |
    */

    'register_migrations' => (bool) env('SEO_ENGINE_REGISTER_MIGRATIONS', true),

    /*
    |--------------------------------------------------------------------------
    | Default SEO values
    |--------------------------------------------------------------------------
    |
    | Used when generating meta for a model that has no stored row yet, or when
    | a specific field is empty and your frontend applies fallbacks.
    |
    */
    'defaults' => [
        'title' => env('APP_NAME', 'Laravel'),
        'description' => 'Default SEO description',
        'og_type' => 'website',
        'twitter_card' => 'summary_large_image',
        'is_index' => true,
        'is_follow' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Global head HTML (`config('seo.global_head_html')`). Consumed by InertiaSeoHead as `<Head>` children.
    |--------------------------------------------------------------------------
    |
    | Set in the host `config/seo.php` and/or at runtime in your application.
    | This package does not read other packages or databases. Default: empty;
    | your app can merge CMS/metadata values in a service provider.
    |
    */
    'global_head_html' => '',

    /*
    |--------------------------------------------------------------------------
    | Global head: metadata field reference (convention for host applications)
    |--------------------------------------------------------------------------
    |
    | If you use banulakwin/laravel-metadata, store global head in this group/key
    | and align the same key in `config('meta')` (field `default` for fallbacks).
    | The SEO package only reads `global_head_html` above. Your app should
    | hydrate that value: DB first, then the field's `default` in metadata
    | definitions (see the metadata package and your AppServiceProvider).
    |
    */

    'metadata_group' => env('SEO_METADATA_GROUP', 'site'),

    'metadata_global_head_key' => env('SEO_METADATA_GLOBAL_HEAD_KEY', 'global_head_html'),

    /*
    |--------------------------------------------------------------------------
    | Canonical URL fallback
    |--------------------------------------------------------------------------
    |
    | Automatic request URL discovery is disabled to prevent admin URL leaks.
    | If the model does not provide a canonical URL via attributes, this
    | global fallback is used.
    |
    */
    'fallback_canonical_url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Static page keys (config-only)
    |--------------------------------------------------------------------------
    |
    | Define per-slug defaults. Run `php artisan seo:sync` to insert missing
    | rows in seo_meta (firstOrCreate only — never overwrites edited rows).
    | Keys are not validated; keep them aligned with your routes / page-builder.
    |
    */
    'pages' => [],

    /*
    |--------------------------------------------------------------------------
    | Polymorphic type for static pages in seo_meta.model_type
    |--------------------------------------------------------------------------
    |
    | Must not match a real PHP class unless you intend morph resolution for it.
    |
    */
    'static_page_model_type' => env('SEO_STATIC_PAGE_MODEL_TYPE', 'static_page'),

    /*
    |--------------------------------------------------------------------------
    | JSON-LD template fallback (static page SEO row)
    |--------------------------------------------------------------------------
    |
    | When `inertia_seo($model)` runs and the morph `seo_meta` row has an empty
    | `json_ld_template`, optionally use the template from a static page row
    | (`inertia_seo_page($slug)` / `SeoService::forStaticPage($slug)`).
    |
    | Map model class => static page key (e.g. Category show pages use the same
    | template as CMS page key `category` edited in Static Page SEO admin).
    |
    | @var array<class-string, string>
    |
    */
    'json_ld_static_page_template_fallback' => [],

    /*
    |--------------------------------------------------------------------------
    | Inertia / OG image URL resolution (no external Banulakwin packages)
    |--------------------------------------------------------------------------
    |
    | Used by inertia_head_from_seo_engine_array() and related helpers.
    |
    */
    'title_suffix' => env('SEO_TITLE_SUFFIX', ''),
    'author' => env('SEO_AUTHOR'),
    'twitter_site' => env('SEO_TWITTERSITE'),
    'twitter_creator' => env('SEO_TWITTERCREATOR'),
    'default_image_path' => env('SEO_IMAGE_PATH'),

    'inertia_image' => [
        'disk' => env('SEO_INERTIA_IMAGE_DISK', 'public'),
        'placeholder_base' => env(
            'SEO_INERTIA_PLACEHOLDER_BASE',
            'https://ui-avatars.com/api/?background=random&color=fff&name=',
        ),
        'avatar_placeholder_base' => env(
            'SEO_INERTIA_AVATAR_PLACEHOLDER_BASE',
            'https://ui-avatars.com/api/?background=random&color=fff&name=',
        ),
    ],
];
