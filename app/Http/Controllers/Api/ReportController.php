<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\Reports\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    /** Reporte financiero listo para consumo, sin límite de preview (#38). */
    public function financial(Request $request): JsonResponse
    {
        $filters = $this->reports->normalizeFilters('financial', $request->all());
        $result = $this->reports->run('financial', $filters);

        AuditLogger::log(
            action: 'api.reports.financial.viewed',
            module: 'reports',
            reason: 'Reporte financiero vía API',
            request: $request,
        );

        return response()->json([
            'report' => [
                'key' => $result['definition']->key,
                'title' => $result['definition']->title,
            ],
            'filters' => $result['filters'],
            'summary' => $result['summary'],
            'rows' => $result['rows']->values(),
        ]);
    }
}
