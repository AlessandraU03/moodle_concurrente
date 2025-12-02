-- Asegurar que la columna username_moodle existe en la tabla docente
-- Si no existe, la agrega automáticamente

ALTER TABLE docente 
ADD COLUMN username_moodle VARCHAR(255) NULL AFTER email;

-- Crear un índice para búsquedas rápidas
CREATE INDEX idx_username_moodle ON docente(username_moodle);

-- Ver la estructura actualizada
DESCRIBE docente;
