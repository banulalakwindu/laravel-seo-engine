<?php

declare(strict_types=1);

namespace Banulakwin\SeoEngine\Traits;

use Banulakwin\SeoEngine\Models\SeoMeta;
use Banulakwin\SeoEngine\Services\SeoService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use ReflectionClass;

/**
 * Optional SEO source mapping: declare any of these **on your model** when defaults are wrong.
 * Use a `string` for one attribute name, or a `list<string>` for a fallback chain (first non-empty wins).
 * Omit entirely to use package defaults (`title` → `name`, `description`, `image`).
 *
 * @phpstan-require-extends Model
 */
trait Seoable
{
    private static function seoAutoCreationDisabled(Model $model): bool
    {
        $class = new ReflectionClass($model);

        if (! $class->hasProperty('autoSeo')) {
            return false;
        }

        $property = $class->getProperty('autoSeo');

        if ($property->isStatic()) {
            return false;
        }

        $property->setAccessible(true);

        return $property->getValue($model) === false;
    }

    public static function bootSeoable(): void
    {
        static::created(static function (Model $model): void {
            if (self::seoAutoCreationDisabled($model)) {
                return;
            }

            /** @var SeoService $seo */
            $seo = app(SeoService::class);

            $record = $model->seo()->withTrashed()->firstOrCreate([], $seo->attributesForNewRecord($model));

            if ($record->trashed()) {
                $record->restore();
            }
        });
    }

    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'model');
    }
}
