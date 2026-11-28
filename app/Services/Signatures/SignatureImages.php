<?php

namespace App\Services\Signatures;

use App\Models\Signatory;
use App\Settings\SignatureSettings;
use Illuminate\Support\Facades\Storage;

/**
 * Resolves signatories to what PDFs print: name, designation and the signature as a data URI.
 * Signature files live on the private disk; dompdf never fetches remote or public URLs.
 */
class SignatureImages
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    public const MIME_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

    /** @var array<int, ?string> */
    private array $dataUris = [];

    public function __construct(private SignatureSettings $settings) {}

    /**
     * Inline image for one signatory, or null when the file is missing or not an image.
     */
    public function dataUri(?Signatory $signatory): ?string
    {
        if ($signatory === null) {
            return null;
        }

        return $this->dataUris[$signatory->getKey()] ??= $this->read($signatory->signature_path);
    }

    /**
     * Printable signatures for the given ids, in that order. Soft-deleted or deactivated signatories
     * still resolve so documents issued earlier keep rendering the same way.
     *
     * @param  iterable<int, int|string|null>  $ids
     * @return list<array{id: int, name: string, designation: string, image: ?string}>
     */
    public function forIds(iterable $ids): array
    {
        $ids = collect($ids)->filter(fn ($id): bool => is_numeric($id))->map(fn ($id): int => (int) $id)->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $signatories = Signatory::withTrashed()->whereKey($ids->all())->get()->keyBy('id');

        return $ids
            ->map(fn (int $id): ?Signatory => $signatories->get($id))
            ->filter()
            ->map(fn (Signatory $signatory): array => [
                'id' => $signatory->getKey(),
                'name' => $signatory->name,
                'designation' => $signatory->designation,
                'image' => $this->dataUri($signatory),
            ])
            ->values()
            ->all();
    }

    /**
     * Active signatory ids chosen for a document in Settings → Signatures.
     *
     * @return list<int>
     */
    public function configuredIds(string $document): array
    {
        $ids = match ($document) {
            'certificate' => array_slice($this->settings->certificate_signatory_ids, 0, SignatureSettings::MAX_CERTIFICATE),
            'letter' => array_slice($this->settings->letter_signatory_ids, 0, SignatureSettings::MAX_LETTER),
            'receipt' => array_filter([$this->settings->receipt_signatory_id]),
            default => [],
        };

        $active = Signatory::query()->active()->whereKey($ids)->pluck('id')->all();

        return array_values(array_filter(array_map('intval', $ids), fn (int $id): bool => in_array($id, $active, true)));
    }

    /**
     * @return list<array{id: int, name: string, designation: string, image: ?string}>
     */
    public function forDocument(string $document): array
    {
        return $this->forIds($this->configuredIds($document));
    }

    private function read(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $disk = Storage::disk(Signatory::DISK);

        if (! $disk->exists($path) || $disk->size($path) > self::MAX_BYTES) {
            return null;
        }

        $contents = (string) $disk->get($path);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents) ?: '';

        if (! in_array($mime, self::MIME_TYPES, true) || @getimagesizefromstring($contents) === false) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }
}
