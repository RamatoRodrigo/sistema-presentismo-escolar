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

function assertThrows(callable $action, string $expectedClass, string $message): void
{
    try {
        $action();
    } catch (Throwable $exception) {
        if (!$exception instanceof $expectedClass) {
            throw new RuntimeException($message . ': se lanzó ' . get_class($exception), 0, $exception);
        }

        return;
    }

    throw new RuntimeException($message . ': no se lanzó ' . $expectedClass);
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

$lateBoundary = $calculator->summarize([
    attendanceRecord(20, '2026-03-20', 'regular', 'tarde', 20),
    attendanceRecord(21, '2026-03-21', 'regular', 'tarde', 21),
    attendanceRecord(22, '2026-03-22', 'regular', 'tarde'),
], $config);
assertSameValue(2.0, $lateBoundary['total'], 'Tardanza en el límite y sin minutos quedan dentro de tolerancia');
assertSameValue([0.5, 1.0, 0.5], array_column($lateBoundary['historial'], 'computable'), 'Valor de tardanza al límite de tolerancia');

assertSameValue('bajo', $calculator->riskLevel(7.99, $config)['nivel'], 'Nivel bajo justo antes del umbral medio');
assertSameValue('medio', $calculator->riskLevel(11.99, $config)['nivel'], 'Nivel medio justo antes del umbral alto');

assertThrows(
    fn() => $calculator->summarize([
        attendanceRecord(30, '2026-03-30', 'regular', 'estado_desconocido'),
    ], $config),
    DomainException::class,
    'Estado desconocido rechazado'
);
assertThrows(
    fn() => $calculator->summarize([
        attendanceRecord(31, '2026-03-31', 'clase_desconocida'),
    ], $config),
    DomainException::class,
    'Tipo de clase desconocido rechazado'
);

// Presente: no debe computar inasistencias.
$present = $calculator->summarize([
    attendanceRecord(40, '2026-04-01', 'regular', 'presente'),
], $config);

assertSameValue(
    0.0,
    $present['total'],
    'Un alumno presente no acumula inasistencias'
);

// Dos faltas de educacion fisica equivalen a una falta completa
$physicalEducation = $calculator->summarize([
    attendanceRecord(41, '2026-04-02', 'ed_fisica'),
    attendanceRecord(42, '2026-04-03', 'ed_fisica'),
], $config);

assertSameValue(
    1.0,
    $physicalEducation['total'],
    'Dos inasistencias a Educación Física equivalen a una falta'
);

// Pruebas de los limites de tardanzas
$lateTests = $calculator->summarize([
    attendanceRecord(50, '2026-04-05', 'regular', 'tarde', 0),
    attendanceRecord(51, '2026-04-06', 'regular', 'tarde', 10),
    attendanceRecord(52, '2026-04-07', 'regular', 'tarde', 19),
    attendanceRecord(53, '2026-04-08', 'regular', 'tarde', 20),
    attendanceRecord(54, '2026-04-09', 'regular', 'tarde', 21),
    attendanceRecord(55, '2026-04-10', 'regular', 'tarde', 30),
], $config);

assertSameValue(
    [0.5, 0.5, 0.5, 0.5, 1.0, 1.0],
    array_column($lateTests['historial'], 'computable'),
    'Comportamiento de tardanzas en distintos minutos'
);

assertSameValue(
    4.0,
    $lateTests['total'],
    'Acumulación correcta de tardanzas'
);

// Pruebas de justificaciones con limite maximo de 2
$twoJustificationsConfig = $config;
$twoJustificationsConfig['attendance']['justified_absences_limit'] = 2;

$justificationTests = $calculator->summarize([
    attendanceRecord(60, '2026-04-11', 'regular', 'ausente', null, 1),
    attendanceRecord(61, '2026-04-12', 'regular', 'ausente', null, 1),
    attendanceRecord(62, '2026-04-13', 'regular', 'ausente', null, 1),
], $twoJustificationsConfig);

assertSameValue(
    1.0,
    $justificationTests['total'],
    'La tercera justificación supera el límite y computa como falta'
);

assertSameValue(
    2,
    $justificationTests['justificaciones_utilizadas'],
    'Se utilizan exactamente las dos justificaciones permitidas'
);

// Pruebas de registros duplicados
$duplicateTests = $calculator->summarize([
    attendanceRecord(72, '2026-04-15'),
    attendanceRecord(70, '2026-04-15'),
], $config);

assertSameValue(
    1.0,
    $duplicateTests['total'],
    'Los registros duplicados no deben acumular faltas adicionales'
);

assertSameValue(
    1,
    $duplicateTests['duplicados'],
    'Se identifica un registro duplicado'
);

assertSameValue(
    [70],
    $duplicateTests['ids_duplicados'],
    'Se conserva el registro de menor ID independientemente del orden'
);

echo "Reglas de asistencia: OK\n";
