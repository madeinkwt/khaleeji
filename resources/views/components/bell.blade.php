@php $unread = unread_notifications(); @endphp
<a class="round-btn" href="{{ route('notifications') }}" aria-label="{{ __('app.notifications') }}">
  <x-ico name="bell"/>
  @if ($unread)<span class="badge">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
</a>
