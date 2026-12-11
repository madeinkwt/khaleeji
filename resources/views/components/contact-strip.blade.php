@props(['contact'])
@php
  $phone = trim((string) ($contact['phone'] ?? ''));
  $whatsapp = whatsapp_url($contact['whatsapp'] ?? '');
  $email = trim((string) ($contact['email'] ?? ''));
@endphp
<div class="section-title"><h2>{{ __('app.contact_us') }}</h2></div>
<div class="contact-strip">
  @if ($phone)
    <a class="glass contact-chip" href="tel:{{ preg_replace('/\s+/', '', $phone) }}"><x-ico name="phone" :size="16"/>{{ __('app.call') }}<span class="ltr">{{ $phone }}</span></a>
  @endif
  @if ($whatsapp)
    <a class="glass contact-chip" href="{{ $whatsapp }}" target="_blank" rel="noopener"><x-ico name="chat" :size="16"/>{{ __('app.whatsapp') }}</a>
  @endif
  @if ($email)
    <a class="glass contact-chip" href="mailto:{{ $email }}"><x-ico name="mail" :size="16"/>{{ __('app.email') }}</a>
  @endif
  <a class="glass contact-chip" href="{{ route('terms') }}"><x-ico name="receipt" :size="16"/>{{ __('app.terms') }}</a>
</div>
@if (! $phone && ! $whatsapp && ! $email)
  <p class="muted small" style="margin:0">{{ __('app.contact_empty') }}</p>
@endif
