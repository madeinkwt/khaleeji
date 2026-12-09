<x-layouts.app :title="__('app.complete_profile')" :no-tabs="true">
  <div class="hero-auth">
    <x-logo :size="64"/>
    <h1>{{ __('app.complete_profile') }}</h1>
  </div>
  <form method="post" action="{{ route('welcome') }}" class="glass card stack">
    @csrf
    <div class="field">
      <label for="name">{{ __('app.your_name') }}</label>
      <input id="name" name="name" class="input" value="{{ old('name') }}" required autofocus maxlength="80">
      @error('name')<span class="error">{{ $message }}</span>@enderror
    </div>
    <button class="btn btn-block">{{ __('app.continue') }}</button>
  </form>
</x-layouts.app>
