-- =============================================================================
-- ELIMINACIÓN DE COLUMNA SUBFIJO DE programa_estudio
-- =============================================================================
-- Este script elimina la columna 'subfijo' que ya no es necesaria
-- El sistema funcionará sin ella

-- 1. ELIMINAR ÍNDICE EN SUBFIJO (si existe)
DROP INDEX IF EXISTS idx_programa_subfijo ON programa_estudio;

-- 2. ELIMINAR COLUMNA SUBFIJO
ALTER TABLE programa_estudio DROP COLUMN IF EXISTS subfijo;

-- 3. VERIFICAR QUE LA COLUMNA FUE ELIMINADA
DESCRIBE programa_estudio;

-- 4. MOSTRAR CONTENIDO ACTUAL
SELECT id, nombre, cuatrimestres FROM programa_estudio;
