# Entorno Docker MySQL — Integración MB Barber (Etapa 2)

Entorno MySQL 8.4.13 aislado para pruebas de integración de Etapa 2. **No usar en producción.** No modifica MySQL80/3306, MySQL84/3307 ni bases protegidas (`mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`).

## Requisitos
- Docker Engine/Desktop con Compose v2 (`docker compose`).
- Puerto local `3310` disponible (127.0.0.1).
- Ejecutar comandos desde la raíz del repositorio salvo que se indique lo contrario.

## Preparación (primera vez)
1. Copiar `infra/docker/mysql/.env.example` a `infra/docker/mysql/.env`.
2. Generar contraseñas robustas localmente y completar `MYSQL_ROOT_PASSWORD` y `MYSQL_PASSWORD` en `infra/docker/mysql/.env`.
3. **No versionar** `infra/docker/mysql/.env` (ignorado por `infra/docker/mysql/.gitignore` y excluido de Git). No compartir ni imprimir secretos.

## Operación
- **Iniciar:** `docker compose -f infra/docker/mysql/compose.yaml up -d`
- **Detener (sin borrar datos):** `docker compose -f infra/docker/mysql/compose.yaml stop`
- **Bajar contenedor (sin borrar volumen/datos):** `docker compose -f infra/docker/mysql/compose.yaml down`  *(no usar `-v`)*
- **Estado:** `docker compose -f infra/docker/mysql/compose.yaml ps`
- **Logs (revisar antes de compartir; no exponer secretos):** `docker compose -f infra/docker/mysql/compose.yaml logs --tail=200 mysql`
- **Healthcheck:** `docker inspect --format "{{if .State.Health}}{{.State.Health.Status}}{{else}}{{.State.Status}}{{end}}" mb-barber-mysql-integration`

## Conexión (Laravel/Artisan, efímera, sin modificar `.env` ni configs del repo)
En PowerShell (proceso actual), cargar valores desde `infra/docker/mysql/.env` sin imprimirlos y definir:
- `APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=<MYSQL_PORT>`, `DB_DATABASE=<MYSQL_DATABASE>`, `DB_USERNAME=<MYSQL_USER>`, `DB_PASSWORD=<MYSQL_PASSWORD>`, `DB_URL=""`
Verificar siempre conexión/puerto/versión/base antes de migrar o probar. Ejemplo de verificación: `php artisan tinker --execute="..."` consultando `@@version`, puerto y `database()`.

## PHPUnit
`phpunit.xml` del repositorio apunta a `mb_barber_testing` (protegida) y **no debe modificarse**. Usar una copia temporal **fuera del repositorio** (p.ej. `%TEMP%`) ajustando solo parámetros de conexión a este entorno Docker, sin imprimir ni versionar secretos.

## Migraciones (Laravel, sobre la base Docker)
- `php artisan migrate --force` (con entorno efímero verificado). No usar `migrate:fresh|refresh|reset` ni `db:wipe`. No simular con SQL manual.

## Respaldo y restauración (volumen persistente)
- **Respaldo (ejemplo, credenciales tomadas del entorno del contenedor, no imprimir):**
  - `docker exec mb-barber-mysql-integration sh -c "mysqldump -uroot -p\"$MYSQL_ROOT_PASSWORD\" --single-transaction --routines --triggers mb_barber_stage2_integration" > backup_mb_barber_stage2_integration.sql`
  - Revisar/almacenar el respaldo de forma segura (puede contener datos de prueba; no versionar).
- **Restauración (ejemplo, en la base autorizada del contenedor):**
  - `Get-Content backup_mb_barber_stage2_integration.sql | docker exec -i mb-barber-mysql-integration sh -c "mysql -uroot -p\"$MYSQL_ROOT_PASSWORD\" mb_barber_stage2_integration"`
- No restaurar sobre bases/instancias protegidas (3306/3307).

## Actualización sin perder datos
1. Respaldar (ver arriba). 2. Cambiar etiqueta de imagen explícita en `compose.yaml` (nunca `latest`) y revisar notas de MySQL. 3. `docker compose -f infra/docker/mysql/compose.yaml pull mysql` y `up -d` (recrea contenedor, **conserva volumen** `mb_barber_mysql_integration_data`). 4. Verificar versión, salud y datos. **No usar `down -v` ni prune.**

## Seguridad
- Contraseñas robustas generadas localmente; usuario de aplicación con privilegios mínimos sobre la base de integración; no usar root desde Laravel/PHPUnit. No exponer secretos en consola, logs compartidos, commits ni documentación.
