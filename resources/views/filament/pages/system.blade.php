@php $update = $this->update; @endphp
<x-filament-panels::page>
    @if ($this->canSeeHealth())
        @php $health = $this->health; @endphp
        <x-filament::section icon="heroicon-o-heart" id="health">
            <x-slot name="heading">{{ __('Health') }}</x-slot>
            <x-slot name="description">{{ __('The same checks uptime monitors see at /health.') }}</x-slot>
            <x-slot name="afterHeader">
                <x-filament::badge :color="match ($health['status']) { 'ok' => 'success', 'degraded' => 'warning', default => 'danger' }" size="lg">
                    {{ match ($health['status']) { 'ok' => __('Healthy'), 'degraded' => __('Needs attention'), default => __('Down') } }}
                </x-filament::badge>
            </x-slot>
            <x-health-checks :checks="$health['checks']" />
        </x-filament::section>
    @endif

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Updates --}}
        <x-filament::section class="lg:col-span-3" icon="heroicon-o-arrow-up-circle">
            <x-slot name="heading">{{ __('Updates') }}</x-slot>
            <x-slot name="description">
                @if ($update['repository'])
                    {{ __('Releases from :repo', ['repo' => $update['repository']]) }} · {{ __('checked :when', ['when' => \Carbon\Carbon::parse($update['checked_at'])->diffForHumans()]) }}
                @else
                    {{ __('Release checks') }}
                @endif
            </x-slot>
            <x-slot name="afterHeader">{{ $this->checkNowAction }}</x-slot>

            @switch($update['status'])
                @case('not_configured')
                    <div class="space-y-2 text-sm text-gray-600 dark:text-gray-300">
                        <p>{{ __('Set the GitHub repository of the open-source project in your .env file to check for new releases:') }}</p>
                        <pre class="overflow-x-auto rounded-lg bg-gray-950 px-4 py-3 font-mono text-xs text-gray-100">UPDATE_REPOSITORY=owner/repository</pre>
                        <p>{{ __('Then run “Clear all caches” below.') }}</p>
                    </div>
                    @break

                @case('unreachable')
                    <div class="flex items-start gap-3 text-sm text-danger-600 dark:text-danger-400">
                        <x-filament::icon icon="heroicon-o-exclamation-triangle" class="mt-0.5 h-5 w-5 shrink-0" />
                        <p>{{ $update['error'] ?? __('Could not check for updates.') }}</p>
                    </div>
                    @break

                @case('up_to_date')
                    <div class="flex items-center gap-3 text-sm">
                        <x-filament::icon icon="heroicon-o-check-badge" class="h-6 w-6 text-success-600 dark:text-success-400" />
                        <p>{{ __('You are on the latest version (:v).', ['v' => $update['current']]) }}</p>
                    </div>
                    @break

                @case('update_available')
                    <div class="space-y-5">
                        <div class="flex flex-wrap items-center gap-3">
                            <x-filament::badge color="success" size="lg">{{ $update['latest'] }}</x-filament::badge>
                            <span class="text-sm text-gray-500 dark:text-gray-400">{{ __('installed: :v', ['v' => $update['current']]) }}@if ($update['published_at']) · {{ __('released :d', ['d' => \Carbon\Carbon::parse($update['published_at'])->toFormattedDateString()]) }}@endif</span>
                            @if ($update['url'])
                                <x-filament::link :href="$update['url']" target="_blank" rel="noopener noreferrer" icon="heroicon-m-arrow-top-right-on-square" icon-position="after">{{ __('View release') }}</x-filament::link>
                            @endif
                        </div>

                        @if (filled(strip_tags($update['notes_html'] ?? '')))
                            <div class="prose prose-sm max-h-72 max-w-none overflow-y-auto rounded-lg border border-gray-200 p-4 dark:prose-invert dark:border-white/10">{!! $update['notes_html'] !!}</div>
                        @endif

                        <div>
                            <p class="text-sm font-medium text-gray-950 dark:text-white">{{ __('How to update') }}</p>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Back up the database and storage first, then run these on the server from the project folder:') }}</p>
                            <div class="mt-3 space-y-2" x-data>
                                @foreach ($this->updateSteps($update['latest']) as $i => $step)
                                    <div class="flex items-center gap-2">
                                        <span class="w-5 text-right font-mono text-xs text-gray-400">{{ $i + 1 }}</span>
                                        <code class="flex-1 overflow-x-auto rounded-md bg-gray-950 px-3 py-2 font-mono text-xs whitespace-nowrap text-gray-100">{{ $step }}</code>
                                        <x-filament::icon-button icon="heroicon-o-clipboard-document" color="gray" size="sm" :label="__('Copy')"
                                            x-on:click="window.navigator.clipboard.writeText(@js($step)); $tooltip('{{ __('Copied') }}', { timeout: 1200 })" />
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @break
            @endswitch
        </x-filament::section>

        {{-- Environment --}}
        <x-filament::section class="lg:col-span-2" icon="heroicon-o-server">
            <x-slot name="heading">{{ __('Environment') }}</x-slot>
            <dl class="divide-y divide-gray-100 text-sm dark:divide-white/5">
                @foreach ($this->environment as $row)
                    <div class="flex items-start justify-between gap-4 py-2">
                        <dt class="text-gray-500 dark:text-gray-400">{{ $row['label'] }}</dt>
                        <dd @class(['text-right font-medium', 'text-danger-600 dark:text-danger-400' => $row['warning'] ?? false, 'text-gray-950 dark:text-white' => ! ($row['warning'] ?? false)])>
                            {{ $row['value'] }}
                            @if (($row['warning'] ?? false) && $row['label'] === 'Debug mode')
                                <span class="block text-xs font-normal">{{ __('Turn APP_DEBUG off in production.') }}</span>
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </x-filament::section>
    </div>

    {{-- Maintenance --}}
    <x-filament::section icon="heroicon-o-command-line">
        <x-slot name="heading">{{ __('Maintenance') }}</x-slot>
        <x-slot name="description">{{ __('Each task runs a fixed artisan command and is logged with your account.') }}</x-slot>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->commands as $key => $command)
                <div class="flex flex-col justify-between gap-3 rounded-xl border border-gray-200 p-4 dark:border-white/10">
                    <div class="flex items-start gap-3">
                        <x-filament::icon :icon="$command['icon']" @class(['h-5 w-5 shrink-0', 'text-danger-500' => $command['destructive'], 'text-gray-400' => ! $command['destructive']]) />
                        <div>
                            <p class="text-sm font-medium text-gray-950 dark:text-white">{{ $command['label'] }}</p>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $command['description'] }}</p>
                            <code class="mt-2 inline-block font-mono text-[11px] text-gray-400">php artisan {{ $command['command'] }}{{ $command['arguments'] ? ' '.implode(' ', array_keys($command['arguments'])) : '' }}</code>
                        </div>
                    </div>
                    <div>{{ ($this->runCommandAction)(['key' => $key])->label(__('Run'))->size('sm') }}</div>
                </div>
            @endforeach
        </div>

        @if ($lastRun)
            <div class="mt-6">
                <p class="text-sm font-medium text-gray-950 dark:text-white">{{ __('Output — :label', ['label' => $lastRun['label']]) }}
                    <x-filament::badge :color="$lastRun['exit_code'] === 0 ? 'success' : 'danger'" class="ms-2 inline-flex">{{ __('exit :code', ['code' => $lastRun['exit_code']]) }}</x-filament::badge>
                </p>
                <pre class="mt-2 max-h-72 overflow-auto rounded-lg bg-gray-950 p-4 font-mono text-xs whitespace-pre-wrap text-gray-100">{{ $lastRun['output'] }}</pre>
            </div>
        @endif
    </x-filament::section>

</x-filament-panels::page>
