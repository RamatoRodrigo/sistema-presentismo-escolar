-- =============================================================
-- Desafío técnico Quinttos - Analisis de registros
-- ÍNDICE: 
-- 1) Ver tablas creadas
-- 2) Borrado lógico
-- 3) Registros duplicados
-- 4) Detalle ampliado de registros duplicados
-- 5) Registros de alumnos que tienen en campo justificada valor NULL
-- =============================================================
USE sistema_asistencias;

-- 01 Ver tablas creadas
-- tablas alumnos
SELECT * FROM alumnos;

-- tablas presentismo
SELECT * FROM presentismo;

-- 02 Alumnos con borrado logico
SELECT * 
FROM alumnos
WHERE activo = 0;

-- 03 Ids de alumnos con registros duplicados
SELECT
    alumno_id,
    fecha,
    tipo_clase,
    COUNT(*) AS cantidad_registros
FROM presentismo
GROUP BY
    alumno_id,
    fecha,
    tipo_clase
HAVING COUNT(*) > 1;

-- 04 Registro completo de los duplicados
SELECT
    p.*,
    a.apellido,
    a.nombre
FROM presentismo p
INNER JOIN alumnos a
    ON p.alumno_id = a.id
WHERE (p.alumno_id, p.fecha, p.tipo_clase) IN (
    SELECT
        alumno_id,
        fecha,
        tipo_clase
    FROM presentismo
    GROUP BY
        alumno_id,
        fecha,
        tipo_clase
    HAVING COUNT(*) > 1
)
ORDER BY
    p.alumno_id,
    p.fecha,
    p.tipo_clase,
    p.id;

-- 05 Registros de alumnos que tienen en campo justificada valor NULL
SELECT
    p.id,
    a.nombre,
    a.apellido,
    p.alumno_id,
    p.fecha,
    p.estado,
    p.tipo_clase,
    p.justificada,
    p.minutos_tarde,
    p.observaciones
FROM presentismo p
INNER JOIN alumnos a
    ON p.alumno_id = a.id
WHERE p.justificada IS NULL
  AND p.estado = 'ausente'
ORDER BY p.fecha;
    