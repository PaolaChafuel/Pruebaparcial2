<?php
declare(strict_types=1);

function conectar(bool $inicializar = true): PDO
{
    $c = require __DIR__ . '/config.php';
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $c['database'])) {
        throw new RuntimeException('Nombre de base de datos no válido.');
    }
    $db = $c['database'];
    $pdo = new PDO(
        "mysql:host={$c['host']};port={$c['port']};charset=utf8mb4",
        $c['user'], $c['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]
    );
    if ($inicializar) {
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
    $pdo->exec("USE `$db`");
    if ($inicializar) {
        foreach ([
            "CREATE TABLE IF NOT EXISTS Eventos (
                evento_id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(150) NOT NULL,
                descripcion TEXT NOT NULL,
                fecha DATETIME NOT NULL,
                ubicacion VARCHAR(200) NOT NULL
            ) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS Clientes (
                cliente_id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                apellido VARCHAR(100) NOT NULL,
                email VARCHAR(180) NOT NULL UNIQUE,
                telefono VARCHAR(30) NOT NULL
            ) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS Reservaciones (
                reservacion_id INT AUTO_INCREMENT PRIMARY KEY,
                evento_id INT NOT NULL,
                cliente_id INT NOT NULL,
                fecha_reserva DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                estado ENUM('Confirmada','Cancelada') NOT NULL DEFAULT 'Confirmada',
                UNIQUE KEY uq_evento_cliente (evento_id, cliente_id),
                FOREIGN KEY (evento_id) REFERENCES Eventos(evento_id) ON DELETE RESTRICT,
                FOREIGN KEY (cliente_id) REFERENCES Clientes(cliente_id) ON DELETE RESTRICT
            ) ENGINE=InnoDB"
        ] as $sql) {
            $pdo->exec($sql);
        }
    }
    return $pdo;
}
