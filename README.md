# ReceiptOCRScanner

A full-stack receipt scanning and expense tracking application with OCR capabilities.

> [!IMPORTANT]
> **Project Status**: This is a **proof of concept** and **exploratory testbed**, not a production-ready application. Used for learning, experimentation, and prototyping purposes only.

## Overview

ReceiptOCRScanner is a mobile-first application that helps users digitize and track receipts. It combines:
- **Backend**: Laravel 12 REST API with Sanctum authentication
- **Frontend**: Vue 3 + Quasar mobile application (via Capacitor)
- **OCR Engine**: PaddleOCR-based Python scripts for text extraction

## Project Structure

```
ReceiptOCRScanner/
├── backend/             # Laravel API server
│   ├── app/             # Application code
│   ├── database/        # Migrations and seeders
│   ├── routes/          # API routes
│   ├── storage/         # File storage and logs
│   └── scripts/         # OCR Python scripts
└── frontend/            # Vue 3 + Quasar mobile app
    ├── src/             # Application source
    └── android/         # Capacitor Android platform
```

## Quick Start

### 1. Backend Setup

#### Prerequisites
- PHP 8.2+
- Composer
- SQLite
- Python 3.7+

#### Installation

```bash
cd backend

# Install PHP dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Create SQLite database
touch database/database.sqlite

# Run migrations
php artisan migrate

# Start development server
php artisan serve
```

The API will be available at `http://localhost:8000`

##### Register User

curl -X POST http://localhost:8000/api/register -H "Content-Type: application/json" -d '{"name":"Test User","email":"test@example.com","password":"password123"}'

### 2. OCR Environment Setup

The OCR functionality requires a Python virtual environment with specific dependencies.

#### Create Virtual Environment

```bash
cd backend/scripts

# Create virtual environment
python -m venv env

# Activate virtual environment
source env/bin/activate  # On Linux/Mac
# env\Scripts\activate  # On Windows

# Install dependencies
pip install -r requirements.txt

# Deactivate when done
deactivate
```

#### Dependencies
The `requirements.txt` includes:
- `paddleocr` - OCR engine
- `opencv-python` - Image processing
- `numpy` - Numerical operations
- `psutil` - Process utilities

> [!NOTE]
> On first run, PaddleOCR will download language models (~100-200MB total). This is a one-time download.

#### Make Wrapper Script Executable

```bash
chmod +x backend/scripts/ocr_wrapper.sh
```

The wrapper script automatically activates the virtual environment and runs the OCR script.

### 3. Frontend Setup

See [frontend/README.md](frontend/README.md) for detailed instructions on:
- Development setup
- Building Android APK
- Configuration
- Troubleshooting

Quick reference:
```bash
cd frontend
npm install
npm run dev  # Development server
```

## Deployment

### Backend Deployment on Nginx

#### Prerequisites
- Ubuntu/Debian server (or similar)
- Nginx
- PHP 8.2+ with FPM
- Composer
- Python 3.7+
- SQLite (or MySQL/PostgreSQL for production)

#### 1. Prepare the Server

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install PHP and extensions
sudo apt install -y php8.2-fpm php8.2-cli php8.2-sqlite3 php8.2-xml \
  php8.2-mbstring php8.2-curl php8.2-zip php8.2-gd

# Install Nginx
sudo apt install -y nginx

# Install Python and pip
sudo apt install -y python3 python3-pip python3-venv

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

#### 2. Deploy Application

```bash
# Create application directory
sudo mkdir -p /var/www/receiptocrscanner
sudo chown -R $USER:$USER /var/www/receiptocrscanner

# Clone or copy your application
cd /var/www/receiptocrscanner
# (Copy your backend files here)

# Install dependencies
composer install --no-dev --optimize-autoloader

# Set up environment
cp .env.example .env
nano .env  # Edit configuration
```

#### 3. Configure Environment (.env)

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=sqlite
# Or use MySQL/PostgreSQL for production

# Generate a strong key:
# php artisan key:generate
```

#### 4. Set Up OCR Environment

```bash
cd /var/www/receiptocrscanner/backend/scripts

# Create virtual environment
python3 -m venv env

# Activate and install dependencies
source env/bin/activate
pip install -r requirements.txt
deactivate

# Make wrapper executable
chmod +x ocr_wrapper.sh
```

#### 5. Configure Storage Permissions

```bash
cd /var/www/receiptocrscanner/backend

# Create SQLite database
touch database/database.sqlite

# Set permissions
sudo chown -R www-data:www-data storage bootstrap/cache database
sudo chmod -R 775 storage bootstrap/cache database
```

#### 6. Run Migrations

```bash
php artisan migrate --force
```

#### 7. Configure Nginx

Create `/etc/nginx/sites-available/receiptocrscanner`:

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/receiptocrscanner/backend/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    # Increase upload size for receipt images
    client_max_body_size 20M;
}
```

Enable the site:

```bash
sudo ln -s /etc/nginx/sites-available/receiptocrscanner /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

#### 8. SSL Configuration (Recommended)

```bash
# Install Certbot
sudo apt install -y certbot python3-certbot-nginx

# Obtain SSL certificate
sudo certbot --nginx -d your-domain.com

# Auto-renewal is configured automatically
```

#### 9. Optimize Application

```bash
cd /var/www/receiptocrscanner/backend

# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Optimize autoloader
composer dump-autoload --optimize
```


### Security Considerations

> [!WARNING]
> As this is a proof of concept, additional security hardening is required for production use:

- [ ] Implement rate limiting
- [ ] Add CSRF protection for web routes
- [ ] Configure proper CORS policies
- [ ] Use environment-specific secrets
- [ ] Implement user registration approval (currently an open endpoint)
- [ ] Add file upload validation and sanitization
- [ ] Configure firewall rules
- [ ] Regular security updates
- [ ] Implement backup strategy

## Features

### Backend API
- RESTful API with Laravel Sanctum authentication
- Receipt CRUD operations
- OCR processing via Python scripts
- SQLite database (configurable)
- Image storage with UUID-based organization

### OCR Processing
- Multi-language support (English, German)
- Automatic extraction of:
  - Merchant name
  - Purchase date
  - Total amount
- Bounding box coordinates for detected text
- JSON output for easy integration

### Frontend Mobile App
- Camera integration for receipt capture
- Manual expense entry
- Receipt history and viewing
- OCR text overlay display
- Android APK build support

## API Endpoints

### Authentication
- `POST /api/register` - User registration
- `POST /api/login` - User login
- `POST /api/logout` - User logout

### Receipts
- `GET /api/receipts` - List all receipts
- `POST /api/receipts` - Create receipt
- `GET /api/receipts/{id}` - Get receipt details
- `PUT /api/receipts/{id}` - Update receipt
- `DELETE /api/receipts/{id}` - Delete receipt
- `GET /api/receipts/{id}/image` - Get receipt image
- `POST /api/receipts/{id}/ocr` - Run OCR on receipt

### System
- `GET /api/system/status` - Check system status

## Development

### Running Tests

```bash
cd backend
php artisan test
```

## Troubleshooting

### OCR Issues

If OCR processing fails:
1. Verify virtual environment exists: `backend/scripts/env/`
2. Check Python dependencies: `source env/bin/activate && pip list`
3. Test OCR script directly: `./backend/scripts/ocr_wrapper.sh path/to/image.jpg`
4. Check logs in `backend/storage/logs/`

### Permission Issues

```bash
# Reset permissions
sudo chown -R www-data:www-data backend/storage backend/bootstrap/cache
sudo chmod -R 775 backend/storage backend/bootstrap/cache
```

### Database Issues

```bash
# Reset database (WARNING: deletes all data)
php artisan migrate:fresh
```

## Contributing

As this is a proof of concept, contributions are welcome but may not be actively maintained.

## Support

This project is provided as-is without warranty. For issues and questions, refer to:
- Backend OCR documentation: [backend/scripts/USAGE.md](backend/scripts/USAGE.md)
- Frontend setup guide: [frontend/README.md](frontend/README.md)
