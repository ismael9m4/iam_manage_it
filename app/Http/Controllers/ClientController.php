<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Models\Country;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Client::class);

        $clients = Client::query()
            ->with(['contacts'])
            ->search($request->query('q'))
            ->byType($request->query('type'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('clients.index', compact('clients'));
    }

    public function create(): View
    {
        $this->authorize('create', Client::class);

        $countries = $this->availableCountries();

        return view('clients.create', compact('countries'));
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $contacts = $data['contacts'] ?? [];
        unset($data['contacts']);

        try {
            $client = Client::create($data);

            foreach ($contacts as $contact) {
                if (empty($contact['name'])) {
                    continue;
                }
                $client->contacts()->create($contact);
            }

            AuditLogger::log(
                action: 'clients.client.created',
                module: 'clients',
                subject: $client,
                valuesAfter: $client->getAttributes(),
                reason: 'Alta de cliente',
                request: $request,
            );
        } catch (\Throwable $e) {
            return $this->failure($request, $e, 'No se pudo registrar el cliente debido a un error interno. Intente nuevamente.');
        }

        return redirect()->route('clients.show', $client)
            ->with('success', 'Cliente creado correctamente.');
    }

    public function show(Client $client): View
    {
        $this->authorize('view', $client);

        $client->load(['contacts', 'affiliations.plan']);

        return view('clients.show', compact('client'));
    }

    public function edit(Client $client): View
    {
        $this->authorize('update', $client);

        $countries = $this->availableCountries($client->address_country);

        return view('clients.edit', compact('client', 'countries'));
    }

    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $old = $client->getAttributes();

        // D08 (F9-C): el cambio de dni/cuit sincroniza las afiliaciones del cliente en la
        // misma transacción. La sincronización la dispara el evento updated del modelo,
        // dentro de esta transacción (un solo commit).
        try {
            DB::transaction(function () use ($old, $request, $client) {
                $client->update($request->validated());

                AuditLogger::log(
                    action: 'clients.client.updated',
                    module: 'clients',
                    subject: $client,
                    valuesBefore: $old,
                    valuesAfter: $client->getAttributes(),
                    reason: 'Modificación de cliente',
                    request: $request,
                );
            });
        } catch (\Throwable $e) {
            return $this->failure($request, $e, 'No se pudo actualizar el cliente debido a un error interno. Intente nuevamente.');
        }

        return redirect()->route('clients.show', $client)
            ->with('success', 'Cliente actualizado correctamente.');
    }

    public function destroy(Request $request, Client $client): RedirectResponse
    {
        $this->authorize('delete', $client);

        $attributes = $client->getAttributes();

        try {
            $client->delete();

            AuditLogger::log(
                action: 'clients.client.deleted',
                module: 'clients',
                subject: $client,
                valuesBefore: $attributes,
                reason: 'Baja lógica de cliente',
                request: $request,
            );
        } catch (\Throwable $e) {
            return $this->failure($request, $e, 'No se pudo eliminar el cliente debido a un error interno. Intente nuevamente.');
        }

        return redirect()->route('clients.index')
            ->with('success', 'Cliente eliminado correctamente.');
    }

    public function restore(Request $request, int $client): RedirectResponse
    {
        $client = Client::withTrashed()->findOrFail($client);

        $this->authorize('restore', $client);

        try {
            $client->restore();

            AuditLogger::log(
                action: 'clients.client.restored',
                module: 'clients',
                subject: $client,
                reason: 'Recuperación de cliente',
                request: $request,
            );
        } catch (\Throwable $e) {
            return $this->failure($request, $e, 'No se pudo recuperar el cliente debido a un error interno. Intente nuevamente.');
        }

        return redirect()->route('clients.show', $client)
            ->with('success', 'Cliente recuperado.');
    }

    /**
     * Manejo seguro de excepciones de persistencia: el detalle se registra en los logs
     * (nunca en el HTML) y el usuario recibe un mensaje genérico con sus datos intactos.
     */
    private function failure(Request $request, \Throwable $e, string $friendly): RedirectResponse
    {
        report($e);

        return back()->withInput($request->input())
            ->with('error', $friendly);
    }

    /**
     * Países del catálogo para el dropdown. Si el cliente ya tiene un código ausente del
     * catálogo (dato legado), se incorpora al catálogo (sin alterar el valor guardado) para
     * que la validación `exists:countries,code` siga aceptándolo en edición.
     */
    private function availableCountries(?string $current = null)
    {
        if ($current && ! Country::query()->where('code', $current)->exists()) {
            Country::firstOrCreate(
                ['code' => $current],
                ['name' => $current, 'active' => true]
            );
        }

        return Country::query()->active()->ordered()->get();
    }
}
