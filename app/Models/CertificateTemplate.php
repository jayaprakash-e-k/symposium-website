<?php

namespace App\Models;

use App\Enums\CertificateType;
use Database\Factories\CertificateTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * A designed certificate: a background image plus text fields placed in millimetres.
 *
 * @property list<array{content: string, x_mm: float|int, y_mm: float|int, width_mm: float|int, font: string, size_pt: float|int, bold?: bool, italic?: bool, color: string, align: string, uppercase?: bool}> $fields
 * @property array{enabled?: bool, x_mm?: float|int, y_mm?: float|int, size_mm?: float|int}|null $qr
 */
class CertificateTemplate extends Model
{
    /** @use HasFactory<CertificateTemplateFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'type', 'orientation', 'background', 'fields', 'qr', 'signatures', 'is_default', 'is_active', 'department_id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CertificateType::class,
            'fields' => 'array',
            'qr' => 'array',
            'signatures' => 'array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::updated(function (CertificateTemplate $template): void {
            $original = $template->getOriginal('background');

            if ($template->wasChanged('background') && is_string($original) && $original !== '') {
                Storage::disk('public')->delete($original);
            }
        });

        static::deleted(function (CertificateTemplate $template): void {
            if (filled($template->background)) {
                Storage::disk('public')->delete($template->background);
            }
        });

        // Only one default template per type (and department).
        static::saved(function (CertificateTemplate $template): void {
            if ($template->is_default && ($template->wasChanged('is_default') || $template->wasChanged('type') || $template->wasChanged('department_id') || $template->wasRecentlyCreated)) {
                static::query()
                    ->whereKeyNot($template->getKey())
                    ->where('type', $template->type)
                    ->where(fn (Builder $q) => $template->department_id === null ? $q->whereNull('department_id') : $q->where('department_id', $template->department_id))
                    ->update(['is_default' => false]);
            }
        });
    }

    /**
     * @param  Builder<CertificateTemplate>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return HasMany<IssuedCertificate, $this>
     */
    public function issuedCertificates(): HasMany
    {
        return $this->hasMany(IssuedCertificate::class);
    }

    /**
     * Page size in millimetres (A4).
     *
     * @return array{0: int, 1: int} [width, height]
     */
    public function pageSize(): array
    {
        return static::pageSizeFor($this->orientation);
    }

    /**
     * @return array{0: int, 1: int}
     */
    public static function pageSizeFor(?string $orientation): array
    {
        return $orientation === 'portrait' ? [210, 297] : [297, 210];
    }

    /**
     * Assign this template to an event for its type (or clear the override with null).
     */
    public static function assignToEvent(Event $event, CertificateType $type, ?CertificateTemplate $template): void
    {
        if ($template === null) {
            DB::table('event_certificate_templates')->where(['event_id' => $event->getKey(), 'type' => $type->value])->delete();

            return;
        }

        DB::table('event_certificate_templates')->updateOrInsert(
            ['event_id' => $event->getKey(), 'type' => $type->value],
            ['certificate_template_id' => $template->getKey(), 'updated_at' => now(), 'created_at' => now()],
        );
    }
}
