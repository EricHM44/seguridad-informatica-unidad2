
<?php

if (isset($_POST['Login'])) {
    $user = $_POST['username'] ?? '';
    $pass = $_POST['password'] ?? '';
    $db = $GLOBALS["___mysqli_ston"];

    if (!is_string($user) || !is_string($pass) ||
        $user === '' || strlen($user) > 100) {

        $html .= '<pre>Credenciales invalidas.</pre>';

    } else {
        $now = time();

        // Consultar los intentos guardados en MariaDB.
        $stateResult = mysqli_execute_query(
            $db,
            "SELECT failures, locked_until
             FROM dvwa_brute_guard WHERE username = ?",
            [$user]
        );

        $state = mysqli_fetch_assoc($stateResult);

        if ($state && (int)$state['locked_until'] > $now) {

            $remaining = (int)$state['locked_until'] - $now;
            $html .= "<pre>Cuenta bloqueada. Espera {$remaining} segundos.</pre>";

        } else {
            // Compatibilidad con el esquema original de DVWA.
            $passwordHash = md5($pass);

            // Consultas parametrizadas.
            $result = mysqli_execute_query(
                $db,
                "SELECT avatar FROM users
                 WHERE user = ? AND password = ?",
                [$user, $passwordHash]
            );

            $account = mysqli_fetch_assoc($result);

            if ($account) {
                // Restablecer contador despues de un acceso valido.
                mysqli_execute_query(
                    $db,
                    "DELETE FROM dvwa_brute_guard WHERE username = ?",
                    [$user]
                );

                $safeUser = htmlspecialchars(
                    $user, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
                );

                $safeAvatar = htmlspecialchars(
                    $account['avatar'],
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                );

                $html .= "<p>Welcome to the password protected area {$safeUser}</p>";
                $html .= "<img src=\"{$safeAvatar}\" />";

            } else {
                $failures = ($state &&
                    (int)$state['locked_until'] <= $now &&
                    (int)$state['locked_until'] > 0)
                    ? 1 : (int)($state['failures'] ?? 0) + 1;

                $lockedUntil = $failures >= 3 ? $now + 60 : 0;

                mysqli_execute_query(
                    $db,
                    "INSERT INTO dvwa_brute_guard
                       (username, failures, locked_until)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                       failures = VALUES(failures),
                       locked_until = VALUES(locked_until)",
                    [$user, $failures, $lockedUntil]
                );

                if ($lockedUntil > 0) {
                    $html .= '<pre>Cuenta bloqueada durante 60 segundos.</pre>';
                } else {
                    $html .= '<pre>Username and/or password incorrect.</pre>';
                }
            }
        }
    }
}

?>
