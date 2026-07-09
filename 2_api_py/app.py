# 2_api_python/app.py
from flask import Flask, request, jsonify
from flask_cors import CORS
from database_mongo import obtener_conexion_mongodb # IMPORTAMOS TU CONEXIÓN A MONGO
import os

app = Flask(__name__)
CORS(app)

# Inicializamos la conexión a MongoDB Atlas
db_mongo = obtener_conexion_mongodb()
coleccion_estadisticas = db_mongo['estadisticas_juegos']

# ==========================================
# ENDPOINTS DE ANALÍTICA (MDB)
# ==========================================

@app.route('/api/videojuegos', methods=['POST'])
def registrar_analitica():
    try:
        datos = request.get_json()
        videojuego_id = int(datos.get('videojuego_id'))
        titulo = datos.get('titulo')
        nueva_calificacion = float(datos.get('calificacion'))

        # Buscar si el juego ya tiene métricas registradas en Mongo
        juego_stats = coleccion_estadisticas.find_one({"videojuego_id": videojuego_id})

        if juego_stats:
            # Recalcular promedio de forma dinámica
            total_resenas = juego_stats['total_resenas'] + 1
            suma_calificaciones = (juego_stats['promedio_calificacion'] * juego_stats['total_resenas']) + nueva_calificacion
            nuevo_promedio = suma_calificaciones / total_resenas

            coleccion_estadisticas.update_one(
                {"videojuego_id": videojuego_id},
                {"$set": {
                    "total_resenas": total_resenas,
                    "promedio_calificacion": round(nuevo_promedio, 2)
                }}
            )
        else:
            # Si es el primer registro en Mongo para este juego
            coleccion_estadisticas.insert_one({
                "videojuego_id": videojuego_id,
                "titulo": titulo,
                "total_resenas": 1,
                "promedio_calificacion": nueva_calificacion
            })

        return jsonify({"mensaje": "Estadísticas actualizadas correctamente en MongoDB Atlas"}), 201
    except Exception as e:
        return jsonify({"error": str(e)}), 500


@app.route('/api/estadisticas', methods=['GET'])
def consultar_estadisticas():
    try:
        juegos = list(coleccion_estadisticas.find({}, {"_id": 0}))
        total_juegos = len(juegos)
        total_resenas = sum(j['total_resenas'] for j in juegos)
        promedio_global = sum(j['promedio_calificacion'] for j in juegos) / total_juegos if total_juegos > 0 else 0

        return jsonify({
            "total_juegos_con_resenas": total_juegos,
            "total_resenas_plataforma": total_resenas,
            "calificacion_promedio_global": round(promedio_global, 2),
            "detalle_juegos": juegos
        }), 200
    except Exception as e:
        return jsonify({"error": str(e)}), 500


@app.route('/api/mejores-videojuegos', methods=['GET'])
def mejores_videojuegos():
    try:
        # Obtiene el Top 5 ordenando de mayor calificación a menor
        mejores = list(coleccion_estadisticas.find({}, {"_id": 0}).sort("promedio_calificacion", -1).limit(5))
        return jsonify(mejores), 200
    except Exception as e:
        return jsonify({"error": str(e)}), 500


if __name__ == '__main__':
    port = int(os.environ.get("PORT", 5000))
    app.run(host='0.0.0.0', port=port)