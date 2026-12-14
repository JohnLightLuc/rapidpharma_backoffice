<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Lit la première feuille d'un fichier Excel (.xlsx) ou d'un CSV, en lignes de cellules texte.
 * Le format .xls (Excel 97-2003) n'est pas lu : il faut l'enregistrer en .xlsx ou en CSV.
 */
class SheetReader
{
    /** @return list<list<string>> */
    public static function rows(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $rows = $ext === 'xlsx' ? self::xlsx($file->getRealPath()) : self::csv($file->getRealPath());

        return array_values(array_filter(array_map(fn ($r) => array_map(fn ($c) => trim((string) $c), $r), $rows), fn ($r) => implode('', $r) !== ''));
    }

    private static function csv(string $path): array
    {
        $text = (string) file_get_contents($path);
        $text = str_starts_with($text, "\xEF\xBB\xBF") ? substr($text, 3) : $text;
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252'); // CSV enregistré par Excel
        }
        $lines = preg_split('/\r\n|\n|\r/', $text);
        $sep = substr_count($lines[0] ?? '', ';') >= substr_count($lines[0] ?? '', ',') ? ';' : ',';

        return array_map(fn ($l) => str_getcsv($l, $sep), $lines);
    }

    private static function xlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Fichier Excel illisible.');
        }
        $strings = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            foreach (self::xml($xml)->si as $si) {
                $strings[] = isset($si->t) ? (string) $si->t : implode('', array_map('strval', $si->xpath('.//*[local-name()="t"]')));
            }
        }
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheet === false) {
            throw new RuntimeException('Aucune feuille trouvée dans le fichier Excel.');
        }
        $rows = [];
        foreach (self::xml($sheet)->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $col = self::column(preg_replace('/\d+/', '', (string) $c['r']));
                $v = (string) ($c->v ?? '');
                $cells[$col] = match ((string) $c['t']) {
                    's' => $strings[(int) $v] ?? '',
                    'inlineStr' => (string) ($c->is->t ?? ''),
                    default => $v,
                };
            }
            $rows[] = $cells ? array_replace(array_fill(0, max(array_keys($cells)) + 1, ''), $cells) : [];
        }

        return $rows;
    }

    private static function xml(string $xml): SimpleXMLElement
    {
        return new SimpleXMLElement($xml, LIBXML_NONET);
    }

    /** « A » → 0, « AB » → 27. */
    private static function column(string $letters): int
    {
        $n = 0;
        foreach (str_split($letters) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return max(0, $n - 1);
    }

    /** Une date de cellule Excel (nombre de jours depuis 1899-12-30) ou un texte AAAA-MM-JJ / JJ/MM/AAAA. */
    public static function date(string $value): ?\Illuminate\Support\Carbon
    {
        return match (true) {
            (bool) preg_match('/^\d{5}(\.\d+)?$/', $value) => \Illuminate\Support\Carbon::create(1899, 12, 30)->addDays((int) $value),
            (bool) preg_match('/^\d{4}-\d{2}-\d{2}/', $value) => \Illuminate\Support\Carbon::createFromFormat('!Y-m-d', substr($value, 0, 10)),
            (bool) preg_match('#^\d{1,2}/\d{1,2}/\d{4}$#', $value) => \Illuminate\Support\Carbon::createFromFormat('!d/m/Y', $value),
            default => null,
        };
    }
}
