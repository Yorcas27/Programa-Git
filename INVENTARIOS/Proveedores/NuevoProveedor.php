
<?php

require_once("../../includes/conexion.php");

$titulo = "NUEVO PROVEEDOR";
$css = "Proveedores.css";

$error = "";

/* GENERAR SIGUIENTE CÓDIGO */

$generarCodigo = function () use ($conexion) {

    $sqlCodigo = "SELECT COALESCE(
                    MAX(CAST(SUBSTRING(codigo, 4) AS UNSIGNED)),
                    0
                  ) AS ultimo
                  FROM proveedores
                  WHERE codigo REGEXP '^PRV[0-9]+$'";

    $resultado = $conexion->query($sqlCodigo);

    $fila = $resultado->fetch_assoc();

    $numero = (int) $fila["ultimo"] + 1;

    return "PRV" . str_pad($numero, 3, "0", STR_PAD_LEFT);
};

/* CÓDIGO QUE SE MOSTRARÁ EN EL FORMULARIO */

try {

    $codigoSiguiente = $generarCodigo();

} catch (mysqli_sql_exception $e) {

    $codigoSiguiente = "";
    $error = "No fue posible generar el código del proveedor.";

}

/* PROCESAR FORMULARIO */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    /* DATOS DEL FORMULARIO */

    $nombre = trim($_POST["nombre"] ?? "");
    $nit = trim($_POST["nit"] ?? "");
    $contacto = trim($_POST["contacto"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $direccion = trim($_POST["direccion"] ?? "");
    $ciudad = trim($_POST["ciudad"] ?? "");
    $estado = $_POST["estado"] ?? "Activo";
    $observaciones = trim($_POST["observaciones"] ?? "");

    /* VALIDACIONES */

    if ($nombre === "") {

        $error = "El nombre del proveedor es obligatorio.";

    } elseif (!in_array($estado, ["Activo", "Inactivo"], true)) {

        $error = "El estado seleccionado no es válido.";

    } else {

        try {

            /* GENERAR CÓDIGO DEFINITIVO AL GUARDAR */

            $codigo = $generarCodigo();

            /* REGISTRAR PROVEEDOR */

            $sql = "INSERT INTO proveedores
                    (codigo, nombre, nit, contacto, telefono, correo,
                     direccion, ciudad, estado, observaciones)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conexion->prepare($sql);

            if (!$stmt) {

                throw new Exception("Error al preparar el registro.");

            }

            $stmt->bind_param(
                "ssssssssss",
                $codigo,
                $nombre,
                $nit,
                $contacto,
                $telefono,
                $correo,
                $direccion,
                $ciudad,
                $estado,
                $observaciones
            );

            $stmt->execute();

            $stmt->close();

            header("Location: Proveedores.php");
            exit;

        } catch (mysqli_sql_exception $e) {

            if ($e->getCode() == 1062) {

                $error = "El código del proveedor ya existe. Intenta nuevamente.";

            } else {

                $error = "No fue posible registrar el proveedor.";

            }

        } catch (Exception $e) {

            $error = "No fue posible procesar el registro.";

        }

        /* ACTUALIZAR CÓDIGO MOSTRADO SI HAY ERROR */

        try {

            $codigoSiguiente = $generarCodigo();

        } catch (mysqli_sql_exception $e) {

            $codigoSiguiente = "";

        }
    }
}

include("../../includes/header.php");

?>

<div class="contenedor proveedores-modulo">

    <div class="volver">

        <a href="Proveedores.php">
            ← Volver a Proveedores
        </a>

        <a href="/YCL_Solutions/DASHBOARD/Dashboard.php" class="btn-inicio">
            ⌂ Inicio
        </a>

    </div>

    <div class="encabezado">

        <h1>Nuevo Proveedor</h1>

        <p>
            Registra un nuevo proveedor para el suministro de insumos.
        </p>

    </div>

    <?php if ($error !== ""): ?>

        <div class="mensaje-error">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>

    <section class="panel">

        <form method="POST" action="">

            <div class="grupo-formulario">

                <div class="campo">

                    <label for="codigo">Código</label>

                    <input
                        type="text"
                        id="codigo"
                        value="<?php echo htmlspecialchars($codigoSiguiente); ?>"
                        readonly
                    >

                </div>

                <div class="campo">

                    <label for="nombre">Nombre del Proveedor</label>

                    <input
                        type="text"
                        id="nombre"
                        name="nombre"
                        required
                        value="<?php echo htmlspecialchars($_POST["nombre"] ?? ""); ?>"
                    >

                </div>

            </div>

            <div class="grupo-formulario">

                <div class="campo">

                    <label for="nit">NIT</label>

                    <input
                        type="text"
                        id="nit"
                        name="nit"
                        value="<?php echo htmlspecialchars($_POST["nit"] ?? ""); ?>"
                    >

                </div>

                <div class="campo">

                    <label for="contacto">Contacto</label>

                    <input
                        type="text"
                        id="contacto"
                        name="contacto"
                        value="<?php echo htmlspecialchars($_POST["contacto"] ?? ""); ?>"
                    >

                </div>

            </div>

            <div class="grupo-formulario">

                <div class="campo">

                    <label for="telefono">Teléfono</label>

                    <input
                        type="text"
                        id="telefono"
                        name="telefono"
                        value="<?php echo htmlspecialchars($_POST["telefono"] ?? ""); ?>"
                    >

                </div>

                <div class="campo">

                    <label for="correo">Correo electrónico</label>

                    <input
                        type="email"
                        id="correo"
                        name="correo"
                        value="<?php echo htmlspecialchars($_POST["correo"] ?? ""); ?>"
                    >

                </div>

            </div>

            <div class="grupo-formulario">

                <div class="campo">

                    <label for="ciudad">Ciudad</label>

                    <input
                        type="text"
                        id="ciudad"
                        name="ciudad"
                        value="<?php echo htmlspecialchars($_POST["ciudad"] ?? ""); ?>"
                    >

                </div>

                <div class="campo">

                    <label for="estado">Estado</label>

                    <select id="estado" name="estado">

                        <option value="Activo"
                            <?php echo ($_POST["estado"] ?? "Activo") === "Activo" ? "selected" : ""; ?>>
                            Activo
                        </option>

                        <option value="Inactivo"
                            <?php echo ($_POST["estado"] ?? "") === "Inactivo" ? "selected" : ""; ?>>
                            Inactivo
                        </option>

                    </select>

                </div>

            </div>

            <div class="campo">

                <label for="direccion">Dirección</label>

                <textarea
                    id="direccion"
                    name="direccion"
                    rows="3"
                ><?php echo htmlspecialchars($_POST["direccion"] ?? ""); ?></textarea>

            </div>

            <div class="campo">

                <label for="observaciones">Observaciones</label>

                <textarea
                    id="observaciones"
                    name="observaciones"
                    rows="3"
                ><?php echo htmlspecialchars($_POST["observaciones"] ?? ""); ?></textarea>

            </div>

            <div class="acciones-formulario">

                <button type="submit" class="btn btn-guardar">
                    Guardar
                </button>

                <button type="reset" class="btn btn-limpiar">
                    Limpiar
                </button>

                <a href="Proveedores.php" class="btn btn-cancelar">
                    Cancelar
                </a>

            </div>

        </form>

    </section>

</div>

<?php

include("../../includes/footer.php");

?>
