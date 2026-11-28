<?php

namespace App\Models;

use App\Enums\GalleryCategory;
use App\Support\Branding;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class GalleryImage extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = ['path', 'category', 'caption', 'sort_order'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['category' => GalleryCategory::class];
    }

    protected static function booted(): void
    {
        static::deleted(fn (GalleryImage $image) => Storage::disk('public')->delete($image->path));
    }

    public function url(): string
    {
        return Branding::url($this->path) ?? '';
    }
}
