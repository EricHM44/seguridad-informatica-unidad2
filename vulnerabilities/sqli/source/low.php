
<?php

if (isset($_GET['Submit'])) {
    $id = $_GET['id'] ?? '';

    // Aceptar exclusivamente identificadores numericos positivos.
    if (!is_string($id) ||
        !preg_match('/^[1-9][0-9]{0,9}$/D', $id)) {

        $html .= '<pre>ID invalido</pre>';

    } else {
        $userId = (int) $id;

        // Escapar siempre la informacion antes de mostrarla.
        $mostrarUsuario = function ($first, $last) use (&$html, $userId) {
            $firstSeguro = htmlspecialchars(
                $first, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
            );

            $lastSeguro = htmlspecialchars(
                $last, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
            );

            $html .= "<pre>ID: {$userId}<br />" .
                     "First name: {$firstSeguro}<br />" .
                     "Surname: {$lastSeguro}</pre>";
        };

        switch ($_DVWA['SQLI_DB']) {

            case MYSQL:
                $conexion = $GLOBALS["___mysqli_ston"];

                // Consulta parametrizada: no concatenar entradas.
                $stmt = mysqli_prepare(
                    $conexion,
                    "SELECT first_name, last_name
                     FROM users WHERE user_id = ?"
                );

                if ($stmt === false) {
                    $html .= '<pre>Error al preparar la consulta</pre>';
                    break;
                }

                mysqli_stmt_bind_param($stmt, "i", $userId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_bind_result($stmt, $first, $last);

                while (mysqli_stmt_fetch($stmt)) {
                    $mostrarUsuario($first, $last);
                }

                mysqli_stmt_close($stmt);
                mysqli_close($conexion);
                break;

            case SQLITE:
                global $sqlite_db_connection;

                $stmt = $sqlite_db_connection->prepare(
                    "SELECT first_name, last_name
                     FROM users WHERE user_id = :id"
                );

                if ($stmt === false) {
                    $html .= '<pre>Error al preparar la consulta</pre>';
                    break;
                }

                $stmt->bindValue(
                    ':id', $userId, SQLITE3_INTEGER
                );

                $resultado = $stmt->execute();

                if ($resultado !== false) {
                    while ($fila = $resultado->fetchArray(SQLITE3_ASSOC)) {
                        $mostrarUsuario(
                            $fila['first_name'],
                            $fila['last_name']
                        );
                    }

                    $resultado->finalize();
                }

                $stmt->close();
                break;
        }
    }
}

?>
