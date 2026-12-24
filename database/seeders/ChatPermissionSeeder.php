<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Permisos del módulo `chat` (D098). Administrar identidades de Google Chat expone
 * el vínculo usuario externo ↔ usuario/cliente interno, por eso sólo admin lo ve.
 * El uso del bot NO depende de estos permisos sino de los del módulo consultado
 * (tickets.*, inventory.view) del usuario vinculado.
 */
class ChatPermissionSeeder extends Seeder
{
    /** @var array<string, array<int, string>> */
    public const MATRIX = [
        'admin' => ['chat.view', 'chat.create', 'chat.update', 'chat.delete'],
        'manager' => [],
        'technician' => [],
        'operator' => [],
        'viewer' => [],
    ];

    /** @return array<int, string> */
    public static function permissionsFor(string $role): array
    {
        return static::MATRIX[$role] ?? [];
    }

    public function run(): void
    {
        HelpdeskPermissionSeeder::materialize(['chat'], static::MATRIX);
    }
}
