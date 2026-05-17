<?php

declare(strict_types=1);

namespace Banulakwin\SeoEngine\Tests\Unit;

use Banulakwin\SeoEngine\Models\SeoMeta;
use Banulakwin\SeoEngine\Services\SeoService;
use Banulakwin\SeoEngine\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\Test;

class SeoServiceTest extends TestCase
{
    #[Test]
    public function it_generates_default_seo_for_model(): void
    {
        $this->app['config']->set('app.name', 'TestApp');

        $model = new class extends Model
        {
            protected $guarded = [];

            public function seo()
            {
                return $this->morphOne(SeoMeta::class, 'model');
            }
        };

        $model->title = 'My Product';
        $model->description = 'A great product';

        $result = app(SeoService::class)->generateDefault($model);

        $this->assertEquals('My Product', $result['title']);
        $this->assertEquals('A great product', $result['description']);
        $this->assertEquals('website', $result['og_type']);
        $this->assertEquals('summary_large_image', $result['twitter_card']);
    }

    #[Test]
    public function it_returns_virtual_static_page_from_config(): void
    {
        $this->app['config']->set('seo.pages.home', [
            'title' => 'Home',
            'description' => 'Welcome home',
        ]);

        $result = app(SeoService::class)->forStaticPage('home');

        $this->assertEquals('Home', $result['title']);
        $this->assertEquals('Welcome home', $result['description']);
    }

    #[Test]
    public function it_falls_back_to_default_title_when_no_config(): void
    {
        $this->app['config']->set('seo.pages', []);
        $this->app['config']->set('seo.defaults.title', 'TestApp');

        $result = app(SeoService::class)->forStaticPage('privacy-policy');

        $this->assertEquals('TestApp', $result['title']);
    }

    #[Test]
    public function it_returns_null_for_missing_static_page(): void
    {
        $this->app['config']->set('seo.pages', []);

        $result = app(SeoService::class)->forStaticPage('nonexistent');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('title', $result);
    }

    #[Test]
    public function it_resolves_keywords_and_canonical_from_model_attributes(): void
    {
        $model = new class extends Model
        {
            protected $guarded = [];

            protected string $seoKeywordsAttribute = 'meta_keywords';

            protected string $seoCanonicalUrlAttribute = 'canonical_url';

            public function seo()
            {
                return $this->morphOne(SeoMeta::class, 'model');
            }
        };

        $model->meta_keywords = 'foo, bar';
        $model->canonical_url = 'https://example.com/post';

        $result = app(SeoService::class)->generateDefault($model);

        $this->assertSame('foo, bar', $result['keywords']);
        $this->assertSame('https://example.com/post', $result['canonical_url']);
    }

    #[Test]
    public function it_does_not_use_request_url_for_canonical_when_route_exists(): void
    {
        $this->app['router']->get('/seo-test-route', fn () => 'ok');

        $this->get('/seo-test-route');

        $model = new class extends Model
        {
            protected $guarded = [];

            public function seo()
            {
                return $this->morphOne(SeoMeta::class, 'model');
            }
        };

        $model->title = 'Test';

        $result = app(SeoService::class)->generateDefault($model);

        $this->assertNull($result['canonical_url']);
    }
}
