<?php

namespace App\Http\Controllers;

use App\Enums\CertificateType;
use App\Models\Event;
use App\Models\IssuedCertificate;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * ZIP of every valid certificate of an event (optionally one type), for printing.
 */
class CertificateArchiveController extends Controller
{
    /** Upper bound per archive; larger events should be downloaded per type. */
    public const MAX_FILES = 500;

    public function __invoke(Request $request, Event $event, PdfService $pdf): BinaryFileResponse
    {
        abort_unless($this->currentUser($request)->can('certificates.view') && $this->currentUser($request)->canManageEvent($event), 403);

        $type = $request->validate(['type' => ['nullable', Rule::enum(CertificateType::class)]])['type'] ?? null;

        $certificates = IssuedCertificate::query()
            ->where('event_id', $event->getKey())
            ->valid()
            ->when($type, fn ($q) => $q->where('type', $type))
            ->with('template')
            ->orderBy('type')
            ->orderBy('recipient_name')
            ->limit(self::MAX_FILES)
            ->get();

        abort_if($certificates->isEmpty(), 404, __('No certificates have been issued for this event yet.'));

        @set_time_limit(600);

        $path = tempnam(sys_get_temp_dir(), 'certs');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $names = [];

        foreach ($certificates as $certificate) {
            Gate::authorize('view', $certificate);

            $name = $certificate->fileName();
            $names[$name] = ($names[$name] ?? 0) + 1;

            if ($names[$name] > 1) {
                $name = Str::beforeLast($name, '.pdf').'-'.$names[$name].'.pdf';
            }

            $zip->addFromString($name, $pdf->certificate($certificate)->output());
        }

        $zip->close();

        return response()
            ->download($path, Str::slug($event->name.' certificates'.($type ? ' '.$type : '')).'.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }
}
