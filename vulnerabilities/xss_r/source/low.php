<?php

header('Content-Type: text/html; charset=UTF-8');

if (isset($_GET['name'])) {
    $name = $_GET['name'];

    if (!is_string($name)) {
        $name = '';
    }

    $name = htmlspecialchars(
        $name,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

    $html .= '<pre>Hello ' . $name . '</pre>';
}

?>
