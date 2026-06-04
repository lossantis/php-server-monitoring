FROM php:8.4-apache

ARG DOCKER_CLI_VERSION=27.1.2

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        curl \
        git \
        iputils-ping \
        openssh-client \
        unzip \
        libzip-dev \
    && docker-php-ext-install pdo_mysql mysqli zip \
    && set -eux; \
       arch="$(dpkg --print-architecture)"; \
       case "$arch" in \
         amd64) docker_arch='x86_64' ;; \
         arm64) docker_arch='aarch64' ;; \
         *) echo "Unsupported architecture: $arch"; exit 1 ;; \
       esac; \
       curl -fsSL "https://download.docker.com/linux/static/stable/${docker_arch}/docker-${DOCKER_CLI_VERSION}.tgz" -o /tmp/docker.tgz; \
       tar -xzf /tmp/docker.tgz -C /tmp; \
       mv /tmp/docker/docker /usr/local/bin/docker; \
       chmod +x /usr/local/bin/docker; \
       usermod -aG root www-data; \
       rm -rf /tmp/docker /tmp/docker.tgz \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY apache/vhost.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

EXPOSE 80

