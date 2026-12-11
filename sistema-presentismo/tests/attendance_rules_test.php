<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/services/ConfigService.php';
require_once dirname(__DIR__) . '/app/services/AttendanceCalculator.php';

function assertSameValue(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ': esperaba ' . var_export($expected, true) . ', se obtuvo ' . var_export($actual, true));
    }
}

function attendanceRecord(
    int $id,
    string $date,
    string $classType = 'regular',
    string $state = 'ausente',
    ?int $minutesLate = null,
    ?int $justified = 0
): array {
    return [
        'id' => $id,
        'alumno_id' => 1,
        'fecha' => $date,
        'tipo_clase' => $classType,
        'estado' => $state,
        'minutos_tarde' => $minutesLate,
        'justificada' => $justified,
        'observaciones' => null,
    ];
}

$config = (new ConfigService(dirname(__DIR__) . '/config/config.json'))->load();
$calculator = new AttendanceCalculator();
$records = [
    attendanceRecord(1, '2026-03-02'),
    attendanceRecord(2, '2026-03-03', 'regular', 'tarde', 20),
    attendanceRecord(3, '2026-03-04', 'regular', 'tarde', 21),
    attendanceRecord(4, '2026-03-05', 'ed_fisica'),
    attendanceRecord(5, '2026-03-06', 'regular', 'ausente', null, 1),
    attendanceRecord(6, '2026-03-02'),
];

$summary = $calculator->summarize($records, $config);
assertSameValue(3.0, $summary['total'], 'Tardanzas, Educación Física y justificación ilimitada');
assertSameValue(1.0, $summary['justificadas'], 'Justificación aceptada se informa por separado');
assertSameValue(3.0, $summary['no_justificadas'], 'Total no justificado');
assertSameValue(1, $summary['duplicados'], 'Identificación de duplicados');
assertSameValue([6], $summary['ids_duplicados'], 'ID del duplicado excluido');
assertSameValue(8, $calculator->riskLevel(8, $config)['umbral_medio'], 'Umbral medio con máximo 15');
assertSameValue(12, $calculator->riskLevel(12, $config)['umbral_alto'], 'Umbral alto con máximo 15');
assertSameValue('medio', $calculator->riskLevel(8, $config)['nivel'], 'Nivel medio');
assertSameValue('alto', $calculator->riskLevel(12, $config)['nivel'], 'Nivel alto');

$limitedConfig = $config;
$limitedConfig['attendance']['justified_absences_limit'] = 1;
$limited = $calculator->summarize([
    attendanceRecord(10, '2026-03-10', 'regular', 'ausente', null, 1),
    attendanceRecord(11, '2026-03-11', 'ed_fisica', 'ausente', null, 1),
], $limitedConfig);
assertSameValue(0.5, $limited['total'], 'Justificación posterior al límite computa su valor');
assertSameValue(1, $limited['justificaciones_utilizadas'], 'Límite de justificaciones utilizado');

echo "Reglas de asistencia: OK\n";
