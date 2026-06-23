# ============================================================
# Findoraa CRM — Dockerfile
# Base: PHP 8.2 with Apache
# Repository: https://github.com/AmrSamy227/Findora-CRM-Final-Touch
# ============================================================
FROM php:8.2-apache

# OCI standard image labels
LABEL org.opencontainers.image.title="Findoraa CRM" \
      org.opencontainers.image.description="A multi-tenant real-estate CRM built with PHP, Apache, and MySQL" \
      org.opencontainers.image.source="https://github.com/AmrSamy227/Findora-CRM-Final-Touch" \
      org.opencontainers.image.url="https://github.com/AmrSamy227/Findora-CRM-Final-Touch" \
      org.opencontainers.image.authors="AmrSamy227"

# ---------- System dependencies ----------
RUN apt-get update && apt-get install -y \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
        libzip-dev \
        unzip \
        curl \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        gd \
        pdo \
        pdo_mysql \
        mysqli \
        zip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# ---------- Enable Apache modules ----------
RUN a2enmod rewrite headers

# ---------- Apache virtual-host config ----------
# Allow .htaccess overrides and set the document root
RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html|g' \
        /etc/apache2/sites-available/000-default.conf \
    && sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' \
        /etc/apache2/apache2.conf

# ---------- Install Composer ----------
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# ---------- Copy application files ----------
WORKDIR /var/www/html
COPY . .

# ---------- Install PHP dependencies ----------
RUN composer install --no-dev --optimize-autoloader --no-interaction

# ---------- Uploads directory permissions ----------
RUN mkdir -p uploads \
    && chown -R www-data:www-data uploads \
    && chmod -R 775 uploads

# ---------- Expose HTTP port ----------
EXPOSE 80
