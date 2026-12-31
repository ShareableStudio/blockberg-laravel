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

use Blockberg\Core\Media\MediaLimits;

// Blockberg for Laravel. Publish with: php artisan vendor:publish --tag=blockberg-config

return [
    // The media upload endpoint: POST {prefix}/media. "web" gives it the session and CSRF check the editor's
    // X-CSRF-TOKEN header satisfies; "auth" limits uploads to logged-in users.
    'route' => [
        'prefix' => 'blockberg',
        'middleware' => ['web', 'auth'],
    ],

    // Where uploads are stored: a filesystem disk from config/filesystems.php and a directory on it.
    // The disk must give public URLs (the "public" disk needs `php artisan storage:link`).
    'disk' => env('BLOCKBERG_DISK', 'public'),
    'directory' => 'blockberg',

    // Upload limits, checked by Blockberg's core validator on the server and passed to the editor so it can
    // reject files before sending them.
    'max_upload_size' => MediaLimits::DEFAULT_MAX_SIZE,
    'allowed_mime_types' => MediaLimits::DEFAULT_MIME_TYPES,
    'max_width' => MediaLimits::DEFAULT_MAX_DIMENSION,
    'max_height' => MediaLimits::DEFAULT_MAX_DIMENSION,

    // Optional class implementing Blockberg\Core\Renderer\SanitizerInterface, applied when content is
    // rendered (the cast's toHtml() and @blockberg). See docs/output-safety.md.
    'sanitizer' => null,

    // Floes: classes implementing Blockberg\Core\Floe\FloeInterface, made by the container. They add blocks to
    // the editor and render them. See docs/floes.md.
    'floes' => [],

    // Right-to-left stylesheets (blockberg-rtl.css): null follows the app locale (ar, he, fa, ur …),
    // true or false forces them.
    'rtl' => null,

    // Default options for Blockberg.init() in every <x-blockberg::editor>, e.g. ['blocks' => [...]].
    // 'mediaLibrary' => '/blockberg-media' adds the files of blockberg/media-laravel to the image blocks.
    // The component's own :options override them.
    'editor' => [],
];
