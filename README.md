# Administrador de tareas

Aplicación para organizar tareas con autenticación, filtros, ordenamiento y seguimiento de vencimientos. Está dividida en dos proyectos:

- **Backend:** API REST con Laravel 13 y PHP.
- **Frontend:** aplicación web con Vue 3, TypeScript y Vite, en el repositorio hermano `administrador-tareas-frontend`.

## Requisitos

Para desarrollo local en Windows se necesitan:

- PHP 8.3 o superior y Composer 2.
- Extensiones PHP OpenSSL, Mbstring y PDO SQLite.
- Node.js 22.18 o superior, o 24.12 o superior, y npm.
- Git para Windows.
- PowerShell.

### Instalar las herramientas

1. Instala Git desde [git-scm.com/download/win](https://git-scm.com/download/win), o desde PowerShell con:

   ```powershell
   winget install --id Git.Git --exact
   ```

2. Instala PHP 8.5 usando el instalador oficial de [php.new](https://php.new/). En PowerShell:

   ```powershell
   Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
   ```

   Cierra y vuelve a abrir PowerShell después de instalar.

3. Instala Composer 2 desde [getcomposer.org/download](https://getcomposer.org/download/). Si usas `Composer-Setup.exe`, selecciona el ejecutable `php.exe` instalado en el paso anterior.

4. Instala Node.js LTS desde [nodejs.org](https://nodejs.org/en/download) (debe cumplir la versión mínima indicada) o con:

   ```powershell
   winget install --id OpenJS.NodeJS.LTS --exact
   ```

   Cierra y vuelve a abrir PowerShell después de instalar.

5. Comprueba las herramientas y extensiones:

   ```powershell
   php -v
   composer --version
   node --version
   npm --version
   php -m
   ```

   En la lista de `php -m` deben aparecer `openssl`, `mbstring` y `pdo_sqlite`. Si falta alguna, revisa el `php.ini` indicado por `php --ini`, habilita la extensión correspondiente y vuelve a abrir la terminal.

## Descargar los repositorios

En PowerShell, crea una carpeta de trabajo y clona ambos repositorios en ella. Si ya tienes los repositorios, puedes omitir este paso:

```powershell
New-Item -ItemType Directory -Force "$HOME\source\administrador-tareas" | Out-Null
Set-Location "$HOME\source\administrador-tareas"
git clone https://github.com/YaelOS05/administrador-tareas-backend.git
git clone https://github.com/YaelOS05/administrador-tareas-frontend.git
```

## Instalación y ejecución local

Los dos repositorios quedan dentro de `"$HOME\source\administrador-tareas"`. En una terminal, desde esa carpeta contenedora, prepara e inicia el backend:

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

La aplicación queda disponible en `http://127.0.0.1:8000`. La conexión local predeterminada es SQLite en `database/database.sqlite`; no requiere instalar un servidor de base de datos. El `.env.example` contiene los valores iniciales y `.env` es la configuración local, ignorada por Git. No publiques `.env` ni copies sus claves a otro entorno.

### Migraciones y seeders

- `php artisan migrate` aplica las migraciones pendientes sin borrar los datos existentes.
- `php artisan migrate --seed` aplica las migraciones y ejecuta `DatabaseSeeder` durante la primera preparación local.
- `php artisan db:seed` vuelve a ejecutar los seeders. El seeder actual crea `test@example.com` con contraseña `password`; no lo ejecutes repetidamente en una base existente porque el correo es único.
- `php artisan migrate:fresh --seed` elimina y recrea todas las tablas y ejecuta los seeders. **Solo úsalo en desarrollo cuando aceptes perder todos los datos locales.**

El usuario de prueba y su contraseña son únicamente para desarrollo. El seeder no crea tareas de ejemplo y no debe ejecutarse en producción: crea una cuenta con una contraseña conocida.

### Iniciar el frontend

Abre una segunda terminal desde la misma carpeta contenedora:

```powershell
Set-Location .\administrador-tareas-frontend
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
npm ci
npm run dev
```

Vite muestra la aplicación en `http://127.0.0.1:5174`. El archivo `.env.example` del frontend define `VITE_API_URL=http://127.0.0.1:8000/api`. Cambia `VITE_API_URL` en el `.env` local si el backend escucha en otra dirección y reinicia Vite. Nunca coloques contraseñas, tokens ni claves en variables `VITE_*`: sus valores se incluyen en el código enviado al navegador.

## Pruebas y verificación

### Pruebas automatizadas del backend

Desde la carpeta del backend:

```powershell
php artisan test
```

Para ejecutar una clase de pruebas concreta:

```powershell
php artisan test tests/Feature/AuthApiTest.php
php artisan test tests/Feature/TaskApiTest.php
```

Las pruebas Feature cubren registro, inicio/cierre de sesión, validación, acceso autenticado, aislamiento de tareas por usuario, filtros, ordenamiento, vencimientos y operaciones CRUD. Usan una base SQLite en memoria configurada en `phpunit.xml`, así que no borran ni modifican la base local.

### Comprobación del frontend e integración manual

Desde `administrador-tareas-frontend`:

```powershell
npm run type-check
npm run build
```

El proyecto frontend no tiene actualmente un runner de pruebas unitarias/e2e configurado. Para comprobar manualmente la comunicación con la API:

1. Mantén activos los dos servidores.
2. Abre `http://127.0.0.1:5174/probar-api`.
3. Confirma que el estado aparezca como **En línea** y que se muestre la respuesta del endpoint.
4. Si aparece un error, revisa que `VITE_API_URL` termine en `/api` y que el backend esté en el puerto configurado.
5. Registra o inicia sesión y verifica en el tablero crear, editar, completar, eliminar, buscar, filtrar y ordenar tareas.

La comprobación aislada del endpoint público también se puede hacer desde PowerShell:

```powershell
Invoke-RestMethod http://127.0.0.1:8000/api/test
```

## Preparar el despliegue

Los proyectos no están ligados a un proveedor de hosting. Los siguientes pasos son una guía general; el proveedor elegido debe ofrecer PHP compatible para Laravel en el backend y alojamiento de archivos estáticos para el frontend.

### Backend

1. Configura en el proveedor variables seguras para `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_KEY` y la conexión a una base de datos persistente. Genera `APP_KEY` una sola vez y conserva el mismo valor entre despliegues.
2. Instala dependencias de producción y aplica migraciones:

   ```sh
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

3. Configura el servidor web para usar `public/` como raíz pública y habilita HTTPS. El proceso PHP necesita acceso de escritura a `storage/` y `bootstrap/cache/`.
4. **No ejecutes `php artisan db:seed` en producción** con el seeder actual, porque crea el usuario local `test@example.com` con contraseña conocida.

No uses SQLite en un filesystem efímero del proveedor: los datos podrían perderse al reiniciar o cambiar de instancia. Usa el servicio de base de datos persistente recomendado por la plataforma.

### Frontend

1. Configura `VITE_API_URL` con la URL HTTPS pública de la API, por ejemplo `https://api.ejemplo.com/api`, antes de compilar.
2. Desde el frontend ejecuta:

   ```sh
   npm ci
   npm run build
   ```

3. Publica el contenido de `dist/` en el hosting estático y configura el fallback de rutas de la SPA hacia `index.html`.
4. Configura CORS en el backend para permitir el origen HTTPS del frontend. No incluyas secretos en las variables `VITE_*`.

## Arquitectura y decisiones técnicas

La solución usa una API REST para separar datos/reglas de negocio de la presentación y permitir que cada proyecto se compile y despliegue de forma independiente.

En Laravel, las rutas pasan por controladores y Form Requests; los datos validados se usan en servicios y repositorios para operar con modelos Eloquent. Los API Resources mantienen una forma consistente para las respuestas. Sanctum emite tokens Bearer y las consultas de tareas se restringen al usuario autenticado. SQLite facilita el desarrollo local sin otro servicio; para producción se recomienda una base persistente.

El frontend usa Vue 3 para componentes reactivos, TypeScript para detectar errores de tipos y Vite para el servidor local y el bundle estático. La búsqueda, filtros y ordenamiento se envían al backend como parámetros de consulta, de modo que no se descargan todas las tareas para filtrarlas en el navegador.

## API principal

Todas las rutas tienen el prefijo `/api`. Las rutas de tareas requieren autenticación Bearer.

| Método | Endpoint | Descripción |
| --- | --- | --- |
| POST | `/auth/register` | Crear cuenta y recibir un token |
| POST | `/auth/login` | Iniciar sesión |
| GET | `/auth/me` | Consultar la cuenta autenticada |
| POST | `/auth/logout` | Revocar el token actual |
| GET | `/tasks` | Listar y filtrar tareas |
| POST | `/tasks` | Crear una tarea |
| GET | `/tasks/{task}` | Consultar una tarea propia |
| PUT/PATCH | `/tasks/{task}` | Actualizar una tarea propia |
| DELETE | `/tasks/{task}` | Eliminar lógicamente una tarea propia |

`GET /tasks` acepta `status` (`todas`, `pendientes`, `completadas`), `priority` (`todas`, `Baja`, `Media`, `Alta`), `search`, `sort_by` (`default`, `created_at`, `due_date`, `priority`) y `sort_direction` (`asc`, `desc`). Ejemplo:

```text
/api/tasks?status=pendientes&priority=Alta&search=reporte&sort_by=due_date&sort_direction=asc
```

La respuesta contiene `data` con las tareas y `meta` con los contadores de estado y el resumen del tablero. La búsqueda abarca título y descripción. Una tarea vencida tiene fecha límite anterior al día actual y estado `Pendiente`. La creación requiere `title`, `priority` y `status`; `description` y `due_date` son opcionales. Los errores de validación devuelven HTTP 422.

## Mejoras futuras

- Añadir paginación para cuentas con muchas tareas.
- Agregar pruebas frontend y pruebas end-to-end.
- Incorporar documentación OpenAPI.
- Añadir validación de correo electrónico y edición del perfil.
- Permitir que gestores asignen tareas a usuarios y sigan su progreso.
- Incorporar catálogos de estados, proyectos o enfoques para clasificar y filtrar tareas.
- Configurar integración continua y despliegue automatizado para un proveedor concreto.
