
<?php

require_once("../../includes/sesion.php");
require_once("../../includes/conexion.php");

/* CONSULTAR TODOS LOS MOVIMIENTOS */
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

    error_log("Error exportando historial PT: " . $conexion->error);

    http_response_code(500);
    exit("No fue posible generar el archivo de movimientos.");

}

/* PROTEGER TEXTO CONTRA FÓRMULAS DE EXCEL */
function protegerTextoCSV($valor) {

    $valor = (string)$valor;

    if (preg_match('/^[\s]*[=+\-@\t\r]/u', $valor)) {
        return "'" . $valor;
    }

    return $valor;
}

/* FORMATO DE CANTIDADES */
function formatoCSVPT($cantidad) {

    return number_format(
        (float)$cantidad,
        2,
        ',',
        ''
    );

}

/* ENCABEZADOS DE DESCARGA */
$nombreArchivo = "Historial_Movimientos_PT_" . date("Y-m-d_H-i-s") . ".csv";

header("Content-Type: text/csv; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$nombreArchivo\"");
header("Pragma: no-cache");
header("Expires: 0");

/* ABRIR SALIDA */
$salida = fopen("php://output", "w");

/* BOM PARA RECONOCER TILDES Y Ñ EN EXCEL */
fprintf($salida, chr(0xEF) . chr(0xBB) . chr(0xBF));

/* ENCABEZADOS */
fputcsv($salida, [
    "Fecha",
    "Producto",
    "Presentación",
    "Tipo de movimiento",
    "Cantidad",
    "Stock anterior",
    "Stock resultante",
    "Observaciones"
], ';', '"', '\\');

/* EXPORTAR REGISTROS */
while ($movimiento = $resultado->fetch_assoc()) {

    $fecha = date(
        'd/m/Y H:i:s',
        strtotime($movimiento['fecha'])
    );

    $producto = protegerTextoCSV(
        $movimiento['nombre'] ?? 'Producto no disponible'
    );

    $presentacion = protegerTextoCSV(
        $movimiento['presentacion'] ?? 'No especificada'
    );

    $tipo = protegerTextoCSV(
        $movimiento['tipo']
    );

    $observaciones = protegerTextoCSV(
        $movimiento['observaciones'] ?? 'Sin observaciones'
    );

    $fila = [
        $fecha,
        $producto,
        $presentacion,
        $tipo,
        formatoCSVPT($movimiento['cantidad']),
        formatoCSVPT($movimiento['stock_anterior']),
        formatoCSVPT($movimiento['stock_resultante']),
        $observaciones
    ];

    fputcsv($salida, $fila, ';', '"', '\\');

}

/* CERRAR SALIDA */
fclose($salida);

$resultado->free();

exit;

?>
