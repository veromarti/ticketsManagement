# Tickets API

API REST en Laravel 11 para gestión de tickets de incidentes y asignación de dispositivos tecnológicos dentro de una organización. Incluye autenticación con tokens, rate limiting, manejo centralizado de excepciones, notificaciones a Discord y monitoreo con Sentry.

## Stack

- **PHP 8.3** + **Laravel 11**
- **SQL Server 2022** (vía Docker, con emulación Rosetta en Apple Silicon)
- **Nginx** como reverse proxy
- **Laravel Sanctum** para autenticación con tokens
- **Sentry** para tracking de excepciones
- **Discord webhooks** para alertas en tiempo real

## Arquitectura

Arquitectura limpia con separación estricta de responsabilidades:

\`\`\`
Request → FormRequest (validación) → Controller (thin) → Service (lógica) → Model
                                          ↓
                                    ApiResponse (formato JSON estandarizado)
\`\`\`

Estructura de carpetas relevante:

\`\`\`
app/
├── Http/
│   ├── Controllers/Api/    # Controllers delgados, solo orquestan
│   ├── Middleware/         # LogApiRequest, etc.
│   └── Requests/           # FormRequests por dominio
├── Models/                 # Eloquent models
├── Services/               # Lógica de negocio (TicketService, DeviceService, AssignmentService, AuthService, ActivityLogger, DiscordNotifier)
├── Support/                # Helpers (ApiResponse)
└── Providers/
\`\`\`

## Requisitos previos

- Docker Desktop 4.16+ con Rosetta habilitado (si usas Apple Silicon)
- Git
- Cliente de SQL Server opcional (DBeaver / VS Code MSSQL extension)
- Cuenta gratis en [Sentry](https://sentry.io) y un servidor de Discord con webhook

## Instalación rápida

\`\`\`bash
# 1. Clonar
git clone https://github.com/<usuario>/<repo>.git tickets-api
cd tickets-api

# 2. Copiar y editar variables de entorno
cp .env.example .env
# Edita .env y completa DISCORD_WEBHOOK_URL y SENTRY_LARAVEL_DSN

# 3. Levantar contenedores
docker compose up -d --build

# 4. Esperar ~30 segundos a que SQL Server termine de inicializar, luego:
docker compose exec sqlserver /opt/mssql-tools18/bin/sqlcmd \\
  -S localhost -U sa -P 'Sql2026!Strong' -C \\
  -Q "CREATE DATABASE tickets_db;"

# 5. Generar la APP_KEY de Laravel
docker compose exec app php artisan key:generate

# 6. Correr migraciones + seeders
docker compose exec app php artisan migrate:fresh --seed
\`\`\`

La API queda disponible en **`http://localhost:8000/api`**.
El dashboard de métricas en **`http://localhost:8000/dashboard`**.

## Variables de entorno

Las variables relevantes están en `.env.example`. Las más importantes:

| Variable | Descripción |
|---|---|
| `DB_*` | Conexión a SQL Server (host `sqlserver` dentro de la red Docker) |
| `DISCORD_WEBHOOK_URL` | Webhook de Discord para recibir alertas. [Cómo crearlo](https://support.discord.com/hc/es/articles/228383668) |
| `SENTRY_LARAVEL_DSN` | DSN del proyecto Sentry. Se obtiene en Settings → Client Keys |
| `APP_DEBUG` | `true` en desarrollo (muestra detalle de errores), `false` en producción |

## Endpoints

Todos los endpoints devuelven JSON con el formato:

\`\`\`json
{
  "success": true|false,
  "message": "...",
  "data": { ... } | null,
  "errors": { ... } | null
}
\`\`\`

### Públicos (rate limit: 10 req/min por IP)

| Método | Endpoint | Descripción |
|---|---|---|
| POST | `/api/register` | Registrar usuario |
| POST | `/api/login` | Login, devuelve token Sanctum |

### Protegidos (`Authorization: Bearer <token>`, rate limit: 60 req/min)

| Método | Endpoint | Descripción |
|---|---|---|
| GET | `/api/me` | Datos del usuario autenticado |
| POST | `/api/logout` | Revoca el token actual |
| GET | `/api/tickets` | Listar tickets (filtros: `status`, `priority`, `user_id`, `device_id`) |
| GET | `/api/tickets/{id}` | Detalle de un ticket |
| POST | `/api/tickets` | Crear ticket |
| PUT | `/api/tickets/{id}` | Actualizar ticket |
| DELETE | `/api/tickets/{id}` | Eliminar ticket |
| GET | `/api/devices` | Listar dispositivos |
| GET | `/api/devices/{id}` | Detalle de un dispositivo |
| POST | `/api/devices` | Registrar dispositivo |
| PUT | `/api/devices/{id}` | Actualizar dispositivo |
| DELETE | `/api/devices/{id}` | Eliminar dispositivo |
| POST | `/api/devices/assign` | Asignar dispositivo a un usuario |
| POST | `/api/devices/{id}/return` | Devolver dispositivo |
| GET | `/api/devices/{id}/assignments` | Historial de asignaciones |

## Postman

La colección y el environment están en `docs/postman/`. Para importarlos:

1. Abre Postman → Import
2. Selecciona ambos archivos JSON
3. Selecciona el environment "Tickets API - Local" arriba a la derecha
4. Corre primero **Login** (auto-captura el token), luego cualquier endpoint protegido

Usuarios de prueba del seeder:

| Email | Password |
|---|---|
| `vero@test.com` | `password123` |
| `empleado@test.com` | `password123` |

## Integraciones

### Discord webhooks

- **Error 500**: cada excepción no controlada genera un embed rojo en el canal configurado, con endpoint, IP, exception class, mensaje y archivo:línea.
- **Rate limit excedido**: embed naranja con endpoint e IP. Debounced a 1 mensaje cada 5 min por IP+endpoint para evitar spam.

### Sentry

Captura todas las excepciones 500 con stack trace completo, request data, breadcrumbs y contexto del usuario autenticado.

## Logs personalizados

Tres canales separados en `storage/logs/`:

- `laravel-*.log` — log general de Laravel
- `api-*.log` — un registro JSON por cada request a `/api/*` (método, path, status, duración, usuario, IP)
- `security-*.log` — eventos de autenticación (register, login OK, login fallido, logout)

Para ver en vivo:
\`\`\`bash
docker compose exec app tail -f storage/logs/api-$(date +%F).log
\`\`\`

## Comandos útiles

\`\`\`bash
docker compose up -d              # arrancar contenedores
docker compose down               # detenerlos
docker compose logs -f app        # logs del contenedor PHP
docker compose exec app bash      # shell dentro del contenedor

# Dentro del contenedor:
php artisan migrate:fresh --seed  # resetear BD con data de prueba
php artisan route:list -v         # listar rutas con middlewares
php artisan cache:clear           # limpiar contadores de rate limit
\`\`\`

## Evidencias

Ver carpeta `docs/evidences/`:
- `discord/` — capturas de notificaciones a Discord
- `sentry/` — capturas del dashboard de Sentry con issues capturados
- `dashboard.png` — captura del dashboard de métricas

## Autor

Verónica Martínez — RA C# - RIWI