@props(['name' => 'phone', 'label' => null, 'value' => null, 'bag' => 'default', 'help' => true])
@php $format = app(\App\Settings\RegionalSettings::class)->phoneFormat(); @endphp
<x-input
    :name="$name"
    type="tel"
    :label="$label ?? __('Mobile number')"
    :value="$value"
    :bag="$bag"
    :pattern="$format->htmlPattern()"
    :placeholder="$format->placeholder()"
    :title="$format->message()"
    :inputmode="$format === \App\Enums\PhoneFormat::IndianMobile ? 'numeric' : 'tel'"
    :maxlength="$format === \App\Enums\PhoneFormat::IndianMobile ? 10 : 20"
    :autocomplete="$format === \App\Enums\PhoneFormat::IndianMobile ? 'tel-national' : 'tel'"
    :help="$help === true ? $format->message() : ($help ?: null)"
    {{ $attributes }}
/>
