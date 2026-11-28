<x-layouts.app :title="__('Feedback')">
    <x-page-header :title="__('Event feedback')" :subtitle="__('Tell us how the events went. Feedback opens once an event has started.')" />
    <div class="mx-auto max-w-4xl space-y-6 px-4 py-10 sm:px-6">
        @if (! $open)
            <p class="card text-sm">{{ __('Feedback is not open yet.') }}</p>
        @else
            @forelse ($pending as $event)
                <form method="POST" action="{{ route('feedback.store', $event) }}" class="card space-y-4">
                    @csrf
                    <h2 class="text-lg font-semibold">{{ $event->name }}</h2>
                    <fieldset>
                        <legend class="form-label">{{ __('Overall rating') }}</legend>
                        <div class="flex gap-3">
                            @for ($i = 1; $i <= 5; $i++)
                                <label class="flex cursor-pointer items-center gap-1 rounded-lg border border-slate-300 px-3 py-2 has-checked:border-brand has-checked:bg-brand/10 dark:border-slate-700">
                                    <input type="radio" name="rating" value="{{ $i }}" required class="sr-only"> {{ $i }} ★
                                </label>
                            @endfor
                        </div>
                    </fieldset>
                    <x-input name="comments" type="textarea" :label="__('Comments (optional)')" maxlength="1000" rows="3" id="comments-{{ $event->id }}" />
                    <button type="submit" class="btn-primary">{{ __('Submit feedback') }}</button>
                </form>
            @empty
                <p class="card text-sm text-slate-600">{{ __('No events are awaiting your feedback.') }}</p>
            @endforelse
        @endif

        @if ($submitted->isNotEmpty())
            <section class="card">
                <h2 class="text-lg font-semibold">{{ __('Feedback you have given') }}</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($submitted as $item)
                        <li class="flex justify-between"><span>{{ $item->event->name }}</span><span>{{ str_repeat('★', $item->rating) }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts.app>
