<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

class Potd {
    private const MAX_HEIGHT = 800;

    private const GAMMA = 0.75;

    public static function getPotd(): array
    {
        $items = config('potd');

        if (! is_array($items) || $items === []) {
            throw new RuntimeException('No picture-of-the-day images are configured.');
        }

        $todayDate = now(config('app.timezone'))->startOfDay();
        $epoch = $todayDate->copy()->setDate(1970, 1, 1);
        $daysSinceEpoch = (int) $epoch->diff($todayDate)->format('%r%a');
        $index = (($daysSinceEpoch % count($items)) + count($items)) % count($items);
        $today = $items[$index];

        $sourcePath = 'potd/' . $today['src'];
        $compressedPath = 'compressed/potd/' . $today['src'] . '-eink16-fs-v2.png';

        $compressed = Storage::disk('images')->get($compressedPath);

        if ($compressed === null) {
            $file = Storage::disk('images')->get($sourcePath);

            if ($file === null) {
                throw new RuntimeException("Picture-of-the-day source image not found: {$sourcePath}");
            }

            $compressed = self::toEinkPng($file);

            if (! Storage::disk('images')->put($compressedPath, $compressed)) {
                throw new RuntimeException("Unable to cache picture-of-the-day image: {$compressedPath}");
            }
        }

        $dimensions = getimagesizefromstring($compressed);

        if ($dimensions === false) {
            throw new RuntimeException("Unable to read processed picture-of-the-day image: {$compressedPath}");
        }

        return [
            'src' => $compressedPath,
            'width' => $dimensions[0],
            'height' => $dimensions[1],
            'artist' => $today['artist'] ?? null,
            'title' => $today['title'] ?? null,
            'year' => $today['year'] ?? null,
        ];
    }

    private static function toEinkPng(string $file): string
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('The GD extension is required to process picture-of-the-day images.');
        }

        $source = imagecreatefromstring($file);

        if ($source === false) {
            throw new RuntimeException('Unable to decode the picture-of-the-day source image with GD.');
        }

        $resized = null;
        $palette = null;

        try {
            $sourceWidth = imagesx($source);
            $sourceHeight = imagesy($source);
            $height = min(self::MAX_HEIGHT, $sourceHeight);
            $width = max(1, (int) round($sourceWidth * $height / $sourceHeight));

            $resized = imagecreatetruecolor($width, $height);

            if ($resized === false) {
                throw new RuntimeException('Unable to allocate a resized picture-of-the-day image.');
            }

            if (! imagealphablending($resized, true)) {
                throw new RuntimeException('Unable to set the resized image blending mode.');
            }

            $white = imagecolorallocate($resized, 255, 255, 255);

            if ($white === false || ! imagefill($resized, 0, 0, $white)) {
                throw new RuntimeException('Unable to initialize the resized picture-of-the-day image.');
            }

            if (! imagecopyresampled($resized, $source, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight)) {
                throw new RuntimeException('Unable to resize the picture-of-the-day source image.');
            }

            $palette = imagecreate($width, $height);

            if ($palette === false) {
                throw new RuntimeException('Unable to allocate the 16-shade grayscale image.');
            }

            $shades = [];

            for ($level = 0; $level < 16; $level++) {
                $shade = (int) round($level * 255 / 15);
                $color = imagecolorallocate($palette, $shade, $shade, $shade);

                if ($color === false) {
                    throw new RuntimeException('Unable to allocate a grayscale palette color.');
                }

                $shades[] = $color;
            }

            // Serpentine Floyd-Steinberg spreads quantization error without a strong directional bias.
            $currentErrors = array_fill(0, $width, 0.0);

            for ($y = 0; $y < $height; $y++) {
                $nextErrors = array_fill(0, $width, 0.0);
                $direction = $y % 2 === 0 ? 1 : -1;
                $startX = $direction === 1 ? 0 : $width - 1;
                $endX = $direction === 1 ? $width : -1;

                for ($x = $startX; $x !== $endX; $x += $direction) {
                    $color = imagecolorat($resized, $x, $y);

                    if ($color === false) {
                        throw new RuntimeException('Unable to read a pixel from the resized image.');
                    }

                    $red = ($color >> 16) & 0xff;
                    $green = ($color >> 8) & 0xff;
                    $blue = $color & 0xff;
                    $luminance = (0.2126 * $red + 0.7152 * $green + 0.0722 * $blue) / 255;
                    $lightened = 255 * ($luminance ** self::GAMMA);
                    $adjusted = min(255, max(0, $lightened + $currentErrors[$x]));
                    $level = max(0, min(15, (int) round($adjusted / 17)));

                    if (! imagesetpixel($palette, $x, $y, $shades[$level])) {
                        throw new RuntimeException('Unable to write a pixel in the grayscale image.');
                    }

                    $error = $adjusted - $level * 17;
                    $nextX = $x + $direction;

                    if ($nextX >= 0 && $nextX < $width) {
                        $currentErrors[$nextX] += $error * 7 / 16;
                    }

                    if ($y + 1 < $height) {
                        $previousX = $x - $direction;

                        if ($previousX >= 0 && $previousX < $width) {
                            $nextErrors[$previousX] += $error * 3 / 16;
                        }

                        $nextErrors[$x] += $error * 5 / 16;

                        if ($nextX >= 0 && $nextX < $width) {
                            $nextErrors[$nextX] += $error / 16;
                        }
                    }
                }

                $currentErrors = $nextErrors;
            }

            ob_start();
            try {
                $written = imagepng($palette, null, 9);
                $png = ob_get_contents();
            } finally {
                ob_end_clean();
            }

            if (! $written || $png === false || $png === '') {
                throw new RuntimeException('Unable to encode the grayscale image as PNG.');
            }

            return $png;
        } finally {
            imagedestroy($source);

            if ($resized instanceof \GdImage) {
                imagedestroy($resized);
            }

            if ($palette instanceof \GdImage) {
                imagedestroy($palette);
            }
        }
    }
}
