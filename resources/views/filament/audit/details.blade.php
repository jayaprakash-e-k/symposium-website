@php
    $format = function (mixed $value): string {
        if ($value === null || $value === '') {
            return '—';
        }
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }

        return (string) $value;
    };
@endphp
<div class="space-y-6 text-sm">
    @if ($subjectLabel || $activity->subject_type)
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Record</p>
            <p class="mt-1 text-gray-950 dark:text-white">
                {{ $subjectType }}
                @if ($subjectLabel)
                    ·
                    @if ($subjectUrl)
                        <a href="{{ $subjectUrl }}" class="font-medium text-primary-600 hover:underline dark:text-primary-400">{{ $subjectLabel }}</a>
                    @else
                        {{ $subjectLabel }}
                    @endif
                @endif
            </p>
        </div>
    @endif

    @if ($changes !== [])
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Changes</p>
            <div class="mt-2 overflow-hidden rounded-lg ring-1 ring-gray-950/5 dark:ring-white/10">
                <table class="w-full table-fixed divide-y divide-gray-200 text-left dark:divide-white/5">
                    <thead class="bg-gray-50 dark:bg-white/5">
                        <tr>
                            <th class="w-1/4 px-3 py-2 font-medium text-gray-700 dark:text-gray-200">Field</th>
                            <th class="px-3 py-2 font-medium text-gray-700 dark:text-gray-200">Before</th>
                            <th class="px-3 py-2 font-medium text-gray-700 dark:text-gray-200">After</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                        @foreach ($changes as $row)
                            <tr class="align-top">
                                <td class="px-3 py-2 font-medium text-gray-950 dark:text-white">{{ \Illuminate\Support\Str::headline($row['key']) }}</td>
                                <td class="px-3 py-2"><pre class="whitespace-pre-wrap break-words font-mono text-xs text-rose-700 dark:text-rose-300">{{ $format($row['old']) }}</pre></td>
                                <td class="px-3 py-2"><pre class="whitespace-pre-wrap break-words font-mono text-xs text-emerald-700 dark:text-emerald-300">{{ $format($row['new']) }}</pre></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($extra !== [])
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Context</p>
            <dl class="mt-2 grid grid-cols-3 gap-x-3 gap-y-1.5">
                @foreach ($extra as $key => $value)
                    <dt class="text-gray-500 dark:text-gray-400">{{ \Illuminate\Support\Str::headline((string) $key) }}</dt>
                    <dd class="col-span-2 break-words text-gray-950 dark:text-white">{{ $format($value) }}</dd>
                @endforeach
            </dl>
        </div>
    @endif
</div>
