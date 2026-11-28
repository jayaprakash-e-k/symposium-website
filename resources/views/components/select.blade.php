@props(['name', 'label', 'options' => [], 'value' => null, 'placeholder' => null, 'bag' => 'default'])
@php $id = 'field-'.$name; $error = $errors->getBag($bag)->first($name); $selected = (string) old($name, $value); @endphp
<div>
    <label for="{{ $id }}" class="form-label">{{ $label }}@if ($attributes->has('required'))<span class="text-red-600" aria-hidden="true"> *</span>@endif</label>
    <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'form-control']) }} @if ($error) aria-invalid="true" @endif>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @if ($error)
        <p class="form-error">{{ $error }}</p>
    @endif
</div>
