<x-layouts.app :schema="$schema">
    @foreach ($sections as $section)
        @if (view()->exists('home.sections.'.$section))
            @include('home.sections.'.$section, ['number' => $numbers[$section] ?? null])
        @endif
    @endforeach
</x-layouts.app>
