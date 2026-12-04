
<?php

require_once("../../includes/sesion.php");
require_once("../../includes/conexion.php");
require_once("../../vendor/autoload.php");

use Dompdf\Dompdf;
use Dompdf\Options;

/* CONSULTAR MOVIMIENTOS */

$sql = "
    SELECT
        m.fecha,
        p.nombre,
        p.presentacion,
        m.tipo,
        m.cantidad,
        m.stock_anterior,
        m.stock_resultante,
        m.observaciones
    FROM movimientos_productos_terminados m
    LEFT JOIN productos p
        ON m.id_producto = p.id_producto
    ORDER BY
        m.fecha DESC,
        m.id_movimiento DESC
";

$resultado = $conexion->query($sql);

if (!$resultado) {
    error_log("Error exportando PDF PT: " . $conexion->error);
    http_response_code(500);
    exit("No fue posible generar el PDF.");
}

/* FORMATO DE CANTIDADES */

function formatoPDFPT($cantidad) {
    return number_format((float)$cantidad, 2, ',', '.');
}

/* CONFIGURAR DOMPDF */

$options = new Options();
$options->set("isRemoteEnabled", true);
$options->set("defaultFont", "DejaVu Sans");

$dompdf = new Dompdf($options);

/* INICIO DEL HTML */

$html = '
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">

<style>

@page {
    margin: 25px;
}

body {
    font-family: DejaVu Sans, sans-serif;
    font-size: 9px;
    color: #333;
}

.encabezado {
    text-align: center;
    margin-bottom: 18px;
}

.encabezado h1 {
    color: #1f3f6d;
    font-size: 21px;
    margin: 0 0 5px;
}

.encabezado p {
    color: #666;
    font-size: 11px;
    margin: 0;
}

.informacion {
    background-color: #f4f6f9;
    border: 1px solid #ddd;
    padding: 9px;
    margin-bottom: 15px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

.resultados th {
    background-color: #1f3f6d;
    color: white;
    padding: 7px 4px;
    font-size: 8px;
    text-align: center;
}

.resultados td {
    border: 1px solid #ddd;
    padding: 6px 4px;
    font-size: 8px;
    text-align: center;
}

.izquierda {
    text-align: left !important;
}

.observaciones {
    text-align: left !important;
    word-wrap: break-word;
}

tr {
    page-break-inside: avoid;
}

.resumen {
    margin-top: 15px;
}

.resumen td {
    padding: 5px;
    font-size: 10px;
}

.etiqueta {
    text-align: right;
    font-weight: bold;
    color: #1f3f6d;
}

.valor {
    text-align: right;
    font-weight: bold;
}

.pie {
    margin-top: 20px;
    text-align: center;
    color: #777;
    font-size: 8px;
}

</style>
</head>

<body>

<div class="encabezado">
    <h1>YCL SOLUTIONS</h1>
    <p>Historial de movimientos de productos terminados</p>
</div>

<div class="informacion">
    <strong>Fecha de generación:</strong>
    ' . date("d/m/Y H:i:s") . '
</div>

<table class="resultados">

<thead>
<tr>
    <th>Fecha</th>
    <th>Producto</th>
    <th>Presentación</th>
    <th>Movimiento</th>
    <th>Cantidad</th>
    <th>Stock anterior</th>
    <th>Stock resultante</th>
    <th>Observaciones</th>
</tr>
</thead>

<tbody>
';

$totalMovimientos = 0;

while ($movimiento = $resultado->fetch_assoc()) {

    $totalMovimientos++;

    $fecha = !empty($movimiento["fecha"])
        ? date("d/m/Y H:i", strtotime($movimiento["fecha"]))
        : "";

    $producto = htmlspecialchars(
        $movimiento["nombre"] ?? "Producto no disponible",
        ENT_QUOTES,
        "UTF-8"
    );

    $presentacion = htmlspecialchars(
        $movimiento["presentacion"] ?? "No especificada",
        ENT_QUOTES,
        "UTF-8"
    );

    $tipo = htmlspecialchars(
        $movimiento["tipo"] ?? "",
        ENT_QUOTES,
        "UTF-8"
    );

    $observaciones = htmlspecialchars(
        $movimiento["observaciones"] ?? "Sin observaciones",
        ENT_QUOTES,
        "UTF-8"
    );

    $html .= '
    <tr>
        <td>' . $fecha . '</td>
        <td class="izquierda">' . $producto . '</td>
        <td>' . $presentacion . '</td>
        <td>' . $tipo . '</td>
        <td>' . formatoPDFPT($movimiento["cantidad"]) . '</td>
        <td>' . formatoPDFPT($movimiento["stock_anterior"]) . '</td>
        <td>' . formatoPDFPT($movimiento["stock_resultante"]) . '</td>
        <td class="observaciones">' . nl2br($observaciones) . '</td>
    </tr>
    ';
}

if ($totalMovimientos === 0) {
    $html .= '
    <tr>
        <td colspan="8">No hay movimientos registrados.</td>
    </tr>
    ';
}

$html .= '
</tbody>
</table>

<table class="resumen">
<tr>
    <td class="etiqueta">Total de movimientos:</td>
    <td class="valor">' . $totalMovimientos . '</td>
</tr>
</table>

<div class="pie">
    YCL Solutions - Reporte generado automáticamente
</div>

</body>
</html>
';

/* GENERAR PDF */

$dompdf->loadHtml($html, "UTF-8");

$dompdf->setPaper("A4", "landscape");

$dompdf->render();

/* DESCARGAR PDF */

$nombreArchivo = "Historial_Movimientos_PT_" . date("Y-m-d_H-i-s") . ".pdf";

$resultado->free();

$dompdf->stream(
    $nombreArchivo,
    [
        "Attachment" => true
    ]
);

exit;

?>
