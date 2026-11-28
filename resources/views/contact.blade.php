<x-layouts.app :title="__('Contact')">
    <x-page-header :title="__('Contact us')" :subtitle="__('Questions about events, registration or payments? We are happy to help.')" />
    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-3">
        <div class="card space-y-4 text-sm">
            <h2 class="text-lg font-semibold">{{ __('Reach us') }}</h2>
            @if ($branding->college_address)
                <p class="whitespace-pre-line">{{ $branding->college_name }}<br>{{ $branding->college_address }}</p>
            @endif
            @if ($contact->email)
                <p><a class="text-brand hover:underline" href="mailto:{{ $contact->email }}">{{ $contact->email }}</a></p>
            @endif
            @foreach (array_merge($contact->faculty_coordinators, $contact->student_coordinators) as $person)
                <p>{{ $person['name'] ?? '' }} @if (! empty($person['phone']))— {{ $person['phone'] }}@endif</p>
            @endforeach
        </div>
        <form method="POST" action="{{ route('contact.store') }}" class="card space-y-4 lg:col-span-2">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="name" :label="__('Your name')" required maxlength="120" autocomplete="name" />
                <x-input name="email" type="email" :label="__('Email')" required maxlength="150" autocomplete="email" />
            </div>
            <x-input name="subject" :label="__('Subject')" required maxlength="150" />
            <x-input name="message" type="textarea" :label="__('Message')" required maxlength="3000" rows="6" />
            <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <button type="submit" class="btn-primary">{{ __('Send message') }}</button>
        </form>
    </div>
</x-layouts.app>
