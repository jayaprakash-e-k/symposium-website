<button type="submit" {{ $attributes->merge(['class' => 'btn-primary w-full py-2.5']) }}>
    <svg data-spinner class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"/><path fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z" class="opacity-75"/></svg>
    <span>{{ $slot }}</span>
</button>
