# 1_web_php/Dockerfile

# Usamos la imagen oficial de PHP con Apache incorporado
FROM php:8.2-apache

# Actualizamos el sistema e instalamos las dependencias necesarias para PostgreSQL y cURL
RUN apt-get update && apt-get install -y \
    libpq-dev \
    libcurl4-openssl-dev \
    && docker-php-ext-install pdo pdo_pgsql curl

# Habilitamos el módulo de reescritura de Apache (mod_rewrite) por si se necesita
RUN a2enmod rewrite

# Copiamos todo el contenido de la carpeta local '1_web_php' al directorio raíz de Apache en el contenedor
COPY . /var/www/html/

# Le damos los permisos correctos a Apache sobre los archivos
RUN chown -R www-data:www-data /var/www/html

# Render asigna dinámicamente un puerto mediante la variable de entorno PORT (por defecto suele usar el 80 en Apache)
# Modificamos la configuración de Apache para que escuche en el puerto que Render le asigne
RUN sed -i 's/Listen 80/Listen ${PORT}/g' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost \*:${PORT}>/g' /etc/apache2/sites-available/000-default.conf

# Exponemos la variable del puerto
EXPOSE 80

# Comando para arrancar Apache en primer plano
CMD ["apache2-foreground"]