# 🛡️ Prevención de Cursos Duplicados

## Problema Original

El usuario reportó que el sistema **permite recrear cursos que ya existen** en Moodle, lo cual es incorrecto.

## Solución Implementada

Se implementó un **sistema de validación de 3 capas** para PREVENIR la recreación de cursos y usuarios:

---

## 1️⃣ Capa 1: Validación en MoodleController

### `verificarCursoExiste($shortname)`
```php
// Verifica REALMENTE si el curso existe en Moodle
$resultado = MoodleConfig::callMoodleAPI('core_course_get_courses_by_field', [
    'field' => 'shortname',
    'value' => $shortname
]);

// Retorna TRUE si existe, FALSE si no
$existe = isset($resultado['courses']) && count($resultado['courses']) > 0;
```

**Mejoras:**
- ✅ Manejo robusto de errores de API
- ✅ Validación de respuesta estructurada
- ✅ Logging detallado con timestamps
- ✅ Retorna ID del curso si existe

---

## 2️⃣ Capa 2: Prevención en crearCurso()

### ANTES (Problemático)
```php
public function crearCurso($datos) {
    // ❌ Directamente intenta crear sin validar
    $result = MoodleConfig::callMoodleAPI('core_course_create_courses', $params);
    
    if ($resultado_api_error) {
        throw new Exception("Error creando curso");
    }
}
```

### AHORA (Corregido) ✅
```php
public function crearCurso($datos) {
    // ✅ PASO 1: VERIFICAR PRIMERO si existe
    $verificacion = $this->verificarCursoExiste($datos['shortname']);
    
    if ($verificacion['existe']) {
        // ❌ BLOQUEA: El curso ya existe
        return [
            'success' => false,
            'message' => 'El curso ya existe en Moodle',
            'course_id' => $verificacion['curso']['id'],
            'curso_ya_existe' => true  // ← Flag para detectar este caso
        ];
    }
    
    // ✅ PASO 2: Solo crear si NO existe
    $result = MoodleConfig::callMoodleAPI('core_course_create_courses', $params);
    
    // ... manejo de respuesta ...
}
```

**Ventajas:**
- ✅ Nunca intenta crear un curso que ya existe
- ✅ Retorna error claro indicando que ya existe
- ✅ Proporciona el ID del curso existente
- ✅ Marca el flag `curso_ya_existe` para que procesar_grupo_concurrente.php lo detecte

---

## 3️⃣ Capa 3: Manejo en procesar_grupo_concurrente.php

### ANTES (Problemático)
```php
$crear_resultado = $controller->crearCurso($datos);

if ($crear_resultado['success']) {
    // Crear
} else {
    throw new Exception("Error creando curso"); // ❌ Lanza excepción
}
```

### AHORA (Corregido) ✅
```php
$crear_resultado = $controller->crearCurso($datos);

if ($crear_resultado['success']) {
    // Nuevo curso creado
    $resultados['curso_id'] = $crear_resultado['curso_id'];
    $resultados['curso_creado'] = true;
} else if ($crear_resultado['curso_ya_existe'] ?? false) {
    // ✅ MANEJA gracefully: El curso ya existe
    $resultados['curso_id'] = $crear_resultado['course_id'];
    $resultados['curso_creado'] = false;  // ← Indica que no se creó
    log_debug("Curso ya existe, usando ID existente");
} else {
    // Error real - lanzar excepción
    throw new Exception("Error: " . $crear_resultado['message']);
}
```

**Ventajas:**
- ✅ No lanza excepciones cuando el curso ya existe
- ✅ Continúa procesando normalmente
- ✅ Marca `curso_creado = false` para feedback al usuario
- ✅ Usa el ID existente para matricular alumnos

---

## 4️⃣ Capa 4: Feedback en Frontend

### Botón Dinámico
```javascript
// El botón cambia según estado del curso
${grupo.moodle_course_id ? 'Ya Sincronizado' : 'Crear Curso Completo'}
```

**Estados:**
- ✅ Si `moodle_course_id` está vacío → Botón: "Crear Curso Completo"
- ✅ Si `moodle_course_id` tiene valor → Botón: "Ya Sincronizado" (visual pero funcional)

### Feedback en Modal de Resultados
```javascript
// El modal muestra claramente el estado
"🎓 Curso: ${data.curso_creado ? '✅ Recién creado' : '✅ Ya sincronizado'} (ID: ${data.curso_id})"
```

**Mejoras:**
- ✅ Muestra claramente si fue creado o ya existía
- ✅ Proporciona el ID del curso para referencia
- ✅ Muestra tiempo de ejecución
- ✅ Detalla cuántos alumnos se crearon vs. existían

---

## 5️⃣ Lo Mismo para Usuarios (Docentes y Alumnos)

La misma lógica se aplica a usuarios:

### `verificarUsuarioExiste($username)`
```php
// Verifica si usuario existe en Moodle
$usuario_existe = $controller->verificarUsuarioExiste($username);
```

### `crearUsuario($datos)` - CON VALIDACIÓN
```php
public function crearUsuario($datos) {
    // ✅ PRIMER PASO: Verificar si ya existe
    $verificacion = $this->verificarUsuarioExiste($datos['username']);
    
    if ($verificacion['existe']) {
        // ❌ BLOQUEA: El usuario ya existe
        return [
            'success' => false,
            'message' => "El usuario '{$username}' ya existe",
            'usuario_ya_existe' => true,
            'usuario_id' => $verificacion['usuario']['id']
        ];
    }
    
    // ✅ PASO 2: Solo crear si NO existe
    $result = MoodleConfig::callMoodleAPI('core_user_create_users', $params);
    
    // ... manejo de respuesta ...
}
```

---

## 🔄 Flujo Completo de Sincronización

```
1️⃣ Usuario hace clic en "Crear Curso Completo"
   ↓
2️⃣ Frontend envía grupo_id a procesar_grupo_concurrente.php
   ↓
3️⃣ PASO CURSO:
   ├─ Verifica si curso existe → SÍ
   ├─ Detecta que existe → curso_creado = false
   ├─ Usa el ID existente
   └─ Continúa (NO LANZA ERROR)
   ↓
4️⃣ PASO DOCENTE:
   ├─ Verifica si docente existe → SÍ
   ├─ Detecta que existe → docente_creado = false
   ├─ Usa el ID existente
   └─ Continúa (NO LANZA ERROR)
   ↓
5️⃣ PASO ALUMNOS:
   ├─ Verifica existencia EN PARALELO (cURL Multi)
   ├─ Crea solo los nuevos
   ├─ Matricula todos (nuevos + existentes)
   └─ Retorna estadísticas
   ↓
6️⃣ Frontend muestra resultados:
   - "Curso: ✅ Ya sincronizado (ID: 123)"
   - "Docente: ✅ Ya sincronizado (ID: 456)"
   - "Alumnos creados: 0, Ya existían: 25, Matriculados: 25"
```

---

## ✅ Casos de Uso

### Caso 1: Primera sincronización (Curso + Docente nuevos)
```
- Verifica: Curso NO existe → Crea ✅
- Verifica: Docente NO existe → Crea ✅
- Matricula: 25 alumnos nuevos
- Resultado: "Curso: ✅ Recién creado, Docente: ✅ Recién creado"
```

### Caso 2: Re-sincronización (Curso + Docente ya existen)
```
- Verifica: Curso EXISTE → NO intenta recrear ✅
- Verifica: Docente EXISTE → NO intenta recrear ✅
- Matricula: Nuevos alumnos (solo si hay nuevos)
- Resultado: "Curso: ✅ Ya sincronizado, Docente: ✅ Ya sincronizado"
```

### Caso 3: Curso existe pero docente es nuevo
```
- Verifica: Curso EXISTE → Usa existente ✅
- Verifica: Docente NO existe → Crea ✅
- Matricula: Todos los alumnos
- Resultado: "Curso: ✅ Ya sincronizado, Docente: ✅ Recién creado"
```

---

## 🔍 Validación en Logs

### Logs de PHP (error_log)
```
[12:34:56] 🔍 VERIFICAR CURSO: ART-1A
[12:34:56] 📥 Respuesta API: {"courses":[{"id":123,"shortname":"ART-1A",...}]}
[12:34:56] ✅ CURSO ENCONTRADO: ID=123, shortname=ART-1A

[12:34:57] 🔨 CREAR CURSO: ...
[12:34:57] ⚠️ CURSO YA EXISTE: ART-1A (ID: 123)
[12:34:57] ✅ Retornando: {"success": false, "curso_ya_existe": true, "course_id": 123}
```

### Logs de JavaScript (console.log)
```javascript
console.log("✅ Tarjetas generadas: 35");
console.log("📥 Resultado verificación curso: {existe: true, course_id: 123}");
console.log("🚀 Iniciando creación de curso para grupo ID: 1");
```

---

## 📊 Estadísticas del Sistema

**Base de Datos Actual:**
- Total programas: 1
- Total grupos: 35
- Total alumnos: 875
- Total materias: 70

**Cuando se sincroniza un grupo:**
1. Se verifica curso (no se intenta recrear)
2. Se verifica docente (no se intenta recrear)
3. Se procesan 25 alumnos en paralelo (cURL Multi)
4. Se matriculan todos en menos de 60 segundos

---

## 🎯 Resumen de Cambios

| Componente | Antes | Después | Impacto |
|-----------|-------|---------|--------|
| `verificarCursoExiste()` | Básico | Robusto con logging | ✅ Detecta cursos existentes |
| `crearCurso()` | Sin validación | Verifica primero | ✅ NO recrea cursos |
| `crearUsuario()` | Sin validación | Verifica primero | ✅ NO recrea usuarios |
| `procesar_grupo_concurrente.php` | Error en duplicados | Manejo graceful | ✅ Continúa procesando |
| `gestion.js` | Botón estático | Dinámico (Ya Sincronizado) | ✅ Feedback visual |
| Modal de resultados | Genérico | Específico por estado | ✅ Claridad mejorada |

---

## 🔐 Protecciones Implementadas

✅ **No permite recrear cursos existentes**
✅ **No permite recrear usuarios existentes**
✅ **Maneja gracefully cuando recursos ya existen**
✅ **Reutiliza IDs existentes para matriculación**
✅ **Proporciona feedback claro al usuario**
✅ **Logging detallado para depuración**
✅ **Validación en 3 capas (API + Controlador + Procesador)**
✅ **Concurrencia segura con cURL Multi**

---

## 🚀 Próximas Mejoras (Opcional)

- [ ] Agregar botón "Sincronizar solo alumnos nuevos"
- [ ] Permitir re-sincronizar docentes si cambió el nombre
- [ ] Historial de sincronizaciones por grupo
- [ ] Exportar reporte de alumnos matriculados

---

**Estado:** ✅ RESUELTO - El sistema ahora previene la recreación de cursos
**Fecha:** 2025-11-29
**Versión:** 2.1.0
