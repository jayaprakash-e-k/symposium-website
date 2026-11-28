<?php

namespace App\Models;

use Database\Factories\SignatoryFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A person who signs certificates, selection letters and receipts. The signature image lives on the
 * private disk and is only ever inlined into PDFs or shown to staff through a permission-checked route.
 */
class Signatory extends Model
{
    /** @use HasFactory<SignatoryFactory> */
    use HasFactory, SoftDeletes;

    public const DISK = 'local';

    public const DIRECTORY = 'signatures';

    protected $fillable = ['name', 'designation', 'department_id', 'signature_path', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<Signatory>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<Signatory>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function label(): string
    {
        return $this->name.' — '.$this->designation;
    }

    /**
     * Active signatories for pickers: [id => "Name — Designation"].
     *
     * @return array<int, string>
     */
    public static function options(): array
    {
        return static::query()->active()->ordered()->get()
            ->mapWithKeys(fn (Signatory $signatory): array => [$signatory->getKey() => $signatory->label()])
            ->all();
    }
}
