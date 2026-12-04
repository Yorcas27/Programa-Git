
<?php

require_once("../../includes/sesion.php");

$titulo = "Historial de Movimientos";
$css = "InventariosProductosTerminados.css";

require_once("../../includes/conexion.php");
require_once("../../includes/header.php");

/* FORMATO DE CANTIDADES */
function formatoHistorialPT($cantidad) {
    return rtrim(
        rtrim(number_format((float)$cantidad, 2, ',', '.'), '0'),
        ','
    );
}

/* CONSULTAR MOVIMIENTOS */
$sql = "
    SELECT
        m.id_movimiento,
        m.fecha,
        m.tipo,
        m.cantidad,
        m.stock_anterior,
        m.stock_resultante,
        m.observaciones,
        p.nombre,
        p.presentacion
    FROM movimientos_productos_terminados m
    LEFT JOIN productos p
        ON m.id_producto = p.id_producto
    ORDER BY
        m.fecha DESC,
        m.id_movimiento DESC
";

$resultado = $conexion->query($sql);

$errorConsulta = !$resultado;

if ($errorConsulta) {
    error_log("Error consultando historial PT: " . $conexion->error);
}

$totalMovimientos = $resultado ? $resultado->num_rows : 0;

?>

<main class="contenido">

    <!-- NAVEGACIÓN -->
    <div class="volver">

        <a href="InventariosProductosTerminados.php">
            ← Volver al Inventario
        </a>

        <a href="/YCL_Solutions/DASHBOARD/Dashboard.php" class="btn-inicio">
            ⌂ Inicio
        </a>

    </div>

    <!-- ENCABEZADO -->
    <header class="encabezado">

        <h1>Historial de Movimientos</h1>

        <p>
            Consulta las entradas, salidas y ajustes registrados
            en el inventario de productos terminados.
        </p>

    </header>

    <!-- HISTORIAL -->
    <section class="panel">

        <div class="panel-header historial-panel-header">

            <div>
                <h2>Registro de movimientos</h2>

                <p>
                    Consulta la trazabilidad de las existencias.
                </p>
            </div>

            <!-- CONTROLES -->
            <div class="historial-acciones">

                <input
                    type="text"
                    id="buscarMovimientosPT"
                    placeholder="Buscar movimiento..."
                >

                <select id="filtrarTipoPT">

                    <option value="">Todos los movimientos</option>
                    <option value="entrada">Entradas</option>
                    <option value="salida">Salidas</option>
                    <option value="ajuste">Ajustes</option>

                </select>

                <button
                    type="button"
                    onclick="window.location.href='ExportarHistorialPT.php'"
                >
                    ↓ Exportar a Excel
                </button>

                <button
                    type="button"
                    onclick="window.location.href='ExportarHistorialPT_PDF.php'"
                >
                    ↓ Exportar a PDF
                </button>

                <button
                    type="button"
                    onclick="window.location.reload()"
                >
                    ↻ Actualizar
                </button>

            </div>

        </div>

        <!-- TABLA -->
        <div class="tabla-contenedor">

            <table id="tablaMovimientosPT">

                <thead>

                    <tr>
                        <th>Fecha</th>
                        <th>Producto</th>
                        <th>Presentación</th>
                        <th>Tipo</th>
                        <th>Cantidad</th>
                        <th>Stock Anterior</th>
                        <th>Stock Resultante</th>
                        <th>Observaciones</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($errorConsulta): ?>

                        <tr>
                            <td colspan="8">
                                No fue posible consultar el historial.
                                Intenta nuevamente.
                            </td>
                        </tr>

                    <?php elseif ($resultado && $resultado->num_rows > 0): ?>

                        <?php while ($movimiento = $resultado->fetch_assoc()): ?>

                            <?php
                            $tipo = $movimiento['tipo'];
                            $claseTipo = strtolower($tipo);
                            ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars(
                                        date('d/m/Y H:i', strtotime($movimiento['fecha']))
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $movimiento['nombre'] ?? 'Producto no disponible'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $movimiento['presentacion'] ?? 'No especificada'
                                    ) ?>
                                </td>

                                <td>
                                    <span class="movimiento-<?= htmlspecialchars($claseTipo) ?>">
                                        <?= htmlspecialchars($tipo) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        formatoHistorialPT($movimiento['cantidad'])
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        formatoHistorialPT($movimiento['stock_anterior'])
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        formatoHistorialPT($movimiento['stock_resultante'])
                                    ) ?>
                                </td>

                                <td>
                                    <?= nl2br(htmlspecialchars(
                                        $movimiento['observaciones'] ?? 'Sin observaciones'
                                    )) ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8">
                                Todavía no hay movimientos registrados.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <!-- TOTAL -->
        <div class="ultima-actualizacion">

            Total de movimientos registrados:
            <strong>
                <?= number_format($totalMovimientos, 0, ',', '.') ?>
            </strong>

        </div>

    </section>

</main>

<script>

/* FILTRAR HISTORIAL */
function filtrarMovimientosPT() {

    const texto = document
        .getElementById("buscarMovimientosPT")
        .value
        .toLowerCase()
        .trim();

    const tipo = document
        .getElementById("filtrarTipoPT")
        .value
        .toLowerCase();

    const filas = document.querySelectorAll(
        "#tablaMovimientosPT tbody tr"
    );

    filas.forEach(function(fila) {

        const contenido = fila.textContent.toLowerCase();

        const coincideTexto = contenido.includes(texto);

        const coincideTipo =
            tipo === "" || contenido.includes(tipo);

        fila.style.display =
            coincideTexto && coincideTipo ? "" : "none";

    });

}

/* BÚSQUEDA */
document
    .getElementById("buscarMovimientosPT")
    .addEventListener("input", filtrarMovimientosPT);

/* FILTRO POR TIPO */
document
    .getElementById("filtrarTipoPT")
    .addEventListener("change", filtrarMovimientosPT);

</script>

<?php
include("../../includes/footer.php");
?>
