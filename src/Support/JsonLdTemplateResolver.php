<?php

declare(strict_types=1);

namespace Banulakwin\SeoEngine\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use JsonException;
use Throwable;

/**
 * Resolves admin-authored JSON-LD templates with `{{attribute}}` / `{{relation.attr}}` placeholders
 * against an Eloquent model. Prefer unquoted placeholders in JSON, e.g. `"name": {{name}}`.
 * Quoted placeholders like `"{{name}}"` are also supported.
 */
final class JsonLdTemplateResolver
{
    public function __construct(
        private InertiaSeoImageResolver $images,
    ) {}

    /**
     * Relaxed JSON from admins often includes trailing commas (invalid in strict JSON).
     * Strip `,` before `}` / `]` repeatedly so nested objects decode.
     */
    private function stripTrailingCommasForJson(string $json): string
    {
        $out = $json;
        $prev = '';
        while ($out !== $prev) {
            $prev = $out;
            $out = (string) preg_replace('/,\s*}/', '}', $out);
            $out = (string) preg_replace('/,\s*]/', ']', $out);
        }

        return $out;
    }

    private function stripUtf8Bom(string $json): string
    {
        if (str_starts_with($json, "\xEF\xBB\xBF")) {
            return mb_substr($json, 3);
        }

        return $json;
    }

    /**
     * One or more inner JSON payloads. Multiple `<script type="application/ld+json">` blocks are supported.
     *
     * @return list<string>
     */
    private function extractJsonBodies(string $raw): array
    {
        if (preg_match_all(
            '/<script[^>]*type\s*=\s*["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is',
            $raw,
            $matches,
            PREG_SET_ORDER,
        )) {
            $bodies = [];
            foreach ($matches as $match) {
                $inner = mb_trim($match[1]);
                if ($inner !== '') {
                    $bodies[] = $inner;
                }
            }

            if ($bodies !== []) {
                return $bodies;
            }
        }

        return [mb_trim($raw)];
    }

    private function interpolate(string $jsonBody, Model $model): string
    {
        // Quoted placeholders: `"{{key}}"` → JSON-encoded value (full token).
        $withQuoted = (string) preg_replace_callback(
            '/"\{\{\s*([^}]+?)\s*\}\}"/',
            function (array $matches) use ($model): string {
                $key = mb_trim($matches[1]);
                $value = $this->resolvePlaceholderValue($key, $model);

                return $this->jsonFragment($value);
            },
            $jsonBody,
        );

        // Unquoted placeholders: `{{key}}` → JSON fragment.
        return (string) preg_replace_callback(
            '/\{\{\s*([^}]+?)\s*\}\}/',
            function (array $matches) use ($model): string {
                $key = mb_trim($matches[1]);
                $value = $this->resolvePlaceholderValue($key, $model);

                return $this->jsonFragment($value);
            },
            $withQuoted,
        );
    }

    private function resolvePlaceholderValue(string $key, Model $model): mixed
    {
        $value = data_get($model, $key);

        if (is_string($value) && mb_trim($value) !== '') {
            $trimmed = mb_trim($value);
            if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, '//')) {
                return $value;
            }
            if ($this->stringLooksLikeImagePathForResolution($trimmed)) {
                $resolved = $this->images->resolvedPublicImage($value);
                if ($resolved !== null && $resolved !== '') {
                    return $resolved;
                }

                return $this->images->seoOgImageUrl($value);
            }
        }

        return $value;
    }

    /**
     * Only resolve storage/public paths to URLs — not plain text like titles (e.g. "Ceylon Tea").
     */
    private function stringLooksLikeImagePathForResolution(string $trimmed): bool
    {
        if (str_contains($trimmed, '/') || str_contains($trimmed, '\\')) {
            return true;
        }

        return preg_match('/\.(avif|jpe?g|png|gif|webp|svg|bmp|ico)$/i', $trimmed) === 1;
    }

    /**
     * JSON value fragment suitable for substituting into a template.
     */
    private function jsonFragment(mixed $value): string
    {
        try {
            return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException) {
            return json_encode((string) $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }

    /**
     * If every script decoded to a list, flatten one level (e.g. two blocks that are each `[item]`).
     *
     * @param  list<array<mixed>>  $graphs
     * @return list<array<string, mixed>>|array<string, mixed>
     */
    private function normalizeGraphList(array $graphs): array
    {
        $out = [];
        foreach ($graphs as $piece) {
            if ($this->isListOfArrays($piece)) {
                foreach ($piece as $item) {
                    if (is_array($item)) {
                        $out[] = $item;
                    }
                }
            } else {
                $out[] = $piece;
            }
        }

        return $out;
    }

    /**
     * @param  array<mixed>  $value
     */
    private function isListOfArrays(array $value): bool
    {
        if ($value === []) {
            return false;
        }

        $i = 0;
        foreach ($value as $key => $item) {
            if ($key !== $i || ! is_array($item)) {
                return false;
            }
            $i++;
        }

        return true;
    }

    /**
     * Returns decoded JSON: one object, one array root (e.g. multiple `@graph`), or a list of objects
     * when the template contains several `<script type="application/ld+json">` blocks.
     *
     * @return array<string, mixed>|list<array<string, mixed>>|null
     */
    public function resolve(?string $template, Model $model): ?array
    {
        if ($template === null || mb_trim($template) === '') {
            return null;
        }

        $bodies = $this->extractJsonBodies(mb_trim($template));

        try {
            if (count($bodies) > 1) {
                $graphs = [];
                foreach ($bodies as $body) {
                    $body = $this->stripUtf8Bom($body);
                    $interpolated = $this->interpolate($body, $model);
                    $normalized = $this->stripTrailingCommasForJson($interpolated);
                    $decoded = json_decode($normalized, true, 512, JSON_THROW_ON_ERROR);
                    if (! is_array($decoded)) {
                        return null;
                    }
                    $graphs[] = $decoded;
                }

                return $this->normalizeGraphList($graphs);
            }

            $body = $this->stripUtf8Bom($bodies[0]);
            $interpolated = $this->interpolate($body, $model);
            $normalized = $this->stripTrailingCommasForJson($interpolated);
            $decoded = json_decode($normalized, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            Log::debug('seo.json_ld_template invalid JSON after interpolation', [
                'message' => $e->getMessage(),
                'model' => $model::class,
                'model_key' => $model->getKey(),
            ]);

            return null;
        } catch (Throwable $e) {
            Log::debug('seo.json_ld_template resolution failed', [
                'message' => $e->getMessage(),
                'model' => $model::class,
                'model_key' => $model->getKey(),
            ]);

            return null;
        }

        if (! is_array($decoded)) {
            return null;
        }

        return $decoded;
    }
}
