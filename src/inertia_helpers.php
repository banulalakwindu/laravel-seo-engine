<?php

declare(strict_types=1);

use Banulakwin\SeoEngine\Services\SeoService;
use Banulakwin\SeoEngine\Support\InertiaSeoImageResolver;
use Banulakwin\SeoEngine\Support\JsonLdTemplateResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

if (! function_exists('inertia_head_from_seo_engine_array')) {
    /**
     * @param  array<string, mixed>  $seo
     * @return array{
     *     title: string|null,
     *     description: string|null,
     *     keywords: string|list<string>|null,
     *     image_path: string|null,
     *     canonical_url: string|null,
     *     is_index: bool,
     *     is_follow: bool,
     *     og_type: string|null,
     *     og_title: string|null,
     *     og_description: string|null,
     *     og_image_path: string|null,
     *     author: string|null,
     *     twitter_card: string|null,
     *     twitter_site: string|null,
     *     twitter_creator: string|null,
     *     twitter_title: string|null,
     *     twitter_description: string|null,
     *     twitter_image_path: string|null,
     *     global_head_html: string|null,
     *     page_head_html: string|null,
     *     json_ld: array<string, mixed>|list<array<string, mixed>>|null
     * }
     *
     * `global_head_html` / `page_head_html` are rendered as children of Inertia `<Head>` (parsed to `<meta>` / `<link>`) so they stay in the live DOM.
     *
     * When `$seo['json_ld']` is a decoded array (from callers), it is passed through. Otherwise omit or set null.
     */
    function inertia_head_from_seo_engine_array(array $seo, ?string $slugForTitleFallback = null): array
    {
        $title = isset($seo['title']) && is_string($seo['title']) ? $seo['title'] : null;
        if (($title === null || $title === '') && is_string($slugForTitleFallback) && $slugForTitleFallback !== '') {
            $title = Str::headline(str_replace('-', ' ', $slugForTitleFallback));
        }

        $suffix = (string) (config('seo.title_suffix') ?? '');
        if (is_string($title) && $suffix !== '' && ! Str::endsWith($title, $suffix)) {
            $title .= $suffix;
        }

        $rawDesc = $seo['description'] ?? null;
        $description = null;
        if (filled($rawDesc) && is_string($rawDesc)) {
            $description = Str::limit(Str::squish(strip_tags($rawDesc)), 160, '');
        }

        /** @var InertiaSeoImageResolver $images */
        $images = app(InertiaSeoImageResolver::class);
        $image = $seo['image'] ?? null;
        $imagePath = $images->seoOgImageUrl($image);

        if ($imagePath === null || $imagePath === '') {
            $imagePath = $images->assetImage((string) (config('seo.default_image_path') ?? ''), null, false, 'avatar');
        }

        $ogTitle = isset($seo['og_title']) && is_string($seo['og_title']) && mb_trim($seo['og_title']) !== ''
            ? mb_trim($seo['og_title'])
            : null;

        $rawOgDesc = $seo['og_description'] ?? null;
        $ogDescription = null;
        if (filled($rawOgDesc) && is_string($rawOgDesc)) {
            $ogDescription = Str::limit(Str::squish(strip_tags($rawOgDesc)), 300, '');
        }

        $ogImageRaw = $seo['og_image'] ?? null;
        $ogImagePath = (filled($ogImageRaw) && is_string($ogImageRaw))
            ? $images->seoOgImageUrl($ogImageRaw)
            : $imagePath;

        $twitterTitle = isset($seo['twitter_title']) && is_string($seo['twitter_title']) && mb_trim($seo['twitter_title']) !== ''
            ? mb_trim($seo['twitter_title'])
            : null;

        $rawTwitterDesc = $seo['twitter_description'] ?? null;
        $twitterDescription = null;
        if (filled($rawTwitterDesc) && is_string($rawTwitterDesc)) {
            $twitterDescription = Str::limit(Str::squish(strip_tags($rawTwitterDesc)), 300, '');
        }

        $twitterImageRaw = $seo['twitter_image'] ?? null;
        $twitterImagePath = (filled($twitterImageRaw) && is_string($twitterImageRaw))
            ? $images->seoOgImageUrl($twitterImageRaw)
            : $ogImagePath;

        $canonicalRaw = $seo['canonical_url'] ?? null;
        $canonicalUrl = is_string($canonicalRaw) && mb_trim($canonicalRaw) !== ''
            ? mb_trim($canonicalRaw)
            : null;

        $keywords = $seo['keywords'] ?? null;
        if (is_string($keywords) && str_contains($keywords, ',')) {
            $keywords = array_values(array_filter(array_map(trim(...), explode(',', $keywords))));
        }

        $globalRaw = config('seo.global_head_html');
        $globalHeadHtml = is_string($globalRaw) && mb_trim($globalRaw) !== '' ? mb_trim($globalRaw) : null;

        $pageHeadRaw = $seo['custom_head_html'] ?? null;
        $pageHeadHtml = is_string($pageHeadRaw) && mb_trim($pageHeadRaw) !== '' ? mb_trim($pageHeadRaw) : null;

        $jsonLd = null;
        if (isset($seo['json_ld']) && is_array($seo['json_ld'])) {
            $jsonLd = $seo['json_ld'];
        }

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'image_path' => $imagePath,
            'canonical_url' => $canonicalUrl,
            'is_index' => (bool) ($seo['is_index'] ?? true),
            'is_follow' => (bool) ($seo['is_follow'] ?? true),
            'og_type' => isset($seo['og_type']) && is_string($seo['og_type']) ? $seo['og_type'] : 'website',
            'og_title' => $ogTitle,
            'og_description' => $ogDescription,
            'og_image_path' => $ogImagePath,
            'author' => (isset($seo['author']) && is_string($seo['author']) ? $seo['author'] : null) ?? config('seo.author'),
            'twitter_card' => isset($seo['twitter_card']) && is_string($seo['twitter_card'])
                ? $seo['twitter_card']
                : 'summary_large_image',
            'twitter_site' => config('seo.twitter_site'),
            'twitter_creator' => config('seo.twitter_creator'),
            'twitter_title' => $twitterTitle,
            'twitter_description' => $twitterDescription,
            'twitter_image_path' => $twitterImagePath,
            'global_head_html' => $globalHeadHtml,
            'page_head_html' => $pageHeadHtml,
            'json_ld' => $jsonLd,
        ];
    }
}

if (! function_exists('inertia_seo')) {
    /**
     * @return array{
     *     title: string|null,
     *     description: string|null,
     *     keywords: string|list<string>|null,
     *     image_path: string|null,
     *     canonical_url: string|null,
     *     is_index: bool,
     *     is_follow: bool,
     *     og_type: string|null,
     *     og_title: string|null,
     *     og_description: string|null,
     *     og_image_path: string|null,
     *     author: string|null,
     *     twitter_card: string|null,
     *     twitter_site: string|null,
     *     twitter_creator: string|null,
     *     twitter_title: string|null,
     *     twitter_description: string|null,
     *     twitter_image_path: string|null,
     *     global_head_html: string|null,
     *     page_head_html: string|null,
     *     json_ld: array<string, mixed>|list<array<string, mixed>>|null
     * }|null
     */
    function inertia_seo(?Model $model, ?SeoService $seoService = null): ?array
    {
        if (! $model instanceof Model) {
            return null;
        }

        /** @var SeoService $svc */
        $svc = $seoService ?? app(SeoService::class);
        $seo = $svc->for($model);

        $head = inertia_head_from_seo_engine_array($seo, null);

        if (isset($seo['json_ld']) && is_array($seo['json_ld'])) {
            $head['json_ld'] = $seo['json_ld'];

            return $head;
        }

        /** @var JsonLdTemplateResolver $resolver */
        $resolver = app(JsonLdTemplateResolver::class);
        $templateRaw = isset($seo['json_ld_template']) && is_string($seo['json_ld_template']) ? $seo['json_ld_template'] : null;
        if ($templateRaw === null || mb_trim($templateRaw) === '') {
            /** @var array<class-string, string> $fallbacks */
            $fallbacks = config('seo.json_ld_static_page_template_fallback', []);
            $pageKey = $fallbacks[$model::class] ?? null;
            if (is_string($pageKey) && $pageKey !== '') {
                $staticSeo = $svc->forStaticPage($pageKey);
                $fb = $staticSeo['json_ld_template'] ?? null;
                if (is_string($fb) && mb_trim($fb) !== '') {
                    $templateRaw = $fb;
                }
            }
        }
        $resolved = $resolver->resolve(
            $templateRaw,
            $model,
        );

        if ($resolved !== null) {
            $head['json_ld'] = $resolved;
        }

        return $head;
    }
}

if (! function_exists('inertia_seo_page')) {
    /**
     * @return array{
     *     title: string|null,
     *     description: string|null,
     *     keywords: string|list<string>|null,
     *     image_path: string|null,
     *     canonical_url: string|null,
     *     is_index: bool,
     *     is_follow: bool,
     *     og_type: string|null,
     *     og_title: string|null,
     *     og_description: string|null,
     *     og_image_path: string|null,
     *     author: string|null,
     *     twitter_card: string|null,
     *     twitter_site: string|null,
     *     twitter_creator: string|null,
     *     twitter_title: string|null,
     *     twitter_description: string|null,
     *     twitter_image_path: string|null,
     *     global_head_html: string|null,
     *     page_head_html: string|null,
     *     json_ld: array<string, mixed>|list<array<string, mixed>>|null
     * }
     */
    function inertia_seo_page(string $slug): array
    {
        /** @var SeoService $svc */
        $svc = app(SeoService::class);
        $seo = $svc->forStaticPage($slug);

        return inertia_head_from_seo_engine_array($seo, $slug);
    }
}
