@php $status = in_array(session('status'), ['profile-information-updated', 'password-updated'], true) ? null : session('status'); @endphp
@if ($status || session('error') || $errors->has('general'))
    <div class="mx-auto mt-6 max-w-7xl px-4 sm:px-6" role="status">
        @if ($status)
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ $status }}</div>
        @endif
        @if (session('error') || $errors->has('general'))
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">{{ session('error') ?? $errors->first('general') }}</div>
        @endif
    </div>
@endif
