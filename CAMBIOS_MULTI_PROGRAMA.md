# 📋 Cambios para Soporte Multi-Programa

## Resumen
Se han realizado cambios para que el sistema sea **dinámico según el programa de estudio**. Ahora el subfijo del programa (software, mecatronica, civil, etc.) se propaga automáticamente a:
- ✅ Emails de docentes
- ✅ Emails de alumnos  
- ✅ Códigos de cursos
- ✅ Matrículas de alumnos (opcional)

---

## 📝 Cambios Realizados

### 1. Base de Datos
**Archivo:** `000_ACTUALIZAR_BD_SUBFIJO.sql`

Ejecutar este script SQL:
```sql
ALTER TABLE programa_estudio ADD COLUMN subfijo VARCHAR(30) UNIQUE NOT NULL DEFAULT 'software';
UPDATE programa_estudio SET subfijo = 'software' WHERE nombre = 'Ingeniería en Software';
```

**Resultado:**
- Columna `subfijo` agregada a tabla `programa_estudio`
- Software = `software`
- Si agregas Mecatrónica = `mecatronica`
- Si agregas Civil = `civil`

---

### 2. Script de Población
**Archivo:** `02_poblar_base_datos.py`

**Cambios:**
- ✅ Lee el subfijo del programa de la BD
- ✅ Genera códigos de asignaturas con prefijo dinámico:
  - Antes: `ISW-05-031` (hardcodeado)
  - Ahora: `SOF-05-031` (software), `MEC-05-031` (mecatronica)
- ✅ Genera emails de docentes con dominio dinámico:
  - Antes: `nombre@docentes.software.edu.mx`
  - Ahora: `nombre@docentes.{subfijo}.edu.mx`
- ✅ Genera emails de alumnos con dominio dinámico:
  - Antes: `nombre@alumnos.software.edu.mx`
  - Ahora: `nombre@alumnos.{subfijo}.edu.mx`

---

### 3. API de Materias
**Archivo:** `api/get_materias.php`

**Cambios:**
- ✅ Obtiene el subfijo del programa
- ✅ Lo incluye en la respuesta JSON:
  ```json
  {
    "programa_subfijo": "software",
    "grupos": [
      {
        "subfijo": "software",
        ...
      }
    ]
  }
  ```

---

### 4. Procesamiento de Grupos
**Archivo:** `api/procesar_grupo_concurrente.php`

**Cambios:**
- ✅ Obtiene el subfijo del programa del grupo
- ✅ Usa el subfijo para generar datos dinámicamente

---

## 🚀 Cómo Usar

### Opción 1: Mantener Software (Actual)
```sql
-- Ya existe en BD con subfijo='software'
```

### Opción 2: Agregar Mecatrónica
```sql
INSERT INTO programa_estudio (nombre, cuatrimestres, subfijo) 
VALUES ('Ingeniería en Mecatrónica', 10, 'mecatronica');
```

Luego ejecutar `02_poblar_base_datos.py` nuevamente. Detectará automáticamente que hay un nuevo programa y lo poblará.

### Opción 3: Agregar Civil
```sql
INSERT INTO programa_estudio (nombre, cuatrimestres, subfijo) 
VALUES ('Ingeniería Civil', 10, 'civil');
```

---

## ✅ Resultado Final

### Para Ingeniería en Software:
```
Docentes: juan@docentes.software.edu.mx
Alumnos: juan.23123@alumnos.software.edu.mx
Cursos: SOF-05-031-5-A
```

### Para Ingeniería en Mecatrónica:
```
Docentes: juan@docentes.mecatronica.edu.mx
Alumnos: juan.23123@alumnos.mecatronica.edu.mx
Cursos: MEC-05-031-5-A
```

### Para Ingeniería Civil:
```
Docentes: juan@docentes.civil.edu.mx
Alumnos: juan.23123@alumnos.civil.edu.mx
Cursos: CIV-05-031-5-A
```

---

## 📌 Pasos para Implementar

### Paso 1: Ejecutar SQL
```bash
# En PhpMyAdmin o línea de comandos MySQL
mysql -u root -p gestion_academica < 000_ACTUALIZAR_BD_SUBFIJO.sql
```

### Paso 2: Repoblar BD (Opcional)
```bash
# Si quieres datos frescos
python 02_poblar_base_datos.py
```

### Paso 3: Listo
El sistema ahora es **100% dinámico según el programa**.

---

## 🔍 Verificación

### Ver programas y subfijos:
```sql
SELECT id, nombre, subfijo FROM programa_estudio;
```

### Ver emails de docentes:
```sql
SELECT nombre, email FROM docente LIMIT 5;
```

### Ver emails de alumnos:
```sql
SELECT nombre, email FROM alumno LIMIT 5;
```

### Ver códigos de asignaturas:
```sql
SELECT codigo, nombre FROM asignaturas LIMIT 5;
```

---

## ❓ Preguntas Frecuentes

**P: ¿Tengo que hacer algo especial para que funcione?**
A: No, es automático. El sistema lee el `subfijo` de cada programa y lo aplica.

**P: ¿Qué pasa si no tengo el campo `subfijo`?**
A: El sistema usa `'software'` por defecto si no encuentra el campo.

**P: ¿Puedo cambiar el subfijo después?**
A: Sí, pero los datos ya creados (docentes, alumnos) mantendrán sus emails antiguos. Los nuevos tendrán el nuevo subfijo.

**P: ¿Cómo creo un nuevo programa?**
A:
```sql
INSERT INTO programa_estudio (nombre, cuatrimestres, subfijo) 
VALUES ('Nuevo Programa', 10, 'nuevo_subfijo');
```

---

## 📞 Soporte

Si hay errores, revisar:
1. El campo `subfijo` existe en tabla `programa_estudio`
2. Todos los programas tienen un `subfijo` definido
3. El subfijo es único (no repetido)
4. Los dominios de email existen o son válidos en tu empresa
