-- ============================================
-- SCRIPT DE ACTUALIZACIÓN - SOPORTE MULTI-PROGRAMA
-- ============================================
-- Este script agrega soporte para múltiples programas de estudio
-- con subfijos dinámicos (software, mecatronica, etc.)

-- 1. AGREGAR COLUMNA SUBFIJO A PROGRAMA_ESTUDIO
ALTER TABLE programa_estudio ADD COLUMN subfijo VARCHAR(30) UNIQUE NOT NULL DEFAULT 'software';

-- 2. ACTUALIZAR PROGRAMA EXISTENTE
UPDATE programa_estudio SET subfijo = 'software' WHERE nombre = 'Ingeniería en Software';

-- 3. CREAR ÍNDICE EN SUBFIJO PARA BÚSQUEDAS RÁPIDAS
CREATE INDEX idx_programa_subfijo ON programa_estudio(subfijo);

-- 4. ALTERNATIVAMENTE, SI QUIERES AGREGAR MÁS PROGRAMAS YA:
-- INSERT INTO programa_estudio (nombre, cuatrimestres, subfijo) 
-- VALUES ('Ingeniería en Mecatrónica', 10, 'mecatronica');
-- INSERT INTO programa_estudio (nombre, cuatrimestres, subfijo) 
-- VALUES ('Ingeniería Civil', 10, 'civil');

-- Verificar cambios:
-- SELECT id, nombre, subfijo FROM programa_estudio;
