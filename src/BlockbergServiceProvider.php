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

use Blockberg\Core\Floe\FloeList;
use Blockberg\Core\Media\MediaLimits;
use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\MediaValidator;
use Blockberg\Core\Renderer\SanitizerInterface;
use Blockberg\Laravel\Storage\LaravelMediaStorage;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

/**
 * Wires Blockberg into Laravel: configuration, the editor assets and Blade component, the media upload
 * route, and rendering helpers. Registered automatically through package discovery.
 */
final class BlockbergServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/blockberg.php', 'blockberg');

        $this->registerMedia();
        $this->registerRendering();
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes(
                [__DIR__ . '/../config/blockberg.php' => $this->app->configPath('blockberg.php')],
                'blockberg-config',
            );
        }

        $this->bootAssets();
        $this->bootComponent();
        $this->bootRoutes();
        $this->bootRendering();
    }

    /**
     * Media services: the core validator with limits from config, and the storage on the configured disk.
     */
    private function registerMedia(): void
    {
        // Config is read when a service is first resolved, not at registration, so config set after the
        // provider registers (by the host app or a test) still applies.
        $this->app->singleton(MediaValidator::class, static function (Container $app): MediaValidator {
            $config = $app->make('config');
            $maxWidth = $config->get('blockberg.max_width');
            $maxHeight = $config->get('blockberg.max_height');

            return new MediaValidator(new MediaLimits(
                array_values($config->get('blockberg.allowed_mime_types')),
                (int) $config->get('blockberg.max_upload_size'),
                $maxWidth === null ? null : (int) $maxWidth,
                $maxHeight === null ? null : (int) $maxHeight,
            ));
        });

        $this->app->bind(MediaStorageInterface::class, static function (Container $app): MediaStorageInterface {
            $config = $app->make('config');

            return new LaravelMediaStorage(
                $app->make(FilesystemFactory::class)->disk($config->get('blockberg.disk')),
                (string) $config->get('blockberg.directory'),
            );
        });
    }

    /**
     * Rendering services: the Floes, and core's renderer with their blocks and the configured sanitizer.
     */
    private function registerRendering(): void
    {
        $this->app->singleton(FloeList::class, static fn (Application $app): FloeList => new FloeList(array_map(
            static fn (mixed $floe): mixed => is_string($floe) ? $app->make($floe) : $floe,
            $app->make('config')->get('blockberg.floes', []),
        )));

        $this->app->singleton(ContentRenderer::class, function (Application $app): ContentRenderer {
            $registry = $app->make(FloeList::class)->registry();
            $sanitizer = $app['config']->get('blockberg.sanitizer');
            if ($sanitizer === null) {
                return new ContentRenderer(null, $registry);
            }

            $instance = is_string($sanitizer) ? $app->make($sanitizer) : $sanitizer;
            if (!$instance instanceof SanitizerInterface) {
                throw new \InvalidArgumentException(sprintf(
                    'Config blockberg.sanitizer must name a class implementing %s, got %s.',
                    SanitizerInterface::class,
                    get_debug_type($instance),
                ));
            }

            return new ContentRenderer($instance, $registry);
        });
    }

    /**
     * Publishing of the built editor files (vendor:publish --tag=blockberg-assets).
     */
    private function bootAssets(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes(
                [__DIR__ . '/../dist' => $this->app->publicPath('vendor/blockberg')],
                'blockberg-assets',
            );
        }
    }

    /**
     * The views and the <x-blockberg::editor> component.
     */
    private function bootComponent(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'blockberg');
        Blade::componentNamespace('Blockberg\\Laravel\\View\\Components', 'blockberg');
    }

    /**
     * The media upload route.
     */
    private function bootRoutes(): void
    {
        $config = $this->app->make('config');

        $this->app->make('router')->group(
            [
                'prefix' => $config->get('blockberg.route.prefix'),
                'middleware' => $config->get('blockberg.route.middleware'),
            ],
            function (): void {
                // loadRoutesFrom() skips the file when the host app's routes are cached.
                $this->loadRoutesFrom(__DIR__ . '/../routes/blockberg.php');
            },
        );
    }

    /**
     * The @blockberg Blade directive.
     */
    private function bootRendering(): void
    {
        // @blockberg($html): the rendered content of any string, as the cast's toHtml() gives it.
        Blade::directive(
            'blockberg',
            static fn (string $expression): string => '<?php echo app(\\' . ContentRenderer::class
                . '::class)->render((string) (' . $expression . ')); ?>',
        );
    }
}
