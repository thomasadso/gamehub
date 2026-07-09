<?php
// 1_web_php/index.php
require_once 'config/database.php';

$pdo = obtenerConexionPDO();

// =========================================================================
// 1. CONSUMIR SERVICIO DE ANALÍTICA (PYTHON FLASK - MONGODB)
// =========================================================================
// NOTA: Cuando despliegues la API en la nube, cambia este localhost por la URL pública.
$url_estadisticas = "https://gamehub-analytics.onrender.com/api/estadisticas";
$url_mejores = "https://gamehub-analytics.onrender.com/api/mejores-videojuegos";

$stats_globales = [
    "total_juegos_con_resenas" => 0,
    "total_resenas_plataforma" => 0,
    "calificacion_promedio_global" => 0,
    "detalle_juegos" => []
];
$top_videojuegos = [];

// Petición a /api/estadisticas
$ch1 = curl_init($url_estadisticas);
curl_setopt($ch1, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch1, CURLOPT_TIMEOUT, 2); // Timeout rápido para que no rompa la página si la API está apagada
$res1 = curl_exec($ch1);
if (!curl_errno($ch1)) {
    $json = json_decode($res1, true);
    if ($json) $stats_globales = $json;
}
curl_close($ch1);

// Petición a /api/mejores-videojuegos
$ch2 = curl_init($url_mejores);
curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch2, CURLOPT_TIMEOUT, 2);
$res2 = curl_exec($ch2);
if (!curl_errno($ch2)) {
    $json = json_decode($res2, true);
    if ($json) $top_videojuegos = $json;
}
curl_close($ch2);


// =========================================================================
// 2. CONSULTAR CATÁLOGO COMPLETO DE VIDEOJUEGOS (POSTGRESQL)
// =========================================================================
try {
    // Traemos todos los videojuegos
    $stmt = $pdo->query("SELECT * FROM videojuegos ORDER BY id DESC");
    $videojuegos = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error al consultar el catálogo en PostgreSQL: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameHub - Portal de Reseñas y Recomendaciones</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Agregados de estilo específicos para los Dashboards de Analítica */
        .analytics-dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: linear-gradient(135deg, #1e1b36, #120e22);
            padding: 20px;
            border-radius: 10px;
            border: 1px solid #332a54;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .stat-card h4 { color: var(--text-muted); font-size: 0.9rem; text-transform: uppercase; margin-bottom: 10px;}
        .stat-card .value { font-size: 2rem; font-weight: bold; color: var(--secondary); text-shadow: 0 0 10px rgba(0,255,136,0.3); }
        
        .top-list {
            background-color: var(--bg-card);
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 40px;
            border-left: 5px solid var(--secondary);
        }
        .top-list h3 { margin-bottom: 15px; color: #fff; }
        .top-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #332a54;
        }
        .top-item:last-child { border-bottom: none; }
    </style>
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
        
        <h2>📊 Centro de Analítica Inteligente (MongoDB Atlas)</h2>
        <p style="color: var(--text-muted); margin-bottom: 20px;">Métricas calculadas en tiempo real por el Microservicio de Python Flask.</p>
        
        <div class="analytics-dashboard">
            <div class="stat-card">
                <h4>Juegos Analizados</h4>
                <div class="value"><?php echo $stats_globales['total_juegos_con_resenas']; ?></div>
            </div>
            <div class="stat-card">
                <h4>Total Reseñas Globales</h4>
                <div class="value"><?php echo $stats_globales['total_resenas_plataforma']; ?></div>
            </div>
            <div class="stat-card">
                <h4>Calificación Promedio Portal</h4>
                <div class="value">⭐ <?php echo $stats_globales['calificacion_promedio_global']; ?></div>
            </div>
        </div>

        <?php if (!empty($top_videojuegos)): ?>
        <div class="top-list">
            <h3>🔥 TOP 5 Videojuegos Mejor Valorados</h3>
            <?php $pos = 1; foreach($top_videojuegos as $top): ?>
                <div class="top-item">
                    <span><strong>#<?php echo $pos++; ?></strong> <?php echo htmlspecialchars($top['titulo']); ?></span>
                    <span class="stars">⭐ <?php echo $top['promedio_calificacion']; ?> (<?php echo $top['total_resenas']; ?> res)</span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>


        <h2 style="margin-bottom: 20px; border-top: 1px solid #332a54; padding-top: 30px;">🎮 Catálogo de Videojuegos Disponibles</h2>
        
        <?php if (empty($videojuegos)): ?>
            <p style="color: var(--text-muted); text-align: center; margin-top: 40px;">No hay videojuegos registrados aún. ¡Sé el primero en añadir uno!</p>
        <?php else: ?>
            <div class="grid-juegos">
                <?php foreach($videojuegos as $juego): ?>
                    <div class="card-juego">
                        <img src="<?php echo htmlspecialchars($juego['url_portada']); ?>" alt="Portada" class="card-img">
                        <div class="card-body">
                            <h3><?php echo htmlspecialchars($juego['titulo']); ?></h3>
                            <div style="margin-bottom: 15px;">
                                <span class="badge"><?php echo htmlspecialchars($juego['genero']); ?></span>
                                <span class="badge" style="background-color: #332a54; border: 1px solid var(--secondary);"><?php echo htmlspecialchars($juego['plataforma']); ?></span>
                            </div>
                            <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 15px;">
                                <strong>Estudio:</strong> <?php echo htmlspecialchars($juego['desarrollador']); ?>
                            </p>

                            <div class="resenas-section">
                                <h4>Reseñas de la Comunidad</h4>
                                <?php
                                $stmt_resenas = $pdo->prepare("SELECT * FROM resenas WHERE videojuego_id = :v_id ORDER BY id DESC");
                                $stmt_resenas->execute([':v_id' => $juego['id']]);
                                $resenas = $stmt_resenas->fetchAll();

                                if (empty($resenas)): ?>
                                    <p style="color: var(--text-muted); font-size: 0.85rem; font-style: italic; margin-top: 10px;">Sin reseñas todavía.</p>
                                <?php else: 
                                    foreach($resenas as $resena): ?>
                                        <div class="resena-item">
                                            <div class="resena-header">
                                                <strong>@<?php echo htmlspecialchars($resena['usuario']); ?></strong>
                                                <span class="stars">
                                                    <?php echo str_repeat('⭐', $resena['calificacion']); ?>
                                                </span>
                                            </div>
                                            <p style="color: #fff; font-size: 0.85rem; margin-top: 5px;">
                                                "<?php echo htmlspecialchars($resena['comentario']); ?>"
                                            </p>
                                        </div>
                                    <?php endforeach; 
                                endif; ?>
                            </div>

                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</body>
</html>