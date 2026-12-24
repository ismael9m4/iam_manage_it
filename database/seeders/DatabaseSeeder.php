<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            OrganizationSeeder::class,
            ModuleSeeder::class,
            EnablePhase1ModulesSeeder::class,
            RolePermissionSeeder::class,
            UserSeeder::class,
            DocumentSequenceSeeder::class,
            SettingSeeder::class,
            EquipmentTypeSeeder::class,
            CountrySeeder::class,
            PlanSeeder::class,
            EnablePhase2ModulesSeeder::class,
            FinancialPermissionSeeder::class,
            EquipmentPermissionSeeder::class,
            EnablePhase4ModulesSeeder::class,
            TechnicalActionSeeder::class,
            ServicePermissionSeeder::class,
            EnablePhase5ModulesSeeder::class,
            LaboratoryPermissionSeeder::class,
            EnablePhase6ModulesSeeder::class,
            BudgetPermissionSeeder::class,
            SparePartPermissionSeeder::class,
            EnablePhase7ModulesSeeder::class,
            QrLabelsPermissionSeeder::class,
            EnablePhase8ModulesSeeder::class,
            Fase8PermissionSeeder::class,
            // Fase 9-A — Users / Administration / Settings (D037-D041).
            Fase9APermissionSeeder::class,
            // Fase 10 — mesa de ayuda, inventario y Google Chat (D098).
            HelpdeskPermissionSeeder::class,
            ChatPermissionSeeder::class,
        ]);
    }
}
