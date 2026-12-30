<?php

namespace Tests\Unit;

use App\Helpers\Potd;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PotdTest extends TestCase
{
    public function test_it_caches_a_lightened_16_shade_grayscale_png_at_a_managed_size(): void
    {
        Storage::fake('images');
        config(['potd' => [['src' => 'archive/sample.v2.webp']]]);

        $source = imagecreatetruecolor(16, 1);

        for ($level = 0; $level < 16; $level++) {
            $shade = $level * 17;
            imagesetpixel($source, $level, 0, imagecolorallocate($source, $shade, $shade, $shade));
        }

        ob_start();
        imagepng($source);
        $sourcePng = ob_get_clean();
        imagedestroy($source);

        Storage::disk('images')->put('potd/archive/sample.v2.webp', $sourcePng);

        $result = Potd::getPotd();
        $processedBytes = Storage::disk('images')->get($result['src']);
        $processed = imagecreatefromstring($processedBytes);

        $this->assertSame('compressed/potd/archive/sample.v2.webp-eink16-fs-v2.png', $result['src']);
        $this->assertSame(16, $result['width']);
        $this->assertSame(1, $result['height']);
        $this->assertSame(16, imagecolorstotal($processed));

        $middleTone = imagecolorsforindex($processed, imagecolorat($processed, 4, 0));
        $this->assertSame($middleTone['red'], $middleTone['green']);
        $this->assertSame($middleTone['green'], $middleTone['blue']);
        $this->assertGreaterThan(68, $middleTone['red']);

        imagedestroy($processed);
    }

    public function test_it_dithers_intermediate_tones_across_neighboring_pixels(): void
    {
        Storage::fake('images');
        config(['potd' => [['src' => 'uniform.png']]]);

        $source = imagecreatetruecolor(32, 32);
        $gray = imagecolorallocate($source, 100, 100, 100);
        imagefilledrectangle($source, 0, 0, 31, 31, $gray);

        ob_start();
        imagepng($source);
        $sourcePng = ob_get_clean();
        imagedestroy($source);

        Storage::disk('images')->put('potd/uniform.png', $sourcePng);

        $result = Potd::getPotd();
        $processedBytes = Storage::disk('images')->get($result['src']);
        $processed = imagecreatefromstring($processedBytes);
        $shades = [];

        for ($y = 0; $y < imagesy($processed); $y++) {
            for ($x = 0; $x < imagesx($processed); $x++) {
                $pixel = imagecolorsforindex($processed, imagecolorat($processed, $x, $y));
                $shades[$pixel['red']] = true;
            }
        }

        $this->assertGreaterThan(1, count($shades));

        imagedestroy($processed);
    }

    public function test_daily_rotation_continues_across_new_year(): void
    {
        Storage::fake('images');
        config(['potd' => [
            ['src' => 'first.png'],
            ['src' => 'second.png'],
        ]]);

        $source = imagecreatetruecolor(1, 1);
        $gray = imagecolorallocate($source, 128, 128, 128);
        imagesetpixel($source, 0, 0, $gray);

        ob_start();
        imagepng($source);
        $sourcePng = ob_get_clean();
        imagedestroy($source);

        Storage::disk('images')->put('potd/first.png', $sourcePng);
        Storage::disk('images')->put('potd/second.png', $sourcePng);

        Carbon::setTestNow('2026-12-31 12:00:00');

        try {
            $lastDayOfYear = Potd::getPotd();
            Carbon::setTestNow('2027-01-01 12:00:00');
            $firstDayOfNextYear = Potd::getPotd();
        } finally {
            Carbon::setTestNow();
        }

        $this->assertNotSame($lastDayOfYear['src'], $firstDayOfNextYear['src']);
    }
}
