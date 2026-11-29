<?php

// Token impredecible asociado a la sesión.
if (!isset($_SESSION['csrf_low_token'])) {
    $_SESSION['csrf_low_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['Change'])) {

    $token = $_POST['csrf_low_token'] ?? '';
    $pass_new = $_POST['password_new'] ?? null;
    $pass_conf = $_POST['password_conf'] ?? null;

    // Verificación del token antes de modificar datos.
    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_low_token'], $token)) {

        $html .= '<pre>Solicitud rechazada: token CSRF invalido.</pre>';

    } elseif (!is_string($pass_new) ||
              !is_string($pass_conf) ||
              $pass_new === '' ||
              $pass_new !== $pass_conf) {

        $html .= '<pre>Claves invalidas o no coinciden.</pre>';

    } else {
        $current_user = dvwaCurrentUser();

        // Compatibilidad con la autenticación original de DVWA.
        $password_hash = md5($pass_new);

        $stmt = mysqli_prepare(
            $GLOBALS["___mysqli_ston"],
            "UPDATE users SET password = ? WHERE user = ?"
        );

        if ($stmt === false) {
            $html .= '<pre>Error al preparar la consulta.</pre>';
        } else {
            mysqli_stmt_bind_param(
                $stmt, 'ss', $password_hash, $current_user
            );

            if (mysqli_stmt_execute($stmt)) {
                $html .= '<pre>Password Changed.</pre>';

                // Rotar el token después del cambio.
                $_SESSION['csrf_low_token'] = bin2hex(random_bytes(32));
            } else {
                $html .= '<pre>No se pudo cambiar la clave.</pre>';
            }

            mysqli_stmt_close($stmt);
        }
    }
}
?>
