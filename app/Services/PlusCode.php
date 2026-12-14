<?php
namespace App\Services;

/** Open Location Code (10 digit). Tijaabo: encode(2.026687, 45.321382) === '6HJ728GC+MH' */
class PlusCode
{
    private const A = '23456789CFGHJMPQRVWX';

    public static function encode(float $lat, float $lng): string
    {
        $la = intdiv((int) round(min(max($lat, -90), 89.999999) * 1e6 + 90e6), 125);
        $ln = intdiv((int) round(fmod(fmod($lng + 180, 360) + 360, 360) * 1e6), 125);
        $code = '';
        foreach ([160000, 8000, 400, 20, 1] as $i => $d) {
            $code .= self::A[intdiv($la, $d) % 20] . self::A[intdiv($ln, $d) % 20];
            if ($i === 3) $code .= '+';
        }
        return $code;
    }

    public static function mapsUrl(float $lat, float $lng): string
    {
        return "https://www.google.com/maps?q={$lat},{$lng}";
    }

    /** Plus Code -> [lat, lng] (bartamaha qaybta) */
    public static function decode(string $code): array
    {
        $c = str_replace('+', '', strtoupper(trim($code)));
        if (!preg_match('/^[23456789CFGHJMPQRVWX]{10}$/', $c)) {
            throw new \InvalidArgumentException('Plus Code khaldan');
        }
        $la = $ln = 0;
        foreach ([160000, 8000, 400, 20, 1] as $i => $d) {
            $la += strpos(self::A, $c[2 * $i]) * $d;
            $ln += strpos(self::A, $c[2 * $i + 1]) * $d;
        }
        return [round(($la + 0.5) / 8000 - 90, 6), round(($ln + 0.5) / 8000 - 180, 6)];
    }
}
