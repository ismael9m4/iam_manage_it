<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    $checks = [
        'app' => 'ok',
        'database' => 'unknown',
        'php' => phpversion(),
        'laravel' => app()->version(),
    ];

    try {
        DB::connection()->getPdo();
        $checks['database'] = 'connected';
    } catch (Exception $e) {
        $checks['database'] = 'error: '.$e->getMessage();
    }

    $status = in_array('error', array_map(fn ($v) => str_starts_with($v, 'error') ? 'error' : $v, $checks))
        ? 503
        : 200;

    return response()->json($checks, $status);
});
