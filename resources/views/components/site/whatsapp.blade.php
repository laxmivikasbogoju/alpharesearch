@php
    $number = preg_replace('/\D/', '', (string) ra_setting('whatsapp'));
    $text = rawurlencode('Hello '.ra_setting('brand').', I would like to know more about your research plans.');
@endphp
@if ($number)
    <a href="https://wa.me/{{ $number }}?text={{ $text }}" target="_blank" rel="noopener noreferrer"
       class="fixed bottom-5 right-5 z-30 inline-flex items-center gap-2 rounded-full bg-[#1f7a4d] px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-ink-900/20 hover:bg-[#186640]">
        <x-site.icon name="chat" class="h-5 w-5" />
        <span class="hidden sm:inline">WhatsApp</span>
        <span class="sr-only">Enquire on WhatsApp (opens in a new tab)</span>
    </a>
@endif
