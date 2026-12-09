<?php
session_start();

require_once "conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../login.php");
    exit;
}

$accion = $_POST["accion"] ?? "";

switch ($accion) {

    case "ingresar":

        $correo = trim($_POST["correo"] ?? "");
        $contrasena = $_POST["contrasena"] ?? "";

        if ($correo == "" || $contrasena == "") {
            $_SESSION["mensaje"] = "Debe completar todos los campos.";
            header("Location: ../login.php");
            exit;
        }

        $sql = "SELECT u.id_usuario, u.nombre, u.correo,
                       u.password_hash, r.nombre_rol
                FROM usuario u
                INNER JOIN rol r ON u.id_rol = r.id_rol
                WHERE u.correo = ?";

        $consulta = $conexion->prepare($sql);
        $consulta->bind_param("s", $correo);
        $consulta->execute();

        $resultado = $consulta->get_result();

        if ($resultado->num_rows == 1) {

            $usuario = $resultado->fetch_assoc();

            if (password_verify($contrasena, $usuario["password_hash"])) {

                session_regenerate_id(true);

                $_SESSION["id_usuario"] = $usuario["id_usuario"];
                $_SESSION["nombre"] = $usuario["nombre"];
                $_SESSION["correo"] = $usuario["correo"];
                $_SESSION["rol"] = $usuario["nombre_rol"];

                header("Location: ../index.php");
                exit;
            }
        }

        $_SESSION["mensaje"] = "Correo o contraseña incorrectos.";
        header("Location: ../login.php");
        exit;

    case "salir":

        $_SESSION = array();
        session_destroy();

        header("Location: ../login.php");
        exit;

    default:

        header("Location: ../login.php");
        exit;
}