<?php

/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

declare(strict_types=1);

namespace Blockberg\Laravel\Casts;

use Blockberg\Laravel\BlockContent as Content;
use Blockberg\Laravel\ContentRenderer;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent cast for a text column holding block content:
 * `protected $casts = ['content' => \Blockberg\Laravel\Casts\BlockContent::class];`
 *
 * Reading gives a Blockberg\Laravel\BlockContent value object; writing accepts that object or a string and
 * stores the markup unchanged.
 *
 * @implements CastsAttributes<Content|null, Content|string|null>
 */
final class BlockContent implements CastsAttributes
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Content
    {
        if ($value === null) {
            return null;
        }

        // Eloquent creates casts itself (no constructor injection), so the renderer comes from the container.
        return new Content((string) $value, app(ContentRenderer::class));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }
        if ($value instanceof Content) {
            return $value->markup();
        }
        if (is_string($value)) {
            return $value;
        }

        throw new \InvalidArgumentException(sprintf(
            'The "%s" attribute takes block content as a string or %s, got %s.',
            $key,
            Content::class,
            get_debug_type($value),
        ));
    }
}
