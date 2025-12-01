-- =====================================================
-- SCHEMA: SISTEMA DE GESTIÓN ACADÉMICA
-- Materia: Programación Concurrente
-- =====================================================

-- Tabla: programa_estudio
CREATE TABLE IF NOT EXISTS `programa_estudio` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cuatrimestres` int(11) NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: asignaturas
CREATE TABLE IF NOT EXISTS `asignaturas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `codigo` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cuatrimestre` int(11) NOT NULL,
  `programa_id` int(11) NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `programa_id` (`programa_id`),
  KEY `cuatrimestre` (`cuatrimestre`),
  CONSTRAINT `asignaturas_ibfk_1` FOREIGN KEY (`programa_id`) REFERENCES `programa_estudio` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: docente
CREATE TABLE IF NOT EXISTS `docente` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `especialidad` varchar(255) COLLATE utf8mb4_unicode_ci,
  `moodle_user_id` int(11),
  `fecha_creacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: docente_asignaturas
CREATE TABLE IF NOT EXISTS `docente_asignaturas` (
  `docente_id` int(11) NOT NULL,
  `asignatura_id` int(11) NOT NULL,
  PRIMARY KEY (`docente_id`, `asignatura_id`),
  KEY `asignatura_id` (`asignatura_id`),
  CONSTRAINT `docente_asignaturas_ibfk_1` FOREIGN KEY (`docente_id`) REFERENCES `docente` (`id`) ON DELETE CASCADE,
  CONSTRAINT `docente_asignaturas_ibfk_2` FOREIGN KEY (`asignatura_id`) REFERENCES `asignaturas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: alumno
CREATE TABLE IF NOT EXISTS `alumno` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `matricula` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cuatrimestre` int(11) NOT NULL,
  `programa_id` int(11) NOT NULL,
  `moodle_user_id` int(11),
  `fecha_creacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `matricula` (`matricula`),
  UNIQUE KEY `email` (`email`),
  KEY `programa_id` (`programa_id`),
  KEY `cuatrimestre` (`cuatrimestre`),
  CONSTRAINT `alumno_ibfk_1` FOREIGN KEY (`programa_id`) REFERENCES `programa_estudio` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: grupos
CREATE TABLE IF NOT EXISTS `grupos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `asignatura_id` int(11) NOT NULL,
  `docente_id` int(11) NOT NULL,
  `cuatrimestre` int(11) NOT NULL,
  `moodle_course_id` int(11),
  `fecha_creacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `asignatura_id` (`asignatura_id`),
  KEY `docente_id` (`docente_id`),
  KEY `cuatrimestre` (`cuatrimestre`),
  CONSTRAINT `grupos_ibfk_1` FOREIGN KEY (`asignatura_id`) REFERENCES `asignaturas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `grupos_ibfk_2` FOREIGN KEY (`docente_id`) REFERENCES `docente` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: grupo_alumnos
CREATE TABLE IF NOT EXISTS `grupo_alumnos` (
  `grupo_id` int(11) NOT NULL,
  `alumno_id` int(11) NOT NULL,
  `fecha_matricula` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`grupo_id`, `alumno_id`),
  KEY `alumno_id` (`alumno_id`),
  CONSTRAINT `grupo_alumnos_ibfk_1` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `grupo_alumnos_ibfk_2` FOREIGN KEY (`alumno_id`) REFERENCES `alumno` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ÍNDICES PARA OPTIMIZACIÓN
-- =====================================================

ALTER TABLE `asignaturas` ADD INDEX `idx_programa_cuatrimestre` (`programa_id`, `cuatrimestre`);
ALTER TABLE `grupos` ADD INDEX `idx_asignatura_docente` (`asignatura_id`, `docente_id`);
ALTER TABLE `alumno` ADD INDEX `idx_programa_cuatrimestre` (`programa_id`, `cuatrimestre`);
ALTER TABLE `grupo_alumnos` ADD INDEX `idx_group_alumnos` (`grupo_id`, `alumno_id`);

-- =====================================================
-- VISTAS ÚTILES
-- =====================================================

-- Vista: Grupos con información completa
CREATE OR REPLACE VIEW v_grupos_completo AS
SELECT 
    g.id,
    g.nombre as grupo_nombre,
    a.id as asignatura_id,
    a.nombre as asignatura_nombre,
    a.codigo as asignatura_codigo,
    a.cuatrimestre,
    d.id as docente_id,
    d.nombre as docente_nombre,
    d.email as docente_email,
    COUNT(ga.alumno_id) as total_alumnos,
    g.moodle_course_id
FROM grupos g
INNER JOIN asignaturas a ON a.id = g.asignatura_id
INNER JOIN docente d ON d.id = g.docente_id
LEFT JOIN grupo_alumnos ga ON ga.grupo_id = g.id
GROUP BY g.id, a.id, d.id;

-- Vista: Alumnos con información de grupo
CREATE OR REPLACE VIEW v_alumnos_grupo AS
SELECT 
    al.id,
    al.nombre,
    al.matricula,
    al.email,
    al.cuatrimestre,
    g.id as grupo_id,
    g.nombre as grupo_nombre,
    a.nombre as asignatura_nombre
FROM alumno al
INNER JOIN grupo_alumnos ga ON ga.alumno_id = al.id
INNER JOIN grupos g ON g.id = ga.grupo_id
INNER JOIN asignaturas a ON a.id = g.asignatura_id;

-- =====================================================
-- QUERIES ÚTILES PARA REPORTING
-- =====================================================

-- Contar alumnos por cuatrimestre
-- SELECT cuatrimestre, COUNT(*) as total FROM alumno GROUP BY cuatrimestre;

-- Contar grupos por asignatura
-- SELECT a.nombre, COUNT(g.id) FROM asignaturas a LEFT JOIN grupos g ON g.asignatura_id = a.id GROUP BY a.id;

-- Docentes sin asignación
-- SELECT * FROM docente WHERE id NOT IN (SELECT DISTINCT docente_id FROM docente_asignaturas);

-- Alumnos sin grupo
-- SELECT * FROM alumno WHERE id NOT IN (SELECT DISTINCT alumno_id FROM grupo_alumnos);

-- =====================================================
-- FIN DEL SCHEMA
-- =====================================================
