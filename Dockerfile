FROM php:8.3-cli

# PHPUnit requires mbstring; Composer needs git/unzip to fetch dist archives.
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libonig-dev \
    && docker-php-ext-install mbstring \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Install dependencies first so this layer is cached between code changes.
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-progress

COPY . .

CMD ["vendor/bin/phpunit", "--configuration", "phpunit.xml"]
