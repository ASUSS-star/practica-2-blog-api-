# Blog API

API REST para registrar usuarios y administrar publicaciones propias. Está construida con Laravel y Laravel Sanctum; los datos de cada usuario se mantienen separados y las rutas protegidas requieren un token Bearer.

## Requisitos

- PHP **8.4.1 o superior** con las extensiones `pdo_pgsql`, `pdo_sqlite`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype` y `fileinfo`.
- Composer 2.
- PostgreSQL y pgAdmin (o un cliente equivalente).
- Git.

Verifica que PowerShell esté usando el PHP correcto antes de ejecutar Composer:

```powershell
php -v
php -m | Select-String pdo_pgsql
composer --version
```

La terminal debe encontrar PHP 8.4.1 o posterior y mostrar `pdo_pgsql`. Si tienes varias versiones instaladas, agrega al `PATH` la versión de PHP que incluye el controlador PostgreSQL.

## Instalación en Windows

Clona el repositorio y entra a la carpeta que creó Git:

```powershell
git clone https://github.com/ASUSS-star/practica-2-blog-api-.git
cd practica-2-blog-api-
composer install
Copy-Item .env.example .env
php artisan key:generate
```

En pgAdmin crea una base de datos llamada `blog_api`. Edita `.env` y configura la conexión local de PostgreSQL, incluyendo la contraseña de tu usuario:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=blog_api
DB_USERNAME=postgres
DB_PASSWORD=TU_CONTRASEÑA_LOCAL
```

No publiques ni compartas tu archivo `.env`; Git lo excluye. Después crea las tablas y carga los datos de demostración:

```powershell
php artisan config:clear
php artisan migrate --seed
php artisan serve
```

La API estará disponible en `http://127.0.0.1:8000/api`.

## Datos de demostración

`php artisan migrate --seed` crea una cuenta demo y tres publicaciones de ejemplo:

- Correo: `demo@blog-api.test`
- Contraseña: `password`
- Artículos publicados: “Bienvenido a Blog API” y “Consejos para escribir en el blog”.
- Borrador no publicado: “Borrador de ejemplo”.

La cuenta es exclusivamente para desarrollo local. Cámbiala antes de desplegar la aplicación.

## Autenticación

Inicia sesión con `POST /api/login` para recibir un token:

```powershell
$login = Invoke-RestMethod `
  -Method Post `
  -Uri "http://127.0.0.1:8000/api/login" `
  -ContentType "application/json" `
  -Body (@{
    email = "demo@blog-api.test"
    password = "password"
  } | ConvertTo-Json)

$token = $login.token
```

Envía el token en las rutas protegidas:

```powershell
$headers = @{
  Authorization = "Bearer $token"
  Accept = "application/json"
}

Invoke-RestMethod `
  -Method Get `
  -Uri "http://127.0.0.1:8000/api/posts" `
  -Headers $headers
```

También puedes registrar usuarios en `POST /api/register`, enviando `name`, `email`, `password` y `password_confirmation`. La contraseña debe tener al menos 8 caracteres.

## Rutas de la API

| Método | Ruta | Función | Acceso |
| --- | --- | --- | --- |
| `POST` | `/api/register` | Crear una cuenta y emitir token | Público |
| `POST` | `/api/login` | Iniciar sesión y emitir token (5 intentos por minuto) | Público |
| `POST` | `/api/logout` | Revocar el token actual | Token |
| `GET` | `/api/user` | Consultar la cuenta autenticada | Token |
| `GET` | `/api/posts` | Listar tus publicaciones (15 por página) | Token |
| `POST` | `/api/posts` | Crear una publicación propia | Token |
| `GET` | `/api/posts/{post}` | Consultar una publicación propia | Token |
| `PUT`, `PATCH` | `/api/posts/{post}` | Actualizar una publicación propia | Token |
| `DELETE` | `/api/posts/{post}` | Eliminar una publicación propia | Token |

Para crear una publicación, envía `title` y `content`. `is_published` es opcional y por defecto es `false`:

```json
{
  "title": "Mi primera publicación",
  "content": "Contenido de ejemplo para la API.",
  "is_published": true
}
```

Las respuestas de validación usan HTTP `422`, las solicitudes sin un token válido reciben `401` y los intentos de acceder a publicaciones de otra cuenta reciben `403`.

## Pruebas

```powershell
php artisan test
```

La suite usa SQLite en memoria; no requiere que PostgreSQL esté activo para correr las pruebas.
