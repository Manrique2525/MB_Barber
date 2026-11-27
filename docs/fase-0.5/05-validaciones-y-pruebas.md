# Fase 0.5 — Validaciones y pruebas

## Resumen

| Validación | Resultado |
|---|---|
| `npm run typecheck` | Correcto |
| `npm run build` | Correcto |
| `npm run format:check` | Correcto |
| `vendor/bin/pint --test` | Correcto |
| `php artisan test` | 4 pruebas, 36 aserciones |
| `composer validate --strict` | Correcto |
| `composer audit` | 0 vulnerabilidades |
| `npm audit --audit-level=moderate` | 0 vulnerabilidades |
| `npm ls --depth=0` | Sin dependencias extraneous |
| `php artisan route:list` | 2 rutas propias |
| Comprobación HTTP | 4 de 4 correctas |

## Pruebas automatizadas

Archivo: `tests/Feature/TechnicalPagesTest.php`.

| Prueba | Cobertura |
|---|---|
| Inicio renderiza Inertia `Welcome` | Estado 200, componente y props compartidos |
| Sistema renderiza Inertia `SystemStatus` | Estado 200, PHP y conexión MySQL |
| Ruta desconocida renderiza Inertia `Error` | Estado 404 y prop `status` |

`tests/TestCase.php` usa `withoutVite()` para que las pruebas no dependan de un servidor Vite ni de `public/hot`.

Resultado:

```text
4 pruebas
4 correctas
36 aserciones
```

## Build de producción

```text
593 módulos transformados
CSS: 41.71 kB (7.85 kB gzip)
JS principal: 359.72 kB (112.26 kB gzip)
```

Se generaron `public/build/manifest.json` y los assets con hash en `public/build/assets`. Git ignora `public/build`; los artefactos se regeneran con `npm run build`.

## Comprobación HTTP

Se levantó `php artisan serve` en `127.0.0.1:8125` y se solicitaron las rutas con `curl.exe`.

| Ruta | Estado esperado | Resultado |
|---|---|---|
| `/` | 200 | Correcto |
| `/sistema` | 200 | Correcto |
| `/ruta-inexistente` | 404 | Correcto |
| `/up` | 200 | Correcto |

Se verificó que el HTML inicial contiene el componente Inertia correcto, `appName` y los assets de `public/build`. La respuesta 404 contiene el componente `Error` con `status: 404`.

Evidencia local:

```text
C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.5-http
```

## Hallazgo corregido: `public/hot`

Durante la primera comprobación HTTP se detectó que `public/hot` apuntaba a `http://[::1]:5173`, aunque no había servidor Vite en ejecución. Laravel intentaba cargar assets de desarrollo inexistentes.

Se eliminó el archivo, se confirmó que está cubierto por `.gitignore` y se repitió la comprobación. Las páginas usaron correctamente los assets compilados de `public/build`.

## Higiene de dependencias

`npm install` reportó 57 paquetes auditados. Se retiró `@laravel/multiplex` de `optionalDependencies` porque no se utilizaba. Tras `npm install`, `npm ls --depth=0` quedó sin paquetes extraneous ni dependencias opcionales incumplidas.

## Comandos reproducibles

```powershell
npm run typecheck
npm run build
npm run format:check
php artisan test
vendor/bin/pint --test
composer validate --strict
composer audit
npm audit --audit-level=moderate
php artisan route:list --except-vendor
```

En esta máquina, PHP y Composer se ejecutan mediante:

```powershell
C:\Users\desoft\Tools\bin\php85.ps1
C:\Users\desoft\Tools\bin\composer85.ps1
```

## Limitaciones de la validación

- No se probó en navegador real ni con herramienta headless.
- No se validó la interacción de componentes React en cliente.
- No se probó la conexión real a MySQL ni migraciones.
- No se probó la página 500 con `APP_DEBUG=false`.
- No se ejecutaron pruebas de carga, accesibilidad automatizada ni seguridad ofensiva.
- La comprobación HTTP valida respuesta del servidor y payload Inertia, no la pintura visual final.
