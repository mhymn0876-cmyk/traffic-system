{{-- قائمة اختيار. الاستخدام: <x-select name="station" :options="config('traffic.areas')" :selected="old('station')" placeholder="اختر" /> --}}
@props(['options' => [], 'selected' => null, 'placeholder' => null])

<select {{ $attributes->merge(['class' => 'w-full rounded-lg border-slate-300 py-2.5 shadow-sm focus:border-slate-800 focus:ring-slate-800']) }}>
    @if ($placeholder)
        <option value="">{{ $placeholder }}</option>
    @endif
    @foreach ($options as $value => $label)
        @php $value = array_is_list($options) ? $label : $value; @endphp
        <option value="{{ $value }}" @selected((string) $selected === (string) $value)>{{ $label }}</option>
    @endforeach
</select>
