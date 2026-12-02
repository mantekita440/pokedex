FROM php:8.3-apache

# Extensión para conectar con MySQL
RUN docker-php-ext-install pdo_mysql

# Configuración de producción de PHP: no muestra errores al visitante
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Apache: página de inicio y cabeceras discretas
COPY docker/apache-pokedex.conf /etc/apache2/conf-enabled/pokedex.conf

# Código de la aplicación
COPY app/ /var/www/html/

EXPOSE 80
