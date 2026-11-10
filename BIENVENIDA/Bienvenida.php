
<?php

session_start();

/* VALIDAR SESIÓN */

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../LOGIN/Login.php");
    exit;
}

/* DATOS DEL USUARIO */

$nombre = trim($_SESSION["nombre"] ?? "");

if ($nombre === "") {
    $nombre = $_SESSION["usuario"] ?? "Usuario";
}

$nombre = htmlspecialchars($nombre, ENT_QUOTES, "UTF-8");

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta http-equiv="refresh" content="7;url=../DASHBOARD/Dashboard.php">

    <title>Bienvenido | YCL_Solutions</title>

    <link rel="stylesheet" href="Bienvenida.css">

    <script src="Bienvenida.js" defer></script>

</head>

<body>

    <main class="bienvenida-container">

        <section class="bienvenida-card">

            <div class="logo-container">

                <img
                    src="../IMG/logo_ycl_solutions.png"
                    alt="Logotipo YCL_Solutions"
                    class="logo-ycl"
                >

            </div>

            <div class="separador"></div>

            <p class="etiqueta">
                SISTEMA DE GESTIÓN EMPRESARIAL
            </p>

            <h1>¡Bienvenido!</h1>

            <h2><?= $nombre ?></h2>

            <p class="mensaje">
                Nos alegra tenerte de vuelta.
            </p>

            <div class="estado-carga">

                <span class="indicador"></span>

                <span>Preparando tu espacio de trabajo...</span>

            </div>

            <div class="barra-progreso">
                <div class="progreso" id="progreso"></div>
            </div>

            <p class="pie">
                YCL_Solutions © 2026
            </p>

        </section>

    </main>

    <noscript>
        <p>Serás redirigido al Dashboard en unos segundos.</p>
    </noscript>

</body>

</html>
