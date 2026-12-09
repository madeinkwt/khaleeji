<x-layouts.app :title="__('app.select_mosque')">
  <x-topbar :title="__('app.select_mosque')" :back="$return" :cart="false"/>
  <form method="get" class="stack-sm">
    <input type="hidden" name="return" value="{{ $return }}">
    <input class="input" name="q" value="{{ request('q') }}" placeholder="{{ __('app.search_mosque') }}" type="search">
    <div class="chips">
      <a class="chip {{ request('area') ? '' : 'on' }}" href="{{ route('mosques', ['return' => $return, 'q' => request('q')]) }}">{{ __('app.all_areas') }}</a>
      @foreach ($areas as $area)
        <a class="chip {{ (int) request('area') === $area->id ? 'on' : '' }}" href="{{ route('mosques', ['return' => $return, 'area' => $area->id, 'q' => request('q')]) }}">{{ $area->tr('name') }}</a>
      @endforeach
    </div>
  </form>

  @if ($mosques->isEmpty())
    <div class="glass empty"><x-ico name="mosque" :size="48"/>{{ __('app.no_mosques') }}</div>
  @else
    <div class="glass list">
      @foreach ($mosques as $mosque)
        <form method="post" action="{{ route('mosques.select') }}">
          @csrf
          <input type="hidden" name="mosque_id" value="{{ $mosque->id }}"><input type="hidden" name="return" value="{{ $return }}">
          <x-ico name="mosque" :size="24"/>
          <span class="grow stack-sm"><strong style="font-size:14px">{{ $mosque->tr('name') }}</strong><span class="muted small">{{ $mosque->area->tr('name') }}{{ $mosque->address ? ' · '.$mosque->address : '' }}</span></span>
          @if ($selected === $mosque->id)
            <x-ico name="check" :size="22"/>
          @else
            <button class="btn btn-sm">{{ __('app.choose') }}</button>
          @endif
        </form>
      @endforeach
    </div>
    {{ $mosques->links('pagination::simple-default') }}
  @endif

  <a href="{{ route('mosques.request') }}" class="glass list"><div><x-ico name="plus"/><span class="grow" style="font-weight:700">{{ __('app.request_mosque') }}</span><x-ico name="chevron" class="end flip" :size="18"/></div></a>
</x-layouts.app>
