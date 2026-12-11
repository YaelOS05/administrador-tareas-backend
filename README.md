# Administrador de tareas

Aplicación para organizar tareas con autenticación, filtros, ordenamiento y seguimiento de vencimientos. El proyecto está dividido en dos repositorios:

- `administrador-tareas-backend`: API REST construida con Laravel 13 y PHP.
- `administrador-tareas-frontend`: interfaz de usuario construida con Vue 3, TypeScript y Vite.

## Requisitos

- PHP 8.3 o superior y Composer 2.
- Extensiones de PHP necesarias para Laravel, incluyendo OpenSSL, Mbstring y PDO SQLite.
- Node.js 22.18 o superior (o 24.12 o superior) y npm para ejecutar el frontend.
- Git para obtener ambos repositorios.

## Instalación local en Windows

Coloca los repositorios backend y frontend dentro de la misma carpeta contenedora. Ejecuta los pasos del backend y del frontend en terminales separadas.

### 1. Preparar e iniciar el backend

Desde la carpeta contenedora:

```powershell
Set-Location .\administrador-tareas-backend
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
if (-not (Test-Path .\database\database.sqlite)) {
    New-Item -ItemType File -Path .\database\database.sqlite | Out-Null
}
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

La configuración inicial usa SQLite en `database/database.sqlite`; no requiere instalar ni iniciar un servidor de base de datos. Revisa `.env` si necesitas cambiar el puerto, URL o conexión. No compartas ni subas ese archivo: contiene configuración local y la clave de la aplicación.

El seeder crea el usuario local `test@example.com` con contraseña `password` para pruebas manuales. Estas credenciales son únicamente de desarrollo; registra una cuenta propia o cámbialas antes de usar cualquier entorno compartido. El proyecto no genera tareas de ejemplo automáticamente.

### 2. Preparar e iniciar el frontend

Abre otra terminal en la misma carpeta contenedora:

```powershell
Set-Location .\administrador-tareas-frontend
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
npm ci
npm run dev
```

Abre la dirección mostrada por Vite, normalmente `http://127.0.0.1:5174`. El archivo `administrador-tareas-frontend/.env.example` apunta el cliente a `http://127.0.0.1:8000/api`; cambia `VITE_API_URL` en `.env` si el backend se ejecuta en otra dirección. Reinicia Vite después de modificar variables de entorno.

### 3. Comandos útiles

En la carpeta del backend:

```powershell
php artisan test
```

En la carpeta del frontend:

```powershell
npm run build
```

El build del frontend también ejecuta la comprobación de tipos de TypeScript.

## Arquitectura y decisiones técnicas

La solución utiliza una API REST para separar la lógica y los datos de la presentación. El frontend Vue puede cambiar de forma independiente y consume los endpoints HTTP del backend.

En el backend, las rutas pasan por controladores y Form Requests; los datos validados se usan en servicios y repositorios para operar con modelos Eloquent. Los API Resources mantienen una forma consistente para las respuestas. Esta división hace que las reglas de validación, acceso a datos y serialización sean más fáciles de localizar y probar.

Sanctum emite tokens Bearer para autenticar las peticiones del frontend. Las operaciones sobre tareas se limitan al usuario autenticado, y las tareas eliminadas usan soft delete para no borrar inmediatamente el registro de la base de datos.

SQLite se usa como opción local sencilla, sin servicio adicional. El frontend usa Vue 3 y TypeScript para componentes reactivos con tipos estáticos; Vite provee el servidor de desarrollo y el proceso de build. Los filtros y el ordenamiento viajan como parámetros de consulta al backend, que valida los valores antes de construir la consulta.

## API principal

Todas las rutas están bajo `/api`. Las rutas de tareas requieren autenticación Bearer.

| Método | Endpoint | Descripción |
| --- | --- | --- |
| POST | `/auth/register` | Crear cuenta e iniciar sesión |
| POST | `/auth/login` | Iniciar sesión |
| GET | `/auth/me` | Consultar la cuenta autenticada |
| POST | `/auth/logout` | Cerrar sesión |
| GET | `/tasks` | Listar y filtrar tareas |
| POST | `/tasks` | Crear una tarea |
| GET | `/tasks/{task}` | Consultar una tarea propia |
| PUT/PATCH | `/tasks/{task}` | Actualizar una tarea propia |
| DELETE | `/tasks/{task}` | Eliminar lógicamente una tarea propia |

`GET /tasks` acepta los parámetros opcionales `status` (`todas`, `pendientes`, `completadas`), `priority` (`todas`, `Baja`, `Media`, `Alta`), `search`, `sort_by` (`default`, `created_at`, `due_date`, `priority`) y `sort_direction` (`asc`, `desc`). Ejemplo:

```text
/api/tasks?status=pendientes&priority=Alta&search=reporte&sort_by=due_date&sort_direction=asc
```

La respuesta incluye `data` con las tareas y `meta` con los contadores de estado y el resumen del tablero. Los filtros se aplican dentro del ámbito del usuario autenticado. La búsqueda cubre título y descripción; una tarea vencida tiene fecha límite anterior al día actual y estado `Pendiente`.

La creación requiere `title`, `priority` y `status`; `description` y `due_date` son opcionales. El backend asigna el usuario propietario. Las respuestas de validación usan HTTP 422.

## Mejoras futuras

- Añadir paginación para cuentas con muchas tareas.
- Definir entornos automatizados de integración continua y despliegue.
- De darle un enfoque operativo a esta aplicación de tareas se le puede agregar un apartado de gestores o administradores que asignen tareas a distintos usuarios y ellos puedan ver como se va enfocando.
- Agregar validacion de correo electrónico.
- Permitir editar perfil.
- Manejar un catalogo de estatus de actividades para manejar distintas actividades
- En un ambito corporativo se pueden clasficiar las tareas por enfoques o proyectos e irlas filtrando tambien mediante ese enfoque.
