{{--
This file is part of Blockberg.

@copyright 2026 Shareable.Studio
@author    Yang <yang@shareable.studio>
@link      https://blockberg.dev
@license   MIT (see LICENSE)
--}}@once
<link rel="stylesheet" href="{{ asset('vendor/blockberg/' . $stylesheet) }}">
<script src="{{ asset('vendor/blockberg/blockberg.min.js') }}"></script>
@endonce
{{-- The newline after <textarea> is dropped by HTML parsers; it keeps a leading newline of the value. --}}
<textarea name="{{ $name }}" id="{{ $id }}" {{ $attributes }}>
{{ $value }}</textarea>
<script>
(function () {
    var start = function () {
        window.Blockberg.init(document.getElementById({{ \Illuminate\Support\Js::from($id) }}), {{ \Illuminate\Support\Js::from($initOptions) }});
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
</script>
