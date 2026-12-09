<x-layouts.app :title="__('app.edit_profile')">
  <x-topbar :title="__('app.edit_profile')" :back="route('account')"/>
  <form method="post" class="glass card stack">
    @csrf
    <div class="field"><label>{{ __('app.your_name') }}</label><input class="input" name="name" value="{{ old('name', $user->name) }}" required maxlength="80">@error('name')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label>{{ __('app.mobile') }}</label><input class="input ltr" value="{{ $user->displayPhone() }}" disabled></div>
    <div class="field"><label>{{ __('app.email') }} <span class="muted">({{ __('app.optional') }})</span></label><input class="input ltr" type="email" name="email" value="{{ old('email', $user->email) }}">@error('email')<span class="error">{{ $message }}</span>@enderror</div>
    <button class="btn btn-block">{{ __('app.save') }}</button>
  </form>
</x-layouts.app>
