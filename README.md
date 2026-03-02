# PHP OCR Client

A professional PHP script that reads documents from a MySQL database, processes them through an OCR API, and stores the results back in the database.

## Features

- Secure configuration using `.env` files
- Object-oriented design with separation of concerns
- Database abstraction layer
- File validation and security measures
- Data encryption for secure transmission
- Comprehensive error handling
- Professional logging and status tracking

## Prerequisites

- PHP 8.0 or higher
- MySQL 5.7 or higher
- Composer (optional, for dependency management)
- cURL extension enabled in PHP

## Installation

### Clone or Download the Project

```bash
git clone <repository-url>
cd php-ocr-client
```

### Configure Environment Variables

Copy the `.env.example` file to `.env` and update the values:

```bash
cp .env.example .env
```

Edit the `.env` file with your specific configuration:

```env
# Database Configuration
DB_HOST=localhost
DB_NAME=ocr_database
DB_USER=ocr_user
DB_PASSWORD=secure_password
DB_PORT=3306
TABLE_NAME=solicitudes

# API Configuration
API_ENDPOINT=https://api.example.com/ocr
API_KEY=your_api_key_here

# Encryption Configuration
ENCRYPTION_KEY=32_character_encryption_key_here_must_be_32_chars
ENCRYPTION_METHOD=AES-256-CBC

# Directory Configuration
DOCUMENTS_DIR=/path/to/documents/
```

### Set Up Database

Create the database and user if they don't exist:

```sql
CREATE DATABASE ocr_database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ocr_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL PRIVILEGES ON ocr_database.* TO 'ocr_user'@'localhost';
FLUSH PRIVILEGES;
```

The script will automatically create the required `documents` table on first run.

### Prepare Documents Directory

Create the directory where your documents are stored and ensure it has proper read permissions:

```bash
mkdir -p /path/to/documents/
chmod 755 /path/to/documents/
```

### Set Up Web Server (Apache/Nginx)

#### Apache Configuration

Create a virtual host configuration:

```apache
<VirtualHost *:80>
    ServerName ocr-client.local
    DocumentRoot /path/to/php-ocr-client
    
    <Directory /path/to/php-ocr-client>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/ocr-client-error.log
    CustomLog ${APACHE_LOG_DIR}/ocr-client-access.log combined
</VirtualHost>
```

#### Nginx Configuration

Create a server block:

```nginx
server {
    listen 80;
    server_name ocr-client.local;
    root /path/to/php-ocr-client;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

## Usage

### Command Line Interface

Run the OCR processor from the command line:

```bash
# Process document with specific ID
php ocr_processor.php 123

# Process document with another ID
php ocr_processor.php 456
```

## Database Schema

The script expects a table named `solicitudes` with the following structure:

```sql
CREATE TABLE solicitudes (
    codigo INT NOT NULL PRIMARY KEY,
    fecha DATE DEFAULT NULL,
    fecha_int DATETIME DEFAULT NULL,
    nombres VARCHAR(150) DEFAULT NULL,
    apellido VARCHAR(150) DEFAULT NULL,
    apellido2 VARCHAR(150) DEFAULT NULL,
    fecha_nac DATE DEFAULT NULL,
    estado_civil VARCHAR(50) DEFAULT NULL,
    rfc VARCHAR(20) DEFAULT NULL,
    id VARCHAR(50) DEFAULT NULL,
    tel VARCHAR(20) DEFAULT NULL,
    cel VARCHAR(20) DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL,
    dir TEXT DEFAULT NULL,
    colonia VARCHAR(150) DEFAULT NULL,
    municipio VARCHAR(150) DEFAULT NULL,
    ciudad VARCHAR(150) DEFAULT NULL,
    cp VARCHAR(10) DEFAULT NULL,
    ref_dir TEXT DEFAULT NULL,
    empresa VARCHAR(150) DEFAULT NULL,
    tipo_cliente VARCHAR(50) DEFAULT NULL,
    tipo_producto VARCHAR(50) DEFAULT NULL,
    antiguedad VARCHAR(50) DEFAULT NULL,
    saldo_insoluto DECIMAL(15,2) DEFAULT NULL,
    nom_empresa VARCHAR(150) DEFAULT NULL,
    tipo_contrato VARCHAR(100) DEFAULT NULL,
    puesto VARCHAR(150) DEFAULT NULL,
    num_trabajador VARCHAR(50) DEFAULT NULL,
    dependencia VARCHAR(150) DEFAULT NULL,
    sueldo DECIMAL(15,2) DEFAULT NULL,
    ref_nombre VARCHAR(150) DEFAULT NULL,
    ref_relacion VARCHAR(100) DEFAULT NULL,
    ref_cel VARCHAR(20) DEFAULT NULL,
    ref_nombre2 VARCHAR(150) DEFAULT NULL,
    ref_relacion2 VARCHAR(100) DEFAULT NULL,
    ref_cel2 VARCHAR(20) DEFAULT NULL,
    monto DECIMAL(15,2) DEFAULT NULL,
    plazo INT DEFAULT NULL,
    servicio VARCHAR(100) DEFAULT NULL,
    tasa_quincenal DECIMAL(10,4) DEFAULT NULL,
    comision_apertura DECIMAL(15,2) DEFAULT NULL,
    cuotas_gracia INT DEFAULT NULL,
    cuota DECIMAL(15,2) DEFAULT NULL,
    motivo VARCHAR(150) DEFAULT NULL,
    banco VARCHAR(100) DEFAULT NULL,
    clabe VARCHAR(25) DEFAULT NULL,
    arc_talonario1 VARCHAR(255) DEFAULT NULL,
    arc_talonario2 VARCHAR(255) DEFAULT NULL,
    arc_talonario3 VARCHAR(255) DEFAULT NULL,
    arc_talonario1_ocr TEXT DEFAULT NULL,
    arc_talonario2_ocr TEXT DEFAULT NULL,
    arc_talonario3_ocr TEXT DEFAULT NULL,
    arc_ine VARCHAR(255) DEFAULT NULL,
    arc_ine2 VARCHAR(255) DEFAULT NULL,
    arc_cuenta VARCHAR(255) DEFAULT NULL,
    arc_domicilio VARCHAR(255) DEFAULT NULL,
    estado INT DEFAULT NULL,
    status INT DEFAULT NULL,
    confirmacion_enviada INT DEFAULT NULL,
    respuesta_confirmacion INT DEFAULT NULL,
    contrato VARCHAR(255) DEFAULT NULL,
    solfirmaid VARCHAR(100) DEFAULT NULL,
    observaciones TEXT DEFAULT NULL,
    id_asesor INT DEFAULT NULL,
    usuario_update VARCHAR(100) DEFAULT NULL,
    fecha_update DATETIME DEFAULT NULL,
    id_requisition VARCHAR(100) DEFAULT NULL
);
```

Note: The table creation migrations have been removed as the table is expected to already exist. Only index migrations are performed automatically if needed.

## Security Measures

- Input validation and sanitization
- Protection against directory traversal attacks
- File type and size validation
- Data encryption for sensitive information
- Prepared statements to prevent SQL injection
- Secure cURL configuration

## Troubleshooting

### Common Issues

**Permission Denied Errors**: Ensure the web server has read access to the documents directory and write access to log files.

**Database Connection Errors**: Verify database credentials in the `.env` file and ensure the database server is running.

**cURL Errors**: Check that the cURL extension is enabled in PHP and that the API endpoint is accessible.

**Memory Limit Errors**: Increase the `memory_limit` in your PHP configuration if processing large documents.

### Enable Debugging

Add error reporting to troubleshoot issues:

```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## License

This project is licensed under the MIT License - see the LICENSE file for details.