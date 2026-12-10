<?php

namespace App\Services\Ai\Ocr;

use GdImage;

/**
 * Menyiapkan foto struk sebelum OCR (GD, tanpa layanan luar):
 * - memutar sesuai orientasi EXIF foto HP,
 * - memperbesar foto kecil (Tesseract butuh huruf ±30 px) dan mengecilkan foto raksasa,
 * - mengubah ke abu-abu, plus varian kontras dinormalisasi untuk foto gelap/pudar.
 *
 * Mengembalikan daftar file PNG sementara; pemanggil wajib menghapusnya lewat cleanup().
 */
class ReceiptImagePreparer
{
    private const MIN_WIDTH = 1400;

    private const MAX_WIDTH = 2400;

    /** @var list<string> */
    private array $files = [];

    /**
     * @return array<string, string> nama varian => path PNG (kosong bila gambar tidak bisa dibaca GD)
     */
    public function prepare(string $path): array
    {
        $image = $this->load($path);
        if (! $image) {
            return [];
        }

        $gray = $this->resize($image);
        imagefilter($gray, IMG_FILTER_GRAYSCALE);

        $normalized = $this->copy($gray);
        $this->normalize($normalized);

        return [
            'gray' => $this->save($gray),
            'normalized' => $this->save($normalized),
        ];
    }

    /** Varian abu-abu yang diputar (untuk foto yang miring 90° tanpa data EXIF). */
    public function rotated(string $preparedPath, int $degrees): ?string
    {
        $image = @imagecreatefrompng($preparedPath);
        if (! $image) {
            return null;
        }
        $rotated = imagerotate($image, $degrees, 0xFFFFFF);

        return $rotated ? $this->save($rotated) : null;
    }

    public function cleanup(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        $this->files = [];
    }

    private function load(string $path): ?GdImage
    {
        $bytes = @file_get_contents($path);
        $image = $bytes === false ? false : @imagecreatefromstring($bytes);
        if (! $image instanceof GdImage) {
            return null;
        }

        $orientation = function_exists('exif_read_data') ? (@exif_read_data($path)['Orientation'] ?? 1) : 1;
        $degrees = match ((int) $orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($degrees !== 0 && ($rotated = imagerotate($image, $degrees, 0xFFFFFF))) {
            return $rotated;
        }

        return $image;
    }

    private function resize(GdImage $image): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $target = $width < self::MIN_WIDTH ? self::MIN_WIDTH : min($width, self::MAX_WIDTH);
        $newHeight = (int) round($height * $target / $width);

        $canvas = imagecreatetruecolor($target, $newHeight);
        imagefill($canvas, 0, 0, 0xFFFFFF);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $target, $newHeight, $width, $height);

        return $canvas;
    }

    private function copy(GdImage $image): GdImage
    {
        $copy = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagecopy($copy, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

        return $copy;
    }

    /** Merentangkan histogram (abaikan 1% piksel tergelap/terterang) supaya teks pudar lebih kontras. */
    private function normalize(GdImage $image): void
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $histogram = array_fill(0, 256, 0);
        $samples = 0;
        for ($y = 0; $y < $height; $y += 4) {
            for ($x = 0; $x < $width; $x += 4) {
                $histogram[imagecolorat($image, $x, $y) & 0xFF]++;
                $samples++;
            }
        }

        [$low, $high] = [0, 255];
        for ($sum = 0, $i = 0; $i < 256; $i++) {
            if (($sum += $histogram[$i]) > $samples * 0.01) {
                $low = $i;
                break;
            }
        }
        for ($sum = 0, $i = 255; $i >= 0; $i--) {
            if (($sum += $histogram[$i]) > $samples * 0.01) {
                $high = $i;
                break;
            }
        }
        if ($high - $low < 10) {
            return;
        }

        // Kurva gamma ringan: latar kertas jadi putih, tinta jadi lebih pekat.
        $palette = [];
        for ($i = 0; $i < 256; $i++) {
            $v = (int) round(255 * (max(0, min(1, ($i - $low) / ($high - $low))) ** 1.3));
            $palette[$i] = ($v << 16) | ($v << 8) | $v;
        }
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                imagesetpixel($image, $x, $y, $palette[imagecolorat($image, $x, $y) & 0xFF]);
            }
        }
    }

    private function save(GdImage $image): string
    {
        $base = tempnam(sys_get_temp_dir(), 'kasku-ocr-');
        @unlink($base);
        $file = $base.'.png';
        imagepng($image, $file, 1);

        return $this->files[] = $file;
    }
}
