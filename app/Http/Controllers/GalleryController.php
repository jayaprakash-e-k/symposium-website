<?php

namespace App\Http\Controllers;

use App\Enums\GalleryCategory;
use App\Models\GalleryImage;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function __invoke(): View
    {
        $images = GalleryImage::query()->orderBy('sort_order')->orderByDesc('id')->get()->groupBy(fn (GalleryImage $image) => $image->category->value);

        return view('gallery', [
            'photos' => $images->get(GalleryCategory::Gallery->value, collect()),
            'winners' => $images->get(GalleryCategory::Winners->value, collect()),
        ]);
    }
}
