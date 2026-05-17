<?php

declare(strict_types=1);

namespace Banulakwin\SeoEngine\Services;

use Banulakwin\SeoEngine\Models\SeoMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use ReflectionObject;

final class SeoService
{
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
     *     custom_head_html: string|null,
     *     json_ld_template: string|null
     * }
     */
    private function virtualStaticPageFromConfig(string $pageKey): array
    {
        $defaults = (array) config('seo.defaults', []);
        /** @var array<string, mixed> $page */
        $page = (array) data_get(config('seo.pages', []), $pageKey, []);

        $ogType = (string) ($page['og_type'] ?? ($defaults['og_type'] ?? 'website'));
        $twitterCard = (string) ($page['twitter_card'] ?? ($defaults['twitter_card'] ?? 'summary_large_image'));
        $isIndex = (bool) ($page['is_index'] ?? ($defaults['is_index'] ?? true));
        $isFollow = (bool) ($page['is_follow'] ?? ($defaults['is_follow'] ?? true));

        $title = isset($page['title']) && is_string($page['title']) ? $page['title'] : null;
        if ($title === null || $title === '') {
            $title = isset($defaults['title']) && is_string($defaults['title']) ? $defaults['title'] : null;
        }

        if ($title === null || $title === '') {
            $title = Str::headline(str_replace('-', ' ', $pageKey));
        }

        $description = isset($page['description']) && is_string($page['description']) ? $page['description'] : null;
        if ($description === null || $description === '') {
            $description = isset($defaults['description']) && is_string($defaults['description']) ? $defaults['description'] : null;
        }

        $keywords = $page['keywords'] ?? null;
        if (! is_string($keywords)) {
            $keywords = null;
        }

        $image = $page['image'] ?? null;
        if (! is_string($image) || $image === '') {
            $image = isset($defaults['image']) && is_string($defaults['image']) ? $defaults['image'] : null;
        }

        $customHeadHtml = null;
        $pageHead = $page['custom_head_html'] ?? null;
        if (is_string($pageHead) && mb_trim($pageHead) !== '') {
            $customHeadHtml = $pageHead;
        } else {
            $defaultHead = $defaults['custom_head_html'] ?? null;
            $customHeadHtml = is_string($defaultHead) && mb_trim($defaultHead) !== '' ? $defaultHead : null;
        }

        $jsonLdTemplate = $page['json_ld_template'] ?? null;
        if (! is_string($jsonLdTemplate) || mb_trim($jsonLdTemplate) === '') {
            $jsonLdTemplate = null;
        }

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'canonical_url' => null,
            'image' => $image,
            'is_index' => $isIndex,
            'is_follow' => $isFollow,
            'og_type' => $ogType,
            'og_title' => isset($page['og_title']) && is_string($page['og_title']) ? $page['og_title'] : null,
            'og_description' => isset($page['og_description']) && is_string($page['og_description']) ? $page['og_description'] : null,
            'og_image' => isset($page['og_image']) && is_string($page['og_image']) ? $page['og_image'] : null,
            'twitter_card' => $twitterCard,
            'twitter_title' => isset($page['twitter_title']) && is_string($page['twitter_title']) ? $page['twitter_title'] : null,
            'twitter_description' => isset($page['twitter_description']) && is_string($page['twitter_description']) ? $page['twitter_description'] : null,
            'twitter_image' => isset($page['twitter_image']) && is_string($page['twitter_image']) ? $page['twitter_image'] : null,
            'author' => isset($page['author']) && is_string($page['author']) ? $page['author'] : null,
            'custom_head_html' => $customHeadHtml,
            'json_ld_template' => $jsonLdTemplate,
        ];
    }

    private function resolveTitle(Model $model, string $fallback): ?string
    {
        foreach ($this->titleAttributeKeys($model) as $attribute) {
            $value = $model->getAttribute($attribute);
            if (filled($value)) {
                return (string) $value;
            }
        }

        return $fallback !== '' ? $fallback : null;
    }

    private function resolveDescription(Model $model, string $fallback): ?string
    {
        foreach ($this->descriptionAttributeKeys($model) as $attribute) {
            $raw = $model->getAttribute($attribute);
            if (filled($raw)) {
                $plain = Str::squish(strip_tags((string) $raw));

                return Str::limit($plain, 160, '');
            }
        }

        if ($fallback !== '') {
            return Str::limit(Str::squish(strip_tags($fallback)), 160, '');
        }

        return null;
    }

    private function resolveImage(Model $model): ?string
    {
        foreach ($this->imageAttributeKeys($model) as $attribute) {
            $value = $model->getAttribute($attribute);
            if (filled($value)) {
                return (string) $value;
            }
        }

        return null;
    }

    private function resolveKeywords(Model $model): ?string
    {
        foreach ($this->keywordsAttributeKeys($model) as $attribute) {
            $value = $model->getAttribute($attribute);
            if (filled($value)) {
                return (string) $value;
            }
        }

        return null;
    }

    private function resolveCanonicalUrl(Model $model): ?string
    {
        foreach ($this->canonicalUrlAttributeKeys($model) as $attribute) {
            $value = $model->getAttribute($attribute);
            if (filled($value)) {
                return (string) $value;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function titleAttributeKeys(Model $model): array
    {
        return $this->normalizedAttributeKeyList(
            $this->readModelProperty($model, 'seoTitleAttribute'),
            ['title', 'name'],
        );
    }

    /**
     * @return list<string>
     */
    private function descriptionAttributeKeys(Model $model): array
    {
        return $this->normalizedAttributeKeyList(
            $this->readModelProperty($model, 'seoDescriptionAttribute'),
            ['description'],
        );
    }

    /**
     * @return list<string>
     */
    private function imageAttributeKeys(Model $model): array
    {
        return $this->normalizedAttributeKeyList(
            $this->readModelProperty($model, 'seoImageAttribute'),
            ['image'],
        );
    }

    /**
     * @return list<string>
     */
    private function keywordsAttributeKeys(Model $model): array
    {
        return $this->normalizedAttributeKeyList(
            $this->readModelProperty($model, 'seoKeywordsAttribute'),
            ['keywords'],
        );
    }

    /**
     * @return list<string>
     */
    private function canonicalUrlAttributeKeys(Model $model): array
    {
        return $this->normalizedAttributeKeyList(
            $this->readModelProperty($model, 'seoCanonicalUrlAttribute'),
            ['canonical_url'],
        );
    }

    /**
     * @param  list<string>  $packageDefaults
     * @return list<string>
     */
    private function normalizedAttributeKeyList(mixed $configured, array $packageDefaults): array
    {
        if ($configured === null) {
            return $packageDefaults;
        }

        if (is_string($configured)) {
            return $configured !== '' ? [$configured] : $packageDefaults;
        }

        if (! is_array($configured)) {
            return $packageDefaults;
        }

        $keys = [];
        foreach ($configured as $key) {
            if (is_string($key) && $key !== '') {
                $keys[] = $key;
            }
        }

        return $keys !== [] ? $keys : $packageDefaults;
    }

    private function readModelProperty(Model $model, string $property): mixed
    {
        $reflection = new ReflectionObject($model);

        if (! $reflection->hasProperty($property)) {
            return null;
        }

        $prop = $reflection->getProperty($property);

        if ($prop->isStatic()) {
            return null;
        }

        $prop->setAccessible(true);

        return $prop->getValue($model);
    }

    /**
     * Resolved SEO payload for Inertia, APIs, or Blade (array shape is stable).
     *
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
     *     custom_head_html: string|null,
     *     json_ld_template: string|null
     * }
     */
    public function for(Model $model): array
    {
        $model->loadMissing('seo');

        $record = $model->getRelation('seo');

        if ($record instanceof SeoMeta) {
            return $this->metaRowToArray($record);
        }

        return $this->generateDefault($model);
    }

    /**
     * SEO payload for a static page key (e.g. "home"): DB row if present, otherwise values derived only from config.
     *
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
     *     custom_head_html: string|null,
     *     json_ld_template: string|null
     * }
     */
    public function forStaticPage(string $pageKey): array
    {
        $type = (string) config('seo.static_page_model_type', 'static_page');

        $record = SeoMeta::query()
            ->where('model_type', $type)
            ->where('model_id', $pageKey)
            ->first();

        if ($record instanceof SeoMeta) {
            return $this->metaRowToArray($record);
        }

        return $this->virtualStaticPageFromConfig($pageKey);
    }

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
     *     custom_head_html: string|null,
     *     json_ld_template: string|null
     * }
     */
    public function metaRowToArray(SeoMeta $record): array
    {
        return [
            'title' => $record->title,
            'description' => $record->description,
            'keywords' => $record->keywords,
            'canonical_url' => $record->canonical_url,
            'image' => $record->image,
            'is_index' => (bool) $record->is_index,
            'is_follow' => (bool) $record->is_follow,
            'og_type' => $record->og_type,
            'og_title' => $record->og_title,
            'og_description' => $record->og_description,
            'og_image' => $record->og_image,
            'twitter_card' => $record->twitter_card,
            'twitter_title' => $record->twitter_title,
            'twitter_description' => $record->twitter_description,
            'twitter_image' => $record->twitter_image,
            'author' => $record->author,
            'custom_head_html' => $record->custom_head_html,
            'json_ld_template' => $record->json_ld_template,
        ];
    }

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
     *     custom_head_html: string|null,
     *     json_ld_template: string|null
     * }
     */
    public function generateDefault(Model $model): array
    {
        $defaults = config('seo.defaults', []);

        $title = $this->resolveTitle($model, (string) ($defaults['title'] ?? config('app.name', 'Laravel')));
        $description = $this->resolveDescription($model, (string) ($defaults['description'] ?? ''));
        $image = $this->resolveImage($model);
        $keywords = $this->resolveKeywords($model);
        $canonicalUrl = $this->resolveCanonicalUrl($model);

        $ogType = (string) ($defaults['og_type'] ?? 'website');
        $twitterCard = (string) ($defaults['twitter_card'] ?? 'summary_large_image');
        $isIndex = (bool) ($defaults['is_index'] ?? true);
        $isFollow = (bool) ($defaults['is_follow'] ?? true);

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'canonical_url' => $canonicalUrl,
            'image' => $image,
            'is_index' => $isIndex,
            'is_follow' => $isFollow,
            'og_type' => $ogType,
            'og_title' => null,
            'og_description' => null,
            'og_image' => null,
            'twitter_card' => $twitterCard,
            'twitter_title' => null,
            'twitter_description' => null,
            'twitter_image' => null,
            'author' => null,
            'custom_head_html' => null,
            'json_ld_template' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForNewRecord(Model $model): array
    {
        return $this->generateDefault($model);
    }
}
