<?php

declare(strict_types=1);

namespace Banulakwin\SeoEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $model_type
 * @property string $model_id
 * @property string|null $title
 * @property string|null $description
 * @property string|null $keywords
 * @property string|null $canonical_url
 * @property string|null $image
 * @property bool $is_index
 * @property bool $is_follow
 * @property string $og_type
 * @property string|null $og_title
 * @property string|null $og_description
 * @property string|null $og_image
 * @property string $twitter_card
 * @property string|null $twitter_title
 * @property string|null $twitter_description
 * @property string|null $twitter_image
 * @property string|null $author
 * @property string|null $custom_head_html
 * @property string|null $json_ld_template
 * @property Carbon|null $deleted_at
 */
final class SeoMeta extends Model
{
    use SoftDeletes;

    protected $table = 'seo_meta';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'model_type',
        'model_id',
        'title',
        'description',
        'keywords',
        'canonical_url',
        'image',
        'is_index',
        'is_follow',
        'og_type',
        'og_title',
        'og_description',
        'og_image',
        'twitter_card',
        'twitter_title',
        'twitter_description',
        'twitter_image',
        'author',
        'custom_head_html',
        'json_ld_template',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_index' => 'boolean',
            'is_follow' => 'boolean',
        ];
    }

    public function model(): MorphTo
    {
        return $this->morphTo();
    }
}
