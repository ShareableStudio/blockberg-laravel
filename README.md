# blockberg/laravel

The Gutenberg block editor for Laravel. A Blade component turns a form field into the block editor, an
Eloquent cast and a Blade directive render the saved content, and a ready-made route stores media uploads on
one of your filesystem disks.

Content is stored as serialized block HTML (the format WordPress uses) in a normal text column. The editor ships
inside this package: you never need Node.

## Requirements

- PHP 8.4 - 8.6
- Laravel 13

## Installation

```bash
composer require blockberg/laravel
php artisan vendor:publish --tag=blockberg-assets
php artisan storage:link
```

The service provider is registered by package discovery.

- `blockberg-assets` copies the built editor files (`blockberg.min.js`, `blockberg-*.min.js`, `blockberg.css`, `frontend.css`, and the
  RTL stylesheets) to `public/vendor/blockberg`. Run it again after every update of the package
- `storage:link` is needed for the default `public` disk, so uploaded images have a URL
- Optional: `php artisan vendor:publish --tag=blockberg-config` copies `config/blockberg.php` into your app

## The editor component

```blade
<form method="post" action="{{ route('posts.update', $post) }}">
    @csrf
    <x-blockberg::editor name="content" :value="old('content', $post->content)" />
    <button>Save</button>
</form>
```

It renders a `<textarea>` holding the serialized blocks and starts the editor on it. On submit, the textarea
carries the content like any other field.

| Prop | Type | Default | Meaning |
|------|------|---------|---------|
| `name` | `string` | required | Field name, e.g. `content` or `post[content]` |
| `value` | `string` or `Stringable` | `''` | Stored markup. The `BlockContent` cast value works as is |
| `id` | `string` | generated from `name` | Textarea id (`blockberg-post-content-1a2b3c4d`) |
| `options` | `array` | `[]` | Options for `Blockberg.init()` |

Other attributes (`class`, `required`, `data-*`) go on the textarea.

### Init options

The component fills these defaults:

| Option | Value |
|--------|-------|
| `uploadUrl` | `route('blockberg.media')`, only while that route is registered |
| `csrf` | `['header' => 'X-CSRF-TOKEN', 'token' => csrf_token()]` |
| `locale` | `app()->getLocale()` |
| `maxUploadSize` | `config('blockberg.max_upload_size')` |
| `allowedMimeTypes` | `config('blockberg.allowed_mime_types')` |

Options are merged in this order, later wins: component defaults, then `config('blockberg.editor')`, then the
`:options` prop. Every option is listed in the [editor README](https://github.com/ShareableStudio/blockberg/blob/v1.3.2/packages/editor/README.md).

```blade
<x-blockberg::editor
    name="content"
    :value="old('content', $post->content)"
    :options="['blocks' => ['core/paragraph', 'core/heading', 'core/image'], 'translations' => $translations]"
/>
```

`translations` is Jed locale data for the `locale`; see "Translations" in the editor README. The editor
stylesheet and script are printed once per page, however many editors it holds. The editor shows one UI
language per page, so pass the same `locale` and `translations` to every editor on it.

## Showing content

### The model cast

```php
use Blockberg\Laravel\Casts\BlockContent;

class Post extends Model
{
    protected $casts = ['content' => BlockContent::class];
}
```

Reading the attribute gives a `Blockberg\Laravel\BlockContent` value object (`null` stays `null`):

| Use | Result |
|-----|--------|
| `(string) $post->content`, `json_encode(...)` | The stored markup, unchanged |
| `{{ $post->content }}` | The rendered HTML, wrapped in `<div class="blockberg-content">` (the object is `Htmlable`, so Blade does not escape it); empty content renders nothing |
| `$post->content->markup()` | The stored markup |
| `$post->content->blocks()` | The parsed blocks (`list<Blockberg\Core\Parser\Block>`) |
| `$post->content->isEmpty()` | `true` when the markup is blank |

Because it casts to the stored markup, `old('content', $post->content)` and the editor component get exactly
what was saved. Writing takes a string or a `BlockContent`, and stores the markup as is; any other type throws
`InvalidArgumentException`.

### The directive

For a plain string that is not a model attribute:

```blade
@blockberg($html)
```

It outputs the same rendered, wrapped HTML as the cast.

### Styling

Rendered content is styled by `frontend.css`, scoped under `.blockberg-content`, so it cannot touch the rest of
your site. Include it where you show content:

```blade
<link rel="stylesheet" href="{{ asset('vendor/blockberg/frontend.css') }}">
```

For a right-to-left language include `frontend-rtl.css` instead. (The editor component picks `blockberg-rtl.css`
by itself, see `rtl` below.)

What it covers is described in [docs/frontend-css.md](https://github.com/ShareableStudio/blockberg/blob/v1.3.2/docs/frontend-css.md).

## Media uploads

The package registers one route, `POST /blockberg/media`, named `blockberg.media`. The editor component points
the editor at it and sends the CSRF header, so images dropped or picked in the editor upload with no more setup.

- Middleware is `['web', 'auth']` by default: only logged-in users can upload. Change it in the `route` config.
  If not every user is an author, ask for a permission too: `['web', 'auth', 'can:write-posts']`
- The file is the multipart field `file`
- Validation is done by `blockberg/core` (MIME type by file content, size, image dimensions), with the limits
  from the config below
- Files are stored on the configured disk at `{directory}/{Y}/{m}/{hash}.{ext}` with public visibility. The hash is the
  first 32 characters of the content hash, so the same file uploaded twice in a month lands on the same path; the
  extension follows from the type. The disk must give public URLs
- What is left to your app: [docs/upload-safety.md](https://github.com/ShareableStudio/blockberg/blob/v1.3.2/docs/upload-safety.md)

Success answers `200` with JSON:

```json
{ "id": "blockberg/2026/11/3f9a1c….png", "url": "/storage/blockberg/2026/11/3f9a1c….png", "alt": "", "width": 640, "height": 480, "mime": "image/png" }
```

Failures answer `{ "error": "message" }`: `422` when no valid file arrived or validation fails (type, size,
dimensions), `500` when storing fails (the exception is reported to Laravel's handler).

To store files elsewhere, bind your own `Blockberg\Core\Media\MediaStorageInterface` in the container.

## Configuration

`config/blockberg.php` (publish it with `--tag=blockberg-config`; unpublished, these defaults apply):

| Key | Default | Meaning |
|-----|---------|---------|
| `route.prefix` | `'blockberg'` | URL prefix of the upload route |
| `route.middleware` | `['web', 'auth']` | Middleware of the upload route. `web` gives the session and CSRF check; `auth` limits uploads to logged-in users |
| `disk` | `env('BLOCKBERG_DISK', 'public')` | Filesystem disk (from `config/filesystems.php`) for uploads. It must give public URLs |
| `directory` | `'blockberg'` | Directory on the disk |
| `max_upload_size` | `10485760` (10 MB) | Largest upload in bytes; also passed to the editor |
| `allowed_mime_types` | `image/jpeg`, `image/png`, `image/gif`, `image/webp` | Accepted MIME types (exact, no wildcards); also passed to the editor |
| `max_width` | `10000` | Largest image width in pixels; `null` for no limit |
| `max_height` | `10000` | Largest image height in pixels; `null` for no limit |
| `floes` | `[]` | Class names of your Floes, see below |
| `sanitizer` | `null` | Class name (or instance) implementing `Blockberg\Core\Renderer\SanitizerInterface`, applied when content is rendered |
| `rtl` | `null` | Right-to-left editor stylesheet (`blockberg-rtl.css`): `null` follows `app()->getLocale()` (`ar`, `he`, `fa`, `ur` …), `true` / `false` force it |
| `editor` | `[]` | Default `Blockberg.init()` options for every editor component, e.g. `['blocks' => [...]]` |

## Media library

With [Blockberg Media](https://github.com/ShareableStudio/blockberg-media) installed (`composer require
blockberg/media-laravel`), the image and gallery blocks can choose from the files that are already there:

```php
// config/blockberg.php
'editor' => ['mediaLibrary' => '/blockberg-media'],
```

The value is the address of the library; add your prefix if you moved it.

## Blockberg Floes

Blocks of your own, for the editor and the page. List their classes under `floes` in `config/blockberg.php`; the container
makes them, so they can ask for your services. See
[docs/floes.md](https://github.com/ShareableStudio/blockberg/blob/v1.3.2/docs/floes.md).

## Output safety

Rendering outputs the saved HTML exactly as stored, like WordPress does for its administrators. That is fine
when only trusted people (your own admins) write content. If less trusted users can save content, anyone who can
submit the form can store `<script>` or `onerror` attributes that every visitor then receives. In that case set
`sanitizer` to a class implementing `SanitizerInterface`; it runs in both `{{ $post->content }}` and
`@blockberg`. The `sanitizer` key throws `InvalidArgumentException` if the class does not implement the
interface. See [docs/output-safety.md](https://github.com/ShareableStudio/blockberg/blob/v1.3.2/docs/output-safety.md).

## Example app

`examples/laravel` is a demo app using this package: `make laravel-example-setup` once, then
`make laravel-example`, and open http://localhost:8099.

## Licence

The PHP code of this package is MIT. The editor files in `dist/` (`blockberg.min.js`, `blockberg-*.min.js`, `blockberg.css`,
`frontend.css`, ...) contain `@wordpress/*` code and are distributed under GPL-2.0-or-later.
