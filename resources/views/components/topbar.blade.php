@props(['title' => null, 'back' => null, 'cart' => true, 'bell' => false])
<header @class(['topbar', 'brand-only' => ! $title && ! $back])>
  @if ($back)
    <a class="round-btn" href="{{ $back }}" aria-label="{{ __('app.back') }}"><x-ico name="back" class="flip"/></a>
  @elseif ($bell)
    <span class="m-only" style="display:inline-flex"><x-bell/></span>
  @else
    <a class="round-btn m-only" href="{{ route('lang', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" aria-label="{{ __('app.language') }}"><x-ico name="globe"/></a>
  @endif
  @if ($title)
    <h1>{{ $title }}</h1>
  @else
    <span class="brand" style="flex:1;justify-content:center"><x-logo/>{{ __('app.brand') }}</span>
  @endif
  @if ($cart)
    @php $count = \App\Services\Cart::count(); @endphp
    <a class="round-btn m-only" href="{{ route('cart') }}" aria-label="{{ __('app.cart') }}"><x-ico name="cart"/>@if ($count)<span class="badge">{{ $count }}</span>@endif</a>
  @else
    <span class="m-only" style="width:44px"></span>
  @endif
</header>
