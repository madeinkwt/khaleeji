<x-layouts.app :title="__('app.addresses')">
  <x-topbar :title="__('app.addresses')" :back="route('account')"/>
  @if ($addresses->isEmpty())
    <div class="glass empty"><x-ico name="pin" :size="56"/>{{ __('app.no_addresses') }}</div>
  @else
    <div class="glass list">
      @foreach ($addresses as $a)
        <a href="{{ route('addresses.edit', $a) }}">
          <x-ico :name="$a->type === 'office' ? 'bag' : 'home'" :size="24"/>
          <span class="grow stack-sm"><strong style="font-size:14px">{{ $a->label ?: __('app.'.($a->type === 'apartment' ? 'apartment_t' : $a->type)) }} @if ($a->is_default)<span class="pill">✓</span>@endif</strong><span class="muted small">{{ $a->summary() }}</span></span>
          <x-ico name="edit" :size="18"/>
        </a>
      @endforeach
    </div>
  @endif
  <a class="btn btn-block" href="{{ route('addresses.create') }}"><x-ico name="plus" :size="18"/>{{ __('app.add_address') }}</a>
</x-layouts.app>
