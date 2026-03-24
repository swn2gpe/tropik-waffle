FROM php:8.1-apache

# Extensions PHP requises
RUN apt-get update && apt-get install -y \
    libpq-dev \
    libicu-dev \
    libzip-dev \
    unzip \
    git \
    && docker-php-ext-install pdo pdo_pgsql intl zip opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Activer mod_rewrite Apache
RUN a2enmod rewrite

# Installer Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Config Apache : pointer vers public/ et écouter sur $PORT
RUN sed -i 's|/var/www/html|/var/www/html/public|g' /etc/apache2/sites-available/000-default.conf
RUN echo '<Directory /var/www/html/public>\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>' >> /etc/apache2/sites-available/000-default.conf

# Apache écoute sur le port dynamique de Render
RUN sed -i 's/Listen 80/Listen ${PORT}/g' /etc/apache2/ports.conf
RUN sed -i 's/:80/:${PORT}/g' /etc/apache2/sites-available/000-default.conf

# Config PHP pour la production
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /var/www/html

# Copier composer.json d'abord (cache Docker)
COPY composer.json composer.lock ./

# Installer les dépendances (sans dev)
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-scripts

# Copier le reste du projet
COPY . .

# Finaliser l'installation (auto-scripts)
RUN COMPOSER_ALLOW_SUPERUSER=1 composer run-script post-install-cmd || true

# Permissions sur var/
RUN chown -R www-data:www-data var/

ENV APP_ENV=prod

EXPOSE ${PORT}

CMD ["apache2-foreground"]
