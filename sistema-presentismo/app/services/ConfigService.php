<?php
declare(strict_types=1);

final class ConfigService
{
    public function __construct(private readonly string $path)
    {
    }

    public function load(): array
    {
        $file = @fopen($this->path, 'rb');
        if ($file === false) {
            throw new RuntimeException('No se pudo abrir config/config.json.');
        }

        try {
            if (!flock($file, LOCK_SH)) {
                throw new RuntimeException('No se pudo bloquear el archivo de configuración.');
            }

            $contents = stream_get_contents($file);
            if ($contents === false) {
                throw new RuntimeException('No se pudo leer el archivo de configuración.');
            }
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }

        try {
            $config = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('El archivo config/config.json no contiene JSON válido.', 0, $exception);
        }

        if (!is_array($config)) {
            throw new RuntimeException('La estructura de config/config.json no es válida.');
        }

        return $this->validate($config);
    }

    public function save(array $config): array
    {
        $validated = $this->validate($config);
        try {
            $contents = json_encode(
                $validated,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ) . PHP_EOL;
        } catch (JsonException $exception) {
            throw new RuntimeException('No se pudo codificar la configuración.', 0, $exception);
        }

        $file = @fopen($this->path, 'c+b');
        if ($file === false) {
            throw new RuntimeException('No se pudo abrir config/config.json para guardar los cambios.');
        }

        try {
            if (!flock($file, LOCK_EX)) {
                throw new RuntimeException('No se pudo bloquear el archivo de configuración para escritura.');
            }

            if (!ftruncate($file, 0) || rewind($file) === false) {
                throw new RuntimeException('No se pudo preparar config/config.json para escritura.');
            }

            $written = fwrite($file, $contents);
            if ($written !== strlen($contents) || !fflush($file)) {
                throw new RuntimeException('No se pudieron guardar todos los parámetros en config/config.json.');
            }
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }

        return $validated;
    }

    private function validate(array $config): array
    {
        $attendance = $config['attendance'] ?? null;
        $risk = $config['risk'] ?? null;
        if (!is_array($attendance) || !is_array($risk)) {
            throw new InvalidArgumentException('La configuración debe incluir attendance y risk.');
        }

        $classes = $attendance['class_multipliers'] ?? null;
        $states = $attendance['states'] ?? null;
        $tardy = is_array($states) ? ($states['tarde'] ?? null) : null;
        $thresholds = $risk['thresholds'] ?? null;
        if (!is_array($classes) || !is_array($states) || !is_array($tardy)
            || !is_array($thresholds) || count($thresholds) !== 2
            || !array_key_exists(0, $thresholds) || !array_key_exists(1, $thresholds)) {
            throw new InvalidArgumentException('La estructura de parámetros no es válida.');
        }

        $maxLateMinutes = $this->integer($attendance['max_late_minutes'] ?? null, 'minutos máximos de tardanza', 0, 240);
        $justifiedLimit = $attendance['justified_absences_limit'] ?? null;
        if ($justifiedLimit !== null) {
            $justifiedLimit = $this->integer($justifiedLimit, 'límite de justificaciones', 0, 10000);
        }

        $maxAbsences = $this->integer($risk['max_absences'] ?? null, 'límite máximo de inasistencias', 1, 365);
        $firstThreshold = $this->number($thresholds[0], 'primer umbral de riesgo', 0.01, 0.99);
        $secondThreshold = $this->number($thresholds[1], 'segundo umbral de riesgo', 0.02, 1);
        if ($firstThreshold >= $secondThreshold) {
            throw new InvalidArgumentException('El segundo umbral de riesgo debe superar al primero.');
        }

        return [
            'attendance' => [
                'class_multipliers' => [
                    'regular' => $this->number($classes['regular'] ?? null, 'valor de clase regular', 0, 10),
                    'ed_fisica' => $this->number($classes['ed_fisica'] ?? null, 'valor de Educación Física', 0, 10),
                ],
                'states' => [
                    'presente' => $this->number($states['presente'] ?? null, 'valor de presente', 0, 10),
                    'ausente' => $this->number($states['ausente'] ?? null, 'valor de ausente', 0, 10),
                    'tarde' => [
                        'within_tolerance' => $this->number($tardy['within_tolerance'] ?? null, 'valor de tardanza tolerada', 0, 10),
                        'beyond_tolerance' => $this->number($tardy['beyond_tolerance'] ?? null, 'valor de tardanza excedida', 0, 10),
                    ],
                    'retiro_anticipado' => $this->number($states['retiro_anticipado'] ?? null, 'valor de retiro anticipado', 0, 10),
                ],
                'max_late_minutes' => $maxLateMinutes,
                'justified_absences_limit' => $justifiedLimit,
            ],
            'risk' => [
                'max_absences' => $maxAbsences,
                'thresholds' => [$firstThreshold, $secondThreshold],
            ],
        ];
    }

    private function number(mixed $value, string $label, float $minimum, float $maximum): float
    {
        if (!is_numeric($value)) {
            throw new InvalidArgumentException('El parámetro «' . $label . '» debe ser numérico.');
        }

        $number = (float) $value;
        if (!is_finite($number) || $number < $minimum || $number > $maximum) {
            throw new InvalidArgumentException('El parámetro «' . $label . '» debe estar entre ' . $minimum . ' y ' . $maximum . '.');
        }

        return $number;
    }

    private function integer(mixed $value, string $label, int $minimum, int $maximum): int
    {
        if (!is_numeric($value) || (float) $value !== floor((float) $value)) {
            throw new InvalidArgumentException('El parámetro «' . $label . '» debe ser un número entero.');
        }

        $number = (int) $value;
        if ($number < $minimum || $number > $maximum) {
            throw new InvalidArgumentException('El parámetro «' . $label . '» debe estar entre ' . $minimum . ' y ' . $maximum . '.');
        }

        return $number;
    }
}
