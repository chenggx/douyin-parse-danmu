# Legacy v1 Dockerfile. Not maintained in v2.0: it still references the removed
# websdk/ directory and the build context cannot reach the package at ../.
# See demo/README.md.

# 使用 PHP 8.2 CLI 官方镜像
FROM php:8.2-cli

# 设置工作目录
WORKDIR /var/www

# 安装系统依赖
RUN sed -i 's/deb.debian.org/archive.debian.org/g' /etc/apt/sources.list && \
    sed -i 's/security.debian.org/archive.debian.org/g' /etc/apt/sources.list && \
    sed -i '/buster-updates/d' /etc/apt/sources.list && \
    apt-get update && apt-get install -y \
    curl \
    git
# 安装 PHP 扩展
RUN docker-php-ext-install pcntl bcmath

# 安装 Node.js 和 npm
RUN curl -fsSL https://deb.nodesource.com/setup_18.x | bash - && \
    apt-get install -y nodejs

# 安装 Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 复制项目文件到容器
COPY . .

# 安装 PHP 和 Node.js 依赖
RUN composer install --no-dev && cd websdk && npm install


# 开放必要的端口 (例如 Webman 默认监听的端口)
EXPOSE 4200

# 复制启动脚本
COPY start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh

# 使用启动脚本
CMD ["sh", "/usr/local/bin/start.sh"]

