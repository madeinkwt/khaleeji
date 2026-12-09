@props(['product' => null, 'shape' => null, 'height' => 72])
@php $shape = $shape ?? ($product->shape ?? 'carton'); @endphp
@if ($product && $product->image)
  <img src="{{ $product->imageUrl() }}" alt="" style="height: {{ $height }}px; width: auto; object-fit: contain">
@elseif ($shape === 'gallon')
  <svg height="{{ $height }}" viewBox="0 0 64 80" aria-hidden="true"><path d="M26 4h12v8h4a12 12 0 0 1 12 12v44a8 8 0 0 1-8 8H18a8 8 0 0 1-8-8V24a12 12 0 0 1 12-12h4z" fill="#A9CDEB"/><rect x="10" y="38" width="44" height="18" fill="#2F9BE8"/><path d="M32 41s-4 4.4-4 7a4 4 0 0 0 8 0c0-2.6-4-7-4-7z" fill="#FFF"/><rect x="16" y="20" width="5" height="14" rx="2.5" fill="#FFF" opacity=".7"/></svg>
@elseif ($shape === 'bottle')
  <svg height="{{ $height }}" viewBox="0 0 64 80" aria-hidden="true"><path d="M27 2h10v8l4 6a6 6 0 0 1 1 3.4V72a6 6 0 0 1-6 6h-8a6 6 0 0 1-6-6V19.4a6 6 0 0 1 1-3.4l4-6z" fill="#A9CDEB"/><rect x="22" y="36" width="20" height="16" fill="#2F9BE8"/><path d="M32 39s-3 3.3-3 5.2a3 3 0 0 0 6 0c0-1.9-3-5.2-3-5.2z" fill="#FFF"/><rect x="25" y="22" width="3" height="10" rx="1.5" fill="#FFF" opacity=".7"/></svg>
@else
  <svg height="{{ $height }}" viewBox="0 0 80 80" aria-hidden="true"><path d="M9 10h6v5l2 3v12h-10V18l2-3z" fill="#A9CDEB"/><path d="M23 10h6v5l2 3v12h-10V18l2-3z" fill="#A9CDEB"/><path d="M37 10h6v5l2 3v12h-10V18l2-3z" fill="#A9CDEB"/><path d="M51 10h6v5l2 3v12h-10V18l2-3z" fill="#A9CDEB"/><rect x="2" y="28" width="76" height="46" rx="8" fill="#D6E6F3"/><rect x="2" y="42" width="76" height="16" fill="#2F9BE8"/><path d="M40 44.5s-3 3.3-3 5.2a3 3 0 0 0 6 0c0-1.9-3-5.2-3-5.2z" fill="#FFF"/></svg>
@endif
