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

use Blockberg\Laravel\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

// Loaded by BlockbergServiceProvider inside a group with the configured prefix and middleware (blockberg.route).

Route::post('media', MediaController::class)->name('blockberg.media');
