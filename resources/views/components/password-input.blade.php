@props(['name' => 'password', 'label', 'autocomplete' => 'current-password', 'bag' => 'default', 'help' => null])
@php $id = $attributes->get('id', 'field-'.$name); $error = $errors->getBag($bag)->first($name); @endphp
<div>
    <div class="flex items-center justify-between">
        <label for="{{ $id }}" class="form-label">{{ $label }}</label>
        {{ $corner ?? '' }}
    </div>
    <div class="relative">
        <input id="{{ $id }}" name="{{ $name }}" type="password" autocomplete="{{ $autocomplete }}" {{ $attributes->except('id')->merge(['class' => 'form-control pe-11']) }} @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
        <button type="button" data-password-toggle="#{{ $id }}" aria-label="{{ __('Show password') }}" aria-pressed="false" class="absolute inset-y-0 end-0 flex w-11 items-center justify-center rounded-e-lg text-ink-soft hover:text-ink focus-visible:ring-2 focus-visible:ring-brand/40 focus-visible:outline-none ">
            <svg data-icon="show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
            <svg data-icon="hide" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
        </button>
    </div>
    @if ($help)
        <p class="mt-1 text-xs text-ink-soft">{{ $help }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="form-error">{{ $error }}</p>
    @endif
</div>
