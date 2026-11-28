<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\Result\ResultInterface;
use Endroid\QrCode\Writer\SvgWriter;

/**
 * QR code generation (endroid/qr-code v6). Medium error correction so printed codes survive wear.
 */
class QrCodeService
{
    public function svg(string $data, int $size = 320, ?string $color = null): string
    {
        return $this->build(new SvgWriter, $data, $size, $color, [SvgWriter::WRITER_OPTION_EXCLUDE_XML_DECLARATION => true])->getString();
    }

    public function png(string $data, int $size = 600, ?string $color = null): string
    {
        return $this->build(new PngWriter, $data, $size, $color)->getString();
    }

    public function pngDataUri(string $data, int $size = 600, ?string $color = null): string
    {
        return $this->build(new PngWriter, $data, $size, $color)->getDataUri();
    }

    public function svgDataUri(string $data, int $size = 320, ?string $color = null): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->svg($data, $size, $color));
    }

    /**
     * @param  array<string, mixed>  $writerOptions
     */
    private function build(PngWriter|SvgWriter $writer, string $data, int $size, ?string $color, array $writerOptions = []): ResultInterface
    {
        return (new Builder(
            writer: $writer,
            writerOptions: $writerOptions,
            data: $data,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: max(64, min($size, 2000)),
            margin: 12,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            foregroundColor: $this->color($color),
        ))->build();
    }

    /**
     * Dark enough foreground for reliable scanning; falls back to black for invalid or light colours.
     */
    private function color(?string $hex): Color
    {
        if (! is_string($hex) || preg_match('/^#([0-9a-fA-F]{6})$/', $hex) !== 1) {
            return new Color(0, 0, 0);
        }

        [$r, $g, $b] = array_map(fn (string $pair): int => intval($pair, 16), str_split(substr($hex, 1), 2));
        $luminance = (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) / 255;

        return $luminance > 0.45 ? new Color(0, 0, 0) : new Color($r, $g, $b);
    }
}
