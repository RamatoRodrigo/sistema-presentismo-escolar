<?php
declare(strict_types=1);

final class StudentRepository
{
    public function __construct(private readonly PDO $database)
    {
    }

    public function getAll(): array
    {
        $statement = $this->database->query(
            'SELECT id, apellido, nombre, dni, curso, turno, fecha_alta, activo
             FROM alumnos
             ORDER BY apellido, nombre, id'
        );
        return $statement->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $statement = $this->database->prepare(
            'SELECT id, apellido, nombre, dni, curso, turno, fecha_alta, activo
             FROM alumnos WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $student = $statement->fetch();
        return $student === false ? null : $student;
    }
}
