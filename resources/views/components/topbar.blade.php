@props(['title' => null, 'back' => null, 'cart' => true])
<header class="topbar">
  @if ($back)
    <a class="round-btn" href="{{ $back }}" aria-label="{{ __('app.back') }}"><x-ico name="back" class="flip"/></a>
  @else
    <a class="round-btn" href="{{ route('lang', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" aria-label="{{ __('app.language') }}"><x-ico name="globe"/></a>
  @endif
  @if ($title)
    <h1>{{ $title }}</h1>
  @else
    <span class="brand" style="flex:1;justify-content:center"><x-logo/>{{ __('app.brand') }}</span>
  @endif
  @if ($cart)
    @php $count = \App\Services\Cart::count(); @endphp
    <a class="round-btn" href="{{ route('cart') }}" aria-label="{{ __('app.cart') }}"><x-ico name="cart"/>@if ($count)<span class="badge">{{ $count }}</span>@endif</a>
  @else
    <span style="width:44px"></span>
  @endif
</header>
