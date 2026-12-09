<x-layouts.app :title="__('app.my_subscriptions')">
  <x-topbar :title="__('app.my_subscriptions')" :back="route('packages')"/>
  @forelse ($subscriptions as $sub)
    <div class="glass card stack-sm">
      <div class="row-between"><strong>{{ $sub->package->tr('name') }}</strong><span @class(['pill', 'off' => $sub->status !== 'active'])>{{ __('app.sub_'.$sub->status) }}</span></div>
      <span class="muted small">{{ $sub->destination === 'mosque' ? $sub->mosque?->tr('name') : $sub->address?->summary() }}</span>
      <div class="totals">
        <div><span>{{ __('app.deliveries_left') }}</span><span>{{ $sub->deliveries_left }}</span></div>
        @if ($sub->next_delivery_at && $sub->status === 'active')<div><span>{{ __('app.next_delivery') }}</span><span>{{ $sub->next_delivery_at->translatedFormat('j M Y') }}</span></div>@endif
        <div><span>{{ __('app.ends_on') }}</span><span>{{ $sub->ends_at->translatedFormat('j M Y') }}</span></div>
      </div>
      @if ($sub->status === 'active')
        <form method="post" action="{{ route('subscriptions.renew', $sub) }}" class="row-between">
          @csrf
          <span class="small" style="font-weight:700">{{ __('app.auto_renew') }}</span>
          <input type="checkbox" class="toggle" @checked($sub->auto_renew) onchange="this.form.submit()">
        </form>
      @endif
    </div>
  @empty
    <div class="glass empty"><x-ico name="calendar" :size="56"/>{{ __('app.no_subscriptions') }}<a class="btn" href="{{ route('packages') }}">{{ __('app.packages') }}</a></div>
  @endforelse
</x-layouts.app>
