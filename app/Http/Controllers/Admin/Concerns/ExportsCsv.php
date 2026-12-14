<?php

namespace App\Http\Controllers\Admin\Concerns;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** Exports « anonymisés » des listes : ni nom de patient, ni téléphone, ni e-mail. Séparateur « ; » pour Excel. */
trait ExportsCsv
{
    protected function csv(string $name, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ';');
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, 'rapidpharma-'.$name.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
