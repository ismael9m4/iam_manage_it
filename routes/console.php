<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Generación idempotente de cuotas de membresía (D010/#86): el scheduler puede reejecutarse
// sin duplicar gracias al índice único parcial en financial_movements (D013).
Schedule::command('finance:generate-membership-charges')
    ->daily()
    ->withoutOverlapping();

// Expiración de presupuestos enviados vencidos (Fase 6, D010): diaria, idempotente.
Schedule::command('budgets:expire')
    ->dailyAt('00:10')
    ->withoutOverlapping();
