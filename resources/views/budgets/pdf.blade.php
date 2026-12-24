{{--
    PDF del presupuesto (POST-F9 BUDGET #1.5).

    Reutiliza la infraestructura PDF del proyecto (Dompdf, misma familia que
    ReportExporter / QrGraphicService::pdf); no se agrega ninguna librería.
    El marcado y los estilos del documento son los mismos de la vista web
    (budgets._document / budgets._document_styles): lo que se ve es lo que se imprime.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Presupuesto {{ $budget->number }}</title>
    @include('budgets._document_styles', ['forPrint' => true])
</head>
<body>
    @include('budgets._document', ['organization' => $organization])

    <div class="doc-foot">
        Presupuesto {{ $budget->number }} · Documento generado el {{ $generatedAt->format('d/m/Y H:i') }}
    </div>
</body>
</html>
