import mysql.connector
import random
import re

# Configuración de conexión
config = {
    'host': 'localhost',
    'user': 'root',
    'password': 'lagartija',  # CAMBIA ESTO
    'database': 'gestion_academica'
}

# Listas de nombres para generar datos aleatorios
nombres = ['Juan', 'María', 'Pedro', 'Ana', 'Luis', 'Carmen', 'José', 'Laura', 'Carlos', 'Elena',
           'Miguel', 'Isabel', 'Antonio', 'Rosa', 'Francisco', 'Patricia', 'Manuel', 'Lucía',
           'David', 'Marta', 'Javier', 'Sara', 'Daniel', 'Paula', 'Alejandro', 'Sofía',
           'Rafael', 'Julia', 'Fernando', 'Andrea', 'Ricardo', 'Cristina', 'Alberto', 'Beatriz',
           'Sergio', 'Natalia', 'Raúl', 'Claudia', 'Jorge', 'Gabriela', 'Oscar', 'Daniela']

apellidos = ['García', 'Rodríguez', 'Martínez', 'López', 'González', 'Hernández', 'Pérez', 'Sánchez', 
             'Ramírez', 'Torres', 'Flores', 'Rivera', 'Gómez', 'Díaz', 'Cruz', 'Morales',
             'Reyes', 'Jiménez', 'Ruiz', 'Álvarez', 'Castillo', 'Ortiz', 'Romero', 'Mendoza',
             'Vargas', 'Ramos', 'Castro', 'Herrera', 'Medina', 'Aguilar', 'Guzmán', 'Chávez']

# Materias por cuatrimestre para Ingeniería en Software
materias_por_cuatrimestre = {
    1: ['Fundamentos de Programación', 'Matemáticas I', 'Introducción a la Ingeniería', 'Metodología de la Investigación', 'Inglés I', 'Desarrollo Humano', 'Física I'],
    2: ['Programación Orientada a Objetos', 'Matemáticas II', 'Estructura de Datos', 'Probabilidad y Estadística', 'Inglés II', 'Administración', 'Física II'],
    3: ['Base de Datos', 'Matemáticas III', 'Análisis y Diseño de Algoritmos', 'Redes de Computadoras', 'Inglés III', 'Contabilidad Financiera', 'Álgebra Lineal'],
    4: ['Ingeniería de Software I', 'Matemáticas Discretas', 'Sistemas Operativos', 'Desarrollo Web', 'Inglés IV', 'Derecho Informático', 'Arquitectura de Software'],
    5: ['Ingeniería de Software II', 'Programación Concurrente', 'Administración de Base de Datos', 'Seguridad Informática', 'Inglés V', 'Gestión de Proyectos', 'Patrones de Diseño'],
    6: ['Calidad de Software', 'Desarrollo Móvil', 'Inteligencia Artificial', 'Cloud Computing', 'Inglés VI', 'Emprendimiento', 'Testing y QA'],
    7: ['Arquitectura Empresarial', 'DevOps', 'Machine Learning', 'Metodologías Ágiles', 'Inglés VII', 'Ética Profesional', 'Big Data'],
    8: ['Sistemas Distribuidos', 'Blockchain', 'Minería de Datos', 'IoT', 'Inglés VIII', 'Gestión Empresarial', 'Microservicios'],
    9: ['Proyecto Integrador I', 'Tópicos Avanzados en Software', 'Ciberseguridad Avanzada', 'Auditoría de Software', 'Inglés IX', 'Liderazgo', 'Investigación Aplicada'],
    10: ['Proyecto Integrador II', 'Práctica Profesional', 'Innovación y Tecnología', 'Consultoría en Software', 'Inglés X', 'Seminario de Titulación', 'Gestión del Cambio']
}

def generar_nombre_unico():
    """Genera un nombre único"""
    nombre = random.choice(nombres)
    apellido1 = random.choice(apellidos)
    apellido2 = random.choice(apellidos)
    return f"{nombre} {apellido1} {apellido2}"

def generar_email_unico(nombre, tipo='alumno', matricula=None, emails_existentes=set(), subfijo='software'):
    """Genera un email único sin duplicados según el subfijo del programa"""
    nombre_limpio = nombre.lower().replace(' ', '.')
    # Eliminar acentos
    acentos = {'á':'a', 'é':'e', 'í':'i', 'ó':'o', 'ú':'u', 'ñ':'n', 'Á':'A', 'É':'E', 'Í':'I', 'Ó':'O', 'Ú':'U', 'Ñ':'N'}
    for acento, sin_acento in acentos.items():
        nombre_limpio = nombre_limpio.replace(acento, sin_acento)
    
    # Usar el subfijo del programa en el dominio
    if tipo == 'alumno':
        base_email = f"{nombre_limpio}.{matricula}@alumnos.{subfijo}.edu.mx"
    else:
        base_email = f"{nombre_limpio}@docentes.{subfijo}.edu.mx"
    
    # Si el email ya existe, agregar un número aleatorio
    email = base_email
    contador = 1
    while email in emails_existentes:
        if tipo == 'alumno':
            email = f"{nombre_limpio}.{matricula}.{contador}@alumnos.{subfijo}.edu.mx"
        else:
            email = f"{nombre_limpio}.{contador}@docentes.{subfijo}.edu.mx"
        contador += 1
    
    emails_existentes.add(email)
    return email

def generar_matricula_valida(cuatrimestre, matriculas_existentes=set()):
    """
    Genera una matrícula válida según la expresión regular:
    (09|1[0-9]|2[0-3])[1|3][0-9][0-9][1-9]
    
    Formato: AAPPCCV
    - AA: Año de ingreso (09-23)
    - PP: Periodo (1 o 3)
    - CC: Consecutivo (00-99)
    - V: Verificador (1-9)
    
    El año se calcula según el cuatrimestre:
    - Cuatrimestre 1: Año 2023 (23)
    - Cuatrimestre 3: Año 2022 (22)
    - Cuatrimestre 5: Año 2021 (21)
    - Cuatrimestre 7: Año 2020 (20)
    - Cuatrimestre 9: Año 2019 (19)
    """
    # Mapeo de cuatrimestre a año de ingreso
    cuatrimestre_a_anio = {
        1: 23,  # 2023
        3: 22,  # 2022
        5: 21,  # 2021
        7: 20,  # 2020
        9: 19   # 2019
    }
    
    anio = cuatrimestre_a_anio.get(cuatrimestre, 23)
    periodo = random.choice([1, 3])  # 1 = Enero, 3 = Septiembre
    
    intentos = 0
    max_intentos = 1000
    
    while intentos < max_intentos:
        consecutivo = random.randint(0, 99)
        verificador = random.randint(1, 9)
        
        matricula = f"{anio:02d}{periodo}{consecutivo:02d}{verificador}"
        
        # Verificar que cumple con la expresión regular
        patron = r"^(09|1[0-9]|2[0-3])[13][0-9][0-9][1-9]$"
        if re.match(patron, matricula) and matricula not in matriculas_existentes:
            matriculas_existentes.add(matricula)
            return matricula
        
        intentos += 1
    
    raise Exception("No se pudo generar una matrícula válida después de 1000 intentos")

print("🚀 Iniciando población de base de datos...")
print("📘 Programa: Ingeniería en Software")
print("🎫 Formato de matrícula: (09|1[0-9]|2[0-3])[1|3][0-9][0-9][1-9]")
print()

try:
    conn = mysql.connector.connect(**config)
    cursor = conn.cursor()
    
    # Sets para controlar duplicados
    emails_existentes = set()
    matriculas_existentes = set()
    
    # 1. INSERTAR PROGRAMA DE ESTUDIO
    print("📚 Insertando programa de estudio...")
    subfijo = 'software'
    cursor.execute("""
        INSERT INTO programa_estudio (nombre, cuatrimestres, subfijo) 
        VALUES ('Ingeniería en Software', 10, %s)
    """, (subfijo,))
    programa_id = cursor.lastrowid
    print(f"✅ Programa 'Ingeniería en Software' (subfijo: {subfijo}) creado con ID: {programa_id}")
    
    # 2. INSERTAR ASIGNATURAS (70 asignaturas: 7 por cuatrimestre)
    print("\n📖 Insertando 70 asignaturas...")
    asignaturas_ids = {}
    contador = 1
    
    # Generar código de programa basado en subfijo
    codigo_prog = subfijo[:3].upper()  # 'SOF' para software, 'MEC' para mecatronica
    
    for cuatrimestre in range(1, 11):
        asignaturas_ids[cuatrimestre] = []
        for materia in materias_por_cuatrimestre[cuatrimestre]:
            codigo = f"{codigo_prog}-{cuatrimestre:02d}-{contador:03d}"
            cursor.execute("""
                INSERT INTO asignaturas (nombre, cuatrimestre, programa_id, codigo)
                VALUES (%s, %s, %s, %s)
            """, (materia, cuatrimestre, programa_id, codigo))
            asignaturas_ids[cuatrimestre].append(cursor.lastrowid)
            contador += 1
    
    print(f"✅ 70 asignaturas creadas (con prefijo {codigo_prog})")
    
    # 3. INSERTAR 35 DOCENTES (CON EMAILS ÚNICOS Y SUBFIJO)
    print("\n👨‍🏫 Insertando 35 docentes...")
    docentes_ids = []
    
    for i in range(1, 36):
        nombre = generar_nombre_unico()
        email = generar_email_unico(nombre, 'docente', None, emails_existentes, subfijo)
        
        cursor.execute("""
            INSERT INTO docente (nombre, email)
            VALUES (%s, %s)
        """, (nombre, email))
        docentes_ids.append(cursor.lastrowid)
        
        if i % 5 == 0:
            print(f"   {i}/35 docentes creados...")
    
    print(f"✅ 35 docentes creados")
    
    # 4. ASIGNAR ASIGNATURAS A DOCENTES (cuatrimestres impares: 1, 3, 5, 7, 9)
    print("\n🔗 Asignando asignaturas a docentes...")
    cuatrimestres_impares = [1, 3, 5, 7, 9]
    asignaciones_count = 0
    
    for cuatrimestre in cuatrimestres_impares:
        asignaturas_cuatrimestre = asignaturas_ids[cuatrimestre]
        for asignatura_id in asignaturas_cuatrimestre:
            docente_id = random.choice(docentes_ids)
            try:
                cursor.execute("""
                    INSERT INTO docente_asignaturas (docente_id, asignatura_id)
                    VALUES (%s, %s)
                """, (docente_id, asignatura_id))
                asignaciones_count += 1
            except mysql.connector.IntegrityError:
                pass
    
    print(f"✅ {asignaciones_count} asignaciones creadas")
    
    # 5. CREAR GRUPOS (1 grupo por asignatura de cuatrimestres impares)
    # Total: 7 asignaturas × 5 cuatrimestres impares = 35 grupos
    # Con 175 alumnos por cuatrimestre y 35 grupos = 5 alumnos por grupo
    # O mejor: 7 asignaturas × 5 cuatrimestres = 35 grupos × 5 alumnos c/u
    # Pero para tener 25 alumnos/grupo necesitamos solo 7 grupos/cuatrimestre
    print("\n👥 Creando grupos...")
    grupos_ids = {}
    
    for cuatrimestre in cuatrimestres_impares:
        grupos_ids[cuatrimestre] = []
        asignaturas_cuatrimestre = asignaturas_ids[cuatrimestre]
        
        for asignatura_id in asignaturas_cuatrimestre:
            cursor.execute("""
                SELECT docente_id FROM docente_asignaturas 
                WHERE asignatura_id = %s LIMIT 1
            """, (asignatura_id,))
            result = cursor.fetchone()
            docente_id = result[0] if result else random.choice(docentes_ids)
            
            # SOLO crear UN grupo por asignatura (no 5)
            nombre_grupo = f"{cuatrimestre}-A"
            cursor.execute("""
                INSERT INTO grupos (nombre, asignatura_id, docente_id, cuatrimestre)
                VALUES (%s, %s, %s, %s)
            """, (nombre_grupo, asignatura_id, docente_id, cuatrimestre))
            grupos_ids[cuatrimestre].append(cursor.lastrowid)
    
    print(f"✅ Grupos creados (7 grupos × 5 cuatrimestres = 35 grupos)")
    
    # 6. INSERTAR 875 ALUMNOS CON MATRÍCULAS VÁLIDAS
    print("\n🎓 Insertando 875 alumnos con matrículas válidas...")
    alumnos_por_cuatrimestre = {}
    
    for cuatrimestre in cuatrimestres_impares:
        alumnos_por_cuatrimestre[cuatrimestre] = []
        print(f"   📋 Cuatrimestre {cuatrimestre}:")
        
        for i in range(175):
            nombre = generar_nombre_unico()
            matricula = generar_matricula_valida(cuatrimestre, matriculas_existentes)
            email = generar_email_unico(nombre, 'alumno', matricula, emails_existentes, subfijo)
            
            cursor.execute("""
                INSERT INTO alumno (nombre, matricula, cuatrimestre, email, programa_id)
                VALUES (%s, %s, %s, %s, %s)
            """, (nombre, matricula, cuatrimestre, email, programa_id))
            alumnos_por_cuatrimestre[cuatrimestre].append(cursor.lastrowid)
            
            if (i + 1) % 25 == 0:
                print(f"      ✓ {i + 1}/175 alumnos (Última matrícula: {matricula})")
    
    print(f"✅ 875 alumnos creados")
    
    # 7. MATRICULAR ALUMNOS EN GRUPOS (25 alumnos por grupo)
    print("\n📝 Matriculando alumnos en grupos...")
    
    matriculaciones_totales = 0
    for cuatrimestre in cuatrimestres_impares:
        alumnos = alumnos_por_cuatrimestre[cuatrimestre].copy()
        random.shuffle(alumnos)
        
        cursor.execute("""
            SELECT id FROM grupos WHERE cuatrimestre = %s ORDER BY id
        """, (cuatrimestre,))
        grupos_cuatrimestre = [row[0] for row in cursor.fetchall()]
        
        print(f"   Cuatrimestre {cuatrimestre}: {len(alumnos)} alumnos, {len(grupos_cuatrimestre)} grupos...")
        
        # Distribuir EXACTAMENTE 25 alumnos por grupo
        alumno_idx = 0
        for grupo_id in grupos_cuatrimestre:
            # Obtener exactamente 25 alumnos para este grupo
            alumnos_grupo = []
            for i in range(25):
                if alumno_idx < len(alumnos):
                    alumnos_grupo.append(alumnos[alumno_idx])
                    alumno_idx += 1
            
            # Matricular los 25 alumnos
            for alumno_id in alumnos_grupo:
                cursor.execute("""
                    INSERT INTO grupo_alumnos (grupo_id, alumno_id)
                    VALUES (%s, %s)
                """, (grupo_id, alumno_id))
                matriculaciones_totales += 1
        
        print(f"   ✓ {alumno_idx} alumnos matriculados en {len(grupos_cuatrimestre)} grupos")
    
    print(f"✅ Alumnos matriculados en grupos")
    
    # COMMIT
    conn.commit()
    
    print("\n" + "="*70)
    print("✨ BASE DE DATOS POBLADA EXITOSAMENTE ✨")
    print("="*70)
    
    # Mostrar resumen
    cursor.execute("SELECT COUNT(*) FROM programa_estudio")
    print(f"\n📚 Programas de estudio: {cursor.fetchone()[0]}")
    
    cursor.execute("SELECT nombre FROM programa_estudio")
    print(f"   → {cursor.fetchone()[0]}")
    
    cursor.execute("SELECT COUNT(*) FROM asignaturas")
    print(f"\n📖 Asignaturas: {cursor.fetchone()[0]}")
    
    cursor.execute("SELECT COUNT(*) FROM docente")
    print(f"👨‍🏫 Docentes: {cursor.fetchone()[0]}")
    
    cursor.execute("SELECT COUNT(*) FROM grupos")
    print(f"👥 Grupos: {cursor.fetchone()[0]}")
    
    cursor.execute("SELECT COUNT(*) FROM alumno")
    print(f"🎓 Alumnos: {cursor.fetchone()[0]}")
    
    # Mostrar ejemplos de matrículas por cuatrimestre
    print(f"\n🎫 Ejemplos de matrículas generadas:")
    for cuatrimestre in cuatrimestres_impares:
        cursor.execute("""
            SELECT matricula FROM alumno 
            WHERE cuatrimestre = %s 
            LIMIT 3
        """, (cuatrimestre,))
        matriculas = [row[0] for row in cursor.fetchall()]
        print(f"   Cuatrimestre {cuatrimestre}: {', '.join(matriculas)}")
    
    cursor.execute("SELECT COUNT(*) FROM grupo_alumnos")
    total_matriculaciones = cursor.fetchone()[0]
    print(f"\n📝 Matriculaciones: {total_matriculaciones}")
    print(f"   Estructura: 35 grupos × 25 alumnos/grupo = 875 matriculaciones")
    print(f"   Estado: {'✅ CORRECTO' if total_matriculaciones == 875 else '❌ INCOMPLETO'}")
    
    # Verificar distribución por grupo (simpler query)
    cursor.execute("SELECT COUNT(*) as grupos_con_alumnos FROM (SELECT DISTINCT grupo_id FROM grupo_alumnos) t")
    grupos_con = cursor.fetchone()[0]
    
    cursor.execute("""
        SELECT 
            COUNT(*) as alumnos_total,
            ROUND(COUNT(*) / COUNT(DISTINCT grupo_id), 1) as promedio_por_grupo
        FROM grupo_alumnos
    """)
    stats = cursor.fetchone()
    if stats:
        print(f"\n📊 Distribución:")
        print(f"   Grupos con alumnos: {grupos_con}/35")
        print(f"   Promedio alumnos/grupo: {stats[1]}")
    
    print("\n" + "="*70)
    print("✅ TODO LISTO PARA USAR")
    print("="*70)
    
except mysql.connector.Error as err:
    print(f"\n❌ Error de MySQL: {err}")
    conn.rollback()
except Exception as e:
    print(f"\n❌ Error: {e}")
    conn.rollback()
finally:
    cursor.close()
    conn.close()
    print("\n🔒 Conexión cerrada")