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

namespace Blockberg\Laravel\Http\Controllers;

use Blockberg\Core\Exception\MediaStorageException;
use Blockberg\Core\Exception\MediaValidationException;
use Blockberg\Core\Media\MediaStorageInterface;
use Blockberg\Core\Media\MediaValidator;
use Blockberg\Core\Media\UploadedMedia;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * The editor's upload endpoint (route `blockberg.media`): takes the file from the `file` field, validates it with
 * core's MediaValidator and stores it. Answers core's MediaItem JSON, or `{"error": "…"}` with 422 / 500.
 *
 * @internal wired by BlockbergServiceProvider
 */
final class MediaController
{
    public function __invoke(
        Request $request,
        MediaValidator $validator,
        MediaStorageInterface $storage,
        ExceptionHandler $exceptions,
    ): JsonResponse {
        $file = $request->file('file');

        if ($file instanceof UploadedFile && in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return new JsonResponse(['error' => sprintf(
                'The file %s is larger than the server accepts. Upload a smaller file.',
                $file->getClientOriginalName(),
            )], 422);
        }
        // Files over post_max_size arrive with no file at all.
        if (!$file instanceof UploadedFile || !$file->isValid()) {
            return new JsonResponse(['error' => 'No file was uploaded.'], 422);
        }

        $upload = new UploadedMedia(
            $file->getPathname(),
            $file->getClientOriginalName(),
            $file->getClientMimeType(),
            (int) $file->getSize(),
        );

        try {
            $item = $storage->store($validator->validate($upload));
        } catch (MediaValidationException $e) {
            return new JsonResponse(['error' => $e->getMessage()], 422);
        } catch (MediaStorageException $e) {
            $exceptions->report($e);

            return new JsonResponse(['error' => 'The file could not be stored. Try again later, or ask the site administrator.'], 500);
        }

        return new JsonResponse($item->toArray());
    }
}
