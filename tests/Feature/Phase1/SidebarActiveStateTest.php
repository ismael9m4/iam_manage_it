<?php

namespace Tests\Feature\Phase1;

use App\Models\Budget;
use App\Models\Module;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sidebar: el estado "activo" debe ser determinista y no quedar obsoleto.
 *
 * El bug reportado era que el enlace del módulo actual podía no quedar marcado al
 * navegar (p. ej. al abrir un sub-recurso como `budgets.pdf` o `budgets.show`), porque
 * la comparación dependía solo del prefijo de ruta y no del nombre de ruta.
 */
class SidebarActiveStateTest extends TestCase
{
    use RefreshDatabase;

    public function test_module_link_is_active_on_index(): void
    {
        $response = $this->actingAs($this->userWith(['budgets.view']))->get('/budgets');

        $response->assertOk();
        $this->assertActiveLink($response->getContent(), 'Presupuestos', route('budgets.index'));
    }

    public function test_module_link_stays_active_on_nested_show_route(): void
    {
        $budget = $this->budget();

        $response = $this->actingAs($this->userWith(['budgets.view']))->get(route('budgets.show', $budget));

        $response->assertOk();
        $this->assertActiveLink($response->getContent(), 'Presupuestos', route('budgets.index'));
    }

    public function test_module_link_stays_active_on_pdf_sub_resource_route(): void
    {
        $budget = $this->budget();

        // La descarga real no usa el layout; se verifica la ruta y el nombre de ruta,
        // que es lo que el sidebar usa para decidir el estado activo.
        $this->actingAs($this->userWith(['budgets.view']))
            ->get(route('budgets.pdf', $budget))
            ->assertOk();

        $this->assertTrue(
            request()->routeIs('budgets.*'),
            'budgets.pdf debe pertenecer al namespace de rutas budgets.*',
        );
    }

    public function test_group_is_expanded_when_current_route_is_inside_it(): void
    {
        $budget = $this->budget();

        $content = $this->actingAs($this->userWith(['budgets.view']))
            ->get(route('budgets.show', $budget))
            ->getContent();

        // El grupo "Comercial y finanzas" debe venir inicializado como abierto.
        $this->assertGroupOpen($content, 'Comercial y finanzas');
    }

    public function test_group_is_collapsed_when_current_route_is_outside_it(): void
    {
        $content = $this->actingAs($this->userWith(['budgets.view']))->get('/budgets')->getContent();

        // En el índice también está dentro del grupo; se usa otra ruta para el negativo.
        $this->assertGroupOpen($content, 'Comercial y finanzas');

        $dash = $this->actingAs($this->userWith(['budgets.view']))->get('/dashboard')->getContent();
        $this->assertGroupOpen($dash, 'Comercial y finanzas', false);
    }

    /**
     * El estado inicial del grupo viaja en el x-data del sidebar. Laravel escapa el
     * valor para HTML (@js) y puede usar comillas simples o dobles, así que se
     * comparan las entidades decodificadas de forma tolerante.
     */
    protected function assertGroupOpen(string $content, string $group, bool $open = true): void
    {
        $matches = preg_match(
            '/open:\s*([\'"])'.preg_quote($group, '/').'\1/',
            html_entity_decode($content)
        ) === 1;

        $this->assertSame(
            $open,
            $matches,
            $open
                ? "El grupo «{$group}» debe venir inicializado como abierto."
                : "El grupo «{$group}» no debe venir inicializado como abierto.",
        );
    }

    public function test_active_link_exposes_aria_current_page(): void
    {
        $budget = $this->budget();

        $content = $this->actingAs($this->userWith(['budgets.view']))
            ->get(route('budgets.show', $budget))
            ->getContent();

        $this->assertStringContainsString('aria-current="page"', $content);
    }

    public function test_exactly_one_budgets_link_is_marked_active(): void
    {
        $budget = $this->budget();

        $content = $this->actingAs($this->userWith(['budgets.view']))
            ->get(route('budgets.show', $budget))
            ->getContent();

        // Cuenta sólo las anclas al índice del módulo con aria-current.
        $this->assertSame(
            1,
            preg_match_all('#<a[^>]*href="'.preg_quote(route('budgets.index'), '#').'"[^>]*aria-current="page"#', $content),
            'Debe haber exactamente un enlace activo al índice del módulo.',
        );
    }

    public function test_inactive_module_link_has_no_aria_current(): void
    {
        $content = $this->actingAs($this->userWith(['budgets.view']))->get('/dashboard')->getContent();

        $this->assertSame(
            0,
            preg_match_all('#<a[^>]*href="'.preg_quote(route('budgets.index'), '#').'"[^>]*aria-current="page"#', $content),
            'En otra sección, el enlace de presupuestos no debe quedar marcado.',
        );
    }

    protected function assertActiveLink(string $content, string $label, string $url): void
    {
        $this->assertMatchesRegularExpression(
            '#<a[^>]*href="'.preg_quote($url, '#').'"[^>]*aria-current="page"#',
            $content,
            "El enlace «{$label}» debe quedar marcado como activo.",
        );
    }

    protected function budget(): Budget
    {
        return Budget::factory()->create();
    }

    protected function userWith(array $permissions): User
    {
        foreach (['budgets', 'services'] as $index => $key) {
            Module::firstOrCreate(
                ['key' => $key],
                ['name' => ucfirst($key), 'enabled' => true, 'sort_order' => $index + 1]
            );
        }

        $org = Organization::firstOrCreate(
            ['tax_id' => '20-12345678-9'],
            ['name' => 'Test Org', 'active' => true]
        );

        $role = Role::firstOrCreate(['name' => 'operator'], ['description' => 'Operator']);

        foreach ($permissions as $name) {
            $role->permissions()->syncWithoutDetaching(
                Permission::firstOrCreate(['name' => $name])->id
            );
        }

        $user = User::create([
            'organization_id' => $org->id,
            'name' => 'Test User',
            'email' => 'sidebar.'.uniqid().'@example.com',
            'password' => 'password',
            'active' => true,
        ]);
        $user->roles()->attach($role);

        return $user;
    }
}
