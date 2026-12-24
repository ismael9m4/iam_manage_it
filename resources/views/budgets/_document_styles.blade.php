{{--
    Estilos del documento de presupuesto, compartidos por la vista web y el PDF
    (una sola definición ⇒ lo que se ve en pantalla es lo que se imprime).

    Tailwind no puede generar clases arbitrarias (.doc-table) y el PDF no carga
    Tailwind, así que el documento usa CSS propio con prefijo `doc-`.

    Los tamaños van SIN unidad a propósito: el navegador los interpreta como px y
    Dompdf como pt. Así una única hoja de estilos sirve para ambos motores de
    render sin duplicar valores.
--}}
<style>
    @if ($forPrint ?? false)
        @page { margin: 28px 32px; }
        body { font-family: "DejaVu Sans", sans-serif; color: #111827; }
    @endif

    .doc-title, .doc-number, .doc-org-label, .doc-org-name, .doc-org-meta,
    .item-description, .item-note { display: block; }

    /* ---------- Cabecera ---------- */
    .doc-header {
        display: table;
        width: 100%;
        margin-bottom: 14px;
        border-bottom: 2px solid #111827;
        padding-bottom: 8px;
    }
    .doc-header-title {
        display: table-cell;
        vertical-align: middle;
        text-align: center;
        width: 58%;
    }
    .doc-header-org {
        display: table-cell;
        vertical-align: middle;
        text-align: right;
        width: 42%;
    }
    .doc-title { font-size: 24px; font-weight: bold; letter-spacing: 0.25em; margin: 0; }
    .doc-number { font-size: 11px; color: #4b5563; margin-top: 4px; }
    .doc-org-label { font-size: 9px; letter-spacing: 0.1em; text-transform: uppercase; color: #6b7280; }
    .doc-org-name { font-size: 14px; font-weight: bold; }
    .doc-org-meta { font-size: 10px; color: #6b7280; }

    /* ---------- Datos ---------- */
    .doc-meta { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
    .doc-meta th, .doc-meta td {
        border: 0;
        border-bottom: 1px solid #e5e7eb;
        padding: 5px 0;
        vertical-align: top;
        text-align: left;
        font-size: 12px;
    }
    .doc-meta th {
        width: 150px;
        font-size: 10px;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: #6b7280;
        font-weight: bold;
    }
    .doc-meta td { font-weight: bold; color: #111827; }

    /* ---------- Tabla de ítems ---------- */
    .doc-table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 12px; }
    .doc-table th, .doc-table td {
        border-bottom: 1px solid #e5e7eb;
        padding: 7px 6px;
        vertical-align: top;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    .doc-table thead th {
        background-color: #f3f4f6;
        border-bottom: 1px solid #9ca3af;
        font-size: 10px;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #374151;
    }
    .col-n     { width: 40px;  text-align: center; }
    .col-desc  { text-align: left; }
    .col-qty   { width: 70px;  text-align: right; }
    .col-price { width: 100px; text-align: right; }
    .col-total { width: 110px; text-align: right; }
    .item-note { font-size: 10px; color: #6b7280; }

    /* ---------- Totales ---------- */
    .doc-totals { width: 240px; border-collapse: collapse; margin: 16px 0 0 auto; font-size: 12px; }
    .doc-totals td { border: 0; border-bottom: 1px solid #f3f4f6; padding: 5px 0; }
    .doc-totals-label { color: #6b7280; }
    .doc-totals-value { text-align: right; font-weight: bold; }
    .doc-totals-grand td {
        border-top: 2px solid #111827;
        border-bottom: 0;
        padding-top: 8px;
        font-size: 15px;
        font-weight: bold;
    }

    .doc-notes { margin-top: 16px; font-size: 11px; line-height: 1.5; color: #374151; }
    .doc-foot { margin-top: 16px; padding-top: 6px; border-top: 1px solid #e5e7eb; font-size: 9px; color: #9ca3af; }
</style>
