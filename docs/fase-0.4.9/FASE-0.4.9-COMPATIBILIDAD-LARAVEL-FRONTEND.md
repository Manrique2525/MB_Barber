# Fase 0.4.9 - Compatibilidad Laravel y frontend

## 1. Resultado

El stack propuesto es compatible a nivel de dependencias y de build frontend. No se instaló Laravel ni se creó la aplicación, por lo que la compatibilidad es de resolución de paquetes y de compilación, no una prueba end-to-end de MB Barber.

| Capa | Versión validada | Estado |
|---|---|---|
| PHP | `8.5.12` | Compatible con Laravel 13 |
| Laravel framework | `13.42.0` | Resuelto en dry-run |
| Laravel skeleton | `laravel/laravel 13.x` | Requiere framework `^13.17` |
| Inertia Laravel | `3.7.0` | Consultado en Packagist |
| Inertia React | `3.11.0` | Instalado y compilado |
| React / React DOM | `19.3.1` | Instalado y compilado |
| TypeScript | `5.9.3` | Typecheck sin errores |
| Vite | `8.3.8` | Build correcto |
| Laravel Vite Plugin | `3.2.1` | Compatible con Vite 8 |
| `@vitejs/plugin-react` | `6.3.0` | Compatible con Vite 8 |
| Tailwind CSS | `4.3.5` | Build correcto |
| `@tailwindcss/vite` | `4.3.5` | Compatible con Vite 8 |
| Node.js | `24.16.0` | Cumple requisitos de Vite 8 |

## 2. Laravel 13

Datos verificados:

- Rama Laravel 13 liberada el `2026-03-17`.
- Última versión estable consultada: `v13.42.0`.
- Bug fixes de la rama: hasta Q3 2027.
- Security fixes de la rama: hasta `2028-03-17`.
- PHP requerido: `^8.3`.
- El esqueleto oficial requiere `laravel/framework ^13.17`.
- Laravel 13 usa Symfony `8.1` en la resolución actual.
- Laravel 13 acepta PHP `8.3`, `8.4` y `8.5`; PHP `8.5.12` está dentro del rango.

Resolución de dependencias:

```text
composer update --dry-run --no-interaction --no-progress
74 packages resolved
laravel/framework v13.42.0
symfony/* v8.1.*
guzzlehttp/guzzle v8.5.0
```

No hubo conflictos de plataforma con PHP `8.5.12`. No se escribió `composer.lock` ni se instaló `vendor`.

## 3. Inertia

| Componente | Versión | Observación |
|---|---|---|
| `inertiajs/inertia-laravel` | `3.7.0` | Consulta Packagist; compatible con Laravel 11/12/13 y PHP `^8.2` |
| `@inertiajs/react` | `3.11.0` | Requiere React `^19.0.0` |
| React | `19.3.1` | Cumple peer dependency |
| React DOM | `19.3.1` | Cumple peer dependency |

La instalación frontend no reportó conflictos de peer dependencies. Los peers opcionales de Inertia (`@inertiajs/echo`, `@inertiajs/fontaine`) no se instalaron; no son necesarios para el arranque básico.

## 4. React y TypeScript

- React y React DOM están en `19.3.1`.
- `@types/react` y `@types/react-dom` están en `19.3.0`.
- TypeScript validado: `5.9.3`.
- TypeScript más reciente consultado: `7.0.2`.
- No se adoptó TypeScript 7 porque no se validó con este stack.

El proyecto temporal incluyó:

- `createRoot` de React 19.
- Un componente con `Link` de Inertia.
- Tipado TSX.
- Tailwind CSS 4.
- `tsc --noEmit` y `vite build`.

Resultado: typecheck y build correctos.

## 5. Vite y Tailwind

Versiones validadas:

- Vite `8.3.8`.
- `laravel-vite-plugin` `3.2.1`.
- `@vitejs/plugin-react` `6.3.0`.
- Tailwind CSS `4.3.5`.
- `@tailwindcss/vite` `4.3.5`.

Requisitos:

| Paquete | Requisito | Cumplimiento |
|---|---|---|
| Vite 8 | Node `^20.19.0 || >=22.12.0` | Node `24.16.0` cumple |
| `laravel-vite-plugin` 3.2.1 | Vite `^8.0.0` | Vite `8.3.8` cumple |
| `@vitejs/plugin-react` 6.3.0 | Vite `^8.0.0` | Vite `8.3.8` cumple |
| `@tailwindcss/vite` 4.3.5 | Vite 5.2–8 | Vite `8.3.8` cumple |
| `@inertiajs/react` 3.11.0 | React `^19.0.0` | React `19.3.1` cumple |

Build de referencia:

```text
vite v8.3.8 building for production...
581 modules transformed.
dist/assets/app-*.js   347.70 kB | gzip: 107.54 kB
dist/assets/app-*.css    4.78 kB | gzip:   1.64 kB
built in 906ms
```

## 6. Matriz de decisión

| Decisión | Recomendación | Motivo |
|---|---|---|
| Laravel | 13.x | Stack definido en 0.4.8 y compatible con PHP 8.5 |
| Inertia | Laravel 3.7 + React 3.11 | Compatibilidad declarada y build correcto |
| React | 19.3.1 | Versión validada |
| TypeScript | 5.9.3 | Única versión validada |
| Vite | 8.3.8 | Requerido por el plugin Laravel 3.2 |
| Tailwind | 4.3.5 | Integración Vite validada |
| Node | 24.16.0 | Funciona; es mantenimiento LTS |
| Base de datos | MySQL 8.4 LTS o PostgreSQL 18.7 | MySQL 8.0 está EOL |

## 7. Límites de la validación

- No se instaló Laravel.
- No se generó `artisan`.
- No se creó una aplicación Inertia real con Laravel.
- No se probó SSR, autenticación, sesiones, middleware, colas ni almacenamiento.
- No se probó una base de datos real.
- No se probó el frontend dentro de `resources/js` de un proyecto Laravel.
- El build frontend es una prueba de compilación, no una prueba funcional de MB Barber.

## 8. Condiciones

1. Mantener TypeScript `5.9.3` hasta validar TS 7 con el proyecto real.
2. Fijar versiones exactas y lockfile al crear el proyecto.
3. Validar Node 26 LTS solo si se autoriza una actualización; Node 24.16.0 funciona.
4. Instalar y verificar MySQL 8.4 LTS o PostgreSQL 18.7 antes de migraciones.
5. Ejecutar una prueba end-to-end de Laravel + Inertia + Vite + base de datos en una fase posterior.
6. No usar MySQL 8.0.46 como base final.

## 9. Evidencia

En `C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.4.9\evidence`:

- `laravel13-dry-run.txt`
- `frontend-versions.txt`
- `frontend-typecheck.txt`
- `frontend-build.txt`
- `composer-diagnose.txt`
- `isolation-check.json`

## 10. Conclusión

La combinación Laravel 13 + Inertia 3 + React 19 + TypeScript 5.9 + Vite 8 + Tailwind 4 es viable con PHP `8.5.12`. La condición principal no es el stack de aplicación, sino la base de datos y la falta de una prueba end-to-end en un proyecto Laravel real.
