<?php
// 1_web_php/registrar_resena.php
require_once 'config/database.php';
require_once 'api/flask_client.php';

$mensaje = "";
$error = "";

$pdo = obtenerConexionPDO();

// Traer la lista de juegos para cargarlos en el select dinámicamente
try {
    $stmt_juegos = $pdo->query("SELECT id, titulo FROM videojuegos ORDER BY titulo ASC");
    $videojuegos = $stmt_juegos->fetchAll();
} catch (PDOException $e) {
    die("Error al cargar videojuegos: " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $videojuego_id = isset($_POST['videojuego_id']) ? (int)$_POST['videojuego_id'] : 0;
    $usuario = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
    $calificacion = isset($_POST['calificacion']) ? (int)$_POST['calificacion'] : 0;
    $comentario = isset($_POST['comentario']) ? trim($_POST['comentario']) : '';

    // Validaciones lógicas
    if ($videojuego_id <= 0 || empty($usuario) || empty($comentario) || $calificacion < 1 || $calificacion > 5) {
        $error = "Por favor verifique los campos. La calificación debe estar entre 1 y 5.";
    } else {
        try {
            // 1. Guardar la reseña de forma local en PostgreSQL
            $sql_resena = "INSERT INTO resenas (videojuego_id, usuario, calificacion, comentario) 
                           VALUES (:v_id, :usuario, :calif, :coment)";
            $stmt = $pdo->prepare($sql_resena);
            $stmt->execute([
                ':v_id' => $videojuego_id,
                ':usuario' => $usuario,
                ':calif' => $calificacion,
                ':coment' => $comentario
            ]);

            // Obtener el nombre del juego para la API analítica
            $stmt_juego_info = $pdo->prepare("SELECT titulo FROM videojuegos WHERE id = :id");
            $stmt_juego_info->execute([':id' => $videojuego_id]);
            $juego = $stmt_juego_info->fetch();

            // 2. Ejecutar el puente de comunicación hacia la API REST en Python Flask
            $resultado_api = enviarAnaliticaPython($videojuego_id, $juego['titulo'], $calificacion);

            if ($resultado_api['codigo_estado'] == 201) {
                $mensaje = "¡Reseña publicada y analítica sincronizada en MongoDB con éxito!";
            } else {
                $mensaje = "Reseña guardada localmente, pero el servicio de analítica reportó un código " . $resultado_api['codigo_estado'];
            }

        } catch (PDOException $e) {
            $error = "Error al procesar la reseña: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>GameHub - Escribir Reseña</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <h1>GameHub Portal</h1>
        <nav>
            <a href="index.php">Catálogo Público</a>
            <a href="registrar_juego.php">Registrar Juego</a>
            <a href="registrar_resena.php">Escribir Reseña</a>
        </nav>
    </header>

    <div class="container">
        <div class="form-box">
            <h2>Escribir Reseña de Videojuego</h2>
            
            <?php if(!empty($mensaje)): ?>
                <div style="color: var(--secondary); margin-bottom: 15px; font-weight: bold;"><?php echo $mensaje; ?></div>
            <?php endif; ?>
            <?php if(!empty($error)): ?>
                <div style="color: #ff4a4a; margin-bottom: 15px; font-weight: bold;"><?php echo $error; ?></div>
            <?php endif; ?>

            <form action="registrar_resena.php" method="POST">
                <div class="form-group">
                    <label for="videojuego_id">Selecciona el Videojuego *</label>
                    <select name="videojuego_id" id="videojuego_id" class="form-control" required>
                        <option value="">-- Elige un título --</option>
                        <?php foreach($videojuegos as $juego): ?>
                            <option value="<?php echo $juego['id']; ?>"><?php echo htmlspecialchars($juego['titulo']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="usuario">Tu Nombre de Usuario Gamer *</label>
                    <input type="text" name="usuario" id="usuario" class="form-control" required maxlength="100" placeholder="Ej: MasterChief_99">
                </div>
                <div class="form-group">
                    <label for="calificacion">Calificación (1 a 5 Estrellas) *</label>
                    <select name="calificacion" id="calificacion" class="form-control" required>
                        <option value="5">⭐⭐⭐⭐⭐ (5 - Excelente)</option>
                        <option value="4">⭐⭐⭐⭐ (4 - Muy Bueno)</option>
                        <option value="3">⭐⭐⭐ (3 - Regular)</option>
                        <option value="2">⭐⭐ (2 - Malo)</option>
                        <option value="1">⭐ (1 - Terrible)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="comentario">Reseña / Comentarios *</label>
                    <textarea name="comentario" id="comentario" class="form-control" rows="5" required placeholder="Escribe aquí tu opinión detallada sobre el juego..."></textarea>
                </div>
                <button type="submit" class="btn-submit">Publicar Reseña</button>
            </form>
        </div>
    </div>
</body>
</html>