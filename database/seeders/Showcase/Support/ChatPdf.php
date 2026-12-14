<?php

namespace Database\Seeders\Showcase\Support;

/**
 * PDF mínimo de uma página (texto Helvetica em WinAnsi) para os anexos de documento do chat demo.
 * Sem dependências: o arquivo tem poucos KB e abre em qualquer leitor.
 */
final class ChatPdf
{
    /** @param  list<string>  $lines */
    public static function make(string $title, array $lines): string
    {
        $stream = "BT\n/F1 18 Tf\n50 790 Td\n(".self::escape($title).") Tj\n/F1 11 Tf\n0 -30 Td\n16 TL\n";
        foreach (array_slice($lines, 0, 40) as $line) {
            $stream .= '('.self::escape($line).") '\n";
        }
        $stream .= 'ET';

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            5 => '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number." 0 obj\n".$body."\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }

    private static function escape(string $text): string
    {
        $text = mb_convert_encoding($text, 'Windows-1252', 'UTF-8');

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
