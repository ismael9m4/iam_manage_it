<?php

/**
 * Smoke HTTP real POST-F9: nginx -> PHP-FPM -> PostgreSQL.
 *
 *   login -> Equipment -> create -> redirect -> show -> QR visible -> download QR
 *   login -> Budgets -> create -> redirect -> show -> organization -> PDF
 *
 * Uso (dentro del contenedor de app):
 *   SMOKE_BASE=http://iam-manage-it-nginx php docs/tools/post-f9-smoke.php
 */
$base = rtrim(getenv('SMOKE_BASE') ?: 'http://iam-manage-it-nginx', '/');
$cookie = tempnam(sys_get_temp_dir(), 'ck');

/** @return array{status:int,type:string,size:int,body:string,headers:array,err:string} */
function req(string $method, string $url, ?array $post = null, ?string &$cookieFile = null): array
{
    $headers = [];
    $ch = curl_init();
    $opts = [
        CURLOPT_URL => $url,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 90,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$headers) {
            $len = strlen($line);
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
            }

            return $len;
        },
    ];
    if ($post !== null) {
        $opts[CURLOPT_POSTFIELDS] = http_build_query($post);
    }
    curl_setopt_array($ch, $opts);

    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $type = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $err = curl_error($ch);
    curl_close($ch);

    return [
        'status' => $status,
        'type' => $type,
        'size' => strlen((string) $body),
        'body' => (string) $body,
        'headers' => $headers,
        'err' => $err,
    ];
}

function tokenOf(string $html): ?string
{
    return preg_match('/name="_token"\s+value="([^"]+)"/', $html, $m) ? $m[1] : null;
}

/**
 * Los payloads JSON que Alpine recibe en x-data escapan los acentos (\u00f3).
 * Para comparar texto visible con acentos se reconstruye la página "legible".
 */
function readable(string $html): string
{
    // Alpine envuelve el payload como JSON.parse('{...}'), así que el escape Unicode
    // aparece con doble barra ("\\u00f3"). Se normaliza antes de decodificar.
    $html = str_replace('\\\\u', '\\u', $html);

    return preg_replace_callback('/\\\\u([0-9a-fA-F]{4})/', fn (array $m): string => mb_chr(hexdec($m[1]), 'UTF-8'), $html);
}

/** Normaliza un Location (absoluto o relativo) contra la base del smoke. */
function url(string $base, string $location): string
{
    if ($location === '') {
        return $base.'/';
    }

    return str_starts_with($location, 'http') ? $location : rtrim($base, '/').'/'.ltrim($location, '/');
}

function errorsOf(string $html): array
{
    preg_match_all('/<(?:li|p)[^>]*>([^<]{5,160})<\/(?:li|p)>/', $html, $m);
    $out = [];
    foreach ($m[1] as $e) {
        $e = trim(html_entity_decode($e));
        if ($e !== '' && ! str_contains($e, 'csrf') && mb_strlen($e) < 160) {
            $out[] = $e;
        }
    }

    return array_slice(array_values(array_unique($out)), 0, 6);
}

$fail = [];
function check(string $label, bool $ok, string $detail = ''): void
{
    global $fail;
    printf("  %-56s %s%s\n", $label, $ok ? 'OK' : 'FALLA', $detail !== '' ? "  [{$detail}]" : '');
    if (! $ok) {
        $fail[] = $label;
    }
}

echo "=== LOGIN ===\n";
$r = req('GET', $base.'/login', null, $cookie);
check('GET /login', $r['status'] === 200, 'status '.$r['status']);
$r = req('POST', $base.'/login', ['_token' => tokenOf($r['body']), 'email' => 'admin@iam-manage-it.local', 'password' => 'password'], $cookie);
check('POST /login -> 302', $r['status'] === 302, 'status '.$r['status']);
$r = req('GET', $base.'/dashboard', null, $cookie);
check('GET /dashboard autenticado', $r['status'] === 200, 'status '.$r['status']);

echo "\n=== EQUIPMENT: create -> persist -> redirect -> show -> QR -> download ===\n";
$r = req('GET', $base.'/equipment/create', null, $cookie);
check('GET /equipment/create', $r['status'] === 200, 'status '.$r['status']);
check('sin RouteNotFoundException', ! str_contains($r['body'], 'RouteNotFoundException'));
preg_match_all('/<option value="(\d+)"/', $r['body'], $m);
$typeId = $m[1][0] ?? null;
check('formulario ofrece tipos de equipo', $typeId !== null, 'type_id='.$typeId);

$serial = 'SMK-'.strtoupper(bin2hex(random_bytes(3)));
$r = req('POST', $base.'/equipment', [
    '_token' => tokenOf($r['body']),
    'equipment_type_id' => $typeId,
    'serial_number' => $serial,
    'brand' => 'SmokeBrand',
    'model' => 'SmokeModel',
    'location_description' => 'Deposito central',
    'notes' => 'Alta smoke POST-F9',
], $cookie);
check('POST /equipment -> 302', $r['status'] === 302, 'status '.$r['status']);
check('sin RouteNotFoundException al crear', ! str_contains($r['body'], 'RouteNotFoundException'));
$loc = (string) ($r['headers']['location'] ?? '');
check('redirige a /equipment/{equipo}', (bool) preg_match('#/equipment/[A-Za-z0-9]+$#', $loc), $loc);
if ($loc === '') {
    echo '    errores: '.implode(' | ', errorsOf($r['body']))."\n";
}

// URL definitiva del equipo (no se reasigna $r más adelante).
$equipmentUrl = $loc;

$r = req('GET', url($base, $loc), null, $cookie);
check('GET show del equipo', $r['status'] === 200, 'status '.$r['status']);
$html = $r['body'];
check('show sin RouteNotFoundException', ! str_contains($html, 'RouteNotFoundException'));
check('equipo persistido (nº de serie visible)', str_contains($html, $serial));
check('internal_code autogenerado', (bool) preg_match('/internal_code|Internal|Interno|C[oó]digo interno/i', $html));
preg_match('#/e/([A-Za-z0-9_-]+)#', $html, $qm);
$qrToken = $qm[1] ?? null;
check('QR visible en la ficha', $qrToken !== null, 'token='.(string) $qrToken);
preg_match('#href="([^"]*/qr/download[^"]*)"#', $html, $dm);
$dl = $dm[1] ?? null;
check('botón/enlace Descargar QR', $dl !== null, (string) $dl);
check('botón no es sólo texto oculto', $dl !== null && str_contains($html, 'Descargar QR'));

if ($dl) {
    $d = req('GET', url($base, $dl), null, $cookie);
    check('descarga QR 200', $d['status'] === 200, 'status '.$d['status']);
    check('Content-Type image/png', str_contains($d['type'], 'image/png'), $d['type']);
    check('archivo no vacío', $d['size'] > 200, $d['size'].'B');
    check('firma binaria PNG', str_starts_with($d['body'], "\x89PNG\r\n\x1a\n"));
    check('Content-Disposition attachment', str_contains((string) ($d['headers']['content-disposition'] ?? ''), 'attachment'), (string) ($d['headers']['content-disposition'] ?? ''));
}
$r2 = req('GET', url($base, $loc), null, $cookie);
preg_match('#/e/([A-Za-z0-9_-]+)#', $r2['body'], $qm2);
check('token QR NO cambia tras descargar', ($qm2[1] ?? null) === $qrToken, ($qm2[1] ?? 'null'));
$g = req('GET', $base.'/equipment', null, $cookie);
$listedByUrl = $equipmentUrl !== '' && str_contains($g['body'], $equipmentUrl);
$listedBySerial = str_contains($g['body'], $serial);
check('el equipo persiste en el listado', $listedByUrl || $listedBySerial,
    'url='.$equipmentUrl.' serial='.($listedBySerial ? 'encontrado' : 'no listado'));

// --- Ausencia de equipo inexistente: 404, no 500 ni RouteNotFoundException ---
$ghost = req('GET', $base.'/equipment/01HZ0000000000000000000/qr/download', null, $cookie);
check('QR de equipo inexistente -> 404', $ghost['status'] === 404, 'status '.$ghost['status']);
check('sin RouteNotFoundException con equipo inexistente', ! str_contains($ghost['body'], 'RouteNotFoundException'));

// --- Ruta protegida: sin sesión debe redirigir al login, no 403/500 ---
$anonCookie = tempnam(sys_get_temp_dir(), 'ck-anon');
if ($equipmentUrl !== '') {
    $anon = req('GET', $equipmentUrl.'/qr/download', null, $anonCookie);
    check('QR sin sesión redirige al login', in_array($anon['status'], [302, 401], true), 'status '.$anon['status']);
}

echo "\n=== BUDGET: create -> show -> organization -> PDF ===\n";
$r = req('GET', $base.'/budgets/create', null, $cookie);
check('GET /budgets/create', $r['status'] === 200, 'status '.$r['status']);
$form = $r['body'];
check('campo Cliente (registrado o texto libre)', str_contains($form, 'client_id') && str_contains($form, 'client_name'));
check('campo Fecha', str_contains($form, 'issue_date'));
check('campo Vencimiento', str_contains($form, 'valid_until') && str_contains($form, 'Vencimiento'));
check('campo Condiciones de pago', str_contains($form, 'payment_terms') && str_contains($form, 'Condiciones de pago'));
check('items genéricos (Descripción/Cantidad/P. unitario)', str_contains($form, 'Descripción') && str_contains($form, 'Cantidad') && str_contains($form, 'unitario'));
check('agregar múltiples items', str_contains($form, 'Agregar') || str_contains($form, 'Añadir') || str_contains($form, 'addRow'));
// Regresión: el componente Alpine debe estar DEFINIDO en la página, no sólo
// referenciado por los botones (con @section('scripts') no se cargaba).
check('componente Alpine budgetForm() cargado', str_contains($form, 'function budgetForm(config)'));
check('operaciones addRow/removeRow disponibles', str_contains($form, 'addRow()') && str_contains($form, 'removeRow(index)'));
check('guarda: nunca cero items', str_contains($form, 'this.rows.length <= 1'));
check('SIN "Ingreso de laboratorio"', ! str_contains($form, 'Ingreso de laboratorio'));

$r = req('POST', $base.'/budgets', [
    '_token' => tokenOf($form),
    'client_name' => 'Cliente Smoke POST-F9',
    'issue_date' => date('Y-m-d'),
    'valid_until' => date('Y-m-d', strtotime('+15 days')),
    'payment_terms' => 'Transferencia a 15 días',
    'currency' => 'ARS',
    'items' => [
        ['kind' => 'product', 'description' => 'Instalación de red', 'quantity' => 1, 'unit_price' => 150000, 'discount_pct' => 0, 'currency' => 'ARS'],
        ['kind' => 'product', 'description' => 'Cable UTP', 'quantity' => 100, 'unit_price' => 1500, 'discount_pct' => 0, 'currency' => 'ARS'],
        ['kind' => 'labor', 'description' => 'Configuración', 'quantity' => 2, 'unit_price' => 80000, 'discount_pct' => 0, 'currency' => 'ARS'],
    ],
], $cookie);
check('POST /budgets -> 302', $r['status'] === 302, 'status '.$r['status']);
$loc = (string) ($r['headers']['location'] ?? '');
check('redirige a /budgets/{presupuesto}', (bool) preg_match('#/budgets/[A-Za-z0-9]+$#', $loc), $loc);
if ($loc === '') {
    echo '    errores: '.implode(' | ', errorsOf($r['body']))."\n";
}

$r = req('GET', url($base, $loc), null, $cookie);
check('GET budgets.show', $r['status'] === 200, 'status '.$r['status']);
$html = $r['body'];
check('PRESUPUESTO en el documento', str_contains($html, 'PRESUPUESTO'));
preg_match('#<span class="doc-org-name">\s*([^<]+)#', $html, $om);
check('organización activa arriba derecha', (bool) ($om[1] ?? '') && trim($om[1] ?? '') !== '', trim($om[1] ?? ''));
check('ID del presupuesto', str_contains($html, 'ID'));
check('Cliente', str_contains($html, 'Cliente'));
check('Fecha', str_contains($html, 'Fecha'));
check('Vencimiento', str_contains($html, 'Vencimiento'));
check('Condiciones de pago', str_contains($html, 'Condiciones de pago'));
check('columnas N°/Descripción/Cantidad/Precio/Total', str_contains($html, 'Descripción') && str_contains($html, 'Cantidad') && str_contains($html, 'Precio') && str_contains($html, 'Total'));
check('3 ítems genéricos', str_contains($html, 'Instalación de red') && str_contains($html, 'Cable UTP') && str_contains($html, 'Configuración'));
check('TOTAL general 460.000', str_contains($html, '460.000'), 'esperado 1*150000 + 100*1500 + 2*80000');
check('SIN "Ingreso de laboratorio"', ! str_contains($html, 'Ingreso de laboratorio'));
check('SIN columna Equipo como concepto', ! str_contains($html, '<th class="col-equip'));
check('SIN concepto visible "Equipo:" en el documento', ! preg_match('/Equipo\s*:/', $html));
check('SIN concepto "Equipo" en los ítems del documento', ! preg_match('/class="item-note"[^>]*>\s*Equipo/i', $html));
check('botón Exportar PDF', str_contains($html, 'Exportar PDF'));

preg_match('#href="([^"]*/pdf[^"]*)"#', $html, $pm);
$pdf = $pm[1] ?? null;
check('enlace Exportar PDF', $pdf !== null, (string) $pdf);
if ($pdf) {
    $p = req('GET', url($base, $pdf), null, $cookie);
    check('PDF 200', $p['status'] === 200, 'status '.$p['status']);
    check('Content-Type application/pdf', str_contains($p['type'], 'application/pdf'), $p['type']);
    check('PDF no vacío', $p['size'] > 2000, $p['size'].'B');
    check('firma binaria PDF', str_starts_with($p['body'], '%PDF-'));
}

$e = req('GET', url($base, $loc.'/edit'), null, $cookie);
check('GET budgets.edit (edición funcional)', $e['status'] === 200, 'status '.$e['status'].' '.url($base, $loc.'/edit'));
check('edit conserva vencimiento', (bool) preg_match('#<input[^>]*name="valid_until"[^>]*value="'.'2026-10-17'.'"#', $e['body']) || str_contains($e['body'], '2026-10-17'), 'valid_until precargado');
check('edit conserva condiciones de pago', str_contains($e['body'], 'Transferencia a 15'), 'payment_terms precargado');
check('edit precarga los 3 items', str_contains(readable($e['body']), 'Instalación de red') && str_contains($e['body'], 'Cable UTP') && str_contains(readable($e['body']), 'Configuración'));

echo "\n=== RESPONSIVE (estructura) ===\n";
foreach (['/budgets', '/equipment', '/specialists'] as $path) {
    $p = req('GET', $base.$path, null, $cookie);
    check("GET {$path}", $p['status'] === 200, 'status '.$p['status']);
    check("  {$path}: viewport responsive", str_contains($p['body'], 'width=device-width'));
    check("  {$path}: scroll horizontal de tabla", str_contains($p['body'], 'overflow-x-auto'));
}
$d = req('GET', $base.'/dashboard', null, $cookie);
check('sidebar cajón móvil', str_contains($d['body'], 'id="app-sidebar"') && str_contains($d['body'], '-translate-x-full'));
check('botón de menú móvil', str_contains($d['body'], 'aria-controls="app-sidebar"'));
$b = req('GET', url($base, $loc), null, $cookie);
check('documento de presupuesto con scroll controlado', str_contains($b['body'], 'overflow-x-auto'));

@unlink($cookie);
echo "\n==================== RESULTADO ====================\n";
echo $fail ? 'FALLAS ('.count($fail)."):\n  - ".implode("\n  - ", $fail)."\n" : "TODAS LAS COMPROBACIONES OK\n";
exit($fail ? 1 : 0);
