# ⚡ PASOS MANUALES RÁPIDOS - Sin terminal

## 🎯 Objetivo: Ejecutar SQL en PhpMyAdmin

---

## ✅ Paso 1: Abre PhpMyAdmin
1. Abre navegador
2. Ve a: `http://localhost/phpmyadmin`
3. En la izquierda verás: `gestion_academica`
4. Haz click en ella

---

## ✅ Paso 2: Abre la Pestaña SQL
1. En la barra superior verás una pestaña que dice **SQL**
2. Haz click en ella
3. Se abrirá una caja de texto para escribir SQL

---

## ✅ Paso 3: Copia el Script Completo

Copia **EXACTAMENTE ESTO** y pégalo en la caja SQL de PhpMyAdmin:

```sql
-- ======================================
-- ACTUALIZAR BD PARA MULTI-PROGRAMA
-- ======================================

-- Paso 1: Agregar columna subfijo
ALTER TABLE programa_estudio 
ADD COLUMN subfijo VARCHAR(30) UNIQUE NOT NULL DEFAULT 'software';

-- Paso 2: Crear índice para búsquedas rápidas
CREATE INDEX idx_programa_subfijo ON programa_estudio(subfijo);

-- Paso 3: Actualizar programa existente
UPDATE programa_estudio 
SET subfijo = 'software' 
WHERE nombre = 'Ingeniería en Software';

-- ======================================
-- EJEMPLOS DE NUEVOS PROGRAMAS (Opcional)
-- ======================================

-- Descomenta (quita el --) si quieres agregar estos programas:

-- INSERT INTO programa_estudio (nombre, cuatrimestres, subfijo) 
-- VALUES ('Ingeniería en Mecatrónica', 10, 'mecatronica');

-- INSERT INTO programa_estudio (nombre, cuatrimestres, subfijo) 
-- VALUES ('Ingeniería Civil', 10, 'civil');

-- INSERT INTO programa_estudio (nombre, cuatrimestres, subfijo) 
-- VALUES ('Licenciatura en Administración', 8, 'administracion');

-- ======================================
-- VERIFICACIÓN
-- ======================================

-- Ejecuta esto para ver los programas:
-- SELECT id, nombre, cuatrimestres, subfijo FROM programa_estudio;
```

---

## ✅ Paso 4: Ejecuta el SQL
1. Después de pegar el SQL en la caja
2. Busca el botón que dice **Ejecutar** (en la parte inferior derecha)
3. Haz click en él
4. Si vuelves a ver la interfaz de PhpMyAdmin = ✅ **ÉXITO**

---

## ✅ Paso 5: Verifica que Funcionó

### Opción A: Dentro de PhpMyAdmin
1. En la izquierda, haz click en **programa_estudio**
2. Verás una pestaña que dice **Estructura**
3. Haz click en ella
4. Debería aparecer una nueva fila con:
   - Nombre: `subfijo`
   - Tipo: `VARCHAR(30)`
   - Nulo: `No`

### Opción B: Ver los Datos
1. Haz click en pestaña **Datos** (o **Browse**)
2. Debería verse una columna nueva llamada `subfijo`
3. Con el valor `software` en el programa existente

---

## 🎉 ¡LISTO!

Ahora tu base de datos soporta **múltiples programas de estudio**.

### Qué cambió:
- ✅ Nueva columna `subfijo` en tabla `programa_estudio`
- ✅ Índice para búsquedas rápidas
- ✅ Tu programa actual tiene `subfijo='software'`

### Qué puedes hacer ahora:
1. **Refrescar la app** en el navegador (Ctrl+F5)
2. **Crear nuevos programas** con diferentes subfijos
3. **Ver emails dinámicos** según el programa

---

## 📌 Si Quieres Agregar Nuevos Programas

Ve a PhpMyAdmin → SQL y ejecuta algo como:

```sql
INSERT INTO programa_estudio (nombre, cuatrimestres, subfijo) 
VALUES ('Ingeniería en Mecatrónica', 10, 'mecatronica');
```

Cambia:
- `nombre` = Nombre completo del programa
- `cuatrimestres` = Duración (4, 8, 10, etc.)
- `subfijo` = Identificador único (sin espacios, minúsculas)

---

## ❌ Si Algo Sale Mal

### Error: "Duplicate entry for key 'subfijo'"
**Causa:** Ya existe un programa con ese subfijo  
**Solución:** Usa un subfijo diferente

### Error: "Key error on programa_estudio"
**Causa:** Sintaxis incorrecta en SQL  
**Solución:** Copia exactamente el script de Paso 3

### No aparece la columna subfijo
**Causa:** El SQL no se ejecutó correctamente  
**Solución:** Ve a Paso 5 Opción B para verificar

---

## 🔍 Consultas Útiles

### Ver todos los programas:
```sql
SELECT id, nombre, cuatrimestres, subfijo FROM programa_estudio;
```

### Ver cuántas asignaturas hay:
```sql
SELECT COUNT(*) as total FROM asignaturas;
```

### Ver cuántos docentes:
```sql
SELECT COUNT(*) as total FROM docente;
```

### Ver cuántos alumnos:
```sql
SELECT COUNT(*) as total FROM alumno;
```

---

## 📱 En Tu App

Después de ejecutar esto, en tu app:
1. Los emails se generarán dinámicamente
2. Los códigos de asignatura se generarán automáticamente
3. Puedes cambiar de programa y todo se adapta

---

## ⏱️ Tiempo Total: 2 minutos

| Paso | Acción | Tiempo |
|------|--------|--------|
| 1 | Abrir PhpMyAdmin | 30s |
| 2 | Click en pestaña SQL | 10s |
| 3 | Copiar y pegar SQL | 30s |
| 4 | Click en Ejecutar | 5s |
| 5 | Verificar | 30s |
| **TOTAL** | | **2 min** |

---

🎉 **¡HECHO!** El sistema ahora soporta múltiples programas de estudio.

