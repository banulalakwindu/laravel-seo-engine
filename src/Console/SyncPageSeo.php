<?php

declare(strict_types=1);

namespace Banulakwin\SeoEngine\Console;

use Banulakwin\SeoEngine\Models\SeoMeta;
use Illuminate\Console\Command;

final class SyncPageSeo extends Command
{
    protected $signature = 'seo:sync';

    protected $description = 'Insert missing static page SEO rows from config (never overwrites existing values)';

    /**
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $page
     * @return array<string, mixed>
     */
    private function initialAttributes(array $defaults, array $page): array
    {
        $title = $this->stringOrNull($page['title'] ?? null) ?? $this->stringOrNull($defaults['title'] ?? null);
        $description = $this->stringOrNull($page['description'] ?? null) ?? $this->stringOrNull($defaults['description'] ?? null);
        $keywords = $this->stringOrNull($page['keywords'] ?? null);
        $image = $this->stringOrNull($page['image'] ?? null) ?? $this->stringOrNull($defaults['image'] ?? null);

        $isIndex = (bool) ($page['is_index'] ?? ($defaults['is_index'] ?? true));
        $isFollow = (bool) ($page['is_follow'] ?? ($defaults['is_follow'] ?? true));

        $ogType = (string) ($page['og_type'] ?? ($defaults['og_type'] ?? 'website'));
        $twitterCard = (string) ($page['twitter_card'] ?? ($defaults['twitter_card'] ?? 'summary_large_image'));

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'canonical_url' => $this->stringOrNull($page['canonical_url'] ?? null),
            'image' => $image,
            'is_index' => $isIndex,
            'is_follow' => $isFollow,
            'og_type' => $ogType,
            'og_title' => $this->stringOrNull($page['og_title'] ?? null),
            'og_description' => $this->stringOrNull($page['og_description'] ?? null),
            'og_image' => $this->stringOrNull($page['og_image'] ?? null),
            'twitter_card' => $twitterCard,
            'twitter_title' => $this->stringOrNull($page['twitter_title'] ?? null),
            'twitter_description' => $this->stringOrNull($page['twitter_description'] ?? null),
            'twitter_image' => $this->stringOrNull($page['twitter_image'] ?? null),
            'author' => $this->stringOrNull($page['author'] ?? null) ?? $this->stringOrNull($defaults['author'] ?? null),
            'custom_head_html' => $this->stringOrNull($page['custom_head_html'] ?? null) ?? $this->stringOrNull($defaults['custom_head_html'] ?? null),
            'json_ld_template' => $this->stringOrNull($page['json_ld_template'] ?? null) ?? $this->stringOrNull($defaults['json_ld_template'] ?? null),
        ];
    }

    private function stringOrNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $s = is_string($value) ? $value : (is_scalar($value) ? (string) $value : null);

        return ($s !== null && $s !== '') ? $s : null;
    }

    public function handle(): int
    {
        $type = (string) config('seo.static_page_model_type', 'static_page');
        $defaults = (array) config('seo.defaults', []);
        $pages = (array) config('seo.pages', []);

        foreach ($pages as $pageKey => $pageCfg) {
            if (! is_string($pageKey) || $pageKey === '') {
                continue;
            }

            $pageCfg = is_array($pageCfg) ? $pageCfg : [];

            $attributes = $this->initialAttributes($defaults, $pageCfg);

            $row = SeoMeta::query()->withTrashed()->firstOrCreate(
                [
                    'model_type' => $type,
                    'model_id' => $pageKey,
                ],
                $attributes,
            );

            if ($row->trashed()) {
                $row->restore();
            }
        }

        $this->components->info('Static page SEO sync completed.');

        return self::SUCCESS;
    }
}
