<?php
declare(strict_types=1);
require __DIR__ . '/app/database.php';
try {
    conectar();
    echo "[OK] Base de datos y tablas creadas o verificadas.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "No se pudo inicializar MySQL. Enciende MySQL en XAMPP y revisa app/config.php.\n" . $e->getMessage() . "\n");
    exit(1);
}
