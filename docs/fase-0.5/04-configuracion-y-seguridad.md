# Fase 0.5 — Configuración y seguridad

## Entorno local

La aplicación usa `.env` local, generado a partir de `.env.example`. El archivo `.env` está excluido por Git y contiene la `APP_KEY` generada, pero no contiene credenciales reales de MySQL.

| Variable | Valor actual |
|---|---|
| `APP_NAME` | `MB Barber` |
| `APP_ENV` | `local` |
| `APP_DEBUG` | `true` |
| `APP_URL` | `http://localhost:8000` |
| `APP_LOCALE` | `es` |
| `APP_FALLBACK_LOCALE` | `es` |
| `APP_FAKER_LOCALE` | `es_MX` |
| `DB_CONNECTION` | `mysql` |
| `DB_DATABASE` | `mb_barber` |
| `DB_USERNAME` | `mb_barber` ilustrativo |
| `DB_PASSWORD` | vacío |
| `SESSION_DRIVER` | `file` |
| `CACHE_STORE` | `file` |
| `QUEUE_CONNECTION` | `sync` |

Los valores de base de datos son ilustrativos y no representan un usuario funcional. No se debe asumir que la conexión existe.

## Configuración de Laravel

- `composer.json` identifica el proyecto como `mb-barber/app`.
- `bootstrap/app.php` registra `HandleInertiaRequests` en el grupo web.
- Las rutas web no consultan la base de datos.
- El script `setup` no ejecuta migraciones automáticamente.
- No se agregaron paquetes de autenticación, administración o generación de código.
- No se instaló Laravel Boost ni se conservaron instrucciones de agentes que lo exigieran.

## Base de datos y entorno de pruebas

`phpunit.xml` configura:

```text
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mb_barber_testing
DB_USERNAME=mb_barber
DB_PASSWORD=
```

Las pruebas actuales no abren conexión ni ejecutan migraciones. La configuración evita presentar SQLite como si fuera MySQL y deja explícito el motor objetivo. Cuando exista una base de pruebas autorizada, se deberá crear con credenciales de mínimo privilegio.

## Archivos ignorados

Se verificó que Git ignora:

- `.env`
- `vendor/`
- `node_modules/`
- `public/build/`
- `public/hot`

También se verificó que `public/hot` no permaneciera como artefacto de un servidor Vite inexistente. Tras retirarlo, las páginas usan los assets compilados de `public/build`.

## Medidas aplicadas

1. PHP y Composer se ejecutan desde rutas aisladas, sin modificar Herd.
2. No se instalaron dependencias globales ni se alteró PATH.
3. No se almacenaron contraseñas reales en el repositorio.
4. `.env` no se versiona.
5. Las solicitudes JSON no se transforman en páginas Inertia.
6. Los errores web seleccionados se renderizan sin exponer trazas en producción.
7. Las páginas no incluyen formularios, autenticación ni endpoints de escritura.
8. No se ejecutaron migraciones contra MySQL 8.0.46.
9. No se inicializó un repositorio remoto ni se hizo commit.
10. Se retiró una dependencia opcional no utilizada antes de cerrar la fase.

## Riesgos y controles pendientes

| Riesgo | Estado | Control requerido |
|---|---|---|
| MySQL 8.0.46 EOL | Abierto | Instalar o aprobar MySQL 8.4 LTS |
| Sin credenciales reales | Abierto | Crear usuario de desarrollo de mínimo privilegio |
| Sin autenticación | Fuera de alcance | Definir en fase funcional |
| `APP_DEBUG=true` local | Aceptado | Forzar `false` en producción |
| Sin CSP ni cabeceras de seguridad | Pendiente | Definir política antes de exponer la app |
| Sin pruebas en navegador | Pendiente | Añadir validación headless o manual |
| Sin commit inicial | Pendiente | Configurar identidad Git y autorizar commit |
| Sin respaldo de base de datos | Pendiente | Definir estrategia al crear datos reales |

## Criterio de seguridad para la siguiente fase

Antes de agregar formularios, sesiones autenticadas o datos personales, se debe definir autenticación, autorización, validación de entrada, protección CSRF, rate limiting, políticas de contraseñas, manejo de errores en producción y respaldo de base de datos. MB Barber no debe exponerse públicamente con la configuración técnica actual.
