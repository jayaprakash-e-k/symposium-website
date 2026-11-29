<x-filament-widgets::widget>
    <x-filament::section icon="heroicon-o-heart" compact>
        <x-slot name="heading">{{ __('System health') }}</x-slot>
        <x-slot name="afterHeader">
            <x-filament::badge :color="match ($status) { 'ok' => 'success', 'degraded' => 'warning', default => 'danger' }">
                {{ match ($status) { 'ok' => __('Healthy'), 'degraded' => __('Needs attention'), default => __('Down') } }}
            </x-filament::badge>
        </x-slot>

        <x-health-checks :checks="$checks" :only-problems="true" />

        @if ($systemUrl || ($backupsUrl && collect($checks)->contains(fn ($c) => $c['key'] === 'backups' && $c['status'] !== 'ok')))
            <div class="mt-3 flex flex-wrap gap-4 text-sm">
                @if ($systemUrl)
                    <x-filament::link :href="$systemUrl" icon="heroicon-m-arrow-right" icon-position="after">{{ __('All checks') }}</x-filament::link>
                @endif
                @if ($backupsUrl && collect($checks)->contains(fn ($c) => $c['key'] === 'backups' && $c['status'] !== 'ok'))
                    <x-filament::link :href="$backupsUrl" icon="heroicon-m-arrow-right" icon-position="after">{{ __('Backups') }}</x-filament::link>
                @endif
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
