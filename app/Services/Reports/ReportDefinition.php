<?php

namespace App\Services\Reports;

/**
 * Definición de un reporte exportable (Fase 8, #32).
 * `module` es el prefijo de permiso del módulo de datos fuente (p.ej. services.view),
 * usado para autorizar la consulta además de reports.view / reports.export.
 */
final readonly class ReportDefinition
{
    public function __construct(
        public string $key,
        public string $title,
        public string $description,
        public string $module,
    ) {}
}
