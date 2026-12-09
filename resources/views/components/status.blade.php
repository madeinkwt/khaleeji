@props(['status'])
<span @class(['pill', 'off' => $status === 'delivered', 'bad' => in_array($status, ['cancelled', 'failed'])])>{{ __('app.status_'.$status) }}</span>
