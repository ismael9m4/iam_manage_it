<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\Reports\ReportExporter;
use App\Services\Reports\ReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReportExportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly ReportExporter $exporter,
    ) {}

    public function export(Request $request): Response
    {
        $key = (string) $request->query('report', '');
        $format = strtolower((string) $request->query('format', 'csv'));

        $definition = $this->reports->definition($key);
        abort_if(! $definition || ! in_array($format, ['csv', 'pdf'], true), 422, 'Parámetros de exportación inválidos.');

        if (! $request->user()->can('reports.export', $definition)) {
            abort(403, 'No tiene permiso para exportar reportes.');
        }

        $filters = $this->reports->normalizeFilters($key, $request->query());
        $result = $this->reports->run($key, $filters);

        AuditLogger::log(
            action: 'reports.exported',
            module: 'reports',
            valuesAfter: [
                'report' => $key,
                'format' => $format,
                'rows' => $result['rows']->count(),
                'filters' => $filters,
            ],
            request: $request,
        );

        if ($format === 'csv') {
            return $this->exporter->csv($definition->title, $result['headers'], $result['rows']);
        }

        return response($this->exporter->pdf($definition->title, $result['headers'], $result['rows'], $result['filters']), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->exporter->filename($definition->title, 'pdf').'"',
        ]);
    }
}
