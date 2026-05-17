<?php

declare(strict_types=1);

namespace Banulakwin\SeoEngine\Tests\Unit;

use Banulakwin\SeoEngine\Console\SyncPageSeo;
use Banulakwin\SeoEngine\Services\SeoService;
use Banulakwin\SeoEngine\Support\InertiaSeoImageResolver;
use Banulakwin\SeoEngine\Support\JsonLdTemplateResolver;
use Banulakwin\SeoEngine\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class ServiceProviderTest extends TestCase
{
    #[Test]
    public function it_registers_seo_service(): void
    {
        $this->assertInstanceOf(
            SeoService::class,
            app(SeoService::class)
        );
    }

    #[Test]
    public function it_registers_inertia_seo_image_resolver(): void
    {
        $this->assertInstanceOf(
            InertiaSeoImageResolver::class,
            app(InertiaSeoImageResolver::class)
        );
    }

    #[Test]
    public function it_registers_json_ld_template_resolver(): void
    {
        $this->assertInstanceOf(
            JsonLdTemplateResolver::class,
            app(JsonLdTemplateResolver::class)
        );
    }

    #[Test]
    public function it_publishes_config_file(): void
    {
        $this->assertFileExists(__DIR__ . '/../../config/seo.php');
    }

    #[Test]
    public function it_has_migration_files(): void
    {
        $migrationFiles = glob(__DIR__ . '/../../database/migrations/*_create_seo_meta_table.php');
        $this->assertNotEmpty($migrationFiles);
    }

    #[Test]
    public function it_registers_sync_command_class(): void
    {
        $this->assertTrue(class_exists(SyncPageSeo::class));
    }
}
