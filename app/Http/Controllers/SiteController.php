<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSiteRequest;
use App\Http\Requests\UpdateSiteRequest;
use App\Models\Client;
use App\Models\DocumentSequence;
use App\Models\Site;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function index(Request $request): View
    {
        $query = Site::with('client');
        if ($request->filled('q')) {
            $like = '%'.$request->string('q')->toString().'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('code', 'like', $like));
        }

        return view('sites.index', ['sites' => $query->orderBy('name')->paginate(15)->withQueryString()]);
    }

    public function create(): View
    {
        return view('sites.create', ['clients' => Client::orderBy('id')->get(['id', 'first_name', 'last_name', 'company_name'])]);
    }

    public function store(StoreSiteRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if (empty($data['code'])) {
            DocumentSequence::firstOrCreate(['prefix' => 'SIT'], ['next_number' => 1]);
            $data['code'] = DocumentSequence::generateFor('SIT');
        }
        $data['created_by'] = $request->user()->id;

        $site = Site::create($data);
        AuditLogger::logActor('sites.created', 'sites', $site, $request->user(), $data);

        return redirect()->route('sites.show', $site)->with('success', 'Sede creada.');
    }

    public function show(Site $site): View
    {
        $this->authorize('view', $site);

        return view('sites.show', [
            'site' => $site->load('client'),
            'equipment' => $site->equipment()->with('equipmentType')->limit(50)->get(),
            'tickets' => $site->tickets()->with('client')->limit(50)->get(),
        ]);
    }

    public function edit(Site $site): View
    {
        $this->authorize('update', $site);

        return view('sites.edit', compact('site'));
    }

    public function update(UpdateSiteRequest $request, Site $site): RedirectResponse
    {
        $site->fill($request->validated());
        $site->save();
        AuditLogger::logActor('sites.updated', 'sites', $site, $request->user(), $site->getChanges());

        return redirect()->route('sites.show', $site)->with('success', 'Sede actualizada.');
    }

    public function destroy(Site $site): RedirectResponse
    {
        $this->authorize('delete', $site);

        // No se eliminan activos ni servicios: se desactiva la sede y se conservan los datos.
        $site->active = false;
        $site->save();
        AuditLogger::logActor('sites.deactivated', 'sites', $site, request()->user(), ['active' => false]);

        return redirect()->route('sites.index')->with('success', 'Sede desactivada (datos conservados).');
    }
}
