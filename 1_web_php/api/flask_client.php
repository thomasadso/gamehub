<?php
// 1_web_php/api/flask_client.php

function enviarAnaliticaPython($videojuego_id, $titulo, $calificacion) {
    // Reemplaza esta URL por la URL pública que te dé Railway o Render al desplegar la API Python
    $url_api_python = "https://gamehub-analytics.onrender.com/api/videojuegos";

    $datos = [
        "videojuego_id" => (int)$videojuego_id,
        "titulo" => $titulo,
        "calificacion" => (float)$calificacion
    ];

    $json_datos = json_encode($datos);

    $ch = curl_init($url_api_python);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $json_datos);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($json_datos)
    ]);

    // Ejecutar la petición de forma asíncrona/silenciosa para no bloquear al usuario
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        "codigo_estado" => $http_code,
        "respuesta" => json_decode($response, true)
    ];
}
?>