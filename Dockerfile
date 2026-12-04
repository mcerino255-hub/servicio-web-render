FROM php:8.2-apache

# Extensiones necesarias para PHP y MySQL
RUN apt-get update && apt-get install -y unzip libzip-dev \
    && docker-php-ext-install mysqli pdo pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

# Instalar Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copiar aplicación
COPY src/ /var/www/html/

# Instalar PHPMailer
RUN composer require phpmailer/phpmailer

EXPOSE 80
