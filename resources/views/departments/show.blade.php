@php $color = \App\Support\Branding::color($department->color, '#4f46e5'); @endphp
<x-layouts.app :title="$department->name" :description="$department->description" :schema="[app(\App\Support\Seo::class)->breadcrumbs([[__('Home'), route('home')], [$department->name, route('departments.show', $department)]])]">
    <x-page-header :eyebrow="$department->short_name.' / '.__('Department')" :title="$department->name" :subtitle="$department->description">
        <span class="mt-8 block h-1.5 w-24 rounded-full" style="background: {{ $color }}"></span>
    </x-page-header>
    <div class="mx-auto grid max-w-7xl gap-12 px-4 py-16 sm:px-8 md:grid-cols-12">
        <aside class="space-y-6 md:col-span-3">
            @if ($department->head_name)
                <div><p class="eyebrow">{{ __('Head of department') }}</p><p class="mt-1">{{ $department->head_name }}</p></div>
            @endif
            @if ($department->contact_email)
                <div><p class="eyebrow">{{ __('Email') }}</p><a class="link-underline mt-1 inline-block" href="mailto:{{ $department->contact_email }}">{{ $department->contact_email }}</a></div>
            @endif
            @if ($department->contact_phone)
                <div><p class="eyebrow">{{ __('Phone') }}</p><a class="link-underline mt-1 inline-block" href="tel:{{ $department->contact_phone }}">{{ $department->contact_phone }}</a></div>
            @endif
        </aside>
        <div class="md:col-span-9">
            @if ($events->isEmpty())
                <p class="text-ink-soft">{{ __('Events will be announced soon.') }}</p>
            @else
                <div class="grid gap-6 sm:grid-cols-2">
                    @foreach ($events as $event)
                        @include('events.partials.card', ['event' => $event])
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
