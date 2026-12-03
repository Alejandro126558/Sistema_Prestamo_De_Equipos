<?php

declare(strict_types=1);

// Credenciales locales de XAMPP; cámbialas si tu configuración es distinta.
$host = '127.0.0.1';
$port = 3306;
$database = 'sistema_prestamos';
$username = 'root';
$password = '';

// Indica a PDO el servidor, la base de datos y la codificación.
$dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

// Devuelve la conexión para que los modelos puedan reutilizarla.
return new PDO($dsn, $username, $password, [
    // Lanza excepciones ante errores y devuelve filas asociativas.
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // Usa sentencias preparadas reales de MySQL.
    PDO::ATTR_EMULATE_PREPARES => false,
]);