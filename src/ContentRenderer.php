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
use Blockberg\Core\Registry\BlockRegistry;
use Blockberg\Core\Renderer\SanitizerInterface;

/**
 * Renders saved block content for a page with core's renderer, wrapped in `.blockberg-content` (the scope
 * of frontend.css, decision D10), cleaned by the configured sanitizer when there is one.
 *
 * @internal used by the BlockContent value object and the @blockberg directive
 */
final class ContentRenderer
{
    public function __construct(
        private readonly ?SanitizerInterface $sanitizer = null,
        private readonly ?BlockRegistry $registry = null,
    ) {
    }

    public function render(string $markup): string
    {
        if (trim($markup) === '') {
            return '';
        }

        return '<div class="blockberg-content">' . Blockberg::render($markup, $this->registry, $this->sanitizer) . '</div>';
    }
}
