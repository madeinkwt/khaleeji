@props(['banners'])
@if ($banners->isEmpty())
  <a href="{{ route('shop') }}" class="banner">
    <div><div class="title">{{ __('app.tagline') }}</div><span class="btn btn-sm">{{ __('app.order_now') }}</span></div>
    <div class="banner-art"><img src="{{ asset('images/demo/gallon.png') }}" alt="" style="height:112px"><img src="{{ asset('images/demo/bottle.png') }}" alt="" style="height:92px"></div>
  </a>
@else
  <div class="carousel" x-data="bannerCarousel()" x-init="init()" @mouseenter="stop()" @mouseleave="play()" @touchstart="stop()" @touchend="play()">
    <div class="carousel-scroller" x-ref="scroller" @scroll.debounce.80ms="sync()">
      @foreach ($banners as $banner)
        <a href="{{ $banner->link ?: route('shop') }}" class="banner">
          <div>
            @if ($banner->tr('tag'))<span class="tag">{{ $banner->tr('tag') }}</span>@endif
            <div class="title">{!! nl2br(e($banner->tr('title'))) !!}</div>
            <span class="btn btn-sm">{{ $banner->tr('button') ?: __('app.order_now') }}</span>
          </div>
          <div class="banner-art">
            @if ($banner->image)
              <img src="{{ asset('storage/'.$banner->image) }}" alt="" style="height:110px">
            @else
              <img src="{{ asset('images/demo/gallon.png') }}" alt="" style="height:112px"><img src="{{ asset('images/demo/bottle.png') }}" alt="" style="height:92px">
            @endif
          </div>
        </a>
      @endforeach
    </div>
    @if ($banners->count() > 1)
      <div class="carousel-dots" role="tablist">
        @foreach ($banners as $i => $banner)
          <button type="button" :class="{ on: i === {{ $i }} }" @click="go({{ $i }})" aria-label="{{ $i + 1 }}"></button>
        @endforeach
      </div>
    @endif
  </div>
@endif
