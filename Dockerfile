# Menggunakan base image PHP 8.2 Apache berbasis Debian Bullseye (LTS, paling stabil)
FROM php:8.2-apache-bullseye

# Ganti mirror Debian ke CDN resmi agar apt-get update tidak gagal
RUN sed -i 's|http://deb.debian.org|https://deb.debian.org|g' /etc/apt/sources.list

# Menginstal dependensi sistem dan ekstensi PHP yang diperlukan
RUN apt-get update && apt-get install -y --no-install-recommends \
    libzip-dev \
    zip \
    && docker-php-ext-install pdo pdo_mysql zip calendar \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Mengaktifkan modul Apache mod_rewrite
RUN a2enmod rewrite

# Menyalin semua file project ke direktori root Apache
COPY . /var/www/html/

# Mengatur kepemilikan file ke user www-data agar Apache dapat mengakses dengan benar
RUN chown -R www-data:www-data /var/www/html/
