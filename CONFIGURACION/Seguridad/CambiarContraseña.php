
<?php

/* SEGURIDAD */

include("../../includes/sesion.php");

/* CONFIGURACIÓN */

$titulo = "Cambiar Contraseña";
$css = "Seguridad.css";

include("../../includes/config.php");
include("../../includes/conexion.php");

/* DATOS DE SESIÓN */

$idUsuario = (int) ($_SESSION["id_usuario"] ?? 0);

if ($idUsuario <= 0) {
    header("Location: ../../LOGIN/Login.php");
    exit;
}

/* TOKEN DE SEGURIDAD */

if (empty($_SESSION["token_cambiar_contrasena"])) {
    $_SESSION["token_cambiar_contrasena"] = bin2hex(random_bytes(32));
}

$token = $_SESSION["token_cambiar_contrasena"];

/* MENSAJES */

$mensaje = "";
$tipoMensaje = "";

/* PROCESAR FORMULARIO */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $actual = $_POST["actual"] ?? "";
    $nueva = $_POST["nueva"] ?? "";
    $confirmar = $_POST["confirmar"] ?? "";
    $tokenFormulario = $_POST["token"] ?? "";

    /* VALIDAR TOKEN */

    if (
        empty($tokenFormulario) ||
        !hash_equals($_SESSION["token_cambiar_contrasena"], $tokenFormulario)
    ) {

        $mensaje = "La solicitud no es válida. Actualice la página e intente nuevamente.";
        $tipoMensaje = "error";

    } elseif (
        trim($actual) === "" ||
        trim($nueva) === "" ||
        trim($confirmar) === ""
    ) {

        $mensaje = "Todos los campos son obligatorios.";
        $tipoMensaje = "error";

    } else {

        /* CONSULTAR CONTRASEÑA ACTUAL */

        $sql = "SELECT contrasena
                FROM usuarios
                WHERE id_usuario = ?
                LIMIT 1";

        $stmt = $conexion->prepare($sql);

        if ($stmt) {

            $stmt->bind_param("i", $idUsuario);
            $stmt->execute();

            $resultado = $stmt->get_result();

            if ($resultado->num_rows === 1) {

                $usuarioDB = $resultado->fetch_assoc();
                $contrasenaActualDB = $usuarioDB["contrasena"];

                /* VERIFICAR CONTRASEÑA ACTUAL */

                if (!password_verify($actual, $contrasenaActualDB)) {

                    $mensaje = "La contraseña actual es incorrecta.";
                    $tipoMensaje = "error";

                } else {

                    /* VALIDAR LONGITUD */

                    $longitud = function_exists("mb_strlen")
                        ? mb_strlen($nueva, "UTF-8")
                        : strlen($nueva);

                    if ($longitud < 8) {

                        $mensaje = "La nueva contraseña debe tener mínimo 8 caracteres.";
                        $tipoMensaje = "error";

                    } elseif (!preg_match("/[A-Z]/", $nueva)) {

                        $mensaje = "La nueva contraseña debe contener al menos una mayúscula.";
                        $tipoMensaje = "error";

                    } elseif (!preg_match("/[a-z]/", $nueva)) {

                        $mensaje = "La nueva contraseña debe contener al menos una minúscula.";
                        $tipoMensaje = "error";

                    } elseif (!preg_match("/[0-9]/", $nueva)) {

                        $mensaje = "La nueva contraseña debe contener al menos un número.";
                        $tipoMensaje = "error";

                    } elseif (!preg_match("/[^A-Za-z0-9]/", $nueva)) {

                        $mensaje = "La nueva contraseña debe contener al menos un carácter especial.";
                        $tipoMensaje = "error";

                    } elseif ($nueva !== $confirmar) {

                        $mensaje = "Las contraseñas nuevas no coinciden.";
                        $tipoMensaje = "error";

                    } elseif (password_verify($nueva, $contrasenaActualDB)) {

                        $mensaje = "La nueva contraseña debe ser diferente a la actual.";
                        $tipoMensaje = "error";

                    } else {

                        /* GENERAR HASH */

                        $hash = password_hash($nueva, PASSWORD_DEFAULT);

                        /* ACTUALIZAR CONTRASEÑA */

                        $sqlActualizar = "UPDATE usuarios
                                          SET contrasena = ?,
                                              intentos_fallidos = 0,
                                              bloqueado_hasta = NULL
                                          WHERE id_usuario = ?";

                        $stmtActualizar = $conexion->prepare($sqlActualizar);

                        if ($stmtActualizar) {

                            $stmtActualizar->bind_param(
                                "si",
                                $hash,
                                $idUsuario
                            );

                            if ($stmtActualizar->execute()) {

                                $mensaje = "La contraseña se actualizó correctamente.";
                                $tipoMensaje = "exito";

                                /* RENOVAR TOKEN */

                                $_SESSION["token_cambiar_contrasena"] =
                                    bin2hex(random_bytes(32));

                                /* ACTUALIZAR ACTIVIDAD */

                                $_SESSION["ultima_actividad"] = time();

                            } else {

                                $mensaje = "No fue posible actualizar la contraseña.";
                                $tipoMensaje = "error";
                            }

                            $stmtActualizar->close();

                        } else {

                            $mensaje = "No fue posible preparar la actualización.";
                            $tipoMensaje = "error";
                        }
                    }
                }

            } else {

                $mensaje = "No se encontró la cuenta del usuario.";
                $tipoMensaje = "error";
            }

            $stmt->close();

        } else {

            $mensaje = "No fue posible consultar la información de la cuenta.";
            $tipoMensaje = "error";
        }
    }
}

/* CARGAR HEADER */

include("../../includes/header.php");

?>

<main class="contenido">

    <!-- BARRA SUPERIOR -->

    <div class="barra-superior">

        <a href="Seguridad.php" class="btn-volver">
            ← Volver a Seguridad
        </a>

    </div>


    <!-- ENCABEZADO -->

    <header class="encabezado">

        <h1>Cambiar Contraseña</h1>

        <p>
            Actualice la contraseña utilizada para acceder al sistema.
        </p>

    </header>


    <!-- FORMULARIO -->

    <section class="formulario-seguridad">

        <h2>Seguridad de la cuenta</h2>

        <p>
            Ingrese su contraseña actual y registre una nueva.
        </p>

        <?php if (!empty($mensaje)): ?>

            <div class="mensaje-formulario <?= htmlspecialchars($tipoMensaje) ?>">
                <?= htmlspecialchars($mensaje) ?>
            </div>

        <?php endif; ?>


        <form method="POST" id="formCambiarContrasena">

            <input
                type="hidden"
                name="token"
                value="<?= htmlspecialchars($_SESSION["token_cambiar_contrasena"]) ?>"
            >

            <div class="grupo-formulario">

                <!-- CONTRASEÑA ACTUAL -->

                <div class="campo">

                    <label for="actual">
                        Contraseña actual
                    </label>

                    <div class="campo-contrasena">

                        <input
                            type="password"
                            id="actual"
                            name="actual"
                            placeholder="Ingrese su contraseña actual"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="btn-mostrar"
                            data-target="actual"
                        >
                            Mostrar
                        </button>

                    </div>

                </div>


                <!-- NUEVA CONTRASEÑA -->

                <div class="campo">

                    <label for="nueva">
                        Nueva contraseña
                    </label>

                    <div class="campo-contrasena">

                        <input
                            type="password"
                            id="nueva"
                            name="nueva"
                            placeholder="Ingrese la nueva contraseña"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="btn-mostrar"
                            data-target="nueva"
                        >
                            Mostrar
                        </button>

                    </div>

                    <!-- REQUISITOS -->

                    <div class="requisitos-contrasena">

                        <p>La contraseña debe contener:</p>

                        <ul>

                            <li id="reglaLongitud">
                                Mínimo 8 caracteres
                            </li>

                            <li id="reglaMayuscula">
                                Una letra mayúscula (A-Z)
                            </li>

                            <li id="reglaMinuscula">
                                Una letra minúscula (a-z)
                            </li>

                            <li id="reglaNumero">
                                Un número (0-9)
                            </li>

                            <li id="reglaEspecial">
                                Un carácter especial (@, #, $, %, &, *)
                            </li>

                        </ul>

                    </div>

                </div>


                <!-- CONFIRMAR CONTRASEÑA -->

                <div class="campo">

                    <label for="confirmar">
                        Confirmar nueva contraseña
                    </label>

                    <div class="campo-contrasena">

                        <input
                            type="password"
                            id="confirmar"
                            name="confirmar"
                            placeholder="Confirme la nueva contraseña"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="btn-mostrar"
                            data-target="confirmar"
                        >
                            Mostrar
                        </button>

                    </div>

                    <p id="mensajeCoincidencia"></p>

                </div>

            </div>


            <!-- BOTONES -->

            <div class="acciones-formulario">

                <a href="Seguridad.php" class="btn-cancelar">
                    Cancelar
                </a>

                <button type="submit" class="btn-guardar">
                    Guardar Contraseña
                </button>

            </div>

        </form>

    </section>

</main>


<!-- JAVASCRIPT -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    const nueva = document.getElementById("nueva");
    const confirmar = document.getElementById("confirmar");
    const formulario = document.getElementById("formCambiarContrasena");

    const reglas = {
        longitud: document.getElementById("reglaLongitud"),
        mayuscula: document.getElementById("reglaMayuscula"),
        minuscula: document.getElementById("reglaMinuscula"),
        numero: document.getElementById("reglaNumero"),
        especial: document.getElementById("reglaEspecial")
    };

    const mensajeCoincidencia =
        document.getElementById("mensajeCoincidencia");


    /* VALIDAR REQUISITOS */

    function validarContrasena() {

        const valor = nueva.value;

        const cumple = {
            longitud: valor.length >= 8,
            mayuscula: /[A-Z]/.test(valor),
            minuscula: /[a-z]/.test(valor),
            numero: /[0-9]/.test(valor),
            especial: /[^A-Za-z0-9]/.test(valor)
        };

        Object.keys(cumple).forEach(function (regla) {

            reglas[regla].classList.toggle("cumple", cumple[regla]);

            reglas[regla].classList.toggle("no-cumple", !cumple[regla]);

        });

        return Object.values(cumple).every(Boolean);
    }


    /* COMPROBAR COINCIDENCIA */

    function validarCoincidencia() {

        if (confirmar.value === "") {

            mensajeCoincidencia.textContent = "";
            mensajeCoincidencia.className = "";

            return false;
        }

        if (nueva.value === confirmar.value) {

            mensajeCoincidencia.textContent = "Las contraseñas coinciden.";
            mensajeCoincidencia.className = "coincide";

            return true;

        } else {

            mensajeCoincidencia.textContent = "Las contraseñas no coinciden.";
            mensajeCoincidencia.className = "no-coincide";

            return false;
        }
    }


    /* EVENTOS */

    nueva.addEventListener("input", function () {

        validarContrasena();
        validarCoincidencia();

    });

    confirmar.addEventListener("input", validarCoincidencia);


    /* MOSTRAR U OCULTAR CONTRASEÑAS */

    document.querySelectorAll(".btn-mostrar").forEach(function (boton) {

        boton.addEventListener("click", function () {

            const campo = document.getElementById(
                boton.dataset.target
            );

            if (campo.type === "password") {

                campo.type = "text";
                boton.textContent = "Ocultar";

            } else {

                campo.type = "password";
                boton.textContent = "Mostrar";
            }

        });

    });


    /* VALIDACIÓN ANTES DE ENVIAR */

    formulario.addEventListener("submit", function (evento) {

        const contrasenaValida = validarContrasena();
        const contrasenasCoinciden = validarCoincidencia();

        if (!contrasenaValida || !contrasenasCoinciden) {

            evento.preventDefault();

            alert("Verifique los requisitos de la nueva contraseña.");

        }

    });

});

</script>


<?php

include("../../includes/footer.php");

?>
