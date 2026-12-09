<x-layouts.app :title="__('app.request_mosque')">
  <x-topbar :title="__('app.request_mosque')" :back="route('mosques')" :cart="false"/>
  <form method="post" class="glass card stack">
    @csrf
    <div class="field"><label>{{ __('app.mosque_name') }}</label><input class="input" name="mosque_name" value="{{ old('mosque_name') }}" required maxlength="150">@error('mosque_name')<span class="error">{{ $message }}</span>@enderror</div>
    <div class="field"><label>{{ __('app.area') }}</label>
      <select class="input" name="area_id" required>
        <option value=""></option>
        @foreach ($areas as $area)<option value="{{ $area->id }}" @selected(old('area_id') == $area->id)>{{ $area->tr('name') }}</option>@endforeach
      </select>@error('area_id')<span class="error">{{ $message }}</span>@enderror
    </div>
    <div class="grid2">
      <div class="field"><label>{{ __('app.block') }}</label><input class="input" name="block" value="{{ old('block') }}"></div>
      <div class="field"><label>{{ __('app.street') }}</label><input class="input" name="street" value="{{ old('street') }}"></div>
    </div>
    <div class="field"><label>{{ __('app.notes') }}</label><textarea class="input" name="notes" rows="2">{{ old('notes') }}</textarea></div>
    <button class="btn btn-block">{{ __('app.send_request') }}</button>
  </form>
</x-layouts.app>
