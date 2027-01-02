<?php
// Draws the CAPTCHA as a PNG picture, without needing any extra PHP library.
// Look-alike characters (0/O, 1/I, 5/S, 2/Z, 8/B) are left out.

const CAPTCHA_SHAPES = [
    'A' => ['01110','10001','10001','11111','10001','10001','10001'],
    'C' => ['01110','10001','10000','10000','10000','10001','01110'],
    'E' => ['11111','10000','10000','11110','10000','10000','11111'],
    'F' => ['11111','10000','10000','11110','10000','10000','10000'],
    'H' => ['10001','10001','10001','11111','10001','10001','10001'],
    'K' => ['10001','10010','10100','11000','10100','10010','10001'],
    'L' => ['10000','10000','10000','10000','10000','10000','11111'],
    'N' => ['10001','11001','10101','10101','10011','10001','10001'],
    'P' => ['11110','10001','10001','11110','10000','10000','10000'],
    'R' => ['11110','10001','10001','11110','10100','10010','10001'],
    'T' => ['11111','00100','00100','00100','00100','00100','00100'],
    'X' => ['10001','10001','01010','00100','01010','10001','10001'],
    'Y' => ['10001','10001','01010','00100','00100','00100','00100'],
    '3' => ['11111','00010','00100','00010','00001','10001','01110'],
    '4' => ['00010','00110','01010','10010','11111','00010','00010'],
    '7' => ['11111','00001','00010','00100','01000','01000','01000'],
];

function captcha_png(string $text): string
{
    $width = 220;
    $height = 80;
    $cell = 6;                                              // size of one dot
    $pixels = array_fill(0, $height, array_fill(0, $width, 235));

    // Letters: each one tilted and moved a little
    foreach (str_split($text) as $i => $letter) {
        $angle = deg2rad(random_int(-16, 16));
        $centreX = 32 + $i * 39 + random_int(-3, 3);
        $centreY = 40 + random_int(-8, 8);
        for ($y = -30; $y <= 30; $y++) {
            for ($x = -26; $x <= 26; $x++) {
                $column = (int) floor(($x * cos($angle) + $y * sin($angle)) / $cell + 2.5);
                $row = (int) floor((-$x * sin($angle) + $y * cos($angle)) / $cell + 3.5);
                if ((CAPTCHA_SHAPES[$letter][$row][$column] ?? '0') === '1' && $column >= 0) {
                    $pixels[$centreY + $y][$centreX + $x] = 45;
                }
            }
        }
    }

    // Two wavy lines and some dots, to make reading harder for bots
    for ($line = 0; $line < 2; $line++) {
        $middle = random_int(25, 55);
        $wave = random_int(18, 34);
        for ($x = 0; $x < $width; $x++) {
            $y = (int) ($middle + 14 * sin($x / $wave + $line * 2));
            $pixels[$y][$x] = $pixels[$y + 1][$x] = 95;
        }
    }
    for ($i = 0; $i < 500; $i++) {
        $pixels[random_int(0, $height - 1)][random_int(0, $width - 1)] = random_int(90, 190);
    }

    // Build the PNG file
    $raw = '';
    foreach ($pixels as $row) {
        $raw .= "\0" . pack('C*', ...$row);
    }
    $size = strlen($raw);
    $data = "\x78\x01\x01" . pack('vv', $size, $size ^ 0xFFFF) . $raw . hash('adler32', $raw, true);

    return "\x89PNG\r\n\x1a\n"
        . png_part('IHDR', pack('NNC5', $width, $height, 8, 3, 0, 0, 0))
        . png_part('PLTE', captcha_colours())
        . png_part('IDAT', $data)
        . png_part('IEND', '');
}

// Turns each shade (45 = letters, 235 = background) into the app's blues.
function captcha_colours(): string
{
    $dark = [31, 82, 145];        // the app's dark blue
    $light = [227, 242, 253];     // the app's light blue
    $colours = '';
    for ($shade = 0; $shade < 256; $shade++) {
        $mix = max(0, min(1, ($shade - 45) / 190));
        foreach ([0, 1, 2] as $part) {
            $colours .= chr((int) round($dark[$part] + ($light[$part] - $dark[$part]) * $mix));
        }
    }
    return $colours;
}

function png_part(string $type, string $data): string
{
    return pack('N', strlen($data)) . $type . $data . hash('crc32b', $type . $data, true);
}
