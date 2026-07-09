<?php
// 1_web_php/registrar_juego.php
require_once 'config/database.php';

$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validaciones del servidor (limpieza de datos)
    $titulo = isset($_POST['titulo']) ? trim($_POST['titulo']) : '';
    $desarrollador = isset($_POST['desarrollador']) ? trim($_POST['desarrollador']) : '';
    $genero = isset($_POST['genero']) ? trim($_POST['genero']) : '';
    $plataforma = isset($_POST['plataforma']) ? trim($_POST['plataforma']) : '';
    $url_portada = isset($_POST['url_portada']) ? trim($_POST['url_portada']) : '';

    // Requerimiento: Validar campos obligatorios
    if (empty($titulo) || empty($desarrollador) || empty($genero) || empty($plataforma)) {
        $error = "Todos los campos obligatorios deben ser diligenciados.";
    } else {
        try {
            $pdo = obtenerConexionPDO();
            $sql = "INSERT INTO videojuegos (titulo, desarrollador, genero, plataforma, url_portada) 
                    VALUES (:titulo, :desarrollador, :genero, :plataforma, :url_portada)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':titulo' => $titulo,
                ':desarrollador' => $desarrollador,
                ':genero' => $genero,
                ':plataforma' => $plataforma,
                ':url_portada' => !empty($url_portada) ? $url_portada : 'https://images.unsplash.com/photo-1542751371-adc38448a05e?q=80&w=500'
            ]);
            $mensaje = "¡Videojuego registrado con éxito en PostgreSQL!";
        } catch (PDOException $e) {
            $error = "Error al guardar en la base de datos: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>GameHub - Registrar Videojuego</title>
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
            <h2>Añadir Nuevo Videojuego</h2>
            
            <?php if(!empty($mensaje)): ?>
                <div style="color: var(--secondary); margin-bottom: 15px; font-weight: bold;"><?php echo $mensaje; ?></div>
            <?php endif; ?>
            <?php if(!empty($error)): ?>
                <div style="color: #ff4a4a; margin-bottom: 15px; font-weight: bold;"><?php echo $error; ?></div>
            <?php endif; ?>

            <form action="registrar_juego.php" method="POST">
                <div class="form-group">
                    <label for="titulo">Título del Videojuego *</label>
                    <input type="text" name="titulo" id="titulo" class="form-control" required maxlength="150">
                </div>
                <div class="form-group">
                    <label for="desarrollador">Desarrollador / Estudio *</label>
                    <input type="text" name="desarrollador" id="desarrollador" class="form-control" required maxlength="100">
                </div>
                <div class="form-group">
                    <label for="genero">Género Principal *</label>
                    <input type="text" name="genero" id="genero" class="form-control" required maxlength="50" placeholder="Ej: RPG, Acción, Shooter">
                </div>
                <div class="form-group">
                    <label for="plataforma">Plataforma *</label>
                    <input type="text" name="plataforma" id="plataforma" class="form-control" required maxlength="100" placeholder="Ej: PC, PS5, Xbox Series X, Switch">
                </div>
                <div class="form-group">
                    <label for="url_portada">URL de la Imagen de Portada (Opcional)</label>
                    <input type="url" name="url_portada" id="url_portada" class="form-control" placeholder="https://ejemplo.com/imagen.jpg">
                </div>
                <button type="submit" class="btn-submit">Guardar Videojuego</button>
            </form>
        </div>
    </div>
</body>
</html>