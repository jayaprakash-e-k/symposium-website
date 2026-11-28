<?php

namespace Tests\Feature\Public;

use App\Support\ResponsiveImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResponsiveImageTest extends TestCase
{
    use RefreshDatabase;

    private function photo(string $path, int $width, int $height): void
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 120, 40));
        ob_start();
        imagejpeg($image, null, 90);
        Storage::disk('public')->put($path, (string) ob_get_clean());
        imagedestroy($image);
    }

    public function test_large_images_get_smaller_webp_copies_and_a_srcset(): void
    {
        Storage::fake('public');
        $this->photo('gallery/big.jpg', 1600, 900);

        $url = ResponsiveImage::url('gallery/big.jpg', 640);
        $variant = ResponsiveImage::variantPath('gallery/big.jpg', 640);

        $this->assertStringEndsWith($variant, (string) $url);
        Storage::disk('public')->assertExists($variant);
        $this->assertSame(640, getimagesize(Storage::disk('public')->path($variant))[0] ?? null);

        $srcset = (string) ResponsiveImage::srcset('gallery/big.jpg', [480, 800, 2000]);
        $this->assertStringContainsString(' 480w', $srcset);
        $this->assertStringContainsString(' 800w', $srcset);
        $this->assertStringNotContainsString(' 2000w', $srcset);
        $this->assertStringEndsWith('gallery/big.jpg 1600w', $srcset);
    }

    public function test_small_missing_and_non_raster_images_fall_back_to_the_original(): void
    {
        Storage::fake('public');
        $this->photo('gallery/small.jpg', 300, 200);
        Storage::disk('public')->put('branding/logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');

        $this->assertStringEndsWith('gallery/small.jpg', (string) ResponsiveImage::url('gallery/small.jpg', 640));
        $this->assertNull(ResponsiveImage::srcset('gallery/small.jpg', [480, 800]));
        $this->assertStringEndsWith('branding/logo.svg', (string) ResponsiveImage::url('branding/logo.svg', 200));
        $this->assertNull(ResponsiveImage::srcset('branding/logo.svg', [200]));
        $this->assertNull(ResponsiveImage::url(null, 200));
        $this->assertNull(ResponsiveImage::srcset('missing.jpg', [200]));
        $this->assertSame([], Storage::disk('public')->allFiles(ResponsiveImage::DIRECTORY));
    }

    public function test_a_replaced_file_gets_new_copies(): void
    {
        Storage::fake('public');
        $this->photo('gallery/photo.jpg', 1200, 800);
        $first = ResponsiveImage::variantPath('gallery/photo.jpg', 600);

        touch(Storage::disk('public')->path('gallery/photo.jpg'), time() + 60);
        clearstatcache();

        $this->assertNotSame($first, ResponsiveImage::variantPath('gallery/photo.jpg', 600));
    }
}
