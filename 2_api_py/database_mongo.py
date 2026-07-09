# 2_api_python/database_mongo.py
from pymongo import MongoClient
import sys

def obtener_conexion_mongodb():
    # Tu cadena de conexión real de MongoDB Atlas (Recuerda poner tu contraseña real)
    MONGO_URI = "mongodb+srv://tccpcsf_db_user:DokMXJbofY4BIYOP@cluster0.vghpkhw.mongodb.net/?appName=Cluster0"
    
    try:
        # Conexión al cliente de Atlas
        client = MongoClient(MONGO_URI, serverSelectionTimeoutMS=5000)
        
        # Seleccionamos (o creamos automáticamente) la base de datos para analítica
        db = client['gamehub_analitica']
        
        # Validar la conexión lanzando una petición ping obligatoria
        client.admin.command('ping')
        print(" Sincronización Exitosa: Conectado a MongoDB Atlas en la Nube.")
        
        return db
    except Exception as e:
        print(f" Error crítico al conectar con MongoDB Atlas: {e}")
        sys.exit(1) # Detiene el servicio si no hay base de datos funcional