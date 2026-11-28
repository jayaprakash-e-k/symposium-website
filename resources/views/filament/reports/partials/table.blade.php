@php
    $limit = 100;
    $rows = $table['rows'];
@endphp
<x-filament::section :heading="$table['title']" compact collapsible>
    @if (count($rows) === 0)
        <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ $table['empty'] }}</p>
    @else
        <div class="-mx-4 overflow-x-auto sm:-mx-6">
            <table class="w-full min-w-max divide-y divide-gray-200 text-start text-sm dark:divide-white/5">
                <thead class="bg-gray-50 dark:bg-white/5">
                    <tr>
                        @foreach ($table['columns'] as $i => $column)
                            <th @class(['px-4 py-2.5 text-xs font-medium tracking-wide text-gray-500 uppercase sm:first:ps-6 sm:last:pe-6 dark:text-gray-400', 'text-start' => $i === 0, 'text-end' => $i > 0])>{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                    @foreach (array_slice($rows, 0, $limit) as $row)
                        <tr class="hover:bg-gray-50 dark:hover:bg-white/5">
                            @foreach ($row as $i => $cell)
                                <td @class(['px-4 py-2.5 sm:first:ps-6 sm:last:pe-6', 'text-start font-medium text-gray-950 dark:text-white max-w-xs truncate' => $i === 0, 'text-end text-gray-700 tabular-nums dark:text-gray-300' => $i > 0]) @if ($i === 0) title="{{ $cell }}" @endif>{{ $cell ?? '—' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if (count($rows) > $limit)
            <p class="mt-3 text-xs text-gray-500">{{ __('Showing :n of :total rows. Export to see all.', ['n' => $limit, 'total' => count($rows)]) }}</p>
        @endif
    @endif
</x-filament::section>
