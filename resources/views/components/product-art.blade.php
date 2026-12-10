@props(['product' => null, 'shape' => null, 'height' => 72, 'flat' => false])
@php
  $shape = $shape ?? ($product->shape ?? 'carton');
  $demo = in_array($shape, ['bottle', 'gallon', 'carton'], true) ? asset('images/demo/'.$shape.'.png') : null;
  $src = $product?->imageUrl() ?? ($flat ? null : $demo);
@endphp
@if ($src)
  <img src="{{ $src }}" alt="{{ $product?->tr('name') ?? '' }}" loading="lazy" style="height: {{ $height }}px; width: auto; object-fit: contain">
@elseif ($shape === 'gallon')
  <svg height="{{ $height }}" viewBox="0 0 64 80" aria-hidden="true"><path d="M26 4h12v8h4a12 12 0 0 1 12 12v44a8 8 0 0 1-8 8H18a8 8 0 0 1-8-8V24a12 12 0 0 1 12-12h4z" fill="#2F9BE8"/><path d="M32 40s-5 5.5-5 8.8a5 5 0 0 0 10 0c0-3.3-5-8.8-5-8.8z" fill="#FFF"/></svg>
@elseif ($shape === 'bottle')
  <svg height="{{ $height }}" viewBox="0 0 64 80" aria-hidden="true"><path d="M27 2h10v8l4 6a6 6 0 0 1 1 3.4V72a6 6 0 0 1-6 6h-8a6 6 0 0 1-6-6V19.4a6 6 0 0 1 1-3.4l4-6z" fill="#2F9BE8"/><path d="M32 38s-3.5 3.9-3.5 6.2a3.5 3.5 0 0 0 7 0c0-2.3-3.5-6.2-3.5-6.2z" fill="#FFF"/></svg>
@else
  <svg height="{{ $height }}" viewBox="0 0 80 80" aria-hidden="true"><path d="M9 8h6v5l2 3v9h-10v-9l2-3z" fill="#2F9BE8"/><path d="M23 8h6v5l2 3v9h-10v-9l2-3z" fill="#2F9BE8"/><path d="M37 8h6v5l2 3v9h-10v-9l2-3z" fill="#2F9BE8"/><path d="M51 8h6v5l2 3v9h-10v-9l2-3z" fill="#2F9BE8"/><path d="M65 8h6v5l2 3v9h-10v-9l2-3z" fill="#2F9BE8"/><rect x="2" y="28" width="76" height="46" rx="8" fill="#2F9BE8"/><path d="M40 40s-5 5.5-5 8.8a5 5 0 0 0 10 0c0-3.3-5-8.8-5-8.8z" fill="#FFF"/></svg>
@endif
