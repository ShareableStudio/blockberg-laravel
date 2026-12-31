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

namespace Blockberg\Laravel\View\Components;

use Blockberg\Core\Asset\TextDirection;
use Blockberg\Core\Floe\FloeList;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;

/**
 * The block editor as a form field: <x-blockberg::editor name="content" :value="$post->content" />.
 * Renders a textarea holding the serialized blocks and starts Blockberg.init() on it. Init options are the
 * component defaults, then config('blockberg.editor'), then :options (later wins).
 */
final class Editor extends Component
{
    public readonly string $value;

    public readonly string $id;

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(
        public readonly string $name,
        string|\Stringable $value = '',
        ?string $id = null,
        public readonly array $options = [],
    ) {
        $this->value = (string) $value;
        $this->id = $id ?? self::idFromName($name);
    }

    public function render(): View
    {
        $rtl = TextDirection::resolve(self::rtlConfig(), app()->getLocale());

        return $this->view('blockberg::components.editor', [
            'initOptions' => $this->initOptions(),
            'stylesheet' => $rtl ? 'blockberg-rtl.css' : 'blockberg.css',
        ]);
    }

    private static function rtlConfig(): ?bool
    {
        $rtl = config('blockberg.rtl');
        if ($rtl !== null && !is_bool($rtl)) {
            throw new \InvalidArgumentException(sprintf(
                'Config blockberg.rtl must be true, false or null, got %s.',
                get_debug_type($rtl),
            ));
        }

        return $rtl;
    }

    /**
     * @return array<string, mixed>
     */
    private function initOptions(): array
    {
        $defaults = [
            'csrf' => ['header' => 'X-CSRF-TOKEN', 'token' => csrf_token()],
            'locale' => app()->getLocale(),
            'maxUploadSize' => config('blockberg.max_upload_size'),
            'allowedMimeTypes' => config('blockberg.allowed_mime_types'),
        ];
        if (Route::has('blockberg.media')) {
            $defaults = ['uploadUrl' => route('blockberg.media')] + $defaults;
        }

        $floes = app(FloeList::class)->editorScripts();
        if ($floes !== []) {
            $defaults['floes'] = $floes;
        }

        $editor = config('blockberg.editor', []);
        if (!is_array($editor)) {
            throw new \InvalidArgumentException(sprintf(
                'Config blockberg.editor must be an array of Blockberg.init() options, got %s.',
                get_debug_type($editor),
            ));
        }

        return array_merge($defaults, $editor, $this->options);
    }

    /**
     * "post[content]" becomes "blockberg-post-content-1a2b3c4d": a valid id, unique even when two fields
     * share a name, without per-request static state.
     */
    private static function idFromName(string $name): string
    {
        $slug = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), '-');

        return 'blockberg-' . ($slug === '' ? '' : $slug . '-') . bin2hex(random_bytes(4));
    }
}
