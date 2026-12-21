<?php
namespace App\Support;
use InvalidArgumentException;
use Normalizer;
/** Standar sidik dataset v1 (Tahap 3C): identik Laravel & Python. */
class SidikDataset
{
    public static function hitung(array $rows): string
    {
        $pairs = [];
        foreach ($rows as $r) {
            $pairs[] = [self::norm((string) $r[0]), self::norm((string) $r[1])];
        }
        usort($pairs, fn ($a, $b) => strcmp($a[0], $b[0]) ?: strcmp($a[1], $b[1]));
        $buf = "agrismart-sidik-dataset-v1\n".count($pairs)."\n";
        foreach ($pairs as [$i, $t]) {
            $buf .= strlen($i).':'.$i.strlen($t).':'.$t."\n";
        }
        return 'v1:'.hash('sha256', $buf);
    }
    private static function norm(string $s): string
    {
        if (! mb_check_encoding($s, 'UTF-8')) {
            throw new InvalidArgumentException('Teks dataset bukan UTF-8 valid.');
        }
        $n = class_exists(Normalizer::class) ? Normalizer::normalize($s, Normalizer::FORM_C) : $s;
        return trim($n === false ? $s : $n, " \t\n\r\x0B\x0C");
    }
}
