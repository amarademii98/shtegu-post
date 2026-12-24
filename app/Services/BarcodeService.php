<?php

namespace App\Services;

/** Vizaton barkodin Code 39 si SVG. Çdo shkronjë ka 9 vija: n = e ngushtë, w = e gjerë. */
class BarcodeService
{
    private const PATTERNS = [
        '0' => 'nnnwwnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn', '4' => 'nnnwwnnnw',
        '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn', '7' => 'nnnwnnwnw', '8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn',
        'S' => 'nnwnnnwwn', 'P' => 'nnwnwnnwn', '*' => 'nwnnwnwnn',
    ];

    public function svg(string $code): string
    {
        $x = 10;
        $bars = '';

        // Ylli shënon fillimin dhe fundin e barkodit
        foreach (str_split("*{$code}*") as $char) {
            foreach (str_split(self::PATTERNS[$char]) as $i => $type) {
                $width = $type === 'w' ? 3 : 1;
                if ($i % 2 === 0) { // vijat çift janë të zeza, tek janë boshllëqe
                    $bars .= "<rect x=\"{$x}\" y=\"0\" width=\"{$width}\" height=\"50\"/>";
                }
                $x += $width;
            }
            $x++;
        }
        $total = $x + 9;

        return "<svg viewBox=\"0 0 {$total} 50\" preserveAspectRatio=\"none\" shape-rendering=\"crispEdges\" role=\"img\" aria-label=\"Barkodi {$code}\">{$bars}</svg>";
    }
}
