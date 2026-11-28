<x-layouts.app :title="__('My events')">
    <x-page-header :title="__('My events')" />
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
        @if ($memberships->isEmpty())
            <div class="card text-center">
                <p>{{ __('You have not registered for any events yet.') }}</p>
                <a href="{{ route('events.index') }}" class="btn-primary mt-4">{{ __('Browse events') }}</a>
            </div>
        @else
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase dark:bg-slate-800/50">
                        <tr><th class="px-4 py-3">{{ __('Event') }}</th><th class="px-4 py-3">{{ __('When') }}</th><th class="px-4 py-3">{{ __('Team') }}</th><th class="px-4 py-3">{{ __('Status') }}</th><th class="px-4 py-3"><span class="sr-only">{{ __('Actions') }}</span></th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($memberships as $membership)
                            @php $reg = $membership->registration; @endphp
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $reg->event->name }}</td>
                                <td class="px-4 py-3">{{ $reg->event->starts_at?->format('j M, g:i A') }}</td>
                                <td class="px-4 py-3">{{ $reg->event->is_team ? ($reg->team_name ?: __(':n members', ['n' => $reg->members->count()])) : __('Individual') }}</td>
                                <td class="px-4 py-3"><x-status-badge :status="$reg->status" /></td>
                                <td class="px-4 py-3 text-right"><a href="{{ route('registrations.show', $reg) }}" class="text-brand hover:underline">{{ __('Details') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.app>
