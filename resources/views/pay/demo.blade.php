<x-layouts.app :title="__('app.pay_title')" :no-tabs="true">
  <x-topbar :title="__('app.pay_title')" :cart="false"/>
  <div class="glass-tint card stack-sm" style="align-items:center;text-align:center">
    <span class="pill">{{ __('app.pay_'.$payment->method) }}</span>
    <span class="big-number">{{ money($payment->amount) }} <small style="font-size:16px">{{ __('app.kwd') }}</small></span>
    <span class="muted small">{{ __('app.demo_gateway') }}</span>
  </div>
  <form method="post" class="stack">
    @csrf
    <button class="btn btn-block" name="result" value="paid">{{ __('app.pay_now') }}</button>
    <button class="btn btn-ghost btn-block" name="result" value="cancel">{{ __('app.cancel') }}</button>
  </form>
</x-layouts.app>
