<x-layouts.app :title="__('app.my_orders')">
  <x-topbar :title="__('app.my_orders')"/>
  @if ($orders->isEmpty())
    <div class="glass empty"><x-ico name="receipt" :size="56"/>{{ __('app.no_orders') }}<a class="btn" href="{{ route('shop') }}">{{ __('app.browse_shop') }}</a></div>
  @else
    <div class="glass list">
      @foreach ($orders as $order)
        <a href="{{ route('orders.show', $order->number) }}">
          <x-ico :name="$order->destination === 'mosque' ? 'mosque' : 'home'" :size="24"/>
          <span class="grow stack-sm">
            <strong style="font-size:14px" class="ltr">#{{ $order->number }}</strong>
            <span class="muted small">{{ $order->created_at->translatedFormat('j M Y') }} · {{ $order->items_count }} {{ __('app.items') }}</span>
          </span>
          <span class="stack-sm" style="align-items:flex-end">
            <x-status :status="$order->status"/>
            <span class="price small">{{ $order->payment_method === 'coupon' ? __('app.pay_coupon') : money($order->total).' '.__('app.kwd') }}</span>
          </span>
        </a>
      @endforeach
    </div>
    {{ $orders->links('pagination::simple-default') }}
  @endif
</x-layouts.app>
