@php
    use App\Services\Reports\PdfChart;
    /** @var array $chart */
    $max = PdfChart::max($chart);
    $multi = count($chart['series']) > 1;
@endphp
<div class="chart">
    <h2 class="section">{{ $chart['title'] }}</h2>
    @if (PdfChart::isEmpty($chart))
        <p class="muted">{{ __('Nothing to chart for the selected filters.') }}</p>
    @elseif ($chart['type'] === 'line')
        <img src="{{ PdfChart::lineSvgDataUri($chart, $colors, $landscape ? 1000 : 700) }}" style="width: 100%;" alt="{{ $chart['title'] }}">
    @else
        @php $labels = array_slice($chart['labels'], 0, 15, true); @endphp
        <table class="bars">
            @foreach ($labels as $i => $label)
                @foreach ($chart['series'] as $si => $series)
                    @php $v = $series['values'][$i] ?? 0; $pct = max(0.5, round($v / $max * 100, 1)); @endphp
                    <tr>
                        <td class="bar-label">{{ $si === 0 ? \Illuminate\Support\Str::limit($label, 38) : '' }}</td>
                        <td class="bar-track"><div class="bar-fill" style="width: {{ $pct }}%; background: {{ $colors[$si % count($colors)] }};"></div></td>
                        <td class="bar-value">{{ PdfChart::format($chart, $v) }}</td>
                    </tr>
                @endforeach
            @endforeach
        </table>
        @if (count($chart['labels']) > count($labels))
            <p class="muted" style="font-size: 9px; margin: 3px 0 0;">{{ __('Showing the first :n of :total. See the table below for everything.', ['n' => count($labels), 'total' => count($chart['labels'])]) }}</p>
        @endif
    @endif
    @if ($multi && ! PdfChart::isEmpty($chart))
        <p class="legend">
            @foreach ($chart['series'] as $si => $series)
                <span class="swatch" style="background: {{ $colors[$si % count($colors)] }};">&nbsp;&nbsp;&nbsp;</span> {{ $series['label'] }}&nbsp;&nbsp;&nbsp;
            @endforeach
        </p>
    @endif
</div>
