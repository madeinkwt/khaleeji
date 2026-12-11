@props(['percent' => null])
@if ($percent)
  <span class="save-badge">{{ __('app.save_percent', ['percent' => $percent]) }}</span>
@endif
