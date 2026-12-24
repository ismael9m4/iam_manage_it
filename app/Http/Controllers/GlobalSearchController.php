<?php

namespace App\Http\Controllers;

use App\Services\GlobalSearchService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GlobalSearchController extends Controller
{
    public function __construct(private readonly GlobalSearchService $search) {}

    public function __invoke(Request $request): View
    {
        $q = (string) $request->query('q', '');
        $results = $q !== '' && $request->user()->can('reports.search')
            ? $this->search->search($q, $request->user())
            : [];

        return view('search', compact('q', 'results'));
    }
}
