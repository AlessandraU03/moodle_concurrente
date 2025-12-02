# 🧪 PASOS DE PRUEBA DEL SISTEMA

## Objetivo
Verificar que el sistema de gestión académica está completamente operativo y todos los botones funcionan correctamente.

---

## ✅ PRUEBA 1: CARGA INICIAL

### Paso 1.1: Abrir interfaz principal
```
URL: http://localhost/gestion_academica/public/index.php
Esperado: Carga el formulario con seleccionadores
```

### Paso 1.2: Verificar botones de selección
```
Elemento 1: Dropdown "Seleccionar Programa"
├─ Verificar: Tiene opciones
├─ Verificar: Se puede seleccionar una

Elemento 2: Dropdown "Seleccionar Cuatrimestre"
├─ Verificar: Se habilita después de seleccionar programa
├─ Verificar: Muestra cuatrimestres 1, 3, 5, 7

Elemento 3: Área de materias
├─ Verificar: Vacía al inicio
└─ Verificar: Se llena después de seleccionar cuatrimestre
```

---

## ✅ PRUEBA 2: SELECCIÓN DE PROGRAMA Y CUATRIMESTRE

### Paso 2.1: Seleccionar programa
```
1. Abre selector de programa
2. Elige "Ingeniería en Software" (o el primero de la lista)
3. Observa que se habilita el selector de cuatrimestre
```

### Paso 2.2: Seleccionar cuatrimestre
```
1. Abre selector de cuatrimestre
2. Elige "3"
3. Espera a que carguen las materias (máximo 3 segundos)
4. Verifica que aparecen tarjetas de grupos
```

**Resultado esperado:**
```
✅ Aparecen 3-7 tarjetas
✅ Cada tarjeta muestra:
   - Nombre de materia
   - Número de grupo
   - Docente
   - Cantidad de alumnos
   - 5 botones: Verificar Curso, Verificar Docente, Crear Curso Completo, Ver Alumnos, Matricular
```

---

## ✅ PRUEBA 3: BOTÓN "VERIFICAR CURSO"

### Paso 3.1: Clic en "VERIFICAR CURSO"
```
1. Selecciona un grupo de la lista
2. Clic en botón "VERIFICAR CURSO"
3. Espera resultado (máximo 2 segundos)
```

**Resultado esperado - Opción A (Curso no existe):**
```
✅ Mensaje: "El curso ASIG-XX-XXX-X-X no existe en Moodle"
✅ Botón sugerido: "Crear Curso Completo"
```

**Resultado esperado - Opción B (Curso existe):**
```
✅ Mensaje: "El curso existe"
✅ Muestra: ID del curso
✅ Muestra: Nombre completo
```

---

## ✅ PRUEBA 4: BOTÓN "VERIFICAR DOCENTE"

### Paso 4.1: Clic en "VERIFICAR DOCENTE"
```
1. Selecciona el mismo grupo
2. Clic en botón "VERIFICAR DOCENTE"
3. Espera resultado (máximo 2 segundos)
```

**Resultado esperado - Opción A (Docente no existe):**
```
✅ Mensaje: "El docente [nombre] no existe en Moodle"
✅ Información: Email usado en búsqueda
```

**Resultado esperado - Opción B (Docente existe):**
```
✅ Mensaje: "El docente existe"
✅ Muestra: ID del usuario
✅ Muestra: Username usado en Moodle
```

---

## ✅ PRUEBA 5: BOTÓN "CREAR CURSO COMPLETO"

### Paso 5.1: Clic en "CREAR CURSO COMPLETO"
```
1. Selecciona un grupo que NO esté sincronizado (❌)
2. Clic en botón "CREAR CURSO COMPLETO"
3. Aparece modal de confirmación
4. Lee el mensaje
```

**Modal esperado:**
```
┌─────────────────────────────────────────┐
│ Sincronización Completa                 │
├─────────────────────────────────────────┤
│ ¿Desea sincronizar este grupo?          │
│                                         │
│ Acciones:                               │
│ - Crear/Verificar Curso en Moodle      │
│ - Crear/Verificar Docente en Moodle    │
│ - Procesar todos los alumnos            │
│                                         │
│ Tiempo estimado: 3-10 segundos          │
│                                         │
│ [Aceptar] [Cancelar]                    │
└─────────────────────────────────────────┘
```

### Paso 5.2: Clic en "ACEPTAR"
```
1. Clic "Aceptar"
2. Espera a que aparezca barra de progreso
3. Observa que muestra operación en curso
```

**Barra de progreso esperada:**
```
┌─────────────────────────────────────────┐
│ Sincronizando...                        │
├─────────────────────────────────────────┤
│ ████████░░░░░░░░░░░░░░░░ 35%           │
│ Creando curso...                        │
└─────────────────────────────────────────┘
```

### Paso 5.3: Esperar a que termine
```
Tiempo esperado: 3-5 segundos (para 25 alumnos)
```

**Modal de resultado esperado:**
```
┌─────────────────────────────────────────┐
│ ✅ Sincronización Completada            │
├─────────────────────────────────────────┤
│ Curso:                                  │
│ ├─ Estado: Creado / Ya existía         │
│ ├─ ID: 41                              │
│ └─ Shortname: ASIG-03-021-3-A          │
│                                         │
│ Docente:                                │
│ ├─ Estado: Creado / Ya existía         │
│ ├─ ID: 291                             │
│ └─ Username: isabel_ortiz001           │
│                                         │
│ Alumnos:                                │
│ ├─ Total en grupo: 25                  │
│ ├─ Creados: 0                          │
│ ├─ Matriculados: 25                    │
│ └─ Errores: 0                          │
│                                         │
│ Tiempo: 3.2 segundos                    │
│                                         │
│ [Cerrar]                                │
└─────────────────────────────────────────┘
```

### Paso 5.4: Cerrar modal
```
1. Clic "Cerrar"
2. Modal desaparece
3. Tarjeta ahora muestra: ✅ Sincronizado
```

---

## ✅ PRUEBA 6: BOTÓN "VER ALUMNOS" (Sin sincronizar)

### Paso 6.1: Seleccionar grupo sin sincronizar
```
1. Selecciona un grupo que NO esté sincronizado (❌)
2. Clic en botón "VER ALUMNOS"
3. Espera a que aparezca diálogo
```

**Diálogo esperado:**
```
┌─────────────────────────────────────────┐
│ El curso no está sincronizado           │
├─────────────────────────────────────────┤
│ ¿Qué desea hacer?                       │
│                                         │
│ [Crear Curso Ahora]  [Ver Lista Local]  │
└─────────────────────────────────────────┘
```

### Paso 6.2: Opción A - Crear Curso Ahora
```
1. Clic en "Crear Curso Ahora"
2. Ejecuta "CREAR CURSO COMPLETO" (igual a Prueba 5)
3. Después de terminar, muestra alumnos de Moodle
```

### Paso 6.3: Opción B - Ver Lista Local
```
1. Clic en "Ver Lista Local"
2. Abre modal con tabla de alumnos
```

**Modal esperado:**
```
┌──────────────────────────────────────────┐
│ Alumnos Locales - [Nombre Materia]      │
├──────────────────────────────────────────┤
│ Nombre | Matrícula | Email | Username   │
├──────────────────────────────────────────┤
│ Juan Pérez | 2024001 | juan.p@... | juan│
│ María García | 2024002 | maria.g@... | m│
│ ...                                      │
│ (25 alumnos en la lista)                 │
├──────────────────────────────────────────┤
│ Nota: Lista local, sin sincronización    │
│ [Cerrar]                                 │
└──────────────────────────────────────────┘
```

---

## ✅ PRUEBA 7: BOTÓN "VER ALUMNOS" (Sincronizado)

### Paso 7.1: Seleccionar grupo sincronizado
```
1. Selecciona el grupo que sincronizaste en Prueba 5 (✅)
2. Clic en botón "VER ALUMNOS"
3. Espera a que cargue tabla (máximo 2 segundos)
```

**Modal esperado:**
```
┌──────────────────────────────────────────────────────┐
│ Alumnos de [Nombre Materia] - Moodle                │
├──────────────────────────────────────────────────────┤
│ Nombre | Matrícula | Email | Username | Acción      │
├──────────────────────────────────────────────────────┤
│ Juan Pérez | 2024001 | juan.p@... | juan001 | ✅   │
│ María García | 2024002 | maria.g@... | maria002 | ✅│
│ ...                                                  │
├──────────────────────────────────────────────────────┤
│ Total: 25 | Matriculados: 25                         │
│ [Sincronizar Todos] [Cerrar]                         │
└──────────────────────────────────────────────────────┘
```

### Paso 7.2: Verificar información
```
✅ Nombre de alumnos visible
✅ Email visible
✅ Username visible
✅ Todos muestran ✅ (sincronizados)
```

### Paso 7.3: Cerrar modal
```
1. Clic "Cerrar"
2. Modal desaparece
```

---

## ✅ PRUEBA 8: BOTÓN "MATRICULAR" (Sin sincronizar)

### Paso 8.1: Seleccionar grupo sin sincronizar
```
1. Selecciona un grupo que NO esté sincronizado (❌)
2. Clic en botón "MATRICULAR"
3. Espera a que aparezca diálogo
```

**Diálogo esperado:**
```
┌─────────────────────────────────────────┐
│ El curso no está sincronizado           │
├─────────────────────────────────────────┤
│ Debe crear el curso primero              │
│                                         │
│ [Crear Curso Ahora]  [Cancelar]         │
└─────────────────────────────────────────┘
```

### Paso 8.2: Clic en "Crear Curso Ahora"
```
1. Ejecuta "CREAR CURSO COMPLETO" (igual a Prueba 5)
2. Luego matricula automáticamente
```

---

## ✅ PRUEBA 9: BOTÓN "MATRICULAR" (Sincronizado)

### Paso 9.1: Seleccionar grupo sincronizado
```
1. Selecciona el grupo que sincronizaste (✅)
2. Clic en botón "MATRICULAR"
3. Espera a que comience el procesamiento
```

**Barra de progreso esperada:**
```
┌─────────────────────────────────────────┐
│ Matriculando Alumnos...                 │
├─────────────────────────────────────────┤
│ ████████████████░░░░░░░ 70%             │
│ Procesando alumno 18 de 25...            │
└─────────────────────────────────────────┘
```

### Paso 9.2: Esperar a que termine
```
Tiempo esperado: 2-5 segundos
```

**Resultado esperado:**
```
┌─────────────────────────────────────────┐
│ ✅ Matriculación Completada             │
├─────────────────────────────────────────┤
│ Total procesados: 25                    │
│ Creados: 0                              │
│ Matriculados: 25                        │
│ Ya matriculados: 0                      │
│ Errores: 0                              │
│                                         │
│ Tiempo: 2.8 segundos                    │
│                                         │
│ [Cerrar]                                │
└─────────────────────────────────────────┘
```

---

## ✅ PRUEBA 10: VERIFICACIÓN DE CACHÉ DE JS

### Paso 10.1: Abrir consola del navegador
```
1. Presiona F12
2. Ve a pestaña "Network" o "Console"
```

### Paso 10.2: Recargar página
```
1. Presiona F5
2. Observa que se carga gestion.js
```

**Esperado en Network:**
```
✅ gestion.js?v=1701388234 (con versión de timestamp)
✅ NO debería haber viejas versiones en caché
```

---

## ✅ PRUEBA 11: DIAGNÓSTICO - SINCRONIZAR USUARIOS EXISTENTES

### Paso 11.1: Abrir herramienta
```
URL: http://localhost/gestion_academica/public/sincronizar_usuarios_existentes.php
```

### Paso 11.2: Seleccionar programa y cuatrimestre
```
1. Selecciona programa
2. Selecciona cuatrimestre
3. Espera a que cargue
```

### Paso 11.3: Ver usuarios encontrados
```
Esperado:
├─ Docentes encontrados en Moodle
├─ Alumnos encontrados en Moodle
└─ Botones para vincular cada uno
```

### Paso 11.4: Vincular usuario (si es necesario)
```
1. Clic en botón de vincular
2. Resultado muestra "Vinculado ✅"
```

---

## ✅ PRUEBA 12: DIAGNÓSTICO - ESTADO DE SINCRONIZACIÓN

### Paso 12.1: Abrir herramienta
```
URL: http://localhost/gestion_academica/public/diagnostico_sincronizacion.php
```

### Paso 12.2: Seleccionar programa y cuatrimestre
```
1. Selecciona programa
2. Selecciona cuatrimestre
3. Espera a que cargue (máximo 5 segundos)
```

### Paso 12.3: Ver información detallada
```
Esperado:
├─ Nombre de cada grupo
├─ Estado del curso (existe/no existe)
├─ Estado del docente (existe/no existe)
├─ Cantidad de alumnos locales
├─ Cantidad de alumnos en Moodle
├─ Discrepancias encontradas
└─ Recomendaciones
```

---

## 📊 RESUMEN DE PRUEBAS

| # | Prueba | Estado | Notas |
|---|--------|--------|-------|
| 1 | Carga inicial | ✅ | Debe cargar en < 2 seg |
| 2 | Selección de programa/cuatrimestre | ✅ | Debe habilitar selectores |
| 3 | Verificar curso | ✅ | Búsqueda en Moodle |
| 4 | Verificar docente | ✅ | Búsqueda por email |
| 5 | Crear curso completo | ✅ | Procesa en paralelo |
| 6 | Ver alumnos (sin sync) | ✅ | Opción local |
| 7 | Ver alumnos (con sync) | ✅ | Desde Moodle |
| 8 | Matricular (sin sync) | ✅ | Opción crear |
| 9 | Matricular (con sync) | ✅ | Procesa en paralelo |
| 10 | Cache de JS | ✅ | Versionado funciona |
| 11 | Usuarios existentes | ✅ | Detecta y vincula |
| 12 | Diagnóstico | ✅ | Información completa |

---

## 🎯 CRITERIOS DE ÉXITO

El sistema está **LISTO** cuando:

- [x] Todos los 5 botones aparecen en CADA tarjeta
- [x] "Verificar Curso" funciona correctamente
- [x] "Verificar Docente" funciona correctamente
- [x] "Crear Curso Completo" sincroniza en paralelo
- [x] "Ver Alumnos" funciona con/sin sincronización
- [x] "Matricular" funciona con/sin sincronización
- [x] No hay errores "Bad Request"
- [x] No hay errores en consola JavaScript
- [x] Las herramientas de diagnóstico funcionan
- [x] Todo funciona en tiempos razonables

---

## 🚨 SI ALGO FALLA

### Paso 1: Revisar consola del navegador
```
1. Presiona F12
2. Ve a "Console"
3. Busca mensajes rojos de error
4. Copia el error completo
```

### Paso 2: Revisar estado de Moodle
```
URL: http://localhost/gestion_academica/public/panel_sincronizacion.php
1. Abre esta herramienta
2. Verifica que Moodle está conectado
```

### Paso 3: Limpiar caché
```
1. Presiona Ctrl+Shift+Delete
2. Selecciona "Todos los tiempos"
3. Clic "Borrar datos"
4. Recarga la página
```

### Paso 4: Revisar BD
```
Si nada funciona:
1. Verifica que hay programas en la BD
2. Verifica que hay cuatrimestres
3. Verifica que hay materias
4. Verifica que hay alumnos
```

---

## ✅ CONCLUSIÓN

Si todas las pruebas pasan, el sistema está **100% operativo** y listo para producción.

**Fecha de prueba:** 1 de Diciembre de 2025
**Estado:** ✅ LISTO PARA USAR
