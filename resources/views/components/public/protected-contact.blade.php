@props([
    'type' => 'email',
    'value' => '',
    'label' => null,
    'message' => '',
    'icon' => '',
    'ariaLabel' => null,
])

@php
    $normalizedType = $type === 'whatsapp' ? 'whatsapp' : 'email';
    $rawValue = trim((string) $value);
    if ($normalizedType === 'whatsapp') {
        $digits = preg_replace('/[^\d]/', '', $rawValue) ?: '258862134230';
        $encodedTarget = base64_encode($digits);
        $defaultLabel = $label ?? '+258 86 21 34 230';
    } else {
        $encodedTarget = base64_encode($rawValue);
        $defaultLabel = $label ?? $rawValue;
    }

    $displayText = trim((string) $defaultLabel);
    $encodedLabel = base64_encode($displayText);
    $encodedMessage = $message !== '' ? base64_encode((string) $message) : '';

    // Codifica em entidades HTML numéricas para <noscript> sem expor texto puro a bots simples
    $entityFallback = '';
    $chars = preg_split('//u', $displayText, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    foreach ($chars as $ch) {
        $codepoint = mb_ord($ch, 'UTF-8');
        $entityFallback .= $codepoint !== false ? '&#' . $codepoint . ';' : '';
    }
@endphp

<a href="#contacto-protegido"
   data-zb-protected="1"
   data-zb-type="{{ $normalizedType }}"
   data-zb-v="{{ $encodedTarget }}"
   data-zb-l="{{ $encodedLabel }}"
   @if($encodedMessage !== '') data-zb-m="{{ $encodedMessage }}" @endif
   rel="noopener noreferrer"
   @if($ariaLabel) aria-label="{{ $ariaLabel }}" @endif
   {{ $attributes }}>
    @if($icon !== '')
        <i class="{{ $icon }}" aria-hidden="true"></i>
    @endif
    {{ $slot }}
    <span data-zb-text="1" class="hidden"></span>
    <span data-zb-fallback="1">{!! $entityFallback !!}</span>
</a>

@once
<script>
(function () {
    function decodeB64Utf8(str) {
        if (!str) return '';
        try {
            var bin = atob(str);
            if (typeof TextDecoder !== 'undefined') {
                var bytes = new Uint8Array(bin.length);
                for (var i = 0; i < bin.length; i++) {
                    bytes[i] = bin.charCodeAt(i);
                }
                return new TextDecoder('utf-8').decode(bytes);
            }
            return decodeURIComponent(escape(bin));
        } catch (e) {
            return '';
        }
    }

    function hydrateProtectedContacts() {
        var nodes = document.querySelectorAll('a[data-zb-protected="1"]');
        nodes.forEach(function (el) {
            if (el.dataset.zbHydrated === '1') return;
            var type = el.dataset.zbType || 'email';
            var val = decodeB64Utf8(el.dataset.zbV || '');
            var label = decodeB64Utf8(el.dataset.zbL || '');
            var msg = decodeB64Utf8(el.dataset.zbM || '');
            if (!val) return;

            if (type === 'whatsapp') {
                var url = 'https://wa.me/' + val.replace(/[^\d]/g, '');
                if (msg) {
                    url += '?text=' + encodeURIComponent(msg);
                }
                el.setAttribute('href', url);
                el.setAttribute('target', '_blank');
                el.setAttribute('rel', 'noopener noreferrer');
            } else {
                el.setAttribute('href', 'mailto:' + val);
            }

            var textSpan = el.querySelector('[data-zb-text="1"]');
            var fallbackSpan = el.querySelector('[data-zb-fallback="1"]');
            if (textSpan && label) {
                textSpan.textContent = label;
                textSpan.classList.remove('hidden');
            }
            if (fallbackSpan) {
                fallbackSpan.classList.add('hidden');
            }
            el.dataset.zbHydrated = '1';
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', hydrateProtectedContacts);
    } else {
        hydrateProtectedContacts();
    }
})();
</script>
@endonce
