<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChatIdentityRequest;
use App\Models\ChatIdentity;
use App\Models\Client;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Alta y baja lógica de identidades de Google Chat (D083). */
class ChatIdentityController extends Controller
{
    public function index(): View
    {
        return view('chat.index', [
            'identities' => ChatIdentity::with(['user', 'client'])->orderBy('external_user_id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('chat.create', [
            'users' => User::orderBy('name')->get(['id', 'name']),
            'clients' => Client::orderBy('id')->get(['id', 'first_name', 'last_name', 'company_name']),
        ]);
    }

    public function store(StoreChatIdentityRequest $request): RedirectResponse
    {
        $identity = ChatIdentity::create($request->validated() + ['provider' => 'google_chat', 'active' => true]);
        AuditLogger::logActor('chat.identity_created', 'chat', $identity, $request->user(), $identity->toArray());

        return redirect()->route('chat.index')->with('success', 'Identidad de Google Chat vinculada.');
    }

    // El nombre del parámetro debe coincidir con `{chat_identity}` de la ruta
    // para que Laravel resuelva el binding implícito del modelo.
    public function toggle(ChatIdentity $chat_identity): RedirectResponse
    {
        $this->authorize('update', $chat_identity);
        $chat_identity->active = ! $chat_identity->active;
        $chat_identity->save();
        AuditLogger::logActor('chat.identity_toggled', 'chat', $chat_identity, request()->user(), ['active' => $chat_identity->active]);

        return redirect()->route('chat.index')->with('success', $chat_identity->active ? 'Identidad activada.' : 'Identidad desactivada.');
    }

    public function destroy(ChatIdentity $chat_identity): RedirectResponse
    {
        $this->authorize('delete', $chat_identity);

        // Baja lógica: se conserva el mapeo histórico para auditoría.
        $chat_identity->active = false;
        $chat_identity->save();
        AuditLogger::logActor('chat.identity_deactivated', 'chat', $chat_identity, request()->user(), ['active' => false]);

        return redirect()->route('chat.index')->with('success', 'Identidad desactivada (datos conservados).');
    }
}
