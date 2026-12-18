<?php
declare(strict_types=1);

class Modelo
{
    private PDO $db;
    private const TABLAS = [
        'eventos' => ['Eventos', 'evento_id', ['nombre','descripcion','fecha','ubicacion']],
        'clientes' => ['Clientes', 'cliente_id', ['nombre','apellido','email','telefono']],
        'reservaciones' => ['Reservaciones', 'reservacion_id', ['evento_id','cliente_id','estado']]
    ];

    public function __construct(PDO $db) { $this->db = $db; }

    public function listar(string $modulo): array
    {
        if ($modulo === 'reservaciones') {
            return $this->db->query("SELECT r.*, e.nombre AS evento, e.fecha, CONCAT(c.nombre,' ',c.apellido) AS cliente
                FROM Reservaciones r JOIN Eventos e ON e.evento_id=r.evento_id
                JOIN Clientes c ON c.cliente_id=r.cliente_id ORDER BY r.reservacion_id DESC")->fetchAll();
        }
        [$tabla,$pk] = self::TABLAS[$modulo];
        return $this->db->query("SELECT * FROM $tabla ORDER BY $pk DESC")->fetchAll();
    }

    public function buscar(string $modulo, int $id): ?array
    {
        [$tabla,$pk] = self::TABLAS[$modulo];
        $q = $this->db->prepare("SELECT * FROM $tabla WHERE $pk=?");
        $q->execute([$id]);
        return $q->fetch() ?: null;
    }

    public function guardar(string $modulo, array $datos, int $id): void
    {
        [$tabla,$pk,$campos] = self::TABLAS[$modulo];
        $valores = array_map(fn($campo) => $datos[$campo], $campos);
        if ($id > 0) {
            $set = implode(', ', array_map(fn($campo) => "$campo=?", $campos));
            $q = $this->db->prepare("UPDATE $tabla SET $set WHERE $pk=?");
            $valores[] = $id;
        } else {
            $cols = implode(', ', $campos);
            $signos = implode(',', array_fill(0,count($campos),'?'));
            $q = $this->db->prepare("INSERT INTO $tabla ($cols) VALUES ($signos)");
        }
        $q->execute($valores);
    }

    public function eliminar(string $modulo, int $id): void
    {
        [$tabla,$pk] = self::TABLAS[$modulo];
        $q = $this->db->prepare("DELETE FROM $tabla WHERE $pk=?");
        $q->execute([$id]);
    }
}
