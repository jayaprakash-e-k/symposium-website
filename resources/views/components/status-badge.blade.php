@props(['status'])
@php
    $colors = [
        'success' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200',
        'warning' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200',
        'danger' => 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-200',
        'info' => 'bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-200',
        'primary' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/50 dark:text-indigo-200',
        'gray' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'badge '.($colors[$status->getColor()] ?? $colors['gray'])]) }}>{{ $status->getLabel() }}</span>
