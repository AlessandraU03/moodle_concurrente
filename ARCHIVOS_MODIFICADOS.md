# 📝 Archivos Modificados - Cambios Específicos

## Resumen de Archivos Actualizados

| Archivo | Cambios | Líneas | Impacto |
|---------|---------|--------|--------|
| `controllers/MoodleController.php` | 6 métodos mejorados | 1-150 | CRÍTICO |
| `api/procesar_grupo_concurrente.php` | Manejo de duplicados | 70-115 | CRÍTICO |
| `public/js/gestion.js` | Botón dinámico + Modal mejorado | 195-450 | ALTO |
| `public/index.php` | Sin cambios | - | - |

---

## 1️⃣ controllers/MoodleController.php

### Cambios Clave:

#### A. Función `verificarCursoExiste($shortname)` - LÍNEAS 12-44

**Antes:**
```php
public function verificarCursoExiste($shortname) {
    $result = MoodleConfig::callMoodleAPI('core_course_get_courses_by_field', [
        'field' => 'shortname',
        'value' => $shortname
    ]);
    
    if (isset($result['error'])) {
        return ['existe' => false, 'error' => $result['message']];
    }
    
    $existe = !empty($result['courses']);
    $curso = $existe ? $result['courses'][0] : null;
    
    return [
        'existe' => $existe,
        'curso' => $curso
    ];
}
```

**Después:** (Con logging y detección de errores)
```php
public function verificarCursoExiste($shortname) {
    error_log("🔍 VERIFICAR CURSO: Buscando shortname=$shortname");
    
    $result = MoodleConfig::callMoodleAPI('core_course_get_courses_by_field', [
        'field' => 'shortname',
        'value' => $shortname
    ]);
    
    error_log("📥 Respuesta API: " . json_encode($result));
    
    // Verificar si hay error en la respuesta
    if (isset($result['error']) || isset($result['exception'])) {
        error_log("❌ Error en API: " . ($result['message'] ?? 'Desconocido'));
        return [
            'existe' => false, 
            'error' => $result['message'] ?? 'Error en verificación',
            'result' => $result
        ];
    }
    
    // Verificar si hay cursos en la respuesta
    $existe = isset($result['courses']) && is_array($result['courses']) && count($result['courses']) > 0;
    
    if ($existe) {
        $curso = $result['courses'][0];
        error_log("✅ CURSO ENCONTRADO: ID={$curso['id']}, shortname={$curso['shortname']}");
        return [
            'existe' => true,
            'curso' => $curso,
            'course_id' => $curso['id']
        ];
    } else {
        error_log("⚠️ CURSO NO ENCONTRADO: $shortname");
        return [
            'existe' => false,
            'curso' => null,
            'result' => $result
        ];
    }
}
```

**¿Qué cambió?**
- ✅ Agregado logging para debugging
- ✅ Validación más robusta de respuesta
- ✅ Retorna `course_id` en respuesta
- ✅ Manejo de excepciones además de errores

---

#### B. Función `crearCurso($datos)` - LÍNEAS 46-108

**Cambio CRÍTICO:** Verificación ANTES de crear

```php
public function crearCurso($datos) {
    error_log("🔨 CREAR CURSO: " . $datos['shortname']);
    
    // 🛡️ VALIDACIÓN CRÍTICA: Verificar PRIMERO si el curso ya existe
    $verificacion = $this->verificarCursoExiste($datos['shortname']);
    
    if ($verificacion['existe']) {
        error_log("⚠️ CURSO YA EXISTE: {$datos['shortname']} (ID: {$verificacion['curso']['id']})");
        return [
            'success' => false,
            'message' => 'El curso ya existe en Moodle (shortname: ' . $datos['shortname'] . ')',
            'course_id' => $verificacion['curso']['id'],
            'curso_ya_existe' => true  // ← FLAG IMPORTANTE
        ];
    }
    
    // Solo crear si NO existe
    // ... resto del código ...
}
```

**¿Qué cambió?**
- ✅ **BLOQUEA**: Si curso existe, NO intenta crear
- ✅ Retorna flag `curso_ya_existe = true`
- ✅ Proporciona el ID del curso existente
- ✅ Error claro y específico

---

#### C. Función `verificarUsuarioExiste($username)` - LÍNEAS 110-153

Similar a `verificarCursoExiste()`, con logging detallado.

**¿Qué cambió?**
- ✅ Logging para debugging
- ✅ Validación robusta
- ✅ Retorna `user_id` en respuesta

---

#### D. Función `crearUsuario($datos)` - LÍNEAS 155-250

**Cambio CRÍTICO:** Verificación ANTES de crear

```php
public function crearUsuario($datos) {
    $this->debug_log[] = "=== INICIO crearUsuario ===";
    
    // 🛡️ VALIDACIÓN CRÍTICA: Verificar PRIMERO si el usuario ya existe
    $username = $datos['username'];
    $this->debug_log[] = "🔍 Verificando si usuario ya existe: $username";
    
    $verificacion = $this->verificarUsuarioExiste($username);
    
    if ($verificacion['existe']) {
        $user_id = $verificacion['usuario']['id'];
        $this->debug_log[] = "⚠️ USUARIO YA EXISTE: $username (ID: $user_id)";
        error_log("⚠️ Usuario ya existe: $username (ID: $user_id)");
        
        return [
            'success' => false,
            'message' => "El usuario '$username' ya existe en Moodle (ID: $user_id)",
            'usuario_ya_existe' => true,  // ← FLAG IMPORTANTE
            'usuario_id' => $user_id,
            'usuario' => $verificacion['usuario'],
            'debug_log' => $this->debug_log
        ];
    }
    
    // Solo crear si NO existe
    // ... resto del código ...
}
```

**¿Qué cambió?**
- ✅ **BLOQUEA**: Si usuario existe, NO intenta crear
- ✅ Retorna flag `usuario_ya_existe = true`
- ✅ Proporciona el ID del usuario existente
- ✅ Error claro y específico

---

## 2️⃣ api/procesar_grupo_concurrente.php

### Cambios Clave:

#### A. Manejo de Curso - LÍNEAS 70-110

**Antes:**
```php
$curso_existe = $controller->verificarCursoExiste($shortname);

if ($curso_existe['existe']) {
    $resultados['curso_id'] = $curso_existe['curso']['id'];
    $resultados['curso_creado'] = false;
} else {
    $crear_resultado = $controller->crearCurso([...]);
    
    if ($crear_resultado['success']) {
        $resultados['curso_id'] = $crear_resultado['curso_id'];
        $resultados['curso_creado'] = true;
    } else {
        throw new Exception("Error creando curso: " . $crear_resultado['message']);
    }
}
```

**Después:** (Con manejo graceful)
```php
$curso_existe = $controller->verificarCursoExiste($shortname);

if ($curso_existe['existe']) {
    log_debug("  ✅ Curso ya existe en Moodle: {$curso_existe['curso']['id']}");
    $resultados['curso_id'] = $curso_existe['curso']['id'];
    $resultados['curso_creado'] = false;
} else {
    log_debug("  🔨 Creando nuevo curso: $fullname");
    $crear_resultado = $controller->crearCurso([...]);
    
    // Manejar respuesta de creación
    if ($crear_resultado['success']) {
        log_debug("  ✅ Curso creado exitosamente: {$crear_resultado['curso_id']}");
        $resultados['curso_id'] = $crear_resultado['curso_id'];
        $resultados['curso_creado'] = true;
        $grupoModel->updateMoodleCourseId($grupo_id, $resultados['curso_id']);
    } else if ($crear_resultado['curso_ya_existe'] ?? false) {
        // ✅ Maneja gracefully: El curso ya existe
        log_debug("  ⚠️ Curso ya existe: {$crear_resultado['course_id']}");
        $resultados['curso_id'] = $crear_resultado['course_id'];
        $resultados['curso_creado'] = false;
        $grupoModel->updateMoodleCourseId($grupo_id, $resultados['curso_id']);
    } else {
        // Error real
        throw new Exception("Error creando curso: " . $crear_resultado['message']);
    }
}
```

**¿Qué cambió?**
- ✅ Detecta el flag `curso_ya_existe`
- ✅ Maneja sin lanzar excepción
- ✅ Continúa procesamiento normalmente
- ✅ Marca `curso_creado = false` para feedback

---

#### B. Manejo de Docente - LÍNEAS 112-145

Similar al de curso, con el flag `usuario_ya_existe`.

**¿Qué cambió?**
- ✅ Detecta el flag `usuario_ya_existe`
- ✅ Usa ID existente si fue encontrado
- ✅ Maneja sin lanzar excepción
- ✅ Fallback a admin solo si hay error real

---

## 3️⃣ public/js/gestion.js

### Cambios Clave:

#### A. Generación de Botones - LÍNEAS 195-220

**Antes:**
```javascript
<button class="btn btn-success btn-action btn-sm" 
    onclick="crearCurso(${grupoId})"
    ${grupoId === 0 ? 'disabled' : ''}>
    <i class="fas fa-rocket"></i> Crear Curso Completo
</button>
```

**Después:** (Dinámico)
```javascript
<button class="btn btn-success btn-action btn-sm" 
    onclick="crearCurso(${grupoId})"
    ${grupoId === 0 ? 'disabled' : ''}
    title="${grupo.moodle_course_id ? 'Este curso ya está sincronizado' : 'Crear curso, docente y matricular alumnos'}">
    <i class="fas fa-rocket"></i> ${grupo.moodle_course_id ? 'Ya Sincronizado' : 'Crear Curso Completo'}
</button>
```

**¿Qué cambió?**
- ✅ Botón dinámico según estado
- ✅ Tooltip explicativo
- ✅ Texto diferente: "Ya Sincronizado" vs "Crear Curso Completo"

---

#### B. Función `crearCurso()` - LÍNEAS 325-365

**Antes:**
```javascript
function crearCurso(grupoId) {
    console.log(`🚀 Iniciando creación de curso para grupo ID: ${grupoId}`);
    
    if (!confirm('¿Deseas crear/sincronizar este curso completo en Moodle?\n\n' +
        '✅ Creará el curso si no existe\n' +
        '✅ Creará el docente si no existe\n' +
        '✅ Procesará alumnos EN PARALELO\n' +
        '✅ Matriculará a todos\n\n' +
        'Esto puede tardar unos minutos.')) {
        return;
    }
    
    mostrarModalProgreso();
    $.ajax({...});
}
```

**Después:** (Mejorado)
```javascript
function crearCurso(grupoId) {
    console.log(`🚀 Iniciando creación de curso para grupo ID: ${grupoId}`);
    
    if (!grupoId || grupoId === 0) {
        alert('❌ Error: Grupo inválido');
        return;
    }
    
    if (!confirm('¿Deseas sincronizar este curso con Moodle?\n\n' +
        '✅ Verificará si el curso existe (si no, lo crea)\n' +
        '✅ Verificará si el docente existe (si no, lo crea)\n' +
        '✅ Procesará alumnos EN PARALELO\n' +
        '✅ Matriculará a todos en el curso\n\n' +
        'Esto puede tardar unos minutos.')) {
        return;
    }
    
    mostrarModalProgreso();
    $.ajax({
        url: '../api/procesar_grupo_concurrente.php',
        method: 'POST',
        dataType: 'json',
        data: { grupo_id: grupoId },
        timeout: 120000,  // 2 minutos timeout
        // ... resto del código ...
    });
}
```

**¿Qué cambió?**
- ✅ Validación de grupoId
- ✅ Mensaje más claro: "Sincronizar" en lugar de "crear"
- ✅ Menciona que "Verificará si existe"
- ✅ Timeout mejorado (120 segundos)

---

#### C. Modal de Resultados - LÍNEAS 424-450

**Antes:**
```javascript
<strong>🎓 Curso:</strong> ${data.curso_creado ? '✅ Creado' : '⚠️ Ya existía'} 
(ID: ${data.curso_id || 'N/A'})

<strong>👨‍🏫 Docente:</strong> ${data.docente_creado ? '✅ Creado' : '⚠️ Ya existía'} 
(ID: ${data.docente_id || 'N/A'})
```

**Después:** (Más claro)
```javascript
<strong>🎓 Curso:</strong> ${data.curso_creado ? '✅ Recién creado' : '✅ Ya sincronizado'} 
<small>(ID: ${data.curso_id || 'N/A'})</small>

<strong>👨‍🏫 Docente:</strong> ${data.docente_creado ? '✅ Recién creado' : '✅ Ya sincronizado'} 
<small>(ID: ${data.docente_id || 'N/A'})</small>
```

**¿Qué cambió?**
- ✅ Texto más claro: "Recién creado" vs "Ya sincronizado"
- ✅ Quita confusión con "Ya existía"
- ✅ Distingue entre "recién" (nuevo) y "sincronizado" (existente)

---

## 📋 Checklist de Cambios

### controllers/MoodleController.php
- [x] ✅ `verificarCursoExiste()` - Logging + robustez
- [x] ✅ `crearCurso()` - Verificación + FLAG `curso_ya_existe`
- [x] ✅ `verificarUsuarioExiste()` - Logging + robustez
- [x] ✅ `crearUsuario()` - Verificación + FLAG `usuario_ya_existe`

### api/procesar_grupo_concurrente.php
- [x] ✅ Manejo de `curso_ya_existe`
- [x] ✅ Manejo de `usuario_ya_existe`
- [x] ✅ Logging detallado
- [x] ✅ No lanza excepciones para duplicados

### public/js/gestion.js
- [x] ✅ Botón dinámico (Ya Sincronizado / Crear Curso)
- [x] ✅ Validación mejorada en `crearCurso()`
- [x] ✅ Mensaje de confirmación mejorado
- [x] ✅ Modal de resultados mejorado
- [x] ✅ Timeout aumentado a 120 segundos

---

## 🔍 Cómo Verificar los Cambios

### 1. Abrir archivo y buscar texto

**VS Code:**
```
Ctrl+F → Buscar "curso_ya_existe"
→ Debería encontrar en:
   - controllers/MoodleController.php
   - api/procesar_grupo_concurrente.php
```

### 2. Buscar FLAGS importantes

```
"usuario_ya_existe" → Debe estar en crearUsuario()
"curso_creado" → Debe indicar true/false
"Ya sincronizado" → Debe estar en gestion.js
"Recién creado" → Debe estar en modal de resultados
```

### 3. Verificar Logging

En `error.log`:
```
grep "VERIFICAR CURSO" error.log
grep "CURSO YA EXISTE" error.log
grep "USUARIO YA EXISTE" error.log
```

---

## ✅ Validación Rápida

Después de los cambios, verifica:

1. ✅ **MoodleController.php tiene:**
   - `error_log()` en funciones de verificación
   - Flag `curso_ya_existe` en `crearCurso()`
   - Flag `usuario_ya_existe` en `crearUsuario()`

2. ✅ **procesar_grupo_concurrente.php tiene:**
   - Manejo de `curso_ya_existe ?? false`
   - Manejo de `usuario_ya_existe ?? false`
   - Log con "⚠️ Curso ya existe" y "⚠️ Docente ya existe"

3. ✅ **gestion.js tiene:**
   - Texto dinámico en botón
   - "Recién creado" vs "Ya sincronizado" en modal

---

**Versión:** 2.1.0
**Estado:** ✅ TODOS LOS CAMBIOS IMPLEMENTADOS
**Fecha:** 2025-11-29
