<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {

    if (isset($esApi) && $esApi == true) {
        header("Content-Type: application/json");
        http_response_code(401);

        echo json_encode([
            "error" => "Debe iniciar sesion."
        ]);

        exit;
    }

    header("Location: login.php");
    exit;
}