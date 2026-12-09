<x-layouts.app :title="__('app.faq')">
  <x-topbar :title="__('app.faq')" :back="auth()->check() ? route('account') : route('home')"/>
  <div class="glass list" x-data="{ open: null }">
    @foreach ($faqs as $faq)
      <div style="flex-direction:column;align-items:stretch;cursor:pointer" @click="open = open === {{ $faq->id }} ? null : {{ $faq->id }}">
        <div class="row-between"><strong style="font-size:14px">{{ $faq->tr('question') }}</strong><x-ico name="plus" :size="16" style="color:var(--azure)"/></div>
        <p class="muted small" style="margin:8px 0 0;line-height:1.6" x-show="open === {{ $faq->id }}" x-cloak>{{ $faq->tr('answer') }}</p>
      </div>
    @endforeach
  </div>
  @if ($phone || $whatsapp)
    <div class="section-title"><h2>{{ __('app.contact_us') }}</h2></div>
    <div class="glass list">
      @if ($phone)<a href="tel:{{ $phone }}"><x-ico name="phone"/><span class="grow ltr">{{ $phone }}</span></a>@endif
      @if ($whatsapp)<a href="https://wa.me/{{ preg_replace('/\D/', '', $whatsapp) }}" target="_blank" rel="noopener"><x-ico name="phone"/><span class="grow">WhatsApp</span></a>@endif
    </div>
  @endif
</x-layouts.app>
