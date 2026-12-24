<?php

namespace App\Services\Reports;

use App\Support\Branding;
use Dompdf\Dompdf;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportación de reportes Fase 8 (#32, D031): CSV (nativo, con BOM UTF-8) y PDF (Dompdf).
 * No se soporta XLSX (aplicación no lo instala; diferido).
 */
class ReportExporter
{
    /**
     * @param  array<int, string>  $headers
     * @param  Collection<int, array<int, string>>  $rows
     */
    public function csv(string $title, array $headers, Collection $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers, ';');
            foreach ($rows as $row) {
                fputcsv($handle, $row, ';');
            }
            fclose($handle);
        }, $this->filename($title, 'csv'), [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  Collection<int, array<int, string>>  $rows
     * @param  array<string, mixed>  $filters
     */
    public function pdf(string $title, array $headers, Collection $rows, array $filters = []): string
    {
        $html = view('reports.pdf', [
            'branding' => Branding::organization(),
            'title' => $title,
            'headers' => $headers,
            'rows' => $rows,
            'filters' => $filters,
            'generatedAt' => now(),
        ])->render();

        $dompdf = new Dompdf;
        $dompdf->getOptions()->set('isRemoteEnabled', true);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }

    public function filename(string $title, string $extension): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $title), '-'));
        $slug = preg_replace('/-+/', '-', $slug) ?: 'reporte';

        return $slug.'-'.now()->format('Ymd-His').'.'.$extension;
    }
}
