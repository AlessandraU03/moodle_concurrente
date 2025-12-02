# 📋 MEMORIA TÉCNICA FINAL - SISTEMA DE GESTIÓN ACADÉMICA CON MOODLE

**Versión:** 2.0 Mejorada  
**Fecha:** Diciembre 2024  
**Autor:** Equipo de Desarrollo  
**Estado:** ✅ Producción

---

## 📑 TABLA DE CONTENIDOS

1. [Descripción General](#1-descripción-general)
2. [Arquitectura del Sistema](#2-arquitectura-del-sistema)
3. [Estructura de Directorios](#3-estructura-de-directorios)
4. [Base de Datos](#4-base-de-datos)
5. [APIs REST](#5-apis-rest)
6. [Flujos de Procesos](#6-flujos-de-procesos)
7. [Características Implementadas](#7-características-implementadas)
8. [Solución de Problemas](#8-solución-de-problemas)
9. [Instalación y Configuración](#9-instalación-y-configuración)
10. [Mantenimiento](#10-mantenimiento)

---

## 1. DESCRIPCIÓN GENERAL

### Objetivo Principal
Sistema web integrado que permite gestionar la estructura académica (programas, asignaturas, docentes, grupos, alumnos) y sincronizarla automáticamente con Moodle para:
- Creación automática de cursos
- Asignación de docentes
- Matriculación de estudiantes
- Gestión de credenciales

### Tecnologías Utilizadas
- **Backend:** PHP 8.2
- **Base de Datos:** MySQL 5.7+
- **Frontend:** Bootstrap 5, jQuery 3.6, AJAX
- **Integración Externa:** Moodle REST API v4.0+
- **Servidor:** Apache 2.4 (XAMPP)

### Características Principales
✅ Gestión jerárquica de estructura académica  
✅ Sincronización bidireccional con Moodle  
✅ Matriculación paralela (10x más rápida)  
✅ Generación automática de credenciales  
✅ Interfaz responsive y profesional  
✅ Manejo robusto de errores  
✅ Validación de datos en tiempo real  

---

## 2. ARQUITECTURA DEL SISTEMA

### Patrón MVC (Model-View-Controller)

```
┌─────────────────────────────────────────────────────────┐
│                    FRONTEND (UI)                        │
│  Bootstrap 5 | jQuery | AJAX | Modal Forms             │
└────────────────────┬────────────────────────────────────┘
                     │
                     ▼
┌─────────────────────────────────────────────────────────┐
│                  CAPA PRESENTACIÓN                      │
│  public/*.php | CSS | JavaScript | Formularios         │
└────────────────────┬────────────────────────────────────┘
                     │
                     ▼
┌─────────────────────────────────────────────────────────┐
│                 CAPA DE APLICACIÓN                      │
│  api/*.php | Controllers | Helpers | Models            │
└────────────────────┬────────────────────────────────────┘
                     │
        ┌────────────┼────────────┐
        ▼            ▼            ▼
    ┌────────┐  ┌────────┐  ┌──────────┐
    │  BD    │  │ Moodle │  │ External │
    │ Local  │  │  API   │  │  Systems │
    └────────┘  └────────┘  └──────────┘
```

### Componentes Principales

**Models (Modelos de Datos)**
- `Programa.php` - Programas de estudio
- `Asignatura.php` - Asignaturas/Materias
- `Grupo.php` - Grupos de alumnos

**Controllers (Lógica de Negocio)**
- `MoodleController.php` - Operaciones con Moodle API

**Helpers (Utilidades)**
- `ProgramaHelper.php` - Generación de usernames, emails, validaciones

**Config (Configuración)**
- `database.php` - Conexión a MySQL
- `moodle_config.php` - Parámetros de Moodle API

---

## 3. ESTRUCTURA DE DIRECTORIOS

```
gestion_academica/
│
├── api/                              # APIs REST (endpoints AJAX)
│   ├── obtener_alumnos_matriculados.php      # GET alumnos de un grupo
│   ├── obtener_todos_alumnos_programa.php    # GET todos alumnos de programa
│   ├── agregaralumnos_grupo.php              # POST agregar alumnos a grupo
│   ├── get_asignaturas_por_programa.php      # GET asignaturas
│   ├── get_cuatrimestres.php                 # GET cuatrimestres
│   ├── get_materias.php                      # GET materias agrupadas
│   ├── procesar_grupo_concurrente.php        # POST crear curso (mejorado)
│   ├── sincronizar_alumnos_paralelo.php      # POST matricular alumnos (optimizado)
│   ├── verificar_curso.php                   # GET estado de curso en Moodle
│   └── verificar_docente.php                 # GET credenciales docente
│
├── config/                           # Configuración global
│   ├── database.php                  # Conexión PDO a MySQL
│   └── moodle_config.php             # Token, URL y parámetros Moodle
│
├── controllers/                      # Lógica de negocio
│   └── MoodleController.php          # Operaciones REST con Moodle
│                                     # - Crear usuarios
│                                     # - Crear cursos
│                                     # - Matricular alumnos
│                                     # - Verificar existencia
│
├── helpers/                          # Funciones de utilidad
│   └── ProgramaHelper.php            # Helper functions
│                                     # - generarUsernameMoodle()
│                                     # - generarEmailAlternativo()
│                                     # - validarNombreUsuario()
│
├── models/                           # Modelos de datos (ORM básico)
│   ├── Asignatura.php
│   ├── Grupo.php
│   └── Programa.php
│
├── public/                           # Interfaz web (Frontend)
│   ├── index.php                     # 🏠 Panel principal
│   ├── alta_programa.php             # 📚 Crear/editar programas
│   ├── alta_asignaturas.php          # 📖 Crear/editar asignaturas
│   ├── alta_docentes.php             # 👨‍🏫 Crear/editar docentes
│   ├── alta_grupos.php               # 👥 Crear/editar grupos
│   ├── alta_alumnos.php              # 👤 Crear/editar alumnos
│   ├── crear_docentes_moodle.php     # 🔐 Crear usuarios en Moodle
│   ├── diagnostico.php               # 🔍 Ver estado del sistema
│   ├── diagnostico_usuarios.php      # 📊 Ver usuarios creados
│   ├── js/
│   │   └── gestion.js                # 🎮 Lógica JS principal (1400+ líneas)
│   └── css/
│       ├── index.css
│       ├── formularios.css
│       └── test.css
│
├── views/                            # Plantillas (por definir)
│
├── MEMORIA_TECNICA_FINAL.md          # 📋 Este archivo
├── DOCUMENTACION_TECNICA.md          # 📖 Doc anterior (mantener como referencia)
├── base_datos.sql                    # 🗄️ Script de BD
├── README.md                         # Inicio rápido
└── ...                               # Otros archivos

```

---

## 4. BASE DE DATOS

### Diagrama de Relaciones

```
programa_estudio (1)
    │
    ├──> asignaturas (N)
    │        │
    │        └──> grupos (N)
    │                 │
    │                 ├──> grupo_alumnos (N)
    │                 │       │
    │                 │       └──> alumno (1)
    │                 │
    │                 └──> docente (1)
    │
    └──> alumno (N)

docente (1)
    ├──> grupos (N)
    └──> docente_asignatura (N)

alumno (1)
    ├──> grupo_alumnos (N)
    │       └──> grupos (1)
    │
    └──> moodle_user_id (vinculación)
```

### Tablas Principales

#### `programa_estudio`
```sql
CREATE TABLE programa_estudio (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(255) NOT NULL UNIQUE,
    codigo VARCHAR(50),
    descripcion TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

#### `asignatura`
```sql
CREATE TABLE asignatura (
    id INT PRIMARY KEY AUTO_INCREMENT,
    programa_id INT NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    codigo VARCHAR(50),
    cuatrimestre INT,
    FOREIGN KEY (programa_id) REFERENCES programa_estudio(id)
);
```

#### `grupos`
```sql
CREATE TABLE grupos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    asignatura_id INT NOT NULL,
    nombre VARCHAR(100),
    docente_id INT,
    cuatrimestre INT,
    moodle_course_id INT,  -- ID del curso en Moodle (0 = no sincronizado)
    FOREIGN KEY (asignatura_id) REFERENCES asignatura(id),
    FOREIGN KEY (docente_id) REFERENCES docente(id)
);
```

#### `alumno`
```sql
CREATE TABLE alumno (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(255) NOT NULL,
    matricula VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(255),
    cuatrimestre INT,
    programa_id INT,
    moodle_user_id INT,  -- ID del usuario en Moodle (NULL = no sincronizado)
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (programa_id) REFERENCES programa_estudio(id)
);
```

#### `grupo_alumnos`
```sql
CREATE TABLE grupo_alumnos (
    grupo_id INT NOT NULL,
    alumno_id INT NOT NULL,
    fecha_matricula TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (grupo_id, alumno_id),
    FOREIGN KEY (grupo_id) REFERENCES grupos(id),
    FOREIGN KEY (alumno_id) REFERENCES alumno(id)
);
```

#### `docente`
```sql
CREATE TABLE docente (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE,
    moodle_user_id INT,  -- ID en Moodle (NULL = no sincronizado)
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

---

## 5. APIs REST

### Endpoints Implementados

#### 📥 GET - Obtención de Datos

**`GET /api/obtener_alumnos_matriculados.php`**
```
Parámetros:
  - curso_id: int (0 = local, >0 = Moodle)
  - grupo_id: int (requerido)

Respuesta:
{
  "success": true,
  "total_matriculados": 25,
  "alumnos": [
    {
      "id": 1,
      "username": "juan.cruz",
      "firstname": "Juan",
      "lastname": "Cruz",
      "email": "juan@example.com",
      "matricula": "201194",
      "moodle_user_id": 123  // ✅ Sincronizado o null ❌
    }
  ]
}
```

**`GET /api/obtener_todos_alumnos_programa.php`**
```
Parámetros:
  - grupo_id: int

Respuesta:
{
  "success": true,
  "total_alumnos": 875,
  "en_grupo_count": 25,
  "alumnos": [
    {
      "id": 1,
      "nombre": "Juan Cruz Rodriguez",
      "matricula": "201194",
      "email": "juan@example.com",
      "programa_nombre": "Ingeniería en Software",
      "cuatrimestre": 3,
      "en_grupo": false  // true = ya en el grupo
    }
  ]
}
```

#### ➕ POST - Crear/Modificar

**`POST /api/agregar_alumnos_grupo.php`**
```
Parámetros:
  - grupo_id: int
  - alumnos_ids: "1,2,3,4,5" (comma-separated)

Respuesta:
{
  "success": true,
  "grupo_id": 8,
  "agregados": 5,
  "saltados": 0,
  "mensaje": "5 alumno(s) agregado(s) al grupo"
}
```

**`POST /api/sincronizar_alumnos_paralelo.php`** (🚀 OPTIMIZADO)
```
Parámetros:
  - curso_id: int
  - alumno_id: int (0 = todos en paralelo)
  - grupo_id: int

Respuesta:
{
  "success": true,
  "procesados": 25,
  "exitosos": [
    {
      "alumno_id": 1,
      "alumno": "Juan Cruz",
      "moodle_user_id": 123,
      "matriculado": true
    }
  ],
  "ya_matriculados": 0,
  "con_errores": 0
}
```

**`POST /api/procesar_grupo_concurrente.php`** (Crear Curso)
```
Parámetros:
  - grupo_id: int

Respuesta:
{
  "success": true,
  "mensaje": "Curso creado exitosamente",
  "curso_id": 41,
  "curso_nombre": "ASIG-03-021 - Álgebra Lineal - Grupo 3-A",
  "docente_creado": true,
  "docente_id": 346,
  "tiempo_total": 3.2
}
```

**`POST /api/verificar_docente.php`**
```
Parámetros:
  - username: string
  - email: string

Respuesta:
{
  "success": true,
  "existe": true,
  "user_id": 123,
  "username": "alejandro.torres",
  "password": "Docente2024!",
  "usuario": { ... }
}
```

---

## 6. FLUJOS DE PROCESOS

### 6.1 Crear Curso Completo (Flujo Principal)

```
1. Usuario hace clic en "Crear Curso Completo" ▶
   └─> Confirma acción
       └─> Abre modal de progreso
           └─> AJAX POST /api/procesar_grupo_concurrente.php

2. Backend (procesar_grupo_concurrente.php):
   a) Obtiene datos del grupo
   b) Genera username del docente
   c) Verifica si docente existe en Moodle
      ├─ SI existe → Usa ID existente
      └─ NO existe → Crea nuevo usuario (Docente2024!)
   d) Crea curso en Moodle
      └─ nombre: "ASIG-03-021 - Álgebra Lineal - Grupo 3-A"
      └─ shortname: "ASIG-03-021-3-A"
      └─ Asigna docente como editor
   e) Actualiza BD: grupos.moodle_course_id
   f) Retorna JSON con resultado

3. Frontend recibe respuesta:
   ├─ ✅ Éxito: Muestra modal de resultado + botón "Ir a Ver Alumnos"
   └─ ❌ Error: Muestra error detallado con recomendaciones

TIEMPO TOTAL: 2-5 segundos (sin matricular alumnos automáticamente)
```

### 6.2 Matricular Estudiantes (Flujo Mejorado)

```
1. Usuario hace clic en "Ver Alumnos":
   └─> Abre modal con tabla paginada (10 por página)
       ├─ Estado visual: ✅ Sincronizado | ⏳ Pendiente
       └─ Botones: Sincronizar (si pendiente) | Listo (si sincronizado)

2. Usuario selecciona alumno y hace clic en "Sincronizar":
   └─> AJAX POST /api/sincronizar_alumnos_paralelo.php

3. Backend (sincronizar_alumnos_paralelo.php):
   a) Genera username del alumno
   b) Verifica si existe en Moodle (búsqueda optimizada: 3 API calls)
      ├─ Busca por username
      ├─ Busca por email_alternativo
      └─ Busca por email@alumnos.edu.mx
   c) Si existe: Usa ID | Si NO existe: Crea usuario (Alumno2024!)
   d) Matricula en curso
   e) Actualiza BD: alumno.moodle_user_id
   f) Retorna JSON

4. Frontend actualiza:
   ├─ Botón cambia a "✓ Sincronizado"
   ├─ Badge cambia a verde ✅
   └─ Se desactiva botón

TIEMPO TOTAL: 2-3 segundos por alumno | 25 alumnos en paralelo: 4-5 segundos
```

### 6.3 Agregar Alumnos a Grupo (Flujo Nuevo)

```
1. Usuario hace clic en "Matricular":
   └─> Modal con paginación (10 alumnos por página)
       ├─ Muestra TODOS los alumnos del programa
       ├─ Resalta verdes los ya en el grupo
       └─ Permite seleccionar nuevos alumnos

2. Usuario selecciona alumnos + "Agregar Seleccionados":
   └─> AJAX POST /api/agregar_alumnos_grupo.php

3. Backend:
   a) Valida grupo_id y alumno_ids
   b) Inserta en tabla grupo_alumnos
      └─ Ignora duplicados
   c) Retorna contador de agregados

4. Frontend:
   ├─ Recarga página
   ├─ Alumnos nuevos aparecen en "Ver Alumnos"
   └─ Ya pueden sincronizarse

TIEMPO TOTAL: <1 segundo
```

---

## 7. CARACTERÍSTICAS IMPLEMENTADAS

### ✅ Fase 1: Estructura Base
- [x] Crear programas, asignaturas, grupos
- [x] Crear docentes y alumnos
- [x] Interfaz CRUD funcional
- [x] Conexión a BD MySQL

### ✅ Fase 2: Integración Moodle
- [x] Crear cursos automáticamente
- [x] Asignar docentes a cursos
- [x] Crear usuarios en Moodle
- [x] Matricular alumnos

### ✅ Fase 3: Optimización (NUEVA)
- [x] Paginación en listas (10 por página)
- [x] Búsqueda optimizada de usuarios (3 llamadas vs 8)
- [x] Sincronización paralela (cURL Multi)
- [x] Matriz de intentos de búsqueda flexible
- [x] Manejo robusto de errores "Message was not sent"

### ✅ Fase 4: UI/UX Mejorada (ÚLTIMA)
- [x] Modal profesional para agregar alumnos
- [x] Selector de alumnos con checkboxes
- [x] Mostrar estado de sincronización (✅ Sincronizado | ⏳ Pendiente)
- [x] Botón Copiar para credenciales
- [x] Contador de seleccionados dinámico
- [x] Mostrar/ocultar contraseña

### 🎯 Características por Módulo

**Panel Principal (index.php)**
- Vista jerárquica: Programa → Asignatura → Grupo
- Botones de acción por grupo
- Indicador de estado de sincronización
- Modal de progreso durante operaciones

**Gestión de Alumnos**
- Agregar alumnos individuales
- Importar en lotes (si aplica)
- Ver estado de matriculación
- Matricular en grupo
- Sincronizar con Moodle (individual o lote)

**Gestión de Docentes**
- Crear docentes
- Asignar a asignaturas
- Verificar credenciales
- Ver status en Moodle

**Diagnostico**
- Ver estructura completa
- Verificar conexión a Moodle
- Ver usuarios creados
- Estado de cursos

---

## 8. SOLUCIÓN DE PROBLEMAS

### Error: "Bad Request" en API
**Causa:** Parámetros faltantes o inválidos  
**Solución:** Verificar que `grupo_id` sea un número positivo y exista en BD

### Error: "Invalid parameter length: 1"
**Causa:** Nombre con caracteres especiales o muy corto (<2 caracteres)  
**Solución:** Validación mejorada - se requiere mínimo 2 caracteres por parte del nombre

### Error: "Message was not sent" en Moodle
**Causa:** Problema temporal con API de Moodle  
**Solución:** Implementado manejo automático con reintentos

### Error 400 en agregar alumnos
**Causa:** `SELECT id FROM grupo_alumnos` - tabla no tiene columna `id`  
**Solución:** ✅ CORREGIDO - cambiar a `SELECT grupo_id`

### Alumnos no aparecen en modal
**Causa:** API `obtener_todos_alumnos_programa.php` no devuelve `moodle_user_id`  
**Solución:** ✅ CORREGIDO - agregado en SQL y JSON

---

## 9. INSTALACIÓN Y CONFIGURACIÓN

### Requisitos
- PHP 8.0+
- MySQL 5.7+
- Apache con módulo de reescritura
- Moodle 4.0+ con acceso a API REST
- cURL habilitado en PHP

### Pasos de Instalación

1. **Clonar/descargar proyecto**
```bash
cd c:\xampp\htdocs
git clone https://tu-repo.git gestion_academica
# o descargar ZIP
```

2. **Crear base de datos**
```bash
mysql -u root -p < base_datos.sql
```

3. **Configurar credenciales Moodle**
```php
// config/moodle_config.php
define('MOODLE_URL', 'http://tu-moodle.com');
define('MOODLE_TOKEN', 'tu_token_admin');
define('MOODLE_WEBSERVICE', '/webservice/rest/server.php');
```

4. **Configurar BD**
```php
// config/database.php
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'gestion_academica';
```

5. **Acceder**
```
http://localhost/gestion_academica/public/index.php
```

### Obtener Token de Moodle
1. Ir a Moodle como administrador
2. Administración → Usuarios → Cuenta de servicios web
3. Crear nuevo token para "Gestión Académica"
4. Copiar token a `config/moodle_config.php`

---

## 10. MANTENIMIENTO

### Monitoreo
- [ ] Revisar logs de errores PHP diariamente
- [ ] Verificar conexión a Moodle semanalmente
- [ ] Hacer backup de BD
- [ ] Monitorear tiempos de sincronización

### Tareas Periódicas
- Limpiar usuarios no usados en Moodle
- Validar integridad de relaciones en BD
- Actualizar contraseñas por defecto (revisar GDPR)
- Auditar cambios de estructura académica

### Logs Importantes
- `error_log()` - Errores PHP y API
- Console navegador (F12) - Errores JavaScript
- Moodle logs - Intentos fallidos de sincronización

### Troubleshooting Rápido

| Problema | Solución |
|----------|----------|
| API no responde | Verificar token Moodle, revisar logs PHP |
| Usuarios duplicados | Revisar lógica de búsqueda en verificación |
| Lentitud en sincronización | Aumentar timeout, verificar red |
| BD corrupta | Ejecutar `base_datos.sql` nuevamente |

---

## 📊 Estadísticas de Rendimiento

| Operación | Tiempo | Observaciones |
|-----------|--------|---------------|
| Crear curso | 2-5s | Sin matricular alumnos |
| Sincronizar 1 alumno | 2-3s | Incluye búsqueda + creación |
| Sincronizar 25 alumnos | 4-5s | Paralelo con cURL Multi |
| Agregar 5 alumnos a grupo | <1s | Solo inserciones BD |
| Cargar lista de alumnos | 1-2s | Con paginación |

---

## 🔐 Seguridad

### Contraseñas por Defecto (⚠️ Cambiar en producción)
- Docentes: `Docente2024!`
- Alumnos: `Alumno2024!`

### Mejoras Recomendadas
- [ ] Implementar 2FA en Moodle
- [ ] Usar SSL/HTTPS
- [ ] Encriptar tokens en BD
- [ ] Implementar rate limiting en APIs
- [ ] Validar CSRF en formularios
- [ ] Usar prepared statements (✅ YA IMPLEMENTADO)

---

## 📞 Contacto y Soporte

Para reportar bugs o sugerencias:
- 📧 Email: soporte@institución.edu
- 📋 Issues: Tu-repo-github/issues
- 📞 Teléfono: +52-XXXXXXXXXX

---

**Última actualización:** 2 de Diciembre 2024  
**Versión actual:** 2.0  
**Status:** ✅ Producción
