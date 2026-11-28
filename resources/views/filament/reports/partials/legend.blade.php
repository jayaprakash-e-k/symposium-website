@if (count($series) > 1)
    <figcaption class="mt-4 flex flex-wrap gap-4 text-xs text-gray-500 dark:text-gray-400">
        @foreach ($series as $si => $s)
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background: {{ $palette[$si % 5] }}"></span>{{ $s['label'] }}</span>
        @endforeach
    </figcaption>
@endif
