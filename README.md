# 🎓 SISTEMA DE GESTIÓN ACADÉMICA CON MOODLE

> Sistema web integrado para gestionar la estructura académica y sincronizarla automáticamente con Moodle.

![Version](https://img.shields.io/badge/version-2.0-blue)
![Status](https://img.shields.io/badge/status-✅%20Producción-success)
![PHP](https://img.shields.io/badge/php-8.0+-blue)
![MySQL](https://img.shields.io/badge/mysql-5.7+-blue)

---

## 🚀 Características Principales

✅ **Gestión Académica Completa**
- Programas de estudio
- Asignaturas y grupos
- Docentes y alumnos
- Estructura jerárquica

✅ **Sincronización Automática con Moodle**
- Creación de cursos
- Asignación de docentes
- Matriculación de estudiantes
- Generación automática de credenciales

✅ **Optimización de Rendimiento**
- Matriculación paralela (10x más rápida)
- Búsqueda optimizada de usuarios
- Paginación de datos
- Manejo robusto de errores

✅ **Interfaz Moderna**
- Bootstrap 5 + jQuery
- Modal profesionales
- Validación en tiempo real
- Indicadores de estado

---

## 📋 DOCUMENTACIÓN

### 📖 Guías Principales
- **[MEMORIA_TECNICA_FINAL.md](./MEMORIA_TECNICA_FINAL.md)** ⭐ 
  - Documentación técnica completa
  - Arquitectura del sistema
  - APIs y flujos de proceso
  - Solución de problemas

- **[DOCUMENTACION_TECNICA.md](./DOCUMENTACION_TECNICA.md)**
  - Documentación detallada (referencia)

- **[PASOS_PRUEBA_SISTEMA.md](./PASOS_PRUEBA_SISTEMA.md)**
  - Casos de prueba
  - Instrucciones de testing

- **[RESUMEN_EJECUTIVO.md](./RESUMEN_EJECUTIVO.md)**
  - Resumen para directivos

---

## ⚡ Inicio Rápido

### Requisitos
```
PHP 8.0+
MySQL 5.7+
Apache 2.4+
Moodle 4.0+ con acceso a API REST
```

### Instalación (5 minutos)

```bash
# 1. Clonar/descargar
cd c:\xampp\htdocs
git clone https://tu-repo.git gestion_academica

# 2. Crear base de datos
mysql -u root -p < base_datos.sql

# 3. Configurar Moodle
# Editar: config/moodle_config.php
define('MOODLE_URL', 'http://tu-moodle.com');
define('MOODLE_TOKEN', 'tu_token_aqui');

# 4. Acceder
# http://localhost/gestion_academica/public/index.php
```

---

## 📂 Estructura del Proyecto

```
gestion_academica/
├── api/                          # Endpoints REST
├── config/                       # Configuración
├── controllers/                  # Lógica de negocio
├── helpers/                      # Funciones de utilidad
├── models/                       # Modelos de datos
├── public/                       # Interfaz web
│   ├── index.php                # 🏠 Panel principal
│   ├── alta_programa.php        # Crear programas
│   ├── js/gestion.js            # JavaScript principal
│   └── css/                     # Estilos
├── base_datos.sql               # Script de BD
└── MEMORIA_TECNICA_FINAL.md     # 📋 Documentación
```

---

## 🎯 Flujos Principales

### 1️⃣ Crear Curso (2-5 segundos)
```
Programa → Asignatura → Grupo
       ↓
  [Crear Curso]
       ↓
  ✅ Crear en Moodle
  ✅ Asignar docente
  ✅ Sincronizar BD
```

### 2️⃣ Agregar Alumnos a Grupo (<1 segundo)
```
Ver alumnos del programa
       ↓
  [Matricular]
       ↓
  Modal con paginación (10/página)
       ↓
  Seleccionar + [Agregar]
       ↓
  Insertos en BD
```

### 3️⃣ Sincronizar Alumnos (2-3 seg c/u | 25 en paralelo: 4-5 seg)
```
[Ver Alumnos]
       ↓
  Estado: ✅ Sincronizado | ⏳ Pendiente
       ↓
  [Sincronizar] o [Sincronizar Todos]
       ↓
  Crear usuario Moodle (si no existe)
       ↓
  Matricular en curso
       ↓
  ✅ Listo
```

---

## 🔑 Características Técnicas

### Optimizaciones
- **Parallelización:** cURL Multi para 25 alumnos en 4-5 seg
- **Búsqueda Optimizada:** 3 intentos vs 8 (75% más rápido)
- **Paginación:** 10 alumnos por página
- **Manejo de Errores:** Reintentos automáticos

### Seguridad
- ✅ Prepared statements (prevención SQL injection)
- ✅ Validación de datos
- ✅ Encriptación de credenciales (mejora pendiente)
- ⚠️ Contraseñas por defecto (cambiar en producción)

### APIs REST Implementadas
- `obtener_alumnos_matriculados.php`
- `obtener_todos_alumnos_programa.php`
- `agregar_alumnos_grupo.php`
- `sincronizar_alumnos_paralelo.php`
- `procesar_grupo_concurrente.php`
- `verificar_docente.php`

---

## 📊 Rendimiento

| Operación | Tiempo |
|-----------|--------|
| Crear curso | 2-5s |
| Sincronizar 1 alumno | 2-3s |
| Sincronizar 25 alumnos (paralelo) | 4-5s |
| Agregar alumnos a grupo | <1s |
| Cargar lista paginada | 1-2s |

---

## 🐛 Troubleshooting

### "Bad Request" en API
→ Verificar `grupo_id` sea válido en BD

### "Invalid parameter length"
→ Nombre con <2 caracteres, validación mejorada

### "Message was not sent"
→ Error temporal Moodle, implementado manejo automático

### Más problemas
→ Ver **[MEMORIA_TECNICA_FINAL.md](./MEMORIA_TECNICA_FINAL.md#8-solución-de-problemas)**

---

## 📞 Soporte

- 📋 **Issues:** GitHub Issues
- 📧 **Email:** soporte@institución.edu
- 📖 **Wiki:** Ver carpeta de documentación
- 🔍 **Logs:** Check `error_log` y browser console

---

## 📄 Licencia

Proyecto interno - Derechos reservados

---

## 👨‍💻 Historial de Versiones

| Versión | Fecha | Cambios |
|---------|-------|---------|
| 2.0 | Dic 2024 | ✨ UI mejorada, paginación, credenciales |
| 1.5 | Nov 2024 | 🚀 Optimización paralela, búsqueda mejorada |
| 1.0 | Oct 2024 | 🎉 Versión inicial |

---

**Última actualización:** 2 de Diciembre 2024  
**Versión:** 2.0  
**Status:** ✅ Producción
