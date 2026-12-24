<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSpecialistRequest;
use App\Http\Requests\UpdateSpecialistRequest;
use App\Models\Specialist;
use App\Models\User;
use App\Services\SpecialistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SpecialistController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Specialist::class);

        $specialists = Specialist::query()
            ->with('user')
            ->search($request->query('q'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('specialists.index', compact('specialists'));
    }

    public function create(): View
    {
        $this->authorize('create', Specialist::class);

        $users = $this->availableUsers();

        return view('specialists.create', compact('users'));
    }

    public function store(StoreSpecialistRequest $request, SpecialistService $service): RedirectResponse
    {
        $service->create($request->validated(), $request->user());

        return redirect()->route('specialists.index')->with('success', 'Técnico registrado.');
    }

    public function show(Specialist $specialist): View
    {
        $this->authorize('view', $specialist);

        $specialist->load(['user', 'assignments.service']);

        return view('specialists.show', compact('specialist'));
    }

    public function edit(Specialist $specialist): View
    {
        $this->authorize('update', $specialist);

        $users = $this->availableUsers($specialist->user_id);

        return view('specialists.edit', compact('specialist', 'users'));
    }

    public function update(UpdateSpecialistRequest $request, Specialist $specialist, SpecialistService $service): RedirectResponse
    {
        $service->update($specialist, $request->validated(), $request->user());

        return redirect()->route('specialists.show', $specialist)->with('success', 'Técnico actualizado.');
    }

    /**
     * Usuarios del sistema disponibles para vincular (excluye los ya vinculados a otro especialista).
     */
    private function availableUsers(?int $excludeUserId = null)
    {
        $used = Specialist::query()->whereNotNull('user_id')->where('user_id', '!=', $excludeUserId)->pluck('user_id');

        return User::query()
            ->whereNotIn('id', $used)
            ->orderBy('name')
            ->get();
    }
}
