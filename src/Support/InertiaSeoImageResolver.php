<?php

declare(strict_types=1);

namespace Banulakwin\SeoEngine\Support;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;

/**
 * Resolves SEO image paths for Inertia head payloads without depending on other packages.
 */
final class InertiaSeoImageResolver
{
    public function __construct(
        private FilesystemFactory $storage,
        private ConfigRepository $config,
    ) {}

    public function defaultPlaceholder(): string
    {
        $base = (string) $this->config->get('seo.inertia_image.placeholder_base', 'https://ui-avatars.com/api/?name=');

        return $base . rawurlencode((string) $this->config->get('app.name', 'App'));
    }

    public function storageImage(
        ?string $path,
        ?string $placeholder = null,
        bool $isAvatar = false,
        string $name = 'avatar',
    ): ?string {
        $disk = (string) $this->config->get('seo.inertia_image.disk', 'public');
        $avatarBase = (string) $this->config->get('seo.inertia_image.avatar_placeholder_base', 'https://ui-avatars.com/api/?name=');
        $placeholder ??= $this->defaultPlaceholder();
        $diskInstance = $this->storage->disk($disk);

        if ($isAvatar) {
            return $path && $diskInstance->exists($path)
                ? $diskInstance->url($path)
                : $avatarBase . rawurlencode($name);
        }

        return $path && $diskInstance->exists($path)
            ? $diskInstance->url($path)
            : null;
    }

    public function normalizePublicRelativePath(string $path): string
    {
        return mb_ltrim(str_replace('\\', '/', $path), '/');
    }

    public function resolvedPublicImage(?string $path): ?string
    {
        if ($path === null || mb_trim($path) === '') {
            return null;
        }

        $path = mb_trim($path);

        if (filter_var($path, FILTER_VALIDATE_URL) !== false) {
            return $path;
        }

        $fromStorage = $this->storageImage($path, null, false, 'avatar');
        if ($fromStorage !== null) {
            return $fromStorage;
        }

        $relative = $this->normalizePublicRelativePath($path);
        if ($relative !== '' && file_exists(public_path($relative))) {
            return asset($relative);
        }

        return null;
    }

    public function assetImage(
        ?string $path,
        ?string $placeholder = null,
        bool $isAvatar = false,
        string $name = 'avatar',
    ): string {
        $placeholder ??= $this->defaultPlaceholder();
        $avatarBase = (string) $this->config->get('seo.inertia_image.avatar_placeholder_base', 'https://ui-avatars.com/api/?name=');

        if ($path === null || mb_trim($path) === '') {
            return $isAvatar
                ? $avatarBase . rawurlencode($name)
                : $placeholder;
        }

        $relative = $this->normalizePublicRelativePath($path);

        if ($isAvatar) {
            return $relative !== '' && file_exists(public_path($relative))
                ? asset($relative)
                : $avatarBase . rawurlencode($name);
        }

        return $relative !== '' && file_exists(public_path($relative))
            ? asset($relative)
            : $placeholder;
    }

    public function seoOgImageUrl(mixed $image): string
    {
        if (! filled($image) || ! is_string($image)) {
            return $this->assetImage((string) ($this->config->get('seo.default_image_path') ?? ''), null, false, 'avatar');
        }

        if (str_starts_with($image, 'http')) {
            return $image;
        }

        $resolved = $this->storageImage($image, null, false, 'avatar');
        if ($resolved !== null && $resolved !== '') {
            return $resolved;
        }

        return $this->assetImage($image, null, false, 'avatar');
    }
}
