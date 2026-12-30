<?php

namespace App\Support;

use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;

class LoginCaptcha
{
    public const SESSION_KEY = 'login_captchas';

    public function issue(Session $session, ?string $replace = null): array
    {
        $id = Str::random(32);
        $code = sprintf('%05d', random_int(0, 99999));
        $challenges = $session->get(self::SESSION_KEY, []);
        unset($challenges[$replace]);
        $challenges[$id] = ['code' => $code, 'expires' => now()->addMinutes(5)->timestamp];

        // Allow separate login tabs without growing the session on each page load.
        $session->put(self::SESSION_KEY, array_slice($challenges, -5, null, true));

        return ['id' => $id, 'image' => $this->image($code)];
    }

    public function consume(Session $session, mixed $id, mixed $answer): bool
    {
        if (! is_string($id) || ! preg_match('/^[a-zA-Z0-9]{32}$/D', $id)) {
            return false;
        }
        $challenge = $session->pull(self::SESSION_KEY.'.'.$id);
        if (! $challenge || $challenge['expires'] <= now()->timestamp || ! is_string($answer)) {
            return false;
        }
        $answer = strtr($answer, ['០' => '0', '១' => '1', '២' => '2', '៣' => '3', '៤' => '4',
            '៥' => '5', '៦' => '6', '៧' => '7', '៨' => '8', '៩' => '9']);

        return $challenge['code'] === $answer;
    }

    private function image(string $code): string
    {
        $background = 0xEFF4FD;
        $canvas = imagecreatetruecolor(400, 120);
        imagefill($canvas, 0, 0, $background);
        for ($i = 0; $i < 500; $i++) {
            imagefilledellipse($canvas, random_int(0, 399), random_int(0, 119), 3, 3, 0xABBFE2);
        }
        foreach (str_split($code) as $i => $digit) {
            $glyph = imagecreatetruecolor(9, 15);
            imagefill($glyph, 0, 0, $background);
            imagestring($glyph, 5, 0, 0, $digit, [0x102665, 0x285096, 0x8E3219][random_int(0, 2)]);
            $scaled = imagescale($glyph, 64, 100);
            $rotated = imagerotate($scaled, random_int(-16, 16), $background);
            imagecolortransparent($rotated, $background);
            $x = 48 + $i * 76 - intdiv(imagesx($rotated), 2);
            $y = random_int(52, 68) - intdiv(imagesy($rotated), 2);
            imagecopy($canvas, $rotated, $x, $y, 0, 0, imagesx($rotated), imagesy($rotated));
        }
        imageantialias($canvas, true);
        for ($i = 0; $i < 4; $i++) {
            imageline($canvas, 0, random_int(0, 119), 399, random_int(0, 119), 0x7694C6);
        }
        ob_start();
        imagepng($canvas);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }
}
