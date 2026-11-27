# Fase 0.5 — Estructura del proyecto

## Raíz

```text
MB Barber/
├── app/
├── bootstrap/
├── config/
├── database/
├── docs/
├── public/
├── resources/
├── routes/
├── storage/
├── tests/
├── .editorconfig
├── .env
├── .env.example
├── .gitattributes
├── .gitignore
├── .npmrc
├── .prettierignore
├── .prettierrc.json
├── artisan
├── composer.json
├── composer.lock
├── package.json
├── package-lock.json
├── phpunit.xml
├── README.md
├── tsconfig.json
└── vite.config.ts
```

`.env`, `vendor`, `node_modules` y `public/build` no se versionan. `public/build` existe localmente tras el build.

## Backend

```text
app/
├── Http/
│   └── Middleware/
│       └── HandleInertiaRequests.php
├── Models/
│   └── User.php
└── Providers/
    └── AppServiceProvider.php

bootstrap/
└── app.php

routes/
├── console.php
└── web.php
```

- `HandleInertiaRequests.php` define la plantilla raíz y comparte `appName` y `flash`.
- `bootstrap/app.php` registra middleware y manejo Inertia de errores.
- `routes/web.php` define `/` y `/sistema`; no ejecuta consultas.
- `app/Models/User.php` pertenece al esqueleto de Laravel y no tiene flujo de autenticación implementado.

## Configuración y datos

```text
config/
database/
├── factories/
├── migrations/
└── seeders/
```

Las migraciones estándar del esqueleto permanecen en el proyecto, pero no fueron ejecutadas. No hay tablas ni datos de negocio.

## Plantillas y assets

```text
resources/
├── css/
│   └── app.css
├── js/
│   ├── app.tsx
│   ├── components/
│   │   ├── layout/
│   │   │   ├── SiteFooter.tsx
│   │   │   └── SiteHeader.tsx
│   │   └── ui/
│   │       ├── ButtonLink.tsx
│   │       ├── StatusCard.tsx
│   │       ├── StatusPill.tsx
│   │       ├── TechCard.tsx
│   │       └── Wordmark.tsx
│   ├── layouts/
│   │   └── PublicLayout.tsx
│   ├── pages/
│   │   ├── Error.tsx
│   │   ├── SystemStatus.tsx
│   │   └── Welcome.tsx
│   └── types/
│       └── index.ts
└── views/
    └── app.blade.php
```

### Responsabilidades frontend

| Archivo | Responsabilidad |
|---|---|
| `app.tsx` | Arranque de Inertia, resolución de páginas y progreso |
| `PublicLayout.tsx` | Cabecera, contenido, pie y fondo común |
| `SiteHeader.tsx` | Navegación y estado activo |
| `SiteFooter.tsx` | Cierre visual y enlace al diagnóstico |
| `ButtonLink.tsx` | Enlace con apariencia de botón y variantes |
| `StatusCard.tsx` | Tarjeta de entorno |
| `StatusPill.tsx` | Indicador verificado/pendiente |
| `TechCard.tsx` | Tarjeta de principios técnicos |
| `Wordmark.tsx` | Identidad tipográfica sin logotipo inventado |
| `Welcome.tsx` | Presentación del stack y principios |
| `SystemStatus.tsx` | Diagnóstico de entorno y MySQL |
| `Error.tsx` | Mensajes de error en español |
| `types/index.ts` | Contratos compartidos de props |

## Pruebas

```text
tests/
├── Feature/
│   └── TechnicalPagesTest.php
├── Unit/
│   └── ExampleTest.php
└── TestCase.php
```

`TechnicalPagesTest` cubre las tres páginas Inertia. `ExampleTest` es la prueba unitaria trivial del esqueleto.

## Documentación

`docs/fase-0.5` contiene exactamente estos siete archivos:

1. `01-informe-ejecutivo.md`
2. `02-arquitectura-inicial.md`
3. `03-instalacion-y-versiones.md`
4. `04-configuracion-y-seguridad.md`
5. `05-validaciones-y-pruebas.md`
6. `06-estructura-del-proyecto.md`
7. `07-pendientes-y-siguiente-paso.md`

Las fases anteriores se conservan en `docs/fase-0.2-etapa-4` hasta `docs/fase-0.4.9`.

## Artefactos

```text
public/build/
├── manifest.json
└── assets/
```

Los assets se generan con `npm run build` y no se versionan. `public/hot` no debe permanecer si no hay un servidor Vite activo.
