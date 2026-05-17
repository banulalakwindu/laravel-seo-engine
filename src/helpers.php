<?php

declare(strict_types=1);

use Banulakwin\SeoEngine\Models\SeoMeta;
use Banulakwin\SeoEngine\Services\SeoService;
use Illuminate\Database\Eloquent\Model;

if (! function_exists('seoPage')) {
    function seoPage(string $key): ?SeoMeta
    {
        $type = (string) config('seo.static_page_model_type', 'static_page');

        return SeoMeta::query()
            ->where('model_type', $type)
            ->where('model_id', $key)
            ->first();
    }
}

if (! function_exists('seo')) {
    /**
     * @return array{
     *     title: string|null,
     *     description: string|null,
     *     keywords: string|null,
     *     canonical_url: string|null,
     *     image: string|null,
     *     is_index: bool,
     *     is_follow: bool,
     *     og_type: string,
     *     og_title: string|null,
     *     og_description: string|null,
     *     og_image: string|null,
     *     twitter_card: string,
     *     twitter_title: string|null,
     *     twitter_description: string|null,
     *     twitter_image: string|null,
     *     author: string|null,
     *     custom_head_html: string|null
     * }
     */
    function seo(Model $model): array
    {
        return app(SeoService::class)->for($model);
    }
}
