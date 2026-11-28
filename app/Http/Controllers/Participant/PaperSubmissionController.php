<?php

namespace App\Http\Controllers\Participant;

use App\Enums\PaperStatus;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaperSubmissionRequest;
use App\Models\EventRegistration;
use App\Models\PaperSubmission;
use App\Services\PdfService;
use App\Settings\ScheduleSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaperSubmissionController extends Controller
{
    public function edit(Request $request, EventRegistration $registration, ScheduleSettings $schedule): View
    {
        Gate::authorize('view', $registration);
        abort_unless($registration->event->accepts_papers, 404);

        return view('participant.papers.edit', [
            'registration' => $registration->load('event', 'paperSubmission'),
            'paper' => $registration->paperSubmission,
            'canEdit' => $registration->isLedBy($this->currentParticipant($request))
                && $schedule->paperSubmissionIsOpen()
                && ($registration->paperSubmission === null || $registration->paperSubmission->status === PaperStatus::Pending),
            'deadline' => $schedule->paper_submission_deadline,
        ]);
    }

    public function update(PaperSubmissionRequest $request, EventRegistration $registration, ScheduleSettings $schedule): RedirectResponse
    {
        abort_unless($registration->event->accepts_papers, 404);

        if (! $registration->isLedBy($this->currentParticipant($request))) {
            abort(403);
        }

        if (! $schedule->paperSubmissionIsOpen()) {
            throw new DomainRuleException('The paper submission deadline has passed.');
        }

        $paper = $registration->paperSubmission ?? new PaperSubmission([
            'event_registration_id' => $registration->getKey(),
            'event_id' => $registration->event_id,
        ]);

        if ($paper->exists) {
            Gate::authorize('update', $paper);
        }

        $paper->fill($request->safe()->only(['title', 'abstract']));

        if ($file = $request->file('file')) {
            $oldPath = $paper->file_path;

            // Private disk, random name: never web-accessible, never guessable.
            $paper->fill([
                'file_path' => $file->store('papers/'.$registration->event_id, 'local'),
                'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);

            if ($oldPath) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        $paper->save();

        return redirect()->route('papers.edit', $registration)->with('status', __('Your paper has been saved.'));
    }

    public function download(PaperSubmission $paper): StreamedResponse
    {
        Gate::authorize('download', $paper);
        abort_if($paper->file_path === null || ! Storage::disk('local')->exists($paper->file_path), 404);

        $extension = pathinfo((string) $paper->original_name, PATHINFO_EXTENSION) ?: 'pdf';

        return Storage::disk('local')->download($paper->file_path, Str::slug($paper->title).'.'.$extension);
    }

    /**
     * Selection letter PDF for a selected paper (team members only).
     */
    public function selectionLetter(PaperSubmission $paper, PdfService $pdf): Response
    {
        Gate::authorize('selectionLetter', $paper);

        return $pdf->paperSelectionLetter($paper)->download(PdfService::selectionLetterFilename($paper));
    }
}
