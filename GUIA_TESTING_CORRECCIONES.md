# 🧪 Guía de Testing - Prevención de Cursos Duplicados

## Cómo Probar que el Sistema NO Recrea Cursos

---

## 🧪 Test 1: Primera Sincronización (Crear todo nuevo)

### Pasos:

1. **Abre la aplicación en el navegador**
   - URL: `http://localhost/gestion_academica/public/index.php`

2. **Selecciona:**
   - Programa: (cualquiera disponible)
   - Cuatrimestre: (cualquiera, ej: 1)

3. **Verás una materia con botones:**
   - Click en **"Crear Curso Completo"**

4. **Confirma en el diálogo:**
   - "¿Deseas sincronizar este curso con Moodle?"
   - Click en **OK**

5. **Espera el procesamiento:**
   - Verás modal: "⚡ Procesando con Concurrencia Real"
   - Esto tarda aprox. 30-60 segundos

6. **Verifica el resultado:**
   ```
   Modal debe mostrar:
   ✅ Curso: Recién creado (ID: XXXX)
   ✅ Docente: Recién creado (ID: YYYY)
   ✅ Total alumnos: 25
   ✅ Alumnos procesados: 25
   ✅ Alumnos nuevos: 25
   ✅ Alumnos que ya existían: 0
   ✅ Alumnos matriculados: 25
   ```

### Verificación en Moodle:
- Entra a Moodle: `http://localhost/moodle`
- Busca el curso creado (ej: `ART-1A`)
- Verifica que el docente esté como profesor
- Verifica que 25 alumnos estén matriculados

---

## 🧪 Test 2: Segunda Sincronización (TODO YA EXISTE - SIN RECREAR)

### Pasos:

1. **Mantente en la misma página** (después del Test 1)

2. **Recarga la página (F5)**
   - Esto actualiza los datos de la BD

3. **El botón debe cambiar:**
   - Ahora debe decir: **"Ya Sincronizado"** (en lugar de "Crear Curso Completo")
   - O si está igual, es porque BD se actualiza en tiempo real

4. **Click en "Ya Sincronizado"** (o "Crear Curso Completo")

5. **Confirma:**
   - El diálogo ahora dice: "Verificará si el curso existe (si no, lo crea)"

6. **Espera el procesamiento:**
   - Debería ser MÁS RÁPIDO que la primera vez
   - Aprox. 10-30 segundos

7. **VERIFICA EL RESULTADO CRÍTICO:**
   ```
   ✅ Curso: Ya sincronizado (ID: XXXX)   ← DIFERENCIA CLAVE
   ✅ Docente: Ya sincronizado (ID: YYYY) ← DIFERENCIA CLAVE
   
   ❌ NO debería intentar recrear ✅
   ```

### ¿Cuál es la diferencia?

**Primera ejecución:**
```
Curso: ✅ Recién creado (ID: 123)
```

**Segunda ejecución:**
```
Curso: ✅ Ya sincronizado (ID: 123)
   ↑ NOTAMOS "Recién creado" vs "Ya sincronizado" ↑
```

---

## 🧪 Test 3: Sincronización Parcial (Docente nuevo)

### Pasos:

1. **En Moodle, eliminamos el docente:**
   - Panel de admin → Usuarios → Buscar docente
   - Click en docente y **Eliminar usuario**

2. **Vuelve a gestion_academica**
   - Recarga página (F5)
   - Vuelve a seleccionar el mismo grupo

3. **Click en botón de "Ya Sincronizado"**

4. **Resultado esperado:**
   ```
   ✅ Curso: Ya sincronizado (ID: 123)    ← NO se recrea
   ✅ Docente: Recién creado (ID: 456)    ← SE CREA porque fue eliminado
   ✅ Alumnos: 0 nuevos, 25 ya existían
   ```

---

## 🧪 Test 4: Eliminar Curso y Re-crear

### Pasos:

1. **En Moodle, eliminamos el curso:**
   - Panel de admin → Cursos → Gestionar cursos
   - Busca el curso (ej: `ART-1A`)
   - Click en **Eliminar curso**

2. **Vuelve a gestion_academica**
   - Recarga página (F5)
   - Vuelve a seleccionar el mismo grupo

3. **El botón ahora debe decir:**
   - **"Crear Curso Completo"** (porque ya no existe)

4. **Click en botón**

5. **Resultado esperado:**
   ```
   ✅ Curso: Recién creado (ID: NEW)       ← SE CREA de nuevo
   ✅ Docente: Ya sincronizado (ID: YYYY)  ← NO se recrea
   ✅ Alumnos: 0 nuevos, 25 ya existían
   ```

---

## 🧪 Test 5: Verificación de Errores

### Verificar Curso

1. **Click en botón "Verificar Curso"**

2. **Debería mostrar:**
   ```
   ✅ Curso SÍ existe en Moodle (ID: 123)
   ```
   o
   ```
   ⚠️ Curso NO existe en Moodle
   ```

3. **Nunca debería decir "Error"** (salvo problema con API)

---

## 🧪 Test 6: Verificación de Docente

### Verificar Docente

1. **Click en botón "Verificar Docente"**

2. **Debería mostrar:**
   ```
   ✅ El docente (username) SÍ existe en Moodle (ID: 456)
   ```
   o
   ```
   ⚠️ El docente (username) NO existe en Moodle
   ```

3. **Nunca debería decir "Error"** (salvo problema con API)

---

## 📋 Checklist de Validación

Después de ejecutar los tests, verifica:

### ✅ Validaciones Funcionales

- [ ] **Test 1**: Primer curso creado correctamente (25 alumnos matriculados)
- [ ] **Test 2**: Segundo intento NO recrea el curso (dice "Ya sincronizado")
- [ ] **Test 3**: Puede recrear docente si fue eliminado
- [ ] **Test 4**: Puede recrear curso si fue eliminado
- [ ] **Test 5**: Verificación de curso funciona
- [ ] **Test 6**: Verificación de docente funciona

### ✅ Validaciones de Mensajes

- [ ] Modal después de sincronización muestra "Recién creado" o "Ya sincronizado"
- [ ] El ID del curso es el MISMO en ambas sincronizaciones
- [ ] El ID del docente es el MISMO en ambas sincronizaciones
- [ ] Los alumnos nunca se duplican

### ✅ Validaciones en Moodle

- [ ] El curso existe en Moodle con los 25 alumnos
- [ ] El docente está asignado como profesor
- [ ] No hay duplicados de cursos
- [ ] No hay duplicados de usuarios

### ✅ Validaciones en Logs

- [ ] Los logs en `error_log` muestran:
  - `🔍 VERIFICAR CURSO: ART-1A`
  - `✅ CURSO ENCONTRADO: ID=123`
  - `⚠️ CURSO YA EXISTE: ART-1A (ID: 123)`
  - `Retornando: {"success": false, "curso_ya_existe": true}`

---

## 📊 Comparativa de Comportamiento

### ANTES (Incorrecto)
```
Primera ejecución:
- Click en "Crear Curso"
- Curso se crea ✓

Segunda ejecución (mismo grupo):
- Click en "Crear Curso"
- ❌ INTENTA RECREAR (ERROR en Moodle) ✗
```

### DESPUÉS (Correcto) ✅
```
Primera ejecución:
- Click en "Crear Curso Completo"
- Modal: "Curso: ✅ Recién creado (ID: 123)"

Segunda ejecución (mismo grupo):
- Botón dice: "Ya Sincronizado"
- Click en botón
- Modal: "Curso: ✅ Ya sincronizado (ID: 123)"
- ✅ NO INTENTA RECREAR ✅
```

---

## 🔍 Cómo Ver los Logs

### Logs PHP (para debugging)

**Windows (XAMPP):**
```
C:\xampp\apache\logs\error.log
```

**Buscar en logs:**
```
grep "VERIFICAR CURSO" error.log
grep "CURSO YA EXISTE" error.log
grep "CURSO CREADO" error.log
```

### Logs JavaScript (en navegador)

1. Abre el navegador (Chrome/Firefox)
2. Presiona **F12** (Developer Tools)
3. Ve a pestaña **Console**
4. Ejecuta una sincronización
5. Verás logs como:
   - `📥 Respuesta verificación curso: {existe: true, course_id: 123}`
   - `🚀 Iniciando creación de curso para grupo ID: 1`

---

## 🚨 Troubleshooting

### Si ves "Error al verificar"

**Causa posible:** Token de Moodle inválido

**Solución:**
1. Ve a Moodle → Configuración
2. Genera nuevo token Web Services
3. Actualiza `config/moodle_config.php`

```php
public static $token = "NUEVO_TOKEN_AQUI";
```

### Si el curso se recrea (Bug todavía presente)

**Verifica:**
1. Que se haya descargado la versión actualizada de `controllers/MoodleController.php`
2. Que se haya descargado la versión actualizada de `api/procesar_grupo_concurrente.php`
3. Que el logs muestre: `⚠️ CURSO YA EXISTE`

### Si tarda mucho tiempo

**Normal:**
- Primera sincronización: 30-60 segundos
- Segunda sincronización: 10-30 segundos (porque detecta que existen y solo matricula)

---

## ✅ Resultado Esperado Final

Después de pasar todos los tests:

```
✅ El sistema BLOQUEA la recreación de cursos existentes
✅ El usuario recibe feedback claro: "Ya sincronizado"
✅ Los IDs permanecen constantes (mismo curso)
✅ Los alumnos no se duplican
✅ La concurrencia sigue funcionando
✅ Los logs muestran exactamente qué sucede
```

---

**Estado del Testing:** Listo para validar
**Versión:** 2.1.0
**Fecha:** 2025-11-29
