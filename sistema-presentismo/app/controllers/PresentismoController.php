<?php
declare(strict_types=1);

final class PresentismoController
{
    public function __construct(
        private readonly StudentRepository $students,
        private readonly AttendanceRepository $attendance,
        private readonly AttendanceCalculator $calculator,
        private readonly ConfigService $configuration
    ) {
    }

    public function dashboard(): array
    {
        $config = $this->configuration->load();
        $allStudents = $this->students->getAll();
        $recordsByStudent = $this->groupRecords($this->attendance->getAll());
        $students = [];

        foreach ($allStudents as $student) {
            if ((int) $student['activo'] !== 1) {
                continue;
            }

            $summary = $this->calculator->summarize(
                $recordsByStudent[(int) $student['id']] ?? [],
                $config
            );
            $students[] = $this->studentRow($student, $summary, $config);
        }

        usort($students, static fn(array $first, array $second): int =>
            $second['total'] <=> $first['total']
                ?: strcasecmp($first['apellido'] . $first['nombre'], $second['apellido'] . $second['nombre'])
        );

        return [
            'alumnos' => $students,
            'configuracion_riesgo' => $config['risk'],
            'resumen' => [
                'activos' => count($students),
                'riesgo_medio' => count(array_filter($students, static fn(array $student): bool => $student['riesgo']['nivel'] === 'medio')),
                'riesgo_alto' => count(array_filter($students, static fn(array $student): bool => $student['riesgo']['nivel'] === 'alto')),
            ],
        ];
    }

    public function students(): array
    {
        $config = $this->configuration->load();
        $recordsByStudent = $this->groupRecords($this->attendance->getAll());
        $students = [];

        foreach ($this->students->getAll() as $student) {
            $summary = $this->calculator->summarize(
                $recordsByStudent[(int) $student['id']] ?? [],
                $config
            );
            $students[] = $this->studentRow($student, $summary, $config);
        }

        return ['alumnos' => $students];
    }

    public function student(int $id): ?array
    {
        $student = $this->students->findById($id);
        if ($student === null) {
            return null;
        }

        $config = $this->configuration->load();
        $recordsByStudent = $this->groupRecords($this->attendance->getAll());
        $summary = $this->calculator->summarize($recordsByStudent[$id] ?? [], $config);

        return [
            'alumno' => array_merge($student, ['activo' => (int) $student['activo'] === 1]),
            'asistencia' => $summary,
            'riesgo' => $this->calculator->riskLevel($summary['total'], $config),
        ];
    }

    private function groupRecords(array $records): array
    {
        $grouped = [];
        foreach ($records as $record) {
            $grouped[(int) $record['alumno_id']][] = $record;
        }
        return $grouped;
    }

    private function studentRow(array $student, array $summary, array $config): array
    {
        return [
            'id' => (int) $student['id'],
            'apellido' => $student['apellido'],
            'nombre' => $student['nombre'],
            'dni' => $student['dni'],
            'curso' => $student['curso'],
            'turno' => $student['turno'],
            'fecha_alta' => $student['fecha_alta'],
            'activo' => (int) $student['activo'] === 1,
            'total' => $summary['total'],
            'justificadas' => $summary['justificadas'],
            'no_justificadas' => $summary['no_justificadas'],
            'duplicados' => $summary['duplicados'],
            'riesgo' => $this->calculator->riskLevel($summary['total'], $config),
        ];
    }
}
