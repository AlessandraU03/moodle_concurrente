# 🎯 PASOS RÁPIDOS - IMPLEMENTAR MULTI-PROGRAMA

## 📌 OPCIÓN 1: SIN REPOBLAR DATOS (RECOMENDADO)

### Paso 1: Abrir PhpMyAdmin
- URL: http://localhost/phpmyadmin
- Usuario: `root`
- Contraseña: `lagartija`

### Paso 2: Ir a SQL
1. Click en base de datos `gestion_academica`
2. Click en pestaña **SQL**
3. Pegar este código:

```sql
ALTER TABLE programa_estudio ADD COLUMN subfijo VARCHAR(30) UNIQUE NOT NULL DEFAULT 'software';
CREATE INDEX idx_programa_subfijo ON programa_estudio(subfijo);
UPDATE programa_estudio SET subfijo = 'software' WHERE nombre = 'Ingeniería en Software';
```

### Paso 3: Ejecutar
- Click en botón **Continuar** (abajo a la derecha)

### Paso 4: Verificar
Ejecutar esta consulta:
```sql
SELECT id, nombre, subfijo FROM programa_estudio;
```

**Debe mostrar:**
```
id | nombre                    | subfijo
1  | Ingeniería en Software    | software
```

✅ **¡LISTO!** Ya tienes soporte multi-programa.

---

## 📌 OPCIÓN 2: REPOBLAR DATOS (SI QUIERES DATOS FRESCOS)

### ⚠️ ADVERTENCIA
Esto **BORRA TODO** (docentes, alumnos, grupos, cursos en BD).  
**NO hagas esto si tienes cursos ya creados en Moodle.**

### Paso 1-4: Mismo que Opción 1

### Paso 5: Ejecutar Script de Población
```powershell
# En PowerShell, ir a la carpeta del proyecto:
cd C:\xampp\htdocs\gestion_academica
python 02_poblar_base_datos.py
```

Esperar a que termine (mostrará ✅ cuando termine).

### Paso 6: Verificar datos frescos
```sql
SELECT nombre, email FROM docente LIMIT 3;
SELECT nombre, email FROM alumno LIMIT 3;
SELECT codigo, nombre FROM asignaturas LIMIT 3;
```

✅ **¡LISTO!** Tienes datos frescos con soporte multi-programa.

---

## 🆕 AGREGAR UN NUEVO PROGRAMA (Ej: Mecatrónica)

### Opción A: Sin datos
```sql
INSERT INTO programa_estudio (nombre, cuatrimestres, subfijo) 
VALUES ('Ingeniería en Mecatrónica', 10, 'mecatronica');
```

✅ Listo, aparecerá en la app automáticamente.

### Opción B: Con datos generados
```powershell
# Crear programa primero:
# (Ejecutar SQL arriba)

# Luego ejecutar Python:
cd C:\xampp\htdocs\gestion_academica
python 02_poblar_base_datos.py
```

---

## 🧪 PRUEBAS RÁPIDAS

### Ver programas creados:
```sql
SELECT * FROM programa_estudio;
```

### Ver emails con cada subfijo:
```sql
-- Docentes de Software:
SELECT email FROM docente WHERE email LIKE '%software%' LIMIT 3;

-- Docentes de Mecatrónica:
SELECT email FROM docente WHERE email LIKE '%mecatronica%' LIMIT 3;
```

### Ver códigos de asignaturas:
```sql
-- Software:
SELECT codigo FROM asignaturas WHERE codigo LIKE 'SOF%' LIMIT 3;

-- Mecatrónica:
SELECT codigo FROM asignaturas WHERE codigo LIKE 'MEC%' LIMIT 3;
```

---

## ✅ CHECKLIST FINAL

- [ ] Ejecuté el SQL de actualización
- [ ] Verifiqué que `subfijo` existe en tabla
- [ ] Probé crear un programa nuevo (opcional)
- [ ] Verifiqué que los emails tienen el subfijo correcto
- [ ] Verifiqué que los códigos de asignaturas usan el prefijo correcto
- [ ] Abrí la app y seleccioné un programa
- [ ] Hice clic en "Crear Curso Completo"
- [ ] Todo funciona ✅

---

## 🆘 PROBLEMAS COMUNES

### Error: "Duplicate entry"
```
Problema: Ya existe un subfijo igual
Solución: Usar un subfijo diferente o cambiar el existente
```

### Error: "Unknown column 'subfijo'"
```
Problema: No ejecutaste el SQL
Solución: Ir a PhpMyAdmin y ejecutar el SQL de actualización
```

### Los emails siguen siendo `@software`
```
Problema: Antigua base de datos en caché
Solución: 
1. Limpiar cache navegador (Ctrl+F5)
2. O repoblar BD: python 02_poblar_base_datos.py
```

### La app no muestra el nuevo programa
```
Problema: Base de datos no actualizada
Solución: Recargar página (F5) o reiniciar servidor
```

---

## 📞 COMANDO RÁPIDO (CLI MySQL)

Si prefieres usar comando directo en PowerShell:

```powershell
# Windows PowerShell:
mysql -u root -p -D gestion_academica --execute="
ALTER TABLE programa_estudio ADD COLUMN subfijo VARCHAR(30) UNIQUE NOT NULL DEFAULT 'software';
CREATE INDEX idx_programa_subfijo ON programa_estudio(subfijo);
UPDATE programa_estudio SET subfijo = 'software' WHERE nombre = 'Ingeniería en Software';
SELECT * FROM programa_estudio;
"
```

Cuando pida contraseña, escribe: `lagartija`

---

## 🎉 ¡ÉXITO!

Tu sistema ahora soporta **múltiples programas de estudio** con subfijos dinámicos.

**Próximos pasos:**
1. Abre la app: http://localhost/gestion_academica/public/
2. Selecciona un programa
3. Selecciona un cuatrimestre
4. Haz clic en "Crear Curso Completo"
5. Verifica en Moodle: http://localhost/moodle
