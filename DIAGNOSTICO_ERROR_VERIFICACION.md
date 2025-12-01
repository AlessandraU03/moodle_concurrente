# 🔧 DIAGNÓSTICO Y SOLUCIÓN - Error al Verificar Cursos y Docentes

## Problema Reportado

```
"MIRA ME SIGUE DICIENDO ERROR AL VERIFICAR EN LOS DOS BOTONES"
```

El usuario ve "❌ Error al verificar" al hacer clic en:
- Botón "Verificar Curso"
- Botón "Verificar Docente"

---

## 🔍 Causas Posibles

### 1. **Token de Moodle Inválido o Expirado** ⚠️ MÁS COMÚN
- El token en `config/moodle_config.php` es inválido
- El token expiró
- Solución: Generar nuevo token

### 2. **URL de Moodle Incorrecta**
- La URL en `config/moodle_config.php` no es correcta
- Solución: Verificar URL correcta

### 3. **Moodle no está accesible**
- Moodle no está corriendo
- Servidor está apagado
- Solución: Iniciar XAMPP y Moodle

### 4. **Permisos del token insuficientes**
- El token no tiene permisos para las funciones requeridas
- Solución: Regenerar con permisos correctos

---

## ✅ Solución Paso a Paso

### PASO 1: Verificar que Moodle esté corriendo

**En navegador:**
```
http://localhost/moodle
```

Si ves la página de login, Moodle está corriendo. ✅

Si NO ves nada, inicia XAMPP:
1. Abre XAMPP Control Panel
2. Click en **Start** para Apache
3. Click en **Start** para MySQL
4. Espera a que diga "Running"

---

### PASO 2: Generar Nuevo Token

1. **Entra a Moodle como Admin:**
   - URL: `http://localhost/moodle`
   - Usuario: `admin`
   - Contraseña: (la que configuraste)

2. **Ve a Configuración → Avanzado → Cuentas de usuario de servicio web:**
   - URL: `http://localhost/moodle/admin/settings.php?section=externalservices`

3. **Haz clic en "Agregar":**
   - Nombre: `Sistema Académico`
   - Descripción: `Para sincronización de cursos y alumnos`
   - Servicios habilitados: **SÍ** ✅

4. **Click en "Agregar servicio web"**

5. **Ahora busca el servicio creado y haz clic en "Usuarios autorizados"**
   - Agrega tu usuario (o admin)

6. **Busca el servicio en la lista y haz clic en "Tokens"**

7. **Crea nuevo token:**
   - Usuario: `admin`
   - Servicio: `Sistema Académico`
   - Click en "Crear token"

8. **COPIA el token generado** (es una cadena larga como: `0386e990ffbc63dd1d51d7e4cec1beed`)

---

### PASO 3: Actualizar el Token en la Aplicación

1. **Abre:**
   ```
   config/moodle_config.php
   ```

2. **Encuentra esta línea:**
   ```php
   public static $token = "0386e990ffbc63dd1d51d7e4cec1beed";
   ```

3. **Reemplaza el token anterior con el nuevo:**
   ```php
   public static $token = "NUEVO_TOKEN_AQUI";
   ```

4. **Guarda el archivo (Ctrl+S)**

5. **Recarga la aplicación en navegador (F5)**

---

### PASO 4: Verificar Conexión

1. **En gestion_academica, ve a:**
   - `http://localhost/gestion_academica/public/test_connection.php`

2. **Deberías ver:**
   ```
   ✅ Conexión exitosa
   Sitio: Tu Moodle
   Versión: 4.0 (o la que tengas)
   Usuario: admin
   ```

Si ves ✅ la conexión funciona.

---

## 🧪 Testing de Verificación

Después de actualizar el token:

### Test 1: Verificar Curso

1. **Ve a:** `http://localhost/gestion_academica/public/index.php`

2. **Selecciona:**
   - Programa: (cualquiera)
   - Cuatrimestre: (cualquiera)

3. **En una materia, haz clic en "Verificar Curso"**

4. **Deberías ver:**
   ```
   ✅ Curso SÍ existe en Moodle (ID: 123)
   ```
   o
   ```
   ⚠️ Curso NO existe en Moodle
   ```

**NO** debería decir "Error"

---

### Test 2: Verificar Docente

1. **En una materia, haz clic en "Verificar Docente"**

2. **Deberías ver un popup con:**
   ```
   ✅ El docente (username) SÍ existe en Moodle (ID: 456)
   ```
   o
   ```
   ⚠️ El docente (username) NO existe en Moodle
   ```

**NO** debería decir "Error"

---

## 🐛 Debugging - Si sigue habiendo error

### 1. Revisar Logs del Navegador

**Abre Developer Tools:**
- Presiona **F12** en navegador
- Ve a pestaña **Console**
- Haz clic en "Verificar Curso"
- Verás logs detallados:

```
🔍 Verificando curso: ART-1A
📥 Resultado verificación curso: {success: true, existe: false, ...}
```

Si ves `success: false` o error, anota el mensaje.

---

### 2. Revisar Logs del Servidor

**Abre archivo de logs:**
```
C:\xampp\apache\logs\error.log
```

**Busca líneas recientes con:**
```
VERIFICAR CURSO
VERIFICAR DOCENTE
```

Copia el contenido de los logs para debugging.

---

### 3. Probar Manualmente la API

**En navegador, visita:**
```
http://localhost/gestion_academica/api/verificar_curso.php?shortname=ART-1A
```

Deberías ver una respuesta JSON como:
```json
{
  "success": true,
  "existe": true,
  "course_id": 123,
  "curso": {...}
}
```

Si ves error JSON, significa que la API está fallando.

---

## 📋 Cambios Realizados en Código

Se mejoraron los siguientes archivos para mejor manejo de errores:

### 1. **api/verificar_curso.php**
- ✅ Agregado logging detallado
- ✅ Mejor manejo de errores de API
- ✅ Retorna mensajes más claros
- ✅ Detecta timeout

### 2. **api/verificar_docente.php**
- ✅ Agregado logging detallado
- ✅ Mejor manejo de errores de API
- ✅ Retorna mensajes más claros
- ✅ Detecta timeout

### 3. **public/js/gestion.js**
- ✅ Manejo mejorado de respuestas de error
- ✅ Mensajes más específicos
- ✅ Timeout en AJAX (10 segundos)
- ✅ Logs detallados en consola
- ✅ Diferenciación entre error de API y error de conexión

---

## ✅ Checklist de Solución

- [ ] **1. Verificar que Moodle está corriendo:**
  - [ ] Apache está en "Running"
  - [ ] MySQL está en "Running"
  - [ ] Puedo acceder a http://localhost/moodle

- [ ] **2. Generar nuevo token:**
  - [ ] Entré a Moodle como admin
  - [ ] Creé un nuevo token
  - [ ] Copié el token

- [ ] **3. Actualizar config:**
  - [ ] Abrí config/moodle_config.php
  - [ ] Reemplacé el token antiguo
  - [ ] Guardé el archivo

- [ ] **4. Probar conexión:**
  - [ ] Visité test_connection.php
  - [ ] Vi ✅ Conexión exitosa

- [ ] **5. Probar verificación:**
  - [ ] Hice clic en "Verificar Curso"
  - [ ] Vi ✅ o ⚠️ (no Error)
  - [ ] Hice clic en "Verificar Docente"
  - [ ] Vi ✅ o ⚠️ (no Error)

---

## 🎯 Resultado Esperado

Después de aplicar estos pasos:

```
✅ "Verificar Curso" muestra ✅ o ⚠️
✅ "Verificar Docente" muestra ✅ o ⚠️
✅ "Crear Curso Completo" funciona sin errores
✅ Los alumnos se matriculan correctamente
```

---

## 📞 Si sigue habiendo problema

1. **Revisa los logs:**
   - `C:\xampp\apache\logs\error.log`
   - Console del navegador (F12)

2. **Verifica el token:**
   - ¿El token es válido en Moodle?
   - ¿El token tiene permisos suficientes?

3. **Verifica la URL:**
   - ¿`http://localhost/moodle` es accesible?
   - ¿La URL está correcta en `config/moodle_config.php`?

4. **Revisa permisos:**
   - ¿El usuario del token tiene permisos para:
     - `core_course_get_courses_by_field`
     - `core_user_get_users`

---

**Versión:** 2.2.0
**Estado:** 🔧 CORREGIDO - Mejor manejo de errores
**Fecha:** 2025-11-29
