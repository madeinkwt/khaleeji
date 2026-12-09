<x-layouts.app :title="$address->exists ? __('app.addresses') : __('app.add_address')">
  <x-topbar :title="$address->exists ? __('app.addresses') : __('app.add_address')" :back="$return ?: route('addresses')" :cart="false"/>
  <form method="post" action="{{ $address->exists ? route('addresses.update', $address) : route('addresses.store') }}" class="stack" x-data="{ type: '{{ old('type', $address->type) }}' }">
    @csrf
    @if ($address->exists) @method('put') @endif
    <input type="hidden" name="return" value="{{ $return }}">
    <div class="glass seg">
      @foreach (['house' => 'house', 'apartment' => 'apartment_t', 'office' => 'office'] as $value => $label)
        <label><input type="radio" name="type" value="{{ $value }}" x-model="type"><span>{{ __('app.'.$label) }}</span></label>
      @endforeach
    </div>
    <div class="glass card stack">
      <div class="field"><label>{{ __('app.area') }}</label>
        <select class="input" name="area_id" required>
          <option value=""></option>
          @foreach ($areas as $gov => $list)
            <optgroup label="{{ $gov }}">
              @foreach ($list as $area)<option value="{{ $area->id }}" @selected(old('area_id', $address->area_id) == $area->id)>{{ $area->tr('name') }}</option>@endforeach
            </optgroup>
          @endforeach
        </select>@error('area_id')<span class="error">{{ $message }}</span>@enderror
      </div>
      <div class="grid2">
        <div class="field"><label>{{ __('app.block') }}</label><input class="input" name="block" value="{{ old('block', $address->block) }}" required inputmode="numeric">@error('block')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label>{{ __('app.street') }}</label><input class="input" name="street" value="{{ old('street', $address->street) }}" required>@error('street')<span class="error">{{ $message }}</span>@enderror</div>
      </div>
      <div class="grid2">
        <div class="field"><label>{{ __('app.avenue') }} <span class="muted">({{ __('app.optional') }})</span></label><input class="input" name="avenue" value="{{ old('avenue', $address->avenue) }}"></div>
        <div class="field"><label>{{ __('app.building') }}</label><input class="input" name="building" value="{{ old('building', $address->building) }}" required>@error('building')<span class="error">{{ $message }}</span>@enderror</div>
      </div>
      <div class="grid2" x-show="type !== 'house'" x-cloak>
        <div class="field"><label>{{ __('app.floor') }}</label><input class="input" name="floor" value="{{ old('floor', $address->floor) }}"></div>
        <div class="field"><label>{{ __('app.apartment') }}</label><input class="input" name="apartment" value="{{ old('apartment', $address->apartment) }}"></div>
      </div>
      <div class="field"><label>{{ __('app.label') }}</label><input class="input" name="label" value="{{ old('label', $address->label) }}" maxlength="50"></div>
      <div class="field"><label>{{ __('app.notes') }} <span class="muted">({{ __('app.optional') }})</span></label><textarea class="input" name="notes" rows="2">{{ old('notes', $address->notes) }}</textarea></div>
      <label class="row-between"><span class="small" style="font-weight:700">{{ __('app.make_default') }}</span><input type="checkbox" class="toggle" name="is_default" value="1" @checked(old('is_default', $address->is_default))></label>
    </div>
    <button class="btn btn-block">{{ __('app.save') }}</button>
  </form>
  @if ($address->exists)
    <form method="post" action="{{ route('addresses.destroy', $address) }}">@csrf @method('delete')<button class="btn btn-danger btn-block"><x-ico name="trash" :size="18"/>{{ __('app.delete') }}</button></form>
  @endif
</x-layouts.app>
