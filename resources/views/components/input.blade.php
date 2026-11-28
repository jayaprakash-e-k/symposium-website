@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'bag' => 'default'])
@php $id = $attributes->get('id', 'field-'.str_replace(['[', ']', '.'], '-', $name)); $error = $errors->getBag($bag)->first($name); @endphp
<div>
    <label for="{{ $id }}" class="form-label">{{ $label }}@if ($attributes->has('required'))<span class="text-red-600" aria-hidden="true"> *</span>@endif</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'form-control', 'rows' => 4]) }} @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'password' && $type !== 'file') value="{{ old($name, $value) }}" @endif {{ $attributes->merge(['class' => 'form-control']) }} @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    @endif
    @if ($help)
        <p class="mt-1 text-xs text-slate-500">{{ $help }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="form-error">{{ $error }}</p>
    @endif
</div>
