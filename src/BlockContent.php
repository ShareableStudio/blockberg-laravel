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

namespace Blockberg\Laravel;

use Blockberg\Core\Blockberg;
use Blockberg\Core\Parser\Block;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Block content of a model attribute (the BlockContent cast). As a string it is the stored markup, so forms
 * and the editor component get exactly what was saved; in Blade `{{ $post->content }}` outputs the rendered
 * HTML (toHtml()), wrapped in `.blockberg-content` for frontend.css.
 */
final class BlockContent implements Htmlable, \JsonSerializable, \Stringable
{
    public function __construct(
        private readonly string $markup,
        private readonly ContentRenderer $renderer,
    ) {
    }

    public function markup(): string
    {
        return $this->markup;
    }

    /**
     * @return list<Block>
     */
    public function blocks(): array
    {
        return Blockberg::parse($this->markup);
    }

    public function isEmpty(): bool
    {
        return trim($this->markup) === '';
    }

    public function toHtml(): string
    {
        return $this->renderer->render($this->markup);
    }

    public function __toString(): string
    {
        return $this->markup;
    }

    public function jsonSerialize(): string
    {
        return $this->markup;
    }
}
