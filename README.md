# MB Barber

Base técnica de MB Barber, un sistema para la administración integral de barberías. Esta etapa inicializa Laravel 13 con Inertia, React, TypeScript y Tailwind CSS; no incluye todavía módulos de negocio.

## Stack

- PHP 8.5.12
- Laravel 13
- Inertia.js 3 + React 19
- TypeScript 5.9
- Tailwind CSS 4
- Vite 8
- MySQL 8.4 LTS como base de datos objetivo

## Requisitos

- PHP 8.3 o superior con `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo` y `curl`
- Composer 2.11
- Node.js 24 y npm 11
- MySQL 8.4 LTS para desarrollo

## Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
```

Configura las credenciales de MySQL en `.env` antes de ejecutar migraciones. No se deben versionar credenciales reales ni el archivo `.env`.

## Desarrollo

```bash
composer run dev
```

También se pueden ejecutar las capas por separado:

```bash
php artisan serve
npm run dev
```

## Validación

```bash
npm run typecheck
npm run build
npm run format:check
php artisan test
vendor/bin/pint --test
composer validate --strict
```

## Estructura relevante

- `routes/web.php`: rutas técnicas de inicio y estado del sistema.
- `resources/js/pages`: páginas Inertia.
- `resources/js/layouts`: layout público compartido.
- `resources/js/components`: componentes de interfaz reutilizables.
- `resources/css/app.css`: tokens visuales, estilos base y utilidades.
- `docs/fase-0.5`: documentación de la inicialización técnica.

## Estado

La aplicación arranca y renderiza las páginas técnicas sin depender de una base de datos. La conexión real a MySQL 8.4 LTS queda pendiente de credenciales autorizadas y de la instalación aprobada.
