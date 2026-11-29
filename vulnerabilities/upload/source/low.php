
<?php

if (isset($_POST['Upload'])) {

    $file = $_FILES['uploaded'] ?? null;

    if (!is_array($file) ||
        ($file['error'] ?? -1) !== UPLOAD_ERR_OK) {

        $html .= '<pre>Error al recibir el archivo.</pre>';

    } elseif (
        ($file['size'] ?? 0) < 1 ||
        $file['size'] > 2 * 1024 * 1024 ||
        !is_uploaded_file($file['tmp_name'])
    ) {

        $html .= '<pre>Archivo invalido o demasiado grande.</pre>';

    } else {

        $tmp = $file['tmp_name'];

        // Verificar el contenido real, no la extension.
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        $info = @getimagesize($tmp);

        $validImage = in_array(
            $mime,
            ['image/jpeg', 'image/png'],
            true
        );

        if (!$validImage ||
            $info === false ||
            $info[0] <= 0 ||
            $info[1] <= 0 ||
            $info[0] * $info[1] > 4000000) {

            $html .= '<pre>Archivo rechazado: solo JPG y PNG validos.</pre>';

        } else {

            $bytes = file_get_contents($tmp);

            $image = $bytes === false
                ? false
                : @imagecreatefromstring($bytes);

            if ($image === false) {

                $html .= '<pre>Imagen no valida.</pre>';

            } else {

                // Nombre nuevo e impredecible.
                $filename = bin2hex(random_bytes(16)) . '.png';

                // Almacenar fuera del directorio publico.
                $destination = '/var/lib/dvwa-uploads/' . $filename;

                // Reconstruir la imagen como PNG.
                if (imagepng($image, $destination)) {

                    chmod($destination, 0640);

                    $html .= '<pre>Imagen almacenada: ' .
                        htmlspecialchars(
                            $filename,
                            ENT_QUOTES,
                            'UTF-8'
                        ) .
                        '</pre>';

                } else {

                    $html .= '<pre>Error al guardar la imagen.</pre>';
                }

                imagedestroy($image);
            }
        }
    }
}

?>
