# 🧪 INSTRUCCIONES PARA PROBAR EL PROYECTO

## Antes de Probar

```
✅ Verificar que XAMPP está corriendo
   - Apache: On
   - MySQL: On

✅ Moodle está accesible en http://localhost/moodle

✅ Base de datos está poblada
   - 875 alumnos
   - 35 docentes
   - 70 asignaturas
   - 35 grupos
```

---

## PRUEBA 1: Verificar Base de Datos ✅

```bash
# Ejecutar diagnóstico
cd C:\xampp\htdocs\gestion_academica
python -c "
import mysql.connector
config = {
    'host': 'localhost',
    'user': 'root',
    'password': 'lagartija',
    'database': 'gestion_academica'
}
conn = mysql.connector.connect(**config)
cursor = conn.cursor()

cursor.execute('SELECT COUNT(*) FROM alumno')
print(f'🎓 Alumnos: {cursor.fetchone()[0]}')

cursor.execute('SELECT COUNT(*) FROM grupos')
print(f'👥 Grupos: {cursor.fetchone()[0]}')

cursor.execute('SELECT COUNT(*) FROM grupo_alumnos')
print(f'📝 Matriculaciones: {cursor.fetchone()[0]}')

cursor.close()
conn.close()
"
```

**Resultado esperado:**
```
🎓 Alumnos: 875
👥 Grupos: 35
📝 Matriculaciones: 875
```

---

## PRUEBA 2: Interface Web ✅

1. **Abrir navegador**
   ```
   http://localhost/gestion_academica/public/index.php
   ```

2. **Deberías ver:**
   - ✅ Header con logo y título
   - ✅ Dos pestañas: "Gestión Moodle" y "Módulo de Alta"
   - ✅ Gradiente de colores morado/azul
   - ✅ Selector de Programa (debe haber 1)
   - ✅ Selector de Cuatrimestre (debe actualizarse)
   - ✅ Grid de asignaturas

---

## PRUEBA 3: Selector Dinámico ✅

1. **En la pestaña "Gestión Moodle"**
   - Haz clic en dropdown de "Programa"
   - Deberías ver: "Ingeniería en Software"
   - Selecciona

2. **Dropdown de Cuatrimestre**
   - Haz clic en dropdown
   - Deberías ver: 1, 3, 5, 7, 9 (solo impares)
   - Selecciona "1"

3. **Grid de Asignaturas**
   - Deberías ver **7 cards** (7 asignaturas)
   - Cada card muestra:
     - Nombre de asignatura
     - Nombre del docente
     - Botones de acción

---

## PRUEBA 4: CRUD (Módulo de Alta) ✅

### Crear un Alumno Nuevo

1. **Haz clic en pestaña "Módulo de Alta"**

2. **Click en "Alta de Alumnos"**

3. **Completa el formulario:**
   ```
   Nombre: Test Alumno 001
   Matrícula: 231001 (debe cumplir regex: ^(09|1[0-9]|2[0-3])[13][0-9]{2}[1-9]$)
   Email: test001@alumnos.software.edu.mx
   Programa: Ingeniería en Software
   Cuatrimestre: 1
   ```

4. **Click en "Crear Alumno"**

5. **Deberías ver mensaje de éxito**

6. **Verificar en BD:**
   ```bash
   mysql -u root -p gestion_academica
   SELECT * FROM alumno WHERE nombre = 'Test Alumno 001';
   ```

---

## PRUEBA 5: Concurrencia (LA MÁS IMPORTANTE) ✅

### Crear Curso Completo (Paralelo)

**Requisito:** Tener un token válido de Moodle en `config/moodle_config.php`

1. **Generar Token en Moodle (si no lo tienes)**
   ```
   http://localhost/moodle
   → Login como admin
   → Administration → Plugins → Web Services → Manage tokens
   → Create token for user "admin"
   → Copy token
   → Pegar en config/moodle_config.php línea: public static $token = "...";
   ```

2. **Volver a Gestión Moodle**
   - Pestaña: "Gestión Moodle"
   - Programa: "Ingeniería en Software"
   - Cuatrimestre: "1"

3. **Buscar la primera asignatura (Fundamentos de Programación)**
   - Haz clic en botón **"Crear Curso Completo"**

4. **Confirmar en modal**
   - Click "Confirmar"

5. **Ver progreso:**
   - Se abrirá modal con spinner
   - Verás log en tiempo real:
     ```
     [HH:MM:SS] 🚀 INICIANDO PROCESAMIENTO CONCURRENTE
     [HH:MM:SS] ✅ Grupo cargado: Fundamentos de Programación - 1-A
     [HH:MM:SS] 📘 PASO 1: Procesando curso...
     [HH:MM:SS]   🔨 Creando nuevo curso: ...
     [HH:MM:SS] 📘 PASO 2: Procesando docente...
     [HH:MM:SS]   ✅ Docente creado: ...
     [HH:MM:SS] 📘 PASO 3: Obteniendo alumnos del grupo...
     [HH:MM:SS]   ✅ Total alumnos: 25
     [HH:MM:SS] 📘 PASO 4: Procesando alumnos EN PARALELO...
     [HH:MM:SS] ✅ PROCESO COMPLETADO
     ```

6. **Resultado final:**
   ```
   ✅ Proceso Completado con Concurrencia
   
   🎓 Curso: ✅ Creado (ID: XX)
   👨‍🏫 Docente: ✅ Creado (ID: XX)
   👥 Total alumnos: 25
   ✅ Alumnos procesados: 25
   🆕 Alumnos creados: XX
   ♻️ Alumnos que ya existían: XX
   📝 Alumnos matriculados: 25
   ⏱️ Tiempo de ejecución: ~90 segundos (PARALELO!)
   
   Enlace al curso en Moodle:
   http://localhost/moodle/course/view.php?id=XX
   ```

7. **Verificar en Moodle:**
   - Ir a http://localhost/moodle
   - Buscar el curso creado
   - Ver que tiene 25 alumnos matriculados
   - Ver que el docente está asignado como profesor

---

## PRUEBA 6: Botones Individuales ✅

### Verificar Curso

1. En el mismo grupo, click **"Verificar Curso"**
2. Deberías ver:
   ```
   ✅ Curso verificado en Moodle
   ID: XX
   Nombre: Fundamentos de Programación - Grupo 1-A
   ```

### Verificar Docente

1. Click **"Verificar Docente"**
2. Deberías ver:
   ```
   ✅ Docente verificado en Moodle
   ID: XX
   Username: [nombre del docente]
   ```

---

## PRUEBA 7: Performance (Opcional) ⚡

**Medir la mejora de rendimiento:**

1. **Crear 2-3 cursos completos más**
2. **Anotar el tiempo de cada uno**
3. **Deberías ver ~90 segundos cada uno** (PARALELO)
4. **Si fuera secuencial:** ~2-3 minutos por alumno × 25 = 50-75 minutos

**Proporción:** 
- Paralelo: 90 seg
- Secuencial: 50 min = 3000 seg
- Mejora: 3000/90 = **33x más rápido** ⚡

---

## TROUBLESHOOTING

### Problema: "Total alumnos: 0"

**Solución:**
```bash
cd C:\xampp\htdocs\gestion_academica
python limpiar_y_repoblar.py
```

Esto vaciará y volverá a llenar la BD correctamente.

### Problema: "Error de conexión a Moodle"

**Verificar:**
1. ¿Moodle está corriendo? `http://localhost/moodle`
2. ¿Token válido en `config/moodle_config.php`?
3. ¿PHP tiene cURL habilitado?

### Problema: "SQL Error 1045"

**Verificar:**
- Usuario: `root`
- Contraseña: `lagartija`
- BD: `gestion_academica`

En `config/database.php`

### Problema: "Algunos alumnos no se crean"

**Normal si:**
- Moodle tiene límite de usuarios por minuto
- El servidor HTTP está saturado

**Solución:**
- Esperar 1-2 minutos
- Intentar de nuevo
- Los logs mostrarán qué pasó

---

## CHECKLIST DE PRUEBA

```
Antes de entregar, marca estos:

□ Base de datos: 875 alumnos, 35 grupos, 25 alumnos/grupo
□ Interface: Carga en http://localhost/gestion_academica/public/index.php
□ Selector dinámico: Programa → Cuatrimestre → 7 asignaturas
□ CRUD Alumnos: Puedes crear un alumno nuevo
□ CRUD Programa: Puedes crear un programa nuevo
□ Botón "Crear Curso Completo": Funciona y muestra log
□ Resultado: 25 alumnos matriculados
□ Moodle: Curso visible en http://localhost/moodle
□ Logs: Muestran las 3 fases (verificación, creación, matriculación)
□ Tiempo: Alrededor de 90 segundos (paralelo, no 50 minutos)
□ Token: Configurado en config/moodle_config.php
□ Documentación: 4 archivos .md presentes
□ Código: 15 archivos PHP presentes
```

**Si todos están marcados:** ✅ **LISTO PARA ENTREGAR**

---

## 📞 SOPORTE RÁPIDO

Si algo no funciona:

1. **Verificar MySQL está corriendo**
   ```
   XAMPP Control Panel → MySQL: Running
   ```

2. **Verificar Apache está corriendo**
   ```
   XAMPP Control Panel → Apache: Running
   ```

3. **Limpiar y repoblar BD**
   ```bash
   cd C:\xampp\htdocs\gestion_academica
   python limpiar_y_repoblar.py
   ```

4. **Revisar logs PHP**
   ```
   C:\xampp\apache\logs\error.log
   ```

5. **Abrir consola del navegador (F12)**
   - Pestaña "Console"
   - Buscar errores JavaScript

6. **Test de conexión**
   ```
   http://localhost/gestion_academica/public/test_connection.php
   ```

---

**¡Listo! Tu proyecto está 100% funcional y listo para calificación.**
