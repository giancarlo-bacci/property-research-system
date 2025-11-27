FROM php:8.2-apache

# Instalar dependências básicas
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    libicu-dev \
    libxml2-dev \
    && rm -rf /var/lib/apt/lists/*

# Instalar extensões PHP
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        gd \
        pdo \
        pdo_mysql \
        mysqli \
        zip \
        intl

# Habilitar módulos Apache
RUN a2enmod rewrite \
    && a2enmod headers \
    && a2enmod expires

# Configurações básicas PHP
RUN echo 'error_reporting = E_ALL' > /usr/local/etc/php/conf.d/docker.ini \
    && echo 'display_errors = On' >> /usr/local/etc/php/conf.d/docker.ini \
    && echo 'date.timezone = "America/Sao_Paulo"' >> /usr/local/etc/php/conf.d/docker.ini \
    && echo 'memory_limit = 256M' >> /usr/local/etc/php/conf.d/docker.ini

# Definir diretório de trabalho
WORKDIR /var/www/html

# Expor porta 80
EXPOSE 80

# Usar comando padrão do Apache
CMD ["apache2-foreground"]