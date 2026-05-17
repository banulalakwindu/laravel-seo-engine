<?php

declare(strict_types=1);

namespace Banulakwin\SeoEngine\Facades;

use Banulakwin\SeoEngine\Services\SeoService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Facade;

/**
 * @method static array<string, mixed> for(Model $model)
 * @method static array<string, mixed> generateDefault(Model $model)
 * @method static array<string, mixed> attributesForNewRecord(Model $model)
 *
 * @see SeoService
 */
final class Seo extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SeoService::class;
    }
}
