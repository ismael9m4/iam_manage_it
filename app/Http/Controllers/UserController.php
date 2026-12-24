<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Services\UserAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->with('roles')
            ->when($request->filled('q'), function ($query) use ($request) {
                $like = '%'.$request->string('q')->trim().'%';

                $query->where(function ($q) use ($like) {
                    $q->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->when($request->filled('role'), function ($query) use ($request) {
                $query->whereHas('roles', fn ($q) => $q->where('name', $request->string('role')));
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('active', $request->string('status') === 'active');
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $roles = Role::orderBy('name')->get();

        return view('users.index', compact('users', 'roles'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', User::class);

        return view('users.create', [
            'organizations' => $this->activeOrganizations(),
            'roles' => Role::orderBy('name')->get(),
            'canAssignRoles' => $request->user()->can('assignRoles', User::class),
        ]);
    }

    public function store(StoreUserRequest $request, UserAdminService $service): RedirectResponse
    {
        try {
            $user = $service->create($request->user(), $request->validated());
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('administration.users.show', $user)->with('success', 'Usuario creado.');
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);

        $user->load(['roles', 'organization']);

        return view('users.show', compact('user'));
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorize('update', $user);

        return view('users.edit', [
            'user' => $user,
            'organizations' => $this->activeOrganizations(),
            'roles' => Role::orderBy('name')->get(),
            'canAssignRoles' => $request->user()->can('assignRoles', User::class),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, UserAdminService $service): RedirectResponse
    {
        try {
            $service->update($request->user(), $user, $request->validated());
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('administration.users.show', $user)->with('success', 'Usuario actualizado.');
    }

    public function toggleActive(Request $request, User $user, UserAdminService $service): RedirectResponse
    {
        $this->authorize('update', $user);

        try {
            $service->toggleActive($request->user(), $user);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        $state = $user->active ? 'activado' : 'desactivado';

        return redirect()->route('administration.users.show', $user)->with('success', "Usuario {$state}.");
    }

    public function sendPasswordResetLink(Request $request, User $user, UserAdminService $service): RedirectResponse
    {
        $this->authorize('update', $user);

        try {
            $service->sendPasswordReset($user);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('success', 'Enlace de restablecimiento de contraseña enviado al usuario.');
    }

    private function activeOrganizations()
    {
        return Organization::query()->where('active', true)->orderBy('name')->get();
    }
}
