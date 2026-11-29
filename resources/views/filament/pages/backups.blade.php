<x-filament-panels::page>
    @php($summary = $this->summary)

    <div class="grid gap-4 md:grid-cols-3">
        <x-filament::section>
            <p class="text-sm text-gray-600 dark:text-gray-400">Last backup</p>
            <p class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ $summary['last'] ?? 'None yet' }}</p>
            @if ($summary['running'])
                <x-filament::badge color="info" icon="heroicon-m-arrow-path" class="mt-2">Backup running…</x-filament::badge>
            @endif
        </x-filament::section>

        <x-filament::section>
            <p class="text-sm text-gray-600 dark:text-gray-400">Health</p>
            <div class="mt-2">
                @if ($summary['healthy'])
                    <x-filament::badge color="success" icon="heroicon-m-check-circle">Healthy</x-filament::badge>
                @else
                    <x-filament::badge color="danger" icon="heroicon-m-exclamation-triangle">Needs attention</x-filament::badge>
                @endif
            </div>
        </x-filament::section>

        <x-filament::section>
            <p class="text-sm text-gray-600 dark:text-gray-400">Schedule</p>
            <p class="mt-1 text-sm font-medium text-gray-950 dark:text-white">
                {{ $summary['enabled'] ? 'Every day at '.$summary['schedule'] : 'Automatic backups are off' }}
            </p>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Saved to: {{ implode(', ', $summary['destinations']) }}</p>
        </x-filament::section>
    </div>

    @if ($summary['problems'] !== [])
        <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="warning" heading="Problems">
            <ul class="list-disc space-y-1 ps-5 text-sm text-gray-700 dark:text-gray-300">
                @foreach ($summary['problems'] as $problem)
                    <li>{{ $problem }}</li>
                @endforeach
            </ul>
        </x-filament::section>
    @endif

    {{ $this->table }}
</x-filament-panels::page>
