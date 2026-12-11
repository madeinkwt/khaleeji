<x-layouts.app :title="__('app.notifications')">
  <x-topbar :title="__('app.notifications')" :back="route('home')"/>
  @if ($notifications->isEmpty())
    <div class="glass empty"><x-ico name="bell" :size="48"/>{{ __('app.no_notifications') }}</div>
  @else
    <div class="glass list">
      @foreach ($notifications as $note)
        @if ($note->link)
          <a href="{{ $note->link }}">
            <x-ico name="bell"/>
            <span class="grow stack-sm"><strong style="font-size:14px">{{ $note->tr('title') }}</strong><span class="muted small">{{ $note->tr('body') }}</span></span>
          </a>
        @else
          <div>
            <x-ico name="bell"/>
            <span class="grow stack-sm"><strong style="font-size:14px">{{ $note->tr('title') }}</strong><span class="muted small">{{ $note->tr('body') }}</span></span>
          </div>
        @endif
      @endforeach
    </div>
  @endif
</x-layouts.app>
