<?php

namespace App\Http\Controllers;

use App\Services\Reports\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $definitions = collect($this->reports->definitions())
            ->filter(fn ($definition) => $user->can('reports.view', $definition))
            ->values();

        $definition = null;
        $report = null;

        $key = (string) $request->query('report', '');

        if ($key !== '') {
            $definition = $this->reports->definition($key);

            if ($definition && $user->can('reports.view', $definition)) {
                $report = $this->reports->run(
                    $key,
                    $this->reports->normalizeFilters($key, $request->query()),
                    ReportService::PREVIEW_LIMIT,
                );
            } else {
                $definition = null;
            }
        }

        return view('reports.index', compact('definitions', 'definition', 'report'));
    }
}
