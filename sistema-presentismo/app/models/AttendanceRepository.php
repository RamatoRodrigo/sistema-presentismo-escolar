<?php
declare(strict_types=1);

final class AttendanceRepository
{
    public function __construct(private readonly PDO $database)
    {
    }

    public function getAll(): array
    {
        $statement = $this->database->query(
            'SELECT p.id, p.alumno_id, p.fecha, p.tipo_clase, p.estado,
                    p.minutos_tarde, p.justificada, p.observaciones
             FROM presentismo p
             INNER JOIN alumnos a ON a.id = p.alumno_id
             ORDER BY p.alumno_id, p.fecha, p.id'
        );
        return $statement->fetchAll();
    }
}
