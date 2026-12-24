<?php

namespace Tests\Feature\Phase1;

use App\Models\Module;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * POST-F9 RESPONSIVE: garantías estructurales de la capa responsive.
 *
 * El entorno no tiene navegador, así que se verifica lo que realmente rompe el
 * layout y es comprobable sin renderizar píxeles:
 *
 *  1. El layout expone menú móvil (overlay + botón) y el sidebar es un cajón
 *     desplazable por debajo de lg, fijo en el flujo desde lg.
 *  2. El header y el <main> escalan por breakpoint y no fuerzan ancho fijo.
 *  3. Las tablas están dentro de un contenedor con scroll horizontal, para que una
 *     tabla ancha no genere scroll de página (el síntoma reportado en los listados).
 *  4. No quedan grids de 2+ columnas fijas ni inputs de ancho fijo, que son los dos
 *     motivos por los que un listado "no entra en la pantalla" en móvil.
 */
class ResponsiveLayoutTest extends TestCase
{
    use RefreshDatabase;

    private const MODULES = [
        'budgets', 'equipment', 'services', 'affiliations', 'spare_parts', 'clients',
        'organizations', 'specialists', 'equipment_types', 'guarantees',
    ];

    private const PERMISSIONS = [
        'dashboard.view', 'budgets.view', 'equipment.view', 'services.view',
        'affiliations.view', 'spare_parts.view', 'clients.view', 'organizations.view',
        'specialists.view', 'equipment_types.view', 'guarantees.view',
    ];

    /** Listados con tabla: cada uno debe poder desplazarse en horizontal. */
    public static function tableViews(): array
    {
        return [
            'clients' => ['/clients'],
            'equipment' => ['/equipment'],
            'budgets' => ['/budgets'],
            'affiliations' => ['/affiliations'],
            'specialists' => ['/specialists'],
            'services' => ['/services'],
            'spare-parts' => ['/spare_parts'],
            'organizations' => ['/organizations'],
            'equipment-types' => ['/affiliations/equipment-types'],
            'guarantees' => ['/guarantees'],
        ];
    }

    public function test_layout_offers_a_mobile_menu_trigger(): void
    {
        $header = $this->headerOf($this->renderPage('/dashboard'));
        $trigger = $this->tagContaining($header, 'aria-controls="app-sidebar"');

        $this->assertSame('button', $this->tagName($trigger), 'El disparador debe ser un botón pulsable con teclado.');
        $this->assertStringContainsString('@click="sidebarOpen = true"', $trigger, 'El menú debe poder abrirse.');
        $this->assertStringContainsString('lg:hidden', $trigger, 'El disparador sólo aplica por debajo de lg.');
        $this->assertStringContainsString('aria-label="Abrir menú de navegación"', $trigger);
        $this->assertStringNotContainsString('sr-only', $trigger, 'No debe depender de texto oculto para ser descubrible.');
    }

    public function test_layout_has_a_close_control_for_the_drawer(): void
    {
        $html = $this->renderPage('/dashboard');
        $sidebar = $this->blockById($html, 'app-sidebar');
        $close = $this->tagContaining($sidebar, '@click="sidebarOpen = false"');

        $this->assertSame('button', $this->tagName($close), 'El cajón debe cerrarse con un botón real.');
        $this->assertStringContainsString('aria-label="Cerrar menú de navegación"', $close);
        $this->assertStringContainsString('@keydown.escape.window="sidebarOpen = false"', $html);
        $this->assertStringContainsString('@click.outside="sidebarOpen = false"', $html);
    }

    public function test_sidebar_is_a_drawer_below_lg_and_static_from_lg(): void
    {
        $html = $this->renderPage('/dashboard');

        $aside = $this->elementById($html, 'app-sidebar');

        $this->assertStringContainsString('-translate-x-full', $aside, 'En móvil el sidebar arranca fuera de pantalla.');
        $this->assertStringContainsString('lg:translate-x-0', $aside, 'Desde lg vuelve al flujo normal.');
        $this->assertStringContainsString('lg:static', $aside, 'Desde lg deja de ser un cajón superpuesto.');
        $this->assertStringContainsString('w-64', $aside);
        $this->assertStringContainsString('max-w-[85vw]', $aside, 'El cajón no debe exceder el ancho de la pantalla.');
    }

    public function test_sidebar_navigation_does_not_overflow_its_container(): void
    {
        $html = $this->renderPage('/dashboard');

        $this->assertStringContainsString('overflow-y-auto', $html, 'El nav debe tener scroll propio.');
        $this->assertStringContainsString('min-h-0', $html, 'Un flex hijo sin min-h-0 no se encoge y desborda.');
        $this->assertStringContainsString('truncate', $html, 'Las etiquetas largas del menú deben truncarse.');
    }

    public function test_header_title_cannot_push_content_off_screen(): void
    {
        $html = $this->renderPage('/dashboard');

        $this->assertMatchesRegularExpression(
            '/<h1[^>]*class="[^"]*min-w-0[^"]*truncate[^"]*"/',
            $html,
            'El título del header debe usar min-w-0 + truncate.',
        );
    }

    public function test_main_content_is_responsive_padding(): void
    {
        $html = $this->renderPage('/dashboard');

        $this->assertMatchesRegularExpression(
            '/<main[^>]*class="[^"]*min-w-0[^"]*p-3[^"]*sm:p-4[^"]*lg:p-6[^"]*"/',
            $html,
            'El main debe escalar el padding por breakpoint.',
        );
    }

    public function test_alpine_cloak_rule_is_defined_globally(): void
    {
        $html = $this->renderPage('/dashboard');

        $this->assertStringContainsString('[x-cloak] { display: none !important; }', $html);
    }

    #[DataProvider('tableViews')]
    public function test_listing_tables_scroll_instead_of_overflowing(string $path): void
    {
        $html = $this->renderPage($path);

        if (! str_contains($html, '<table')) {
            $this->assertNotEmpty($html, 'La vista debe renderizar.');

            return;
        }

        $this->assertTrue(
            $this->tableHasScrollableAncestor($html),
            "La tabla de {$path} debe estar dentro de un contenedor con overflow-x; si no, el listado se sale de pantalla en móvil.",
        );
    }

    public function test_no_view_keeps_a_fixed_multi_column_grid_for_mobile(): void
    {
        $offenders = [];

        foreach ($this->bladeViews() as $view) {
            foreach ($this->classAttributes($view) as $classes) {
                // grid / grid-flow sin cols no fuerzan columnas.
                if (! str_contains($classes, 'grid') || ! preg_match('/\bgrid-cols-([2-9])\b/', $classes, $match)) {
                    continue;
                }

                // Válido si el propio bloque declara al menos un breakpoint.
                if (preg_match('/\b(sm|md|lg|xl|2xl):grid-cols-/', $classes)) {
                    continue;
                }

                $offenders[] = $this->label($view).' -> '.$classes;
            }
        }

        $this->assertSame([], $offenders, 'Grids con N columnas fijas se comprimen en móvil: usar grid-cols-1 + sm:grid-cols-N.');
    }

    public function test_no_view_uses_a_fixed_width_input_without_full_width_fallback(): void
    {
        $offenders = [];

        foreach ($this->bladeViews() as $view) {
            $content = (string) file_get_contents($view);

            preg_match_all('/<(?:input|select|textarea)\b[^>]*>/i', $content, $tags);
            foreach ($tags[0] as $tag) {
                if (! preg_match('/class="([^"]*)"/', $tag, $classMatch)) {
                    continue;
                }

                $classes = $classMatch[1];
                // Anchos compactos (w-32/w-36/w-40) son deliberados: son campos de
                // cantidad/importe y entran de sobra en un móvil.
                if (! preg_match('/\bw-(48|52|56|64|72|80)\b/', $classes)) {
                    continue;
                }

                // Aceptable si además es w-full (móvil) con el ancho fijo desde sm.
                if (str_contains($classes, 'w-full')) {
                    continue;
                }

                $offenders[] = $this->label($view).' -> '.$classes;
            }
        }

        $this->assertSame([], $offenders, 'Inputs con ancho fijo desbordan en móvil: usar w-full sm:w-N.');
    }

    private function label(string $path): string
    {
        return str_replace([resource_path('views').DIRECTORY_SEPARATOR, DIRECTORY_SEPARATOR], '', $path);
    }

    /**
     * Verifica que el contenedor inmediato de la primera tabla tenga scroll
     * horizontal. Comprobación estructural (no de píxeles) sobre el HTML renderizado.
     */
    private function tableHasScrollableAncestor(string $html): bool
    {
        $tablePos = strpos($html, '<table');
        if ($tablePos === false) {
            return false;
        }

        // Contenedor inmediato: último <div ...> abierto antes de la tabla.
        $containerStart = strrpos(substr($html, 0, $tablePos), '<div');
        if ($containerStart === false) {
            return false;
        }

        $container = substr($html, (int) $containerStart, (int) $tablePos - (int) $containerStart);
        $tagEnd = strpos($container, '>');
        $tag = $tagEnd === false ? $container : substr($container, 0, (int) $tagEnd + 1);

        return preg_match('/\boverflow-x-(auto|scroll)\b/', $tag) === 1
            || preg_match('/\boverflow-auto\b/', $tag) === 1;
    }

    /**
     * Devuelve la etiqueta completa (<button ...>) que contiene el fragmento indicado.
     * Evita comparar la página entera, que es frágil frente a markup no relacionado.
     */
    private function tagContaining(string $html, string $needle): string
    {
        $position = strpos($html, $needle);
        $this->assertNotFalse($position, "No se encontró «{$needle}» en el HTML renderizado.");

        $start = strrpos(substr($html, 0, $position), '<');
        $end = strpos($html, '>', $position);
        $this->assertNotFalse($start);
        $this->assertNotFalse($end);

        return substr($html, (int) $start, (int) $end - (int) $start + 1);
    }

    /** Nombre de la etiqueta de un fragmento `<nombre ...>`. */
    private function tagName(string $tag): string
    {
        $trimmed = trim($tag);
        $afterBracket = substr($trimmed, 1);

        return strtolower(substr($afterBracket, 0, strcspn($afterBracket, " \t\n\r>")));
    }

    /** Devuelve el contenido del <header> renderizado. */
    private function headerOf(string $html): string
    {
        $start = strpos($html, '<header');
        $end = strpos($html, '</header>');

        $this->assertNotFalse($start, 'El layout debe renderizar un <header>.');
        $this->assertNotFalse($end, 'El <header> debe cerrarse.');

        return substr($html, (int) $start, (int) $end - (int) $start);
    }

    /** Devuelve el bloque completo (etiqueta + contenido) del elemento con ese id. */
    private function elementById(string $html, string $id): string
    {
        $position = strpos($html, 'id="'.$id.'"');
        $this->assertNotFalse($position, "No se encontró el elemento #{$id}.");

        $start = strrpos(substr($html, 0, $position), '<');
        $end = strpos($html, '>', $position);

        return substr($html, (int) $start, (int) $end - (int) $start + 1);
    }

    /**
     * Igual que elementById(), pero incluyendo el contenido interno del elemento.
     * Se usa para comprobar controles que viven dentro del cajón.
     */
    private function blockById(string $html, string $id): string
    {
        $name = $this->tagName($this->elementById($html, $id));

        $contentStart = strpos($html, '>', strpos($html, 'id="'.$id.'"')) + 1;
        $end = strpos($html, '</'.$name.'>', $contentStart);

        $this->assertNotFalse($end, "El elemento #{$id} debe cerrarse.");

        return substr($html, (int) $contentStart, (int) $end - (int) $contentStart);
    }

    /**
     * Todas las clases declaradas en una vista Blade.
     *
     * @return list<string>
     */
    private function classAttributes(string $view): array
    {
        $content = (string) file_get_contents($view);
        preg_match_all('/class="([^"]*)"/', $content, $matches);

        return $matches[1];
    }

    /** @return list<string> */
    private function bladeViews(): array
    {
        $views = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                $views[] = $file->getPathname();
            }
        }

        $this->assertNotEmpty($views, 'Debe haber vistas Blade para auditar.');

        return $views;
    }

    private function renderPage(string $path): string
    {
        foreach (self::MODULES as $index => $key) {
            Module::firstOrCreate(['key' => $key], ['name' => ucfirst($key), 'enabled' => true, 'sort_order' => $index + 1]);
        }

        // RefreshDatabase no corre seeders: los permisos se crean explícitamente.
        foreach (self::PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name]);
        }

        $org = Organization::firstOrCreate(['tax_id' => '20-12345678-9'], ['name' => 'Test Org', 'active' => true]);
        $role = Role::firstOrCreate(['name' => 'responsive'], ['description' => 'Responsive']);
        $role->permissions()->syncWithoutDetaching(
            Permission::whereIn('name', self::PERMISSIONS)->pluck('id')->all()
        );

        $user = User::create([
            'organization_id' => $org->id,
            'name' => 'Responsive User',
            'email' => 'responsive.'.uniqid().'@example.com',
            'password' => 'password',
            'active' => true,
        ]);
        $user->roles()->attach($role);

        return $this->actingAs($user)->get($path)->assertOk()->getContent();
    }
}
