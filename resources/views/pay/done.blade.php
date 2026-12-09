<x-layouts.app :title="__('app.pay_title')" :no-tabs="true">
  <div class="empty glass card" style="margin-top:40px">
    <x-ico :name="$ok ? 'check' : 'close'" :size="56"/>
    <strong style="font-size:18px">{{ __($ok ? 'app.pay_success' : 'app.pay_failed') }}</strong>
    <span class="muted small">{{ money($payment->amount) }} {{ __('app.kwd') }}</span>
  </div>
</x-layouts.app>
