
<?php

require_once("../../includes/sesion.php");
require_once("../../includes/conexion.php");

header("Content-Type: application/json; charset=utf-8");

/* RESPUESTA JSON */
function responderRetiroPT($exito, $mensaje, $codigo = 200)
{
    http_response_code($codigo);

    echo json_encode([
        "exito" => $exito,
        "mensaje" => $mensaje
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

/* VALIDAR MÉTODO */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    responderRetiroPT(false, "Método no permitido.", 405);
}

/* VALIDAR CSRF */
$tokenSesion = $_SESSION["csrf_retiro_pt"] ?? "";
$tokenRecibido = $_POST["csrf_token"] ?? "";

if (
    !is_string($tokenSesion) ||
    !is_string($tokenRecibido) ||
    $tokenSesion === "" ||
    !hash_equals($tokenSesion, $tokenRecibido)
) {
    responderRetiroPT(
        false,
        "La solicitud no es válida. Actualiza la página e inténtalo nuevamente.",
        403
    );
}

/* VERIFICAR USUARIO DE LA SESIÓN */
$idUsuario = (int)($_SESSION["id_usuario"] ?? 0);

if ($idUsuario <= 0) {
    responderRetiroPT(
        false,
        "La sesión no es válida. Inicia sesión nuevamente.",
        401
    );
}

/* CONFIRMAR CONTRASEÑA */
$contrasena = $_POST["contrasena"] ?? "";

if (!is_string($contrasena) || $contrasena === "") {
    responderRetiroPT(
        false,
        "Debes confirmar tu contraseña.",
        400
    );
}

/* CONSULTAR CONTRASEÑA ALMACENADA */
$stmt = $conexion->prepare("
    SELECT contrasena
    FROM usuarios
    WHERE id_usuario = ?
    LIMIT 1
");

if (!$stmt) {
    responderRetiroPT(
        false,
        "No fue posible verificar la contraseña.",
        500
    );
}

$stmt->bind_param("i", $idUsuario);

if (!$stmt->execute()) {
    $stmt->close();

    responderRetiroPT(
        false,
        "No fue posible verificar la contraseña.",
        500
    );
}

$resultadoUsuario = $stmt->get_result();
$usuarioBD = $resultadoUsuario->fetch_assoc();

$stmt->close();

/* COMPARAR CONTRASEÑA */
if (
    !$usuarioBD ||
    !isset($usuarioBD["contrasena"]) ||
    !is_string($usuarioBD["contrasena"]) ||
    !password_verify($contrasena, $usuarioBD["contrasena"])
) {
    unset($contrasena);

    responderRetiroPT(
        false,
        "Contraseña incorrecta. No se realizó ningún retiro.",
        403
    );
}

unset($contrasena);

/* VALIDAR PRODUCTO */
$id_producto = filter_input(
    INPUT_POST,
    "id_producto",
    FILTER_VALIDATE_INT
);

if (!$id_producto || $id_producto <= 0) {
    responderRetiroPT(false, "Producto no válido.", 400);
}

/* VALIDAR CANTIDAD */
$cantidadTexto = $_POST["cantidad"] ?? "";

if (
    !is_string($cantidadTexto) ||
    !preg_match('/^[1-9][0-9]*$/', $cantidadTexto)
) {
    responderRetiroPT(
        false,
        "La cantidad debe ser un entero positivo.",
        400
    );
}

$cantidad = filter_var(
    $cantidadTexto,
    FILTER_VALIDATE_INT
);

if ($cantidad === false || $cantidad <= 0) {
    responderRetiroPT(false, "Cantidad no válida.", 400);
}

/* VALIDAR MOTIVO */
$motivosPermitidos = [
    "Producto vencido",
    "Producto dañado",
    "Producto deteriorado",
    "Pérdida o extravío",
    "Retiro por calidad",
    "Otro"
];

$motivo = $_POST["motivo"] ?? "";

if (
    !is_string($motivo) ||
    !in_array($motivo, $motivosPermitidos, true)
) {
    responderRetiroPT(
        false,
        "Selecciona un motivo válido.",
        400
    );
}

/* VALIDAR OBSERVACIONES */
$observacionesAdicionales = $_POST["observaciones"] ?? "";

if (!is_string($observacionesAdicionales)) {
    responderRetiroPT(
        false,
        "Observaciones no válidas.",
        400
    );
}

$observacionesAdicionales = trim($observacionesAdicionales);

if (strlen($observacionesAdicionales) > 5000) {
    responderRetiroPT(
        false,
        "Las observaciones son demasiado extensas.",
        400
    );
}

$observaciones = "Retiro administrativo. Motivo: " . $motivo;

if ($observacionesAdicionales !== "") {
    $observaciones .= ". Observaciones: " . $observacionesAdicionales;
}

/* TRANSACCIÓN */
try {

    if (!$conexion->begin_transaction()) {
        throw new Exception(
            "No fue posible iniciar la transacción."
        );
    }

    /* VERIFICAR PRODUCTO ACTIVO Y BLOQUEAR EXISTENCIAS */
    $stmt = $conexion->prepare("
        SELECT i.stock
        FROM inventario_productos_terminados i
        INNER JOIN productos p
            ON p.id_producto = i.id_producto
        WHERE i.id_producto = ?
          AND LOWER(p.estado) = 'activo'
        FOR UPDATE
    ");

    if (!$stmt) {
        throw new Exception(
            "Error al preparar la consulta de inventario."
        );
    }

    $stmt->bind_param("i", $id_producto);

    if (!$stmt->execute()) {
        throw new Exception(
            "Error al consultar las existencias."
        );
    }

    $resultado = $stmt->get_result();
    $inventario = $resultado->fetch_assoc();

    $stmt->close();

    if (!$inventario) {
        throw new RuntimeException(
            "El producto no está activo o no tiene inventario registrado."
        );
    }

    $stockAnterior = (float)$inventario["stock"];

    /* VALIDAR EXISTENCIAS */
    if ($cantidad > $stockAnterior) {
        throw new RuntimeException(
            "Stock insuficiente. Existencias disponibles: " .
            rtrim(
                rtrim(number_format($stockAnterior, 2, '.', ''), '0'),
                '.'
            )
        );
    }

    $stockResultante = $stockAnterior - $cantidad;

    /* ACTUALIZAR STOCK */
    $stmt = $conexion->prepare("
        UPDATE inventario_productos_terminados
        SET stock = stock - ?
        WHERE id_producto = ?
          AND stock >= ?
    ");

    if (!$stmt) {
        throw new Exception(
            "Error al preparar la actualización del inventario."
        );
    }

    $stmt->bind_param(
        "iii",
        $cantidad,
        $id_producto,
        $cantidad
    );

    if (!$stmt->execute()) {
        throw new Exception(
            "No fue posible actualizar las existencias."
        );
    }

    if ($stmt->affected_rows !== 1) {
        $stmt->close();

        throw new RuntimeException(
            "No fue posible descontar las existencias. Verifica el stock disponible."
        );
    }

    $stmt->close();

    /* REGISTRAR MOVIMIENTO ADMINISTRATIVO */
    $stmt = $conexion->prepare("
        INSERT INTO movimientos_productos_terminados (
            id_producto,
            tipo,
            cantidad,
            stock_anterior,
            stock_resultante,
            id_producto_terminado,
            id_detalle_factura,
            observaciones
        ) VALUES (?, 'Salida', ?, ?, ?, NULL, NULL, ?)
    ");

    if (!$stmt) {
        throw new Exception(
            "Error al preparar el registro del movimiento."
        );
    }

    $stmt->bind_param(
        "iddds",
        $id_producto,
        $cantidad,
        $stockAnterior,
        $stockResultante,
        $observaciones
    );

    if (!$stmt->execute()) {
        throw new Exception(
            "No fue posible registrar el movimiento."
        );
    }

    $stmt->close();

    /* CONFIRMAR TRANSACCIÓN */
    if (!$conexion->commit()) {
        throw new Exception(
            "No fue posible confirmar el retiro."
        );
    }

    responderRetiroPT(
        true,
        "Retiro administrativo registrado correctamente. Stock restante: " .
        rtrim(
            rtrim(number_format($stockResultante, 2, '.', ''), '0'),
            '.'
        )
    );

} catch (Throwable $e) {

    try {
        $conexion->rollback();
    } catch (Throwable $rollbackError) {
        error_log(
            "Error al revertir retiro PT: " .
            $rollbackError->getMessage()
        );
    }

    error_log(
        "Error en retiro administrativo PT: " .
        $e->getMessage()
    );

    $esValidacion = $e instanceof RuntimeException;

    responderRetiroPT(
        false,
        $esValidacion
            ? $e->getMessage()
            : "No fue posible registrar el retiro administrativo.",
        $esValidacion ? 400 : 500
    );
}
