<?php

namespace App\Support;

/**
 * Lee los datos de un certificado de catación en PDF (A-Catar).
 * Solo entiende PDF con texto y fuentes con tabla Unicode, como los que genera el navegador.
 * Si no logra leerlo devuelve datos vacíos y el puntaje se pide a mano.
 */
class Certificate
{
    private const MONTHS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    /** Tope por bloque descomprimido, para que un archivo malicioso no agote la memoria. */
    private const MAX_STREAM = 5_000_000;

    /** @return array{score?: float, sample_number?: string, cupped_at?: string, cupper?: string} */
    public static function read(string $path): array
    {
        return self::parse(self::text((string) file_get_contents($path)));
    }

    public static function parse(string $text): array
    {
        $data = [];
        // El certificado separa las letras de los títulos, así que se busca sin espacios.
        $flat = preg_replace('/\s+/u', '', $text);

        if (preg_match('/PUNTAJE:?(\d{2,3}(?:[.,]\d{1,2})?)/iu', $flat, $m)) {
            $score = (float) str_replace(',', '.', $m[1]);
            if ($score > 0 && $score <= 100) {
                $data['score'] = $score;
            }
        }
        if (preg_match('/MUESTRA#?(\d{1,20})/iu', $flat, $m)) {
            $data['sample_number'] = $m[1];
        }
        if (preg_match('/(\d{1,2})de('.implode('|', self::MONTHS).')de(\d{4})(?:alas(\d{1,2}):(\d{2}))?/iu', $flat, $m)) {
            $month = array_search(mb_strtolower($m[2]), self::MONTHS) + 1;
            if (checkdate($month, (int) $m[1], (int) $m[3])) {
                $data['cupped_at'] = sprintf('%04d-%02d-%02d %02d:%02d', $m[3], $month, $m[1], $m[4] ?? 0, $m[5] ?? 0);
            }
        }
        if (preg_match('/C\s*A\s*T\s*A\s*D\s*O\s+P\s*O\s*R\s*\n\s*([^\n]{3,80})/iu', $text, $m)) {
            $data['cupper'] = trim(preg_replace('/\s+/u', ' ', $m[1]));
        }

        return $data;
    }

    /** Texto del PDF, un renglón por cada bloque ubicado en la página. */
    public static function text(string $pdf): string
    {
        if (! str_starts_with($pdf, '%PDF') || ! preg_match_all('/(?<!\d)(\d+)\s+0\s+obj\b(.*?)endobj/s', $pdf, $found, PREG_SET_ORDER)) {
            return '';
        }
        $objects = [];
        foreach ($found as $o) {
            $objects[$o[1]] = $o[2];
        }
        $stream = function (string $body): ?string {
            if (! preg_match('/stream\r?\n(.*)endstream/s', $body, $m)) {
                return null;
            }
            if (! str_contains($body, '/FlateDecode')) {
                return $m[1];
            }
            // Las imágenes no tienen texto.
            if (str_contains($body, '/Image')) {
                return null;
            }
            $out = @gzuncompress($m[1], self::MAX_STREAM);
            $out = $out === false ? @gzuncompress(rtrim($m[1], "\r\n"), self::MAX_STREAM) : $out;

            return $out === false ? null : $out;
        };

        // Nombre de fuente (F4, F5…) => tabla de glifo a letra.
        $fonts = [];
        foreach ($objects as $body) {
            if (! preg_match_all('/\/Font\s*<<(.*?)>>/s', $body, $dicts)) {
                continue;
            }
            foreach ($dicts[1] as $dict) {
                preg_match_all('/\/([\w.+-]+)\s+(\d+)\s+0\s+R/', $dict, $refs, PREG_SET_ORDER);
                foreach ($refs as [, $name, $id]) {
                    if (preg_match('/\/ToUnicode\s+(\d+)\s+0\s+R/', $objects[$id] ?? '', $u) && ($cmap = $stream($objects[$u[1]] ?? '')) !== null) {
                        $fonts[$name] = self::cmap($cmap);
                    }
                }
            }
        }

        $text = '';
        foreach ($objects as $body) {
            $content = $stream($body);
            if ($content === null || ! preg_match_all('/\bBT\b(.*?)\bET\b/s', $content, $blocks)) {
                continue;
            }
            $font = null;
            foreach ($blocks[1] as $block) {
                preg_match_all('/\/([\w.+-]+)\s+[\d.]+\s+Tf|(-?[\d.]+)\s+(-?[\d.]+)\s+T[dD]\b|\bTm\b|<([0-9A-Fa-f\s]*)>/', $block, $ops, PREG_SET_ORDER);
                foreach ($ops as $op) {
                    if (($op[1] ?? '') !== '') {
                        $font = $fonts[$op[1]] ?? null;
                    } elseif (isset($op[4])) {
                        if ($font) {
                            foreach (str_split(preg_replace('/\s+/', '', $op[4]), $font['width']) as $code) {
                                $text .= $font['map'][hexdec($code)] ?? '';
                            }
                        }
                    } elseif ($op[0] === 'Tm' || (float) ($op[3] ?? 0) != 0.0) {
                        $text .= "\n";
                    }
                }
            }
            $text .= "\n";
        }

        return $text;
    }

    /** @return array{width: int, map: array<int, string>} width = dígitos hexadecimales por glifo */
    private static function cmap(string $cmap): array
    {
        $width = preg_match('/begincodespacerange\s*<([0-9A-Fa-f]+)>/', $cmap, $m) ? strlen($m[1]) : 4;
        $char = fn (int $code) => (string) mb_chr($code, 'UTF-8'); // "0" es válido
        $string = fn (string $hex) => (string) mb_convert_encoding(pack('H*', strlen($hex) % 4 ? str_pad($hex, 4, '0', STR_PAD_LEFT) : $hex), 'UTF-8', 'UTF-16BE');
        $map = [];

        preg_match_all('/beginbfchar(.*?)endbfchar/s', $cmap, $sections);
        foreach ($sections[1] as $section) {
            preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $section, $pairs, PREG_SET_ORDER);
            foreach ($pairs as [, $from, $to]) {
                $map[hexdec($from)] = $string($to);
            }
        }
        preg_match_all('/beginbfrange(.*?)endbfrange/s', $cmap, $sections);
        foreach ($sections[1] as $section) {
            preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*(<[0-9A-Fa-f]+>|\[[^\]]*\])/', $section, $ranges, PREG_SET_ORDER);
            foreach ($ranges as [, $from, $to, $target]) {
                $first = hexdec($from);
                $last = min(hexdec($to), $first + 65535);
                preg_match_all('/<([0-9A-Fa-f]+)>/', $target, $values);
                for ($code = $first; $code <= $last; $code++) {
                    $map[$code] = str_starts_with($target, '[')
                        ? $string($values[1][$code - $first] ?? '')
                        : $char(hexdec($values[1][0]) + $code - $first);
                }
            }
        }

        return ['width' => $width, 'map' => $map];
    }
}
