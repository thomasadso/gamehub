<?php
// 1_web_php/config/database.php

function obtenerConexionPDO() {
    $host = 'dpg-d980niiabeoc739cmi10-a.ohio-postgres.render.com';
    $dbname = 'jueguitos';
    $user = 'jueguitos_user';
    $password = 'BHQ3C0kuySHOb72ADdttWreyZIpgXQU8';
    $port = '5432';

    // Se añade el parámetro sslmode=require para la conexión externa a Render
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname;sslmode=require";

    try {
        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        die("Error crítico de conexión a PostgreSQL en Render: " . $e->getMessage());
    }
}
?>