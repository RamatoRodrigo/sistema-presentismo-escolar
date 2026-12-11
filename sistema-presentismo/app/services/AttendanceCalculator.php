<?php
declare(strict_types=1);

final class AttendanceCalculator
{
    public function summarize(array $records, array $config): array
    {
        $attendanceConfig = $config['attendance'];
        $uniqueRecords = [];
        $seen = [];
        $duplicateIds = [];

        foreach ($records as $record) {
            $key = $record['fecha'] . '|' . $record['tipo_clase'];
            if (isset($seen[$key])) {
                $duplicateIds[] = (int) $record['id'];
                continue;
            }

            $seen[$key] = true;
            $uniqueRecords[] = $record;
        }

        $justifiedCount = 0;
        $justifiedTotal = 0.0;
        $unjustifiedTotal = 0.0;
        $history = [];
        $limit = $attendanceConfig['justified_absences_limit'];

        foreach ($uniqueRecords as $record) {
            $state = $record['estado'];
            $classType = $record['tipo_clase'];
            $stateValue = $this->stateValue($state, $record, $attendanceConfig);
            if (!array_key_exists($classType, $attendanceConfig['class_multipliers'])) {
                throw new DomainException('Tipo de clase desconocido en el registro ' . $record['id'] . ': ' . $classType);
            }

            $value = $stateValue * $attendanceConfig['class_multipliers'][$classType];
            $isJustified = $value > 0 && (int) ($record['justificada'] ?? 0) === 1;
            $usesJustification = $isJustified && ($limit === null || $justifiedCount < $limit);
            $category = 'no_aplica';

            if ($isJustified) {
                $justifiedCount++;
                if ($usesJustification) {
                    $justifiedTotal += $value;
                    $category = 'justificada';
                    $value = 0.0;
                } else {
                    $unjustifiedTotal += $value;
                    $category = 'justificacion_excedida';
                }
            } elseif ($value > 0) {
                $unjustifiedTotal += $value;
                $category = 'no_justificada';
            }

            $history[] = [
                'id' => (int) $record['id'],
                'fecha' => $record['fecha'],
                'tipo_clase' => $classType,
                'estado' => $state,
                'minutos_tarde' => $record['minutos_tarde'] === null ? null : (int) $record['minutos_tarde'],
                'justificada' => (int) ($record['justificada'] ?? 0) === 1,
                'observaciones' => $record['observaciones'],
                'computable' => round($value, 2),
                'clasificacion' => $category,
                'duplicado' => false,
            ];
        }

        $total = $unjustifiedTotal;

        return [
            'total' => round($total, 2),
            'justificadas' => round($justifiedTotal, 2),
            'no_justificadas' => round($unjustifiedTotal, 2),
            'justificaciones_utilizadas' => min($justifiedCount, $limit ?? $justifiedCount),
            'duplicados' => count($duplicateIds),
            'ids_duplicados' => $duplicateIds,
            'historial' => $history,
        ];
    }

    public function riskLevel(float $total, array $config): array
    {
        $risk = $config['risk'];
        $first = (int) ceil($risk['max_absences'] * $risk['thresholds'][0] - 1e-9);
        $second = (int) ceil($risk['max_absences'] * $risk['thresholds'][1] - 1e-9);
        $level = $total >= $second ? 'alto' : ($total >= $first ? 'medio' : 'bajo');

        return [
            'nivel' => $level,
            'umbral_medio' => $first,
            'umbral_alto' => $second,
            'maximo' => $risk['max_absences'],
        ];
    }

    private function stateValue(string $state, array $record, array $config): float
    {
        if ($state === 'tarde') {
            $minutes = $record['minutos_tarde'] === null ? 0 : (int) $record['minutos_tarde'];
            $key = $minutes <= $config['max_late_minutes'] ? 'within_tolerance' : 'beyond_tolerance';
            return $config['states']['tarde'][$key];
        }

        if (!array_key_exists($state, $config['states']) || !is_numeric($config['states'][$state])) {
            throw new DomainException('Estado de asistencia desconocido en el registro ' . $record['id'] . ': ' . $state);
        }

        return (float) $config['states'][$state];
    }
}
