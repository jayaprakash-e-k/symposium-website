<x-layouts.app :title="__('Paper submission')">
    <x-page-header :title="__('Paper submission')" :subtitle="$registration->event->name.($deadline ? ' · '.__('Deadline: :date', ['date' => $deadline->format('j M Y, g:i A')]) : '')" />
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        @if ($paper)
            <div class="card mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="font-medium">{{ $paper->title }}</p>
                    <p class="text-xs text-slate-500">{{ __('Last updated :date', ['date' => $paper->updated_at->format('j M Y, g:i A')]) }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <x-status-badge :status="$paper->status" />
                    @if ($paper->file_path)
                        <a href="{{ route('papers.download', $paper) }}" class="btn-secondary">{{ __('Download file') }}</a>
                    @endif
                </div>
            </div>
        @endif

        @if ($canEdit)
            <form method="POST" action="{{ route('papers.update', $registration) }}" enctype="multipart/form-data" class="card space-y-4">
                @csrf @method('PUT')
                <x-input name="title" :label="__('Paper title')" :value="$paper?->title" required maxlength="200" />
                <x-input name="abstract" type="textarea" :label="__('Abstract')" :value="$paper?->abstract" required maxlength="5000" rows="8" />
                <x-input name="file" type="file" :label="__('Presentation / paper file')" accept=".pdf,.ppt,.pptx,.doc,.docx" :required="! $paper?->file_path" :help="__('PDF, PPT, PPTX, DOC or DOCX, up to 10 MB.').($paper?->file_path ? ' '.__('Leave empty to keep the current file.') : '')" />
                <button type="submit" class="btn-primary">{{ $paper ? __('Update submission') : __('Submit paper') }}</button>
            </form>
        @elseif (! $paper)
            <p class="card text-sm text-slate-600">{{ __('Paper submission is closed, or only your team leader can submit.') }}</p>
        @endif
    </div>
</x-layouts.app>
