# Fase 0.4.8 — Plan de inicio de desarrollo

- **Fecha:** 2026-11-13
- **Objetivo:** iniciar MB Barber con la ruta A, sin S0-B y sin modificar el entorno activo durante esta fase.
- **Estado:** planificado; no ejecutado.
- **Clasificación:** B — LISTO CON CONDICIONES.

## 1. Reglas del plan

1. No ejecutar S0-B.
2. No modificar el PHP de Herd, `php.ini`, `php.json`, PATH, ACL, servicios ni variables globales.
3. Usar un PHP independiente por ruta absoluta.
4. No usar MySQL 8.0.46 como base del proyecto.
5. No iniciar Docker.
6. Crear el proyecto en una subcarpeta limpia.
7. Git desde el primer commit.
8. Cada etapa termina con evidencia verificable.

## 2. Secuencia

### P0 — Autorización y preparación del runtime

**Objetivo:** dejar un PHP 8.5.12 independiente y una base de datos soportada.

Tareas:

1. Descargar el ZIP `PHP 8.5.12-1` NTS x64 desde php.net.
2. Verificar SHA-256 `2a36a2edcb7a5b9252f638fd5e4cf84d7f6e066092654220dc0b63e5cf4e9723`.
3. Descomprimir en `%USERPROFILE%\Tools\php\8.5.12`.
4. Copiar `php.ini-development` a `php.ini` y habilitar:
   - `extension_dir = "ext"`
   - `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `sodium`, `zip`
   - `pdo_pgsql` solo si se elige PostgreSQL
5. Configurar `curl.cainfo` y `openssl.cafile` con un CA bundle local.
6. Verificar `php -v`, `php -m` y `php --ini` con la ruta absoluta.
7. Instalar/actualizar MySQL 8.4 LTS con la cuenta administrativa separada, o instalar PostgreSQL 18.7 si se elige la alternativa.
8. Crear base `mb_barber` y usuario dedicado, sin usar `root`.
9. No cambiar el PATH global; crear un script local `tools\php.ps1` o similar que apunte al PHP elegido.

Aceptación:

- `PHP 8.5.12` responde con las extensiones requeridas.
- `composer --version` funciona usando ese PHP.
- La base de datos responde y el usuario dedicado puede crear tablas.
- Herd sigue en 8.4.23 y no fue modificado.

Comandos de referencia, no ejecutados en esta fase:

```powershell
& "$env:USERPROFILE\Tools\php\8.5.12\php.exe" -v
& "$env:USERPROFILE\Tools\php\8.5.12\php.exe" -m
& "$env:USERPROFILE\Tools\php\8.5.12\php.exe" "C:\composer\composer.phar" --version
```

### P1 — Scaffold del proyecto

**Objetivo:** crear Laravel 13 con React, TypeScript, Inertia y Tailwind.

Tareas:

1. Crear `C:\Users\desoft\Desktop\Sistemas\MB Barber\mb-barber`.
2. Usar el instalador oficial de Laravel 13 o el starter kit React oficial, seleccionando React + TypeScript.
3. Si el instalador no está disponible, clonar el starter kit React de Laravel en la versión compatible con Laravel 13 y limpiar su historial Git.
4. Ejecutar `composer install` con el PHP 8.5.12.
5. Copiar `.env.example` a `.env`, generar `APP_KEY` y configurar la base de datos.
6. Ejecutar las migraciones iniciales.
7. Ejecutar `npm install` con Node 24.
8. Ejecutar build de producción y servidor local.

Aceptación:

- `php artisan about` funciona con PHP 8.5.12.
- `php artisan migrate` termina sin errores.
- `npm run build` termina sin errores.
- La pantalla inicial responde en local.
- El proyecto no depende de Herd.

### P2 — Control de versiones y calidad

**Objetivo:** congelar el baseline antes del dominio.

Tareas:

1. Inicializar Git en la raíz del workspace o en `mb-barber`; decidir una sola ubicación y documentarla.
2. Añadir `.gitignore` para `.env`, `vendor`, `node_modules`, `storage` generado, builds y bases locales.
3. Primer commit: scaffold limpio, sin secretos.
4. Configurar Pint, Larastan/PHPStan y PHPUnit.
5. Configurar Vitest y Playwright.
6. Crear un script único de verificación: lint PHP, análisis estático, tests PHP, types, tests JS y build.
7. Ejecutar la verificación completa.

Aceptación:

- Un comando reproducible ejecuta todas las verificaciones.
- El primer commit no contiene secretos ni artefactos.
- `composer.lock` y `package-lock.json` están versionados.

### P3 — Autenticación, roles y áreas

**Objetivo:** separar administración y operación diaria.

Tareas:

1. Configurar Fortify y el flujo de login.
2. Añadir rol `admin` y rol `staff` a `users`.
3. Crear middleware `role:admin`.
4. Crear rutas `/app` y `/admin` con layouts separados.
5. Crear policies base para usuarios y recursos.
6. Crear pruebas de acceso permitido/denegado.
7. Crear un seeder de admin local, sin contraseña en Git.

Aceptación:

- `staff` no puede acceder a `/admin`.
- `admin` puede acceder a `/admin` y `/app`.
- Invitado es redirigido al login.
- Pruebas de autorización pasan.

### P4 — Dominio mínimo

**Objetivo:** modelar el negocio antes de la UI.

Tareas:

1. Migraciones y modelos: `barbers`, `services`, `clients`, `appointments`, `schedules`, `time_offs`, `settings`.
2. Relaciones y constraints.
3. Form Requests y validaciones.
4. Acciones de dominio: crear cita, reprogramar, cancelar, calcular disponibilidad.
5. Policies por recurso.
6. Factories y seeders de desarrollo.
7. Pruebas unitarias y feature.

Aceptación:

- Las migraciones corren desde cero.
- No se pueden crear citas solapadas para el mismo barbero.
- No se puede reservar fuera de horario.
- Las reglas críticas tienen pruebas.

### P5 — Operación diaria

**Objetivo:** pantalla útil para el día a día.

Tareas:

1. Agenda diaria/semanal por barbero.
2. Alta rápida de cliente y cita.
3. Reprogramar y cancelar.
4. Estados de cita: pendiente, confirmada, atendida, cancelada, no asistió.
5. Búsqueda de clientes.
6. Validaciones de negocio y mensajes claros.

Aceptación:

- Recepción puede crear una cita en menos de un minuto.
- La agenda refleja cambios sin recargar manualmente la página.
- Los errores de solapamiento se muestran sin perder datos.

### P6 — Administración

**Objetivo:** configurar el negocio sin tocar la base de datos.

Tareas:

1. CRUD de barberos, servicios y horarios.
2. Bloqueos y ausencias.
3. Gestión de usuarios y roles.
4. Parámetros del negocio.
5. Reportes básicos: citas por día, ingresos estimados, servicios más usados.

Aceptación:

- Un admin puede dejar el negocio configurado desde cero.
- Los cambios de horario afectan la disponibilidad.
- Los reportes cuadran con las citas.

### P7 — Endurecimiento y salida

**Objetivo:** dejar una base lista para crecer.

Tareas:

1. Rate limiting, CSRF, cookies y cabeceras de seguridad.
2. Backups y restauración probados.
3. Logs y manejo de errores.
4. Pruebas E2E de los flujos críticos.
5. Documentación de instalación, variables y despliegue.
6. Revisión de dependencias y actualizaciones.
7. Despliegue en un entorno de staging.

Aceptación:

- Playwright cubre login, cita, reprogramación, cancelación y admin.
- Un backup se restaura en un entorno limpio.
- El staging usa HTTPS y variables de producción.

## 3. Separación de experiencias

| Área | Ruta | Navegación | Permisos |
|---|---|---|---|
| Pública | `/` | Información y reserva | Invitado |
| Operación | `/app` | Agenda, clientes, citas | `staff`, `admin` |
| Administración | `/admin` | Barberos, servicios, horarios, usuarios, reportes | `admin` |

No se crean dos frontends ni dos bases de datos. La separación es de rutas, layouts, navegación y policies. El dominio y los servicios se comparten.

## 4. Orden de pruebas

1. Unidad: reglas de disponibilidad y cálculo de intervalos.
2. Feature: rutas, auth, policies, validación y transacciones.
3. Integración: migraciones y constraints contra MySQL 8.4.
4. Componentes: formularios y estados de agenda con Vitest.
5. E2E: flujos completos con Playwright.

## 5. Riesgos del plan

| Riesgo | Mitigación |
|---|---|
| El instalador oficial no está disponible | Usar starter kit React oficial como plantilla y limpiar Git |
| PHP 8.5.12 no carga una extensión | Revisar `php.ini`, `extension_dir` y DLL; no tocar Herd |
| MySQL 8.4 no se puede actualizar | Usar PostgreSQL 18.7; no usar MySQL 8.0 |
| Vite+ y Vitest no se integran como se espera | Usar Vite 8.3.8 estándar y Vitest 5.1.0 |
| El usuario diario no tiene admin | Usar la cuenta administrativa separada solo para instalación |
| Se mezcla documentación y código | Proyecto en `mb-barber`; docs fuera del árbol Laravel |
| Se filtra `.env` | `.gitignore` y revisión antes del primer commit |

## 6. Criterios de aborto

- El SHA-256 de PHP no coincide.
- PHP 8.5.12 no carga las extensiones mínimas.
- La base de datos elegida no está soportada.
- El scaffold mezcla archivos del workspace y no se puede aislar.
- Se requiere modificar Herd o PATH para continuar.
- Se detecta un secreto en Git antes del primer commit.

## 7. Primera semana propuesta

| Día | Entregable |
|---|---|
| 1 | PHP 8.5.12 verificado y base de datos soportada |
| 2 | Laravel 13 + React/Inertia scaffold y build |
| 3 | Git, lint, análisis estático, PHPUnit, Vitest, Playwright |
| 4 | Auth, roles, `/app` y `/admin` |
| 5 | Dominio mínimo y primera migración con pruebas |

## 8. Relación con S0-B

S0-B no aparece en ninguna etapa. No es requisito para P0-P7. Si más adelante se autoriza, debe ejecutarse como un procedimiento separado, con su propia ventana, auditoría y rollback, sin mezclarlo con la preparación del proyecto.

## 9. Conclusión

El plan permite iniciar MB Barber con un runtime independiente, una base soportada y un baseline verificable. La clasificación es **B — LISTO CON CONDICIONES**: las condiciones son P0 (PHP y base de datos) y P1-P2 (scaffold y calidad). No se requiere S0-B.
