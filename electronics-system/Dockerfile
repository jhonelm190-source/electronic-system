FROM dunglas/frankenphp:1-php8.4-alpine

WORKDIR /app

RUN docker-php-ext-install pdo_mysql mysqli

COPY . /app/public
COPY Caddyfile /etc/caddy/Caddyfile

ENV PORT=80
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
