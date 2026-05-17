<?php

declare(strict_types=1);

namespace Banulakwin\SeoEngine\Tests\Unit;

use Banulakwin\SeoEngine\Models\SeoMeta;
use Banulakwin\SeoEngine\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class SeoMetaModelTest extends TestCase
{
    #[Test]
    public function it_creates_record(): void
    {
        $record = SeoMeta::create([
            'model_type' => 'static_page',
            'model_id' => 'home',
            'title' => 'Home Page',
            'description' => 'Welcome to our site',
        ]);

        $this->assertDatabaseHas('seo_meta', [
            'model_type' => 'static_page',
            'model_id' => 'home',
            'title' => 'Home Page',
        ]);
    }

    #[Test]
    public function it_uses_soft_deletes(): void
    {
        $record = SeoMeta::create([
            'model_type' => 'static_page',
            'model_id' => 'about',
            'title' => 'About',
        ]);

        $record->delete();

        $this->assertSoftDeleted('seo_meta', ['id' => $record->id]);
    }

    #[Test]
    public function it_restores_soft_deleted_record(): void
    {
        $record = SeoMeta::create([
            'model_type' => 'static_page',
            'model_id' => 'contact',
            'title' => 'Contact',
        ]);

        $record->delete();
        $record->restore();

        $this->assertNotSoftDeleted('seo_meta', ['id' => $record->id]);
    }

    #[Test]
    public function it_casts_boolean_fields(): void
    {
        $record = SeoMeta::create([
            'model_type' => 'static_page',
            'model_id' => 'test',
            'title' => 'Test',
            'is_index' => false,
            'is_follow' => false,
        ]);

        $this->assertFalse($record->is_index);
        $this->assertFalse($record->is_follow);
    }

    #[Test]
    public function it_has_correct_fillable_attributes(): void
    {
        $fillable = (new SeoMeta)->getFillable();

        $this->assertContains('title', $fillable);
        $this->assertContains('description', $fillable);
        $this->assertContains('canonical_url', $fillable);
        $this->assertContains('image', $fillable);
    }
}
