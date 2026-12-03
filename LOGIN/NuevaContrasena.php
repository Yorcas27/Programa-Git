<?php

/* CONFIGURACIÓN */

session_start();

$titulo = "Nueva Contraseña";
$css = "RecuperarAcceso.css";

include("../includes/config.php");
include("../includes/conexion.php");

/* VERIFICAR RECUPERACIÓN */

if (
    !isset($_SESSION["recuperacion_id_usuario"]) ||
    !isset($_SESSION["recuperacion_verificada"]) ||
    $_SESSION["recuperacion_verificada"] !== true
) {
    header("Location: RecuperarAcceso.php");
    exit;
}

/* DATOS DE RECUPERACIÓN */

$idUsuario = (int) $_SESSION["recuperacion_id_usuario"];
$tipoRecuperacion = $_SESSION["recuperacion_tipo"] ?? "contrasena";

$error = "";
$exito = "";
$usuarioRecuperado = "";
$usuarioFinal = "";

/* OBTENER USUARIO */

$sqlUsuario = "SELECT usuario
               FROM usuarios
               WHERE id_usuario = ?
               LIMIT 1";

$stmtUsuario = $conexion->prepare($sqlUsuario);

if ($stmtUsuario) {

    $stmtUsuario->bind_param("i", $idUsuario);
    $stmtUsuario->execute();

    $resultadoUsuario = $stmtUsuario->get_result();
    $datosUsuario = $resultadoUsuario->fetch_assoc();

    $stmtUsuario->close();

    if ($datosUsuario) {
        $usuarioRecuperado = $datosUsuario["usuario"];
    }
}

/* PROCESAR CAMBIO DE CONTRASEÑA */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    (
        $tipoRecuperacion === "contrasena" ||
        $tipoRecuperacion === "ambos"
    )
) {

    $nuevaContrasena = $_POST["nueva_contrasena"] ?? "";
    $confirmarContrasena = $_POST["confirmar_contrasena"] ?? "";

    /* VALIDAR CONTRASEÑA */

    $longitudContrasena = function_exists("mb_strlen")
        ? mb_strlen($nuevaContrasena, "UTF-8")
        : strlen($nuevaContrasena);

    if (
        $nuevaContrasena === "" ||
        $confirmarContrasena === ""
    ) {

        $error = "Complete todos los campos.";

    } elseif ($longitudContrasena < 8) {

        $error = "La contraseña debe tener mínimo 8 caracteres.";

    } elseif (!preg_match("/[A-Z]/", $nuevaContrasena)) {

        $error = "La contraseña debe contener al menos una letra mayúscula.";

    } elseif (!preg_match("/[a-z]/", $nuevaContrasena)) {

        $error = "La contraseña debe contener al menos una letra minúscula.";

    } elseif (!preg_match("/[0-9]/", $nuevaContrasena)) {

        $error = "La contraseña debe contener al menos un número.";

    } elseif (!preg_match("/[^A-Za-z0-9]/", $nuevaContrasena)) {

        $error = "La contraseña debe contener al menos un carácter especial.";

    } elseif ($nuevaContrasena !== $confirmarContrasena) {

        $error = "Las contraseñas no coinciden.";

    } else {

        /* ACTUALIZAR CONTRASEÑA */

        $hashContrasena = password_hash(
            $nuevaContrasena,
            PASSWORD_DEFAULT
        );

        $sqlActualizar = "UPDATE usuarios
                          SET contrasena = ?,
                              intentos_fallidos = 0,
                              bloqueado_hasta = NULL
                          WHERE id_usuario = ?";

        $stmtActualizar = $conexion->prepare($sqlActualizar);

        if ($stmtActualizar) {

            $stmtActualizar->bind_param(
                "si",
                $hashContrasena,
                $idUsuario
            );

            if ($stmtActualizar->execute()) {

                /* CONFIRMACIÓN */

                $exito = "Contraseña actualizada correctamente.";

                /* GUARDAR DATOS ANTES DE LIMPIAR SESIÓN */

                $usuarioFinal = $usuarioRecuperado;

                /* LIMPIAR RECUPERACIÓN */

                unset($_SESSION["recuperacion_id_usuario"]);
                unset($_SESSION["recuperacion_tipo"]);
                unset($_SESSION["recuperacion_medio"]);
                unset($_SESSION["recuperacion_destino"]);
                unset($_SESSION["recuperacion_codigo_prueba"]);
                unset($_SESSION["recuperacion_verificada"]);
                unset($_SESSION["recuperacion_id"]);

            } else {

                $error = "No fue posible actualizar la contraseña.";
            }

            $stmtActualizar->close();

        } else {

            $error = "No fue posible procesar la solicitud.";
        }
    }
}

/* RECUPERACIÓN SOLAMENTE DE USUARIO */

if (
    $tipoRecuperacion === "usuario" &&
    $_SERVER["REQUEST_METHOD"] !== "POST"
) {

    if ($usuarioRecuperado !== "") {

        $exito = "Usuario recuperado correctamente.";

        /* LIMPIAR RECUPERACIÓN */

        unset($_SESSION["recuperacion_id_usuario"]);
        unset($_SESSION["recuperacion_tipo"]);
        unset($_SESSION["recuperacion_medio"]);
        unset($_SESSION["recuperacion_destino"]);
        unset($_SESSION["recuperacion_codigo_prueba"]);
        unset($_SESSION["recuperacion_verificada"]);
        unset($_SESSION["recuperacion_id"]);

    } else {

        $error = "No fue posible recuperar el usuario.";
    }
}

/* MOSTRAR INTERFAZ */

include("../includes/header.php");

?>

<div class="recuperacion-container">

    <div class="recuperacion-card">

        <!-- LOGO -->

        <div class="logo-placeholder">

            <img
                src="../IMG/pastelera.jpg"
                alt="Pastelera"
            >

        </div>

        <!-- TÍTULO -->

        <h2>
            Recuperación de acceso
        </h2>

        <p class="subtitulo">
            YCL Solutions
        </p>

        <!-- ERROR -->

        <?php if ($error !== ""): ?>

            <div
                style="
                    margin-bottom:20px;
                    padding:12px;
                    background:#fdecea;
                    border:1px solid #f5c6cb;
                    border-radius:8px;
                    color:#c0392b;
                    font-size:13px;
                    text-align:center;
                "
            >
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <!-- RECUPERACIÓN DE USUARIO -->

        <?php if (
            $tipoRecuperacion === "usuario" &&
            $exito !== ""
        ): ?>

            <p class="bienvenida">
                Su usuario de acceso es:
            </p>

            <div
                style="
                    margin-bottom:20px;
                    padding:14px;
                    background:#eaf7ee;
                    border:1px solid #b7dfc2;
                    border-radius:8px;
                    color:#1e7e34;
                    font-size:16px;
                    font-weight:600;
                    text-align:center;
                "
            >
                <?= htmlspecialchars($usuarioRecuperado) ?>
            </div>

            <p class="bienvenida">
                Ahora puede utilizar este usuario para iniciar sesión.
            </p>

            <a
                href="Login.php"
                class="btn-recuperar"
                style="
                    display:block;
                    text-decoration:none;
                    text-align:center;
                "
            >
                Ir al inicio de sesión
            </a>

        <!-- RECUPERACIÓN DE CONTRASEÑA -->

        <?php elseif (
            $tipoRecuperacion === "contrasena" ||
            $tipoRecuperacion === "ambos"
        ): ?>

            <?php if ($exito === ""): ?>

                <?php if ($tipoRecuperacion === "contrasena"): ?>

                    <p class="bienvenida">
                        Ingrese una nueva contraseña para recuperar
                        el acceso a su cuenta.
                    </p>

                <?php else: ?>

                    <p class="bienvenida">
                        Su usuario de acceso es:
                    </p>

                    <div
                        style="
                            margin-bottom:20px;
                            padding:14px;
                            background:#eaf7ee;
                            border:1px solid #b7dfc2;
                            border-radius:8px;
                            color:#1e7e34;
                            font-size:16px;
                            font-weight:600;
                            text-align:center;
                        "
                    >
                        <?= htmlspecialchars($usuarioRecuperado) ?>
                    </div>

                    <p class="bienvenida">
                        Ahora establezca una nueva contraseña para
                        completar la recuperación de acceso.
                    </p>

                <?php endif; ?>

                <!-- FORMULARIO DE NUEVA CONTRASEÑA -->

                <form
                    method="POST"
                    action="NuevaContrasena.php"
                    id="formNuevaContrasena"
                >

                    <!-- NUEVA CONTRASEÑA -->

                    <label for="nueva_contrasena">
                        Nueva contraseña
                    </label>

                    <div class="campo-contrasena">

                        <input
                            type="password"
                            id="nueva_contrasena"
                            name="nueva_contrasena"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="btn-mostrar"
                            data-target="nueva_contrasena"
                            aria-label="Mostrar contraseña"
                        >
                            Mostrar
                        </button>

                    </div>

                    <!-- REQUISITOS -->

                    <div class="requisitos-contrasena">

                        <p>
                            La contraseña debe contener:
                        </p>

                        <ul>

                            <li id="reqLongitud" class="no-cumple">
                                Al menos 8 caracteres
                            </li>

                            <li id="reqMayuscula" class="no-cumple">
                                Una letra mayúscula
                            </li>

                            <li id="reqMinuscula" class="no-cumple">
                                Una letra minúscula
                            </li>

                            <li id="reqNumero" class="no-cumple">
                                Un número
                            </li>

                            <li id="reqEspecial" class="no-cumple">
                                Un carácter especial
                            </li>

                        </ul>

                    </div>

                    <!-- CONFIRMAR CONTRASEÑA -->

                    <label for="confirmar_contrasena">
                        Confirmar contraseña
                    </label>

                    <div class="campo-contrasena">

                        <input
                            type="password"
                            id="confirmar_contrasena"
                            name="confirmar_contrasena"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="btn-mostrar"
                            data-target="confirmar_contrasena"
                            aria-label="Mostrar contraseña"
                        >
                            Mostrar
                        </button>

                    </div>

                    <!-- COINCIDENCIA -->

                    <p
                        id="mensajeCoincidencia"
                        class="mensaje-coincidencia"
                    ></p>

                    <!-- ACTUALIZAR -->

                    <button
                        type="submit"
                        class="btn-recuperar"
                    >
                        Actualizar contraseña
                    </button>

                </form>

            <?php else: ?>

                <p class="bienvenida">
                    <?= htmlspecialchars($exito) ?>
                </p>

                <?php if ($tipoRecuperacion === "ambos"): ?>

                    <div
                        style="
                            margin-bottom:12px;
                            padding:14px;
                            background:#eaf7ee;
                            border:1px solid #b7dfc2;
                            border-radius:8px;
                            color:#1e7e34;
                            font-size:14px;
                            text-align:center;
                        "
                    >
                        Usuario recuperado:
                        <strong>
                            <?= htmlspecialchars($usuarioFinal) ?>
                        </strong>
                    </div>

                <?php endif; ?>

                <div
                    style="
                        margin-bottom:20px;
                        padding:14px;
                        background:#eaf7ee;
                        border:1px solid #b7dfc2;
                        border-radius:8px;
                        color:#1e7e34;
                        font-size:14px;
                        text-align:center;
                    "
                >
                    Ya puede iniciar sesión con su nueva contraseña.
                </div>

                <a
                    href="Login.php"
                    class="btn-recuperar"
                    style="
                        display:block;
                        text-decoration:none;
                        text-align:center;
                    "
                >
                    Ir al inicio de sesión
                </a>

            <?php endif; ?>

        <?php endif; ?>

        <!-- VOLVER -->

        <?php if ($exito === "" && $tipoRecuperacion !== "ambos"): ?>

            <a
                href="RecuperarAcceso.php"
                class="enlace-login"
            >
                ← Volver a recuperación
            </a>

        <?php endif; ?>

        <p class="nota">
            La recuperación es temporal y de un solo uso.
            <br>
            YCL Solutions © 2026
        </p>

    </div>

</div>

<script>

/* ELEMENTOS */

const campoNueva = document.getElementById("nueva_contrasena");
const campoConfirmar = document.getElementById("confirmar_contrasena");
const formulario = document.getElementById("formNuevaContrasena");

/* VALIDAR REQUISITOS */

function validarRequisitos() {

    if (!campoNueva) {
        return false;
    }

    const contrasena = campoNueva.value;

    const requisitos = {
        reqLongitud: contrasena.length >= 8,
        reqMayuscula: /[A-Z]/.test(contrasena),
        reqMinuscula: /[a-z]/.test(contrasena),
        reqNumero: /[0-9]/.test(contrasena),
        reqEspecial: /[^A-Za-z0-9]/.test(contrasena)
    };

    let todosCumplidos = true;

    Object.entries(requisitos).forEach(([id, cumple]) => {

        const elemento = document.getElementById(id);

        if (elemento) {

            elemento.classList.toggle("cumple", cumple);
            elemento.classList.toggle("no-cumple", !cumple);

        }

        if (!cumple) {
            todosCumplidos = false;
        }

    });

    return todosCumplidos;
}

/* VALIDAR COINCIDENCIA */

function validarCoincidencia() {

    if (!campoNueva || !campoConfirmar) {
        return false;
    }

    const mensaje = document.getElementById("mensajeCoincidencia");

    if (campoConfirmar.value === "") {

        mensaje.textContent = "";
        mensaje.classList.remove("coincide", "no-coincide");

        return false;
    }

    if (campoNueva.value === campoConfirmar.value) {

        mensaje.textContent = "Las contraseñas coinciden.";
        mensaje.classList.add("coincide");
        mensaje.classList.remove("no-coincide");

        return true;

    } else {

        mensaje.textContent = "Las contraseñas no coinciden.";
        mensaje.classList.add("no-coincide");
        mensaje.classList.remove("coincide");

        return false;
    }
}

/* MOSTRAR U OCULTAR CONTRASEÑA */

document.querySelectorAll(".btn-mostrar").forEach(boton => {

    boton.addEventListener("click", function () {

        const idCampo = this.dataset.target;
        const campo = document.getElementById(idCampo);

        if (campo.type === "password") {

            campo.type = "text";
            this.textContent = "Ocultar";
            this.setAttribute("aria-label", "Ocultar contraseña");

        } else {

            campo.type = "password";
            this.textContent = "Mostrar";
            this.setAttribute("aria-label", "Mostrar contraseña");

        }

    });

});

/* EVENTOS DE VALIDACIÓN */

if (campoNueva && campoConfirmar) {

    campoNueva.addEventListener("input", function () {

        validarRequisitos();
        validarCoincidencia();

    });

    campoConfirmar.addEventListener("input", validarCoincidencia);

}

/* VALIDAR ANTES DE ENVIAR */

if (formulario) {

    formulario.addEventListener("submit", function (evento) {

        const requisitosValidos = validarRequisitos();
        const contrasenasCoinciden = validarCoincidencia();

        if (!requisitosValidos || !contrasenasCoinciden) {

            evento.preventDefault();

            if (!requisitosValidos) {
                alert("La contraseña todavía no cumple todos los requisitos.");
            } else {
                alert("Las contraseñas no coinciden.");
            }

        }

    });

}

</script>

</body>
</html>