FROM php:8.3-fpm
# System dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libwebp-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    ffmpeg \
    python3 \
    zip \
    unzip \
    # Docker CLI client so `pixely:verify-front` can reach the Node container
    # through the mounted Docker socket (see docker-compose.yml `app` service).
    docker.io
# Install yt-dlp binary
RUN curl -L https://github.com/yt-dlp/yt-dlp/releases/latest/download/yt-dlp -o /usr/local/bin/yt-dlp \
    && chmod a+rx /usr/local/bin/yt-dlp
# Install Deno: yt-dlp needs a JavaScript runtime to extract YouTube streams
RUN curl -fsSL https://deno.land/install.sh | DENO_INSTALL=/usr/local sh
# Configure GD
RUN docker-php-ext-configure gd \
    --with-freetype \
    --with-jpeg \
    --with-webp
# Install PHP extensions
RUN docker-php-ext-install \
    pdo \
    pdo_mysql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd \
    zip
# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www
RUN chown -R www-data:www-data /var/www
