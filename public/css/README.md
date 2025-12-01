# Estilos CSS - Gestión Académica

## Descripción
Esta carpeta contiene los estilos CSS organizados por módulo para mantener el código limpio y mantenible.

## Archivos

### `formularios.css`
Estilos compartidos para todos los formularios de alta de datos:
- **Archivos que la utilizan:**
  - `alta_docentes.php` - Formulario de registro de docentes
  - `alta_alumnos.php` - Formulario de registro de alumnos
  - `alta_asignaturas.php` - Formulario de registro de asignaturas
  - `alta_programa.php` - Formulario de registro de programas
  - `alta_grupos.php` - Formulario de registro de grupos

- **Componentes:**
  - `.container-custom` - Contenedor principal con sombra y esquinas redondeadas
  - `.header-custom` - Encabezado con gradiente
  - `.btn-custom` - Botones personalizados con gradiente
  - `.card`, `.form-control`, `.form-label` - Elementos de formulario estilizados
  - `.alert` - Alertas personalizadas
  - Estilos responsivos para dispositivos móviles

### `index.css`
Estilos específicos para la página principal (dashboard):
- **Archivo:** `index.php` - Página de inicio con tabs y gestión de programas

- **Componentes:**
  - `.main-card` - Tarjeta principal con animación de entrada
  - `.card-header-custom` - Encabezado con gradiente y animación
  - `.nav-tabs`, `.nav-link`, `.nav-link.active` - Tabs personalizadas
  - `.materia-card` - Tarjetas para mostrar materias
  - `.loading` - Indicador de carga con spinner
  - `.badge-custom` - Insignias personalizadas
  - Animaciones: `slideIn`, `fadeIn`
  - Formularios y selects personalizados

### `test.css`
Estilos para páginas de prueba y diagnóstico:
- **Archivo:** `test_connection.php` - Prueba de conexiones a BD y Moodle

- **Componentes:**
  - `.test-card` - Tarjeta para mostrar resultados de pruebas
  - `.success`, `.error` - Estados de resultados
  - `.info-box` - Cajas informativas con bordes de color

## Guía de Colores

### Paleta Principal
- **Gradiente Principal:** `#667eea` (azul) a `#764ba2` (púrpura)
- **Blanco:** `#ffffff` - Fondo de tarjetas
- **Gris Claro:** `#f8f9fa` - Fondos alternativos
- **Gris Oscuro:** `#333` - Texto principal
- **Éxito:** `#28a745` (verde)
- **Error:** `#dc3545` (rojo)
- **Info:** `#007bff` (azul celeste)
- **Advertencia:** `#ffc107` (amarillo)

## Características Comunes

### Sombras y Bordes
- Sombra suave: `0 2px 8px rgba(0,0,0,0.1)`
- Sombra media: `0 10px 30px rgba(0,0,0,0.2)`
- Sombra fuerte: `0 20px 60px rgba(0,0,0,0.3)`
- Border Radius estándar: `10px` a `15px`

### Transiciones
- Transición estándar: `all 0.3s ease`
- Transición rápida: `all 0.2s ease`
- Animación de entrada: `0.5s ease-out`

### Responsividad
- Punto de quiebre: `768px` (dispositivos móviles)
- Padding adaptativo
- Layouts flexibles con flex y grid

## Cambios Recientes

### Extracto de CSS Inline
Se ha extraído el código CSS inline de los siguientes archivos PHP:
- ✅ `alta_docentes.php` → `formularios.css`
- ✅ `alta_alumnos.php` → `formularios.css` + estilos personalizados
- ✅ `alta_asignaturas.php` → `formularios.css`
- ✅ `alta_programa.php` → `formularios.css` + estilos personalizados
- ✅ `alta_grupos.php` → `formularios.css`
- ✅ `index.php` → `index.css`
- ✅ `test_connection.php` → `test.css`

## Mantenimiento

### Agregar Nuevos Estilos
1. Crear un nuevo archivo CSS si es para una sección específica
2. Usar nombres descriptivos: `css/nombre-modulo.css`
3. Agrupar estilos por componente
4. Documentar cambios en este archivo

### Actualizar Estilos Existentes
1. Localizar el archivo CSS correspondiente
2. Realizar los cambios necesarios
3. Verificar en todos los archivos que lo utilizan
4. Actualizar este documento si hay cambios significativos

## Referencias de Archivos PHP
```
public/
├── css/
│   ├── formularios.css       ← Formularios de alta
│   ├── index.css             ← Página principal
│   ├── test.css              ← Páginas de prueba
│   └── README.md             ← Este archivo
├── alta_docentes.php         → Usa: formularios.css
├── alta_alumnos.php          → Usa: formularios.css
├── alta_asignaturas.php      → Usa: formularios.css
├── alta_programa.php         → Usa: formularios.css
├── alta_grupos.php           → Usa: formularios.css
├── index.php                 → Usa: index.css
└── test_connection.php       → Usa: test.css
```

---
**Última actualización:** 2024
**Versión:** 1.0
