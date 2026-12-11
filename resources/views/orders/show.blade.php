<x-layouts.app :title="__('app.order_details')">
  <x-topbar :title="__('app.order_details')" :back="route('orders')"/>
  <div class="glass card stack-sm">
    <div class="row-between"><strong class="ltr">#{{ $order->number }}</strong><x-status :status="$order->status"/></div>
    <span class="muted small">{{ $order->created_at->translatedFormat('j F Y, g:i a') }}</span>
  </div>
  <div class="glass list">
    <div><x-ico :name="$order->destination === 'mosque' ? 'mosque' : 'pin'" :size="24"/><span class="grow stack-sm"><strong style="font-size:14px">{{ $order->destination === 'mosque' ? __('app.delivery_to_mosque') : __('app.delivery_home') }}</strong><span class="muted small">{{ $order->address_snapshot }}</span></span></div>
  </div>
  <div class="glass list">
    @foreach ($order->items as $item)
      <div><span class="grow small"><strong>{{ $item->name }}</strong> × {{ $item->quantity }}</span><span class="price small">{{ $order->payment_method === 'coupon' ? '' : money($item->total) }}</span></div>
    @endforeach
  </div>
  <div class="glass card totals">
    <div><span>{{ __('app.payment_method') }}</span><span>{{ __('app.pay_'.$order->payment_method) }}</span></div>
    @if ($order->payment_method !== 'coupon')
      <div><span>{{ __('app.subtotal') }}</span><span>{{ money($order->subtotal) }}</span></div>
      <div><span>{{ __('app.delivery_fee') }}</span><span>{{ $order->delivery_fee > 0 ? money($order->delivery_fee) : __('app.free') }}</span></div>
      @if ($order->discount > 0)<div><span>{{ __('app.discount') }}</span><span>-{{ money($order->discount) }}</span></div>@endif
      <div class="grand"><span>{{ __('app.total') }}</span><span>{{ money($order->total) }} {{ __('app.kwd') }}</span></div>
      @if ($order->points_earned && $order->payment_status === 'paid')<p class="muted small" style="margin:6px 0 0">{{ __('app.earned_points', ['points' => $order->points_earned]) }}</p>@endif
    @endif
  </div>
  @if ($order->status !== 'cancelled')
    <form method="post" action="{{ route('orders.reorder', $order->number) }}">@csrf<button class="btn btn-block">{{ __('app.reorder') }}</button></form>
  @endif
</x-layouts.app>
