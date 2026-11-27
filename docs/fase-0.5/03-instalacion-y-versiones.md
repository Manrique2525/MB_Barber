# Fase 0.5 — Instalación y versiones

## Runtime y herramientas

| Herramienta | Versión | Ubicación / observación |
|---|---|---|
| PHP CLI | 8.5.12 | `C:\Users\desoft\Tools\PHP\8.5.12\php.exe` |
| Wrapper PHP | — | `C:\Users\desoft\Tools\bin\php85.ps1` |
| Composer | 2.11.2 | `C:\Users\desoft\Tools\Composer\2.11.2\composer.phar` |
| Wrapper Composer | — | `C:\Users\desoft\Tools\bin\composer85.ps1` |
| Node.js | 24.16.0 LTS | Sin cambios globales |
| npm | 11.13.0 | Sin cambios globales |
| Git | 2.52.0.windows.1 | Repositorio local inicializado |
| MySQL Server | 8.0.46 | Servicio `MySQL80` en ejecución; objetivo final 8.4 LTS |

Herd conserva PHP web 8.4.23 y Composer global 2.10.2. No se modificaron PATH, ACL, servicios de Herd, cuentas ni configuraciones compartidas.

## Extensiones PHP verificadas

`ctype`, `curl`, `fileinfo`, `json`, `mbstring`, `openssl`, `PDO`, `pdo_mysql`, `tokenizer` y `xml`.

`pdo_sqlite` también está disponible en el runtime, pero la configuración de la aplicación y de PHPUnit no lo usa como sustituto de MySQL.

## Backend

| Paquete | Versión instalada |
|---|---|
| `laravel/framework` | 13.42.0 |
| `inertiajs/inertia-laravel` | 3.7.0 |
| `laravel/tinker` | 3.1.0 |
| `laravel/pail` | 1.3.0 |
| `laravel/pao` | 1.1.5 |
| `laravel/pint` | 1.32.3 |
| `phpunit/phpunit` | 12.5.44 |
| `nunomaduro/collision` | 8.9.6 |
| `mockery/mockery` | 1.6.15 |
| `fakerphp/faker` | 1.24.1 |

El proyecto fue creado con el esqueleto `laravel/laravel` 13.11.0 y el framework resolvió a 13.42.0. El autoload de Composer quedó regenerado y `composer.lock` está sincronizado con `composer.json`.

`composer.json` fue ajustado para:

- usar el nombre `mb-barber/app`;
- eliminar migraciones automáticas del script `setup`;
- eliminar el script de post-creación que usaba SQLite;
- mantener `composer.lock` reproducible.

Se ejecutó `composer update --lock` para corregir el hash del lock sin actualizar versiones de paquetes.

## Frontend

| Paquete | Versión |
|---|---|
| `react` | 19.3.1 |
| `react-dom` | 19.3.1 |
| `@inertiajs/react` | 3.11.0 |
| `typescript` | 5.9.3 |
| `vite` | 8.3.8 |
| `@vitejs/plugin-react` | 6.3.0 |
| `laravel-vite-plugin` | 3.2.1 |
| `tailwindcss` | 4.3.5 |
| `@tailwindcss/vite` | 4.3.5 |
| `@types/node` | 26.6.6 |
| `@types/react` | 19.3.0 |
| `@types/react-dom` | 19.3.0 |
| `prettier` | 3.10.1 |
| `prettier-plugin-tailwindcss` | 0.8.1 |

`npm install` dejó 57 paquetes auditados y 0 vulnerabilidades reportadas. Se retiró la dependencia opcional no utilizada `@laravel/multiplex`; con ello desaparecieron los paquetes WASM extraneous que arrastraba y `npm ls --depth=0` quedó limpio.

## Configuración aplicada

- `vite.config.ts` con Laravel Vite Plugin, React, Tailwind y alias `@`.
- `tsconfig.json` estricto, con `noUnusedLocals`, `noUnusedParameters` y alias `@/*`.
- `.prettierrc.json` con plugin de Tailwind y ancho de 100.
- `.prettierignore` para excluir dependencias y artefactos.
- `resources/css/app.css` con tokens de color, tipografía, componentes y utilidades.
- `resources/views/app.blade.php` como plantilla raíz de Inertia.
- `resources/js/app.tsx` con resolución tipada de páginas.

## Base de datos

- Motor objetivo: MySQL 8.4 LTS.
- Instancia local detectada: MySQL 8.0.46, servicio `MySQL80` en ejecución.
- No se crearon bases de datos, usuarios, tablas ni migraciones.
- `.env.example` usa `DB_CONNECTION=mysql`, `utf8mb4` y `utf8mb4_unicode_ci` con valores ilustrativos.
- `phpunit.xml` apunta a MySQL de pruebas, no a SQLite en memoria.

MySQL 8.0.46 está fuera del ciclo de soporte extendido y no debe declararse como destino final de producción.

## Comandos de instalación relevantes

```powershell
composer create-project laravel/laravel:^13.0 .laravel-scaffold --no-scripts
composer require inertiajs/inertia-laravel
php artisan inertia:middleware
npm install
npm run build
```

La instalación se realizó en la raíz del proyecto y la carpeta temporal `.laravel-scaffold` fue eliminada después de mover el esqueleto.
