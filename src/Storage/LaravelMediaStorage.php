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

namespace Blockberg\Laravel\Storage;

use Blockberg\Core\Exception\MediaStorageException;
use Blockberg\Core\Media\MediaItem;
use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\ValidatedMedia;
use Illuminate\Contracts\Filesystem\Cloud;
use Illuminate\Contracts\Filesystem\Filesystem;

/**
 * Stores editor uploads on a Laravel filesystem disk, at `{directory}/{year}/{month}/{content hash}.{extension}`
 * with public visibility. The same file uploaded twice in a month lands on the same path.
 *
 * @internal wired by BlockbergServiceProvider; host apps replace MediaStorageInterface instead
 */
final class LaravelMediaStorage implements MediaStorageInterface
{
    public function __construct(
        private readonly Filesystem $disk,
        private readonly string $directory,
    ) {
    }

    public function store(ValidatedMedia $media): MediaItem
    {
        // Checked before writing, so a disk that can't give URLs doesn't collect unreachable files.
        if (!$this->disk instanceof Cloud) {
            throw new MediaStorageException('The media disk cannot generate public URLs.');
        }

        $hash = hash_file('sha256', $media->path);
        if ($hash === false) {
            throw new MediaStorageException('The uploaded file could not be read for storage.');
        }

        $path = $this->path(substr($hash, 0, 32), $media->extension());
        $stream = @fopen($media->path, 'rb');
        if ($stream === false) {
            throw new MediaStorageException('The uploaded file could not be read for storage.');
        }

        try {
            $stored = $this->disk->put($path, $stream, ['visibility' => Filesystem::VISIBILITY_PUBLIC]);
            if ($stored === false) {
                throw new MediaStorageException('The media disk refused the file.');
            }

            return new MediaItem(
                id: $path,
                url: $this->disk->url($path),
                mime: $media->mime,
                width: $media->width,
                height: $media->height,
            );
        } catch (MediaStorageException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new MediaStorageException('The media disk failed to store the file.', 0, $e);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    private function path(string $name, string $extension): string
    {
        $directory = trim($this->directory, '/');
        $file = date('Y') . '/' . date('m') . '/' . $name . '.' . $extension;

        return $directory === '' ? $file : $directory . '/' . $file;
    }
}
