-- Script para ARREGLAR tabla asignaturas
-- Este script resuelve el problema de asignaturas no reflejadas en BD

-- OPCIÓN 1: Si la columna subfijo NO EXISTE, créala
ALTER TABLE asignaturas 
ADD COLUMN subfijo VARCHAR(30) DEFAULT 'software' AFTER codigo;

-- OPCIÓN 2: Si la columna subfijo EXISTE pero es NOT NULL sin DEFAULT
-- Ejecuta esto:
ALTER TABLE asignaturas 
MODIFY COLUMN subfijo VARCHAR(30) DEFAULT 'software' NOT NULL;

-- OPCIÓN 3: Llenar asignaturas existentes que no tengan subfijo
UPDATE asignaturas 
SET subfijo = 'software' 
WHERE subfijo IS NULL OR subfijo = '';

-- Crear índice si no existe
CREATE INDEX IF NOT EXISTS idx_asignatura_subfijo ON asignaturas(subfijo);

-- VERIFICACIÓN: Ver estructura de tabla
DESCRIBE asignaturas;

-- VERIFICACIÓN: Ver cuántas asignaturas hay
SELECT COUNT(*) as total_asignaturas FROM asignaturas;

-- VERIFICACIÓN: Ver asignaturas agrupadas por cuatrimestre
SELECT 
    cuatrimestre,
    COUNT(*) as total,
    GROUP_CONCAT(nombre SEPARATOR ', ') as asignaturas
FROM asignaturas
GROUP BY cuatrimestre
ORDER BY cuatrimestre;
