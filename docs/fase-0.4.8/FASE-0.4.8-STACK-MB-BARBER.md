# Fase 0.4.8 — Stack de MB Barber

- **Fecha:** 2026-11-13
- **Decisión:** Laravel 13 + React 19/Inertia + Tailwind 4 + MySQL 8.4 LTS.
- **Runtime PHP:** 8.5.12-1 NTS x64 independiente de Herd.
- **Clasificación:** B — LISTO CON CONDICIONES.

## 1. Principios

1. Un solo repositorio y un solo despliegue.
2. Un backend Laravel que también sirve las páginas; no microservicios en la primera versión.
3. Un frontend React dentro de Laravel mediante Inertia, no una SPA separada.
4. Una sola base de datos relacional.
5. Versiones estables y soportadas; nada de RC, beta ni “latest” sin pin.
6. Pruebas y linters desde el primer commit.
7. Herd no es runtime del proyecto; S0-B no es requisito.

## 2. Stack propuesto

| Capa | Tecnología | Versión | Fuente / criterio |
|---|---|---|---|
| Sistema | Windows 11 | — | Equipo actual; producción Linux |
| PHP CLI | PHP NTS x64 | 8.5.12-1 | Estable, soporte activo, Laravel 13 |
| Composer | Composer | 2.10.2 | Ya instalado |
| Backend | Laravel | 13.x; última observada 13.42.0 | Soporte hasta 2028-03-17 |
| Autenticación | Laravel Fortify | 1.37.x | Starter kit oficial |
| Frontend | React | 19.3.x | Estable; starter kit usa ^19.2 |
| Puente | Inertia | 3.11.x | Starter kit oficial |
| Tipado | TypeScript | 5.9.3 | Rango del starter kit; no saltar a 7 sin validar |
| Bundler | Vite+ | 1.4.0 | Starter kit oficial; incluye Vite core y Vitest 5.0.5 |
| Bundler alternativo | Vite | 8.3.8 | Si se usa Vite estándar con `laravel-vite-plugin` 3.2.x |
| CSS | Tailwind CSS | 4.3.x | Estable; integración `@tailwindcss/vite` |
| Base de datos | MySQL | 8.4 LTS; última observada 8.4.13 | Opción principal |
| Base de datos alternativa | PostgreSQL | 18.7 | Si MySQL 8.4 no es viable |
| Node | Node.js | 24.16.0 | LTS; ya instalado |
| npm | npm | 11.13.0 | Ya instalado |
| Git | Git for Windows | 2.52.0 | Ya instalado |
| Tests backend | PHPUnit | 12.5.x | Starter kit oficial |
| Tests frontend | Vitest | 5.0.5 (incluido en Vite+) | Unitario/componentes |
| Tests E2E | Playwright | 1.65.0 | Flujos críticos |
| Estilo PHP | Laravel Pint | 1.27.x | Starter kit oficial |
| Análisis PHP | Larastan/PHPStan | 3.9.x | Starter kit oficial |

## 3. Por qué estas versiones

### 3.1 PHP 8.5.12-1

- PHP 8.5 está en soporte activo hasta diciembre de 2027 y seguridad hasta diciembre de 2029.
- PHP 8.4 está en soporte activo solo hasta diciembre de 2026; un proyecto nuevo no debería arrancar en una rama que sale de soporte activo en semanas.
- PHP 8.3 está en soporte de seguridad; no se elige para un proyecto nuevo.
- PHP 8.6 está en RC7; no se usa en producción.
- `8.5.12-1` es la rebuild Windows del 2026-10-26 que corrige la dependencia Brotli.
- SHA-256 del ZIP NTS x64: `2a36a2edcb7a5b9252f638fd5e4cf84d7f6e066092654220dc0b63e5cf4e9723`.
- Se instala como NTS porque se usa CLI/FastCGI, no como módulo de Apache.

### 3.2 Laravel 13

- Requiere PHP 8.3–8.5.
- Liberado el 2026-03-17.
- Bug fixes hasta Q3 2027; seguridad hasta 2028-03-17.
- Laravel 12 sigue mantenido, pero su seguridad termina antes y no aporta ventaja para un proyecto nuevo.
- Se usa el esqueleto oficial con Fortify, Inertia y React para no reconstruir autenticación y layouts.

### 3.3 React 19 + Inertia 3

- Inertia evita mantener dos repositorios y dos sistemas de autenticación.
- React 19 es la versión estable actual.
- TypeScript 5.9 se mantiene dentro del rango del starter kit; TypeScript 7 no se adopta sin validar todo el toolchain.
- No se usa Next.js: Laravel ya resuelve rutas, auth, sesiones y renderizado; añadir Next duplicaría infraestructura.

### 3.4 Vite+ 1.4.0 / Vite 8.3.8

- El starter kit oficial de Laravel 13 usa Vite+ 1.4.0, que integra Vite y Vitest 5.0.5.
- Si se prefiere Vite estándar, la combinación validada por peer dependencies es Vite 8.3.8 + `@vitejs/plugin-react` 6.3.0 + `laravel-vite-plugin` 3.2.1.
- Node 24.16.0 cumple los requisitos de Vite 8 (`^20.19.0 || >=22.12.0`).
- No se mezclan ambos bundlers en el mismo proyecto.

### 3.5 Tailwind CSS 4.3

- Tailwind 4 usa el plugin de Vite y configuración CSS-first.
- Es la versión que usa el starter kit oficial.
- No se añade un framework de componentes pesado en la primera etapa; se usan componentes propios y, si hace falta, Radix UI sin adoptar un design system completo.

### 3.6 MySQL 8.4 LTS

- MySQL 8.0.46 está EOL desde abril de 2026; no se usa para el proyecto.
- MySQL 8.4 LTS es la actualización conservadora y mantiene compatibilidad con Laravel.
- Laravel 13 soporta MySQL 5.7+, pero el criterio del proyecto es una versión con soporte vigente.
- Se usa `utf8mb4`, `utf8mb4_unicode_ci` o `utf8mb4_0900_ai_ci`, `InnoDB` y zona horaria UTC.
- PostgreSQL 18.7 queda como alternativa si la actualización de MySQL no es viable. PostgreSQL 19 está en RC2; no se usa hasta su GA y validación.

## 4. Arquitectura de aplicación

```text
MB Barber
├── mb-barber/                 # Laravel 13
│   ├── app/
│   │   ├── Http/Controllers/
│   │   ├── Http/Middleware/
│   │   ├── Models/
│   │   ├── Policies/
│   │   ├── Actions/
│   │   └── Services/
│   ├── database/migrations/
│   ├── resources/js/
│   │   ├── pages/
│   │   ├── layouts/
│   │   ├── components/
│   │   └── routes/
│   ├── routes/web.php
│   ├── tests/Feature/
│   ├── tests/Unit/
│   └── tests/Browser/
├── docs/
└── .git/
```

### 4.1 Separación admin / usuario diario

No se crean dos aplicaciones. Se crean dos áreas dentro del mismo Laravel:

| Área | Ruta | Usuario | Contenido |
|---|---|---|---|
| Pública | `/` | Visitante/cliente | Información, reserva si se habilita |
| Operación diaria | `/app` | Staff/barbero/recepción | Agenda, clientes, servicios del día |
| Administración | `/admin` | Administrador | Usuarios, barberos, servicios, horarios, reportes |

- Middleware de rol: `role:admin` para `/admin`, `auth` para `/app`.
- Políticas por recurso para evitar autorización solo por ruta.
- Roles iniciales: `admin` y `staff`. Si se necesita, `manager` se añade después.
- Layouts y navegación separados, pero modelos, validaciones y servicios compartidos.
- Un usuario admin puede entrar a `/app`; un staff no puede entrar a `/admin`.

### 4.2 Dominio inicial

- `users`: autenticación y rol.
- `barbers`: barbero, estado, color de agenda.
- `services`: nombre, duración, precio, estado.
- `clients`: datos de contacto y notas.
- `appointments`: cliente, barbero, servicio, inicio, fin, estado.
- `schedules`: disponibilidad semanal por barbero.
- `time_offs`: bloqueos, vacaciones y ausencias.
- `settings`: parámetros del negocio.

No se implementan pagos, inventario, comisiones ni notificaciones externas en el primer MVP. Se reservan como extensiones.

### 4.3 Decisiones técnicas

- Sesiones y colas con driver `database` al inicio; no se exige Redis.
- Cache `database` o `file`; no se añade Redis hasta que haya una necesidad medida.
- Zona horaria de aplicación: `America/Mexico_City` o la del negocio, con almacenamiento UTC.
- Formatos de fecha ISO 8601 en API/Inertia.
- Archivos locales en `storage/app/public`; almacenamiento externo se decide al desplegar.
- Correo con SMTP; notificaciones WhatsApp/SMS fuera del MVP.
- No se usan paquetes de administración genéricos; el admin se construye con las pantallas necesarias.

## 5. Testing

| Nivel | Herramienta | Alcance |
|---|---|---|
| Unitario PHP | PHPUnit | Acciones, reglas de disponibilidad, cálculo de horarios |
| Feature PHP | PHPUnit | Rutas, auth, policies, validación, transacciones |
| Unitario/componentes JS | Vitest | Utilidades, hooks y componentes críticos |
| E2E | Playwright | Login, crear cita, reprogramar, cancelar, admin |

- Pruebas rápidas con SQLite en memoria para unidades y features que no dependan del motor.
- Pruebas de integración contra MySQL 8.4 para migraciones, constraints y consultas críticas.
- Playwright contra el servidor Laravel local con base de datos de prueba.
- Cobertura mínima inicial: 70% en reglas de negocio; no se persigue cobertura global alta a costa de pruebas frágiles.

## 6. Seguridad y configuración

- `.env` fuera de Git; `.env.example` sin secretos.
- `APP_KEY` por entorno; nunca reutilizar entre local y producción.
- Contraseñas con el hash por defecto de Laravel; mínimo 12 caracteres para admin.
- CSRF, cookies `HttpOnly`, `SameSite=Lax`, `Secure` en producción.
- Rate limiting en login y reservas públicas.
- Validación con Form Requests; no confiar en datos de Inertia.
- Policies para cada recurso; no usar `is_admin` disperso en controladores.
- Logs sin datos sensibles; no registrar contraseñas ni tokens.
- Dependencias con `composer.lock` y `package-lock.json`; actualizaciones revisadas.
- Backups de base de datos antes de migraciones en producción.

## 7. Compatibilidad y límites

- La aplicación debe ser portable a Linux; evitar rutas Windows, comandos PowerShell y dependencias nativas innecesarias.
- No se usa MySQL 8.0.46 como base del proyecto.
- No se usa PHP 8.6 RC.
- No se usa Docker en la ruta inicial.
- No se usa Herd como runtime principal.
- No se adopta TypeScript 7, Vite 8 estándar y Vite+ al mismo tiempo, ni dos bases de datos.

## 8. Fuentes

- PHP soportado: https://www.php.net/supported-versions.php
- PHP 8.5 Windows: https://www.php.net/downloads.php?os=windows&version=8.5
- PHP 8.5.12: https://www.php.net/releases/8_5_12.php
- Laravel 13: https://laravel.com/docs/13.x/releases
- Laravel database: https://laravel.com/docs/13.x/database
- Laravel frontend: https://laravel.com/docs/13.x/frontend
- Starter kit React: https://github.com/laravel/react-starter-kit
- MySQL EOL: https://www.mysql.com/support/eol-notice.html
- PostgreSQL: https://www.postgresql.org/support/versioning/
- Node releases: https://nodejs.org/en/about/previous-releases

## 9. Conclusión

El stack queda fijado: PHP 8.5.12-1 aislado, Laravel 13, React 19/Inertia 3, TypeScript 5.9, Tailwind 4, Vite+ 1.4 (o Vite 8.3.8 como alternativa), MySQL 8.4 LTS y pruebas PHPUnit/Vitest/Playwright. La clasificación sigue siendo **B — LISTO CON CONDICIONES** hasta instalar y verificar PHP y la base de datos.
