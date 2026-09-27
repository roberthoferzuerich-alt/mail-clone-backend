#!/bin/bash
echo "Starte Setup..."

# Update packages
sudo apt update

# Install PHP and extensions if missing
sudo apt install -y php-fpm php-mysql php-mbstring php-xml php-curl php-zip unzip curl git nginx

# Get composer
if ! command -v composer &> /dev/null
then
    curl -sS https://getcomposer.org/installer | php
    sudo mv composer.phar /usr/local/bin/composer
fi

# Clone repository
cd /var/www
sudo rm -rf mail-clone-backend
sudo git clone https://github.com/roberthoferzuerich-alt/mail-clone-backend.git
sudo chown -R pi:pi mail-clone-backend
cd mail-clone-backend

# Database Setup
mysql -u root -p'A67d201#' -e "CREATE DATABASE IF NOT EXISTS mail_clone;"

# Environment setup
cp .env.example .env
echo "DB_CONNECTION=mysql" >> .env
echo "DB_HOST=127.0.0.1" >> .env
echo "DB_PORT=3306" >> .env
echo "DB_DATABASE=mail_clone" >> .env
echo "DB_USERNAME=root" >> .env
echo "DB_PASSWORD=\"A67d201#\"" >> .env
sed -i 's/APP_ENV=local/APP_ENV=local/' .env
sed -i 's/APP_DEBUG=false/APP_DEBUG=true/' .env

# Install dependencies and setup Laravel
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force

# Set permissions for storage
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

# Configure Nginx
cat << 'EOF' | sudo tee /etc/nginx/sites-available/mail-clone
server {
    listen 8444 ssl;
    listen [::]:8444 ssl;
    server_name rhz.internet-box.ch;
    root /var/www/mail-clone-backend/public;

    index index.php index.html index.htm;

    ssl_certificate /etc/letsencrypt/live/rhz.internet-box.ch/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/rhz.internet-box.ch/privkey.pem;

    # 1. Standard Laravel Routing
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # 2. PHP Verarbeitung
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;

        include fastcgi_params;
        fastcgi_param REQUEST_METHOD $request_method;
    }

    # 3. Sicherheit
    location ~ /\.ht {
        deny all;
    }
}
EOF

sudo ln -sf /etc/nginx/sites-available/mail-clone /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo systemctl restart nginx
sudo systemctl restart php8.4-fpm || sudo systemctl restart php8.2-fpm || sudo systemctl restart php-fpm

echo "Setup abgeschlossen! Dein Laravel Backend laeuft jetzt auf https://rhz.internet-box.ch:8444"

