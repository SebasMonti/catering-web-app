<?php
session_start();

if (isset($_SESSION["id_usuario"])) {
    header("Location: index.php");
    exit;
}

$mensaje = $_SESSION["mensaje"] ?? "";
unset($_SESSION["mensaje"]);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión - CateringControl</title>
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body class="login-body">

    <div class="login-contenedor">

        <h1>CateringControl</h1>
        <p>Gestión de catering y reducción de desperdicios</p>

        <h2>Iniciar sesión</h2>

        <?php if ($mensaje != "") { ?>
            <div class="login-error">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php } ?>

        <form action="php/autenticacion.php" method="POST">

            <input type="hidden" name="accion" value="ingresar">

            <label for="correo">Correo electrónico</label>
            <input type="email" id="correo" name="correo"
                   placeholder="Ingrese su correo" required>

            <label for="contrasena">Contraseña</label>
            <input type="password" id="contrasena" name="contrasena"
                   placeholder="Ingrese su contraseña" required>

            <button type="submit">Iniciar sesión</button>

        </form>

    </div>

</body>
</html>