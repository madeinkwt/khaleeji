@props(['wallet' => true, 'balance' => 0, 'model' => null])
<div class="stack-sm">
  <strong class="muted small">{{ __('app.payment_method') }}</strong>
  <div class="glass list">
    @if ($wallet)
      <label class="radio-card"><input type="radio" name="payment_method" value="wallet" @if($model) x-model="{{ $model }}" @endif {{ old('payment_method', 'knet') === 'wallet' ? 'checked' : '' }}><x-ico name="wallet"/><span class="grow">{{ __('app.pay_wallet') }}</span><span class="muted small">{{ __('app.balance') }}: {{ money($balance) }}</span></label>
    @endif
    <label class="radio-card"><input type="radio" name="payment_method" value="knet" @if($model) x-model="{{ $model }}" @endif {{ old('payment_method', 'knet') === 'knet' ? 'checked' : '' }}><x-ico name="ticket"/><span class="grow">{{ __('app.pay_knet') }}</span></label>
    <label class="radio-card"><input type="radio" name="payment_method" value="card" @if($model) x-model="{{ $model }}" @endif {{ old('payment_method') === 'card' ? 'checked' : '' }}><x-ico name="wallet"/><span class="grow">{{ __('app.pay_card') }}</span></label>
    <label class="radio-card"><input type="radio" name="payment_method" value="apple_pay" @if($model) x-model="{{ $model }}" @endif {{ old('payment_method') === 'apple_pay' ? 'checked' : '' }}><x-ico name="phone"/><span class="grow">{{ __('app.pay_apple_pay') }}</span></label>
  </div>
  @error('payment_method')<span class="error">{{ $message }}</span>@enderror
</div>
