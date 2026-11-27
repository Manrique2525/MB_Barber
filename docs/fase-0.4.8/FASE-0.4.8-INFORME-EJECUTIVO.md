# Fase 0.4.8 — Informe ejecutivo

- **Fecha:** 2026-11-13
- **Fase:** 0.4.8 — cierre de preparación y ruta segura de inicio
- **Alcance:** decidir si S0-B es indispensable, comparar alternativas, fijar el stack y definir el plan mínimo de inicio de MB Barber.
- **Restricciones respetadas:** no se ejecutó S0-B; no se instaló ni actualizó nada; no se modificó PATH, PHP de Herd, `php.ini`, `php.json`, ACL, cuentas, firewall, servicios, variables de entorno ni configuraciones globales; no se inicializó Laravel.
- **Resultado:** se crean exactamente cinco documentos en `docs\fase-0.4.8`.

## 1. Clasificación final

**B — LISTO CON CONDICIONES.**

Escala aplicada:

- **A — LISTO PARA INICIAR PREPARACIÓN DEL PROYECTO:** todos los prerrequisitos están instalados y verificados.
- **B — LISTO CON CONDICIONES:** se puede iniciar, pero hay condiciones explícitas pendientes.
- **C — NO LISTO:** falta un prerrequisito crítico o la ruta es inviable.

MB Barber puede iniciar su preparación sin ejecutar S0-B, pero todavía no debe declararse listo para desarrollo sin instalar/verificar tres condiciones principales: PHP 8.5.12 aislado, base de datos soportada y proyecto Laravel vacío con control de versiones. Ninguna de esas condiciones requiere modificar el PHP activo de Herd.

## 2. Decisión de ruta

Se elige la **Alternativa A: PHP CLI independiente + base de datos local soportada**, manteniendo Herd y su PHP web intactos.

- PHP de desarrollo: `8.5.12-1` NTS x64, instalado en una ruta propia del usuario y usado por ruta absoluta.
- Backend: Laravel 13.x.
- Frontend: React 19 + TypeScript + Tailwind CSS 4, integrado con Laravel mediante Inertia.
- Base de datos: MySQL 8.4 LTS como opción principal; PostgreSQL 18.7 como alternativa si la instalación/upgrade de MySQL no es viable.
- Testing: PHPUnit, Vitest y Playwright.
- Herramientas existentes que se conservan: Node 24.16.0, npm 11.13.0, Git 2.52.0, Composer 2.10.2.

La ruta A evita depender del PHP de Herd para compilar, ejecutar Artisan, correr pruebas o instalar dependencias. Herd puede seguir sirviendo sitios web si se necesita, pero no será el runtime principal del proyecto.

## 3. ¿S0-B es indispensable?

**No.** S0-B no es indispensable para iniciar la preparación de MB Barber.

La evidencia es la siguiente:

1. El PHP CLI activo ya es Herd `8.4.23` y Laravel 13 acepta PHP `8.3–8.5`; por tanto, existe un runtime funcional inmediato.
2. Composer `2.10.2` funciona con ese PHP y puede ejecutar Artisan y PHPUnit.
3. Node 24.16.0, npm 11.13.0 y Git 2.52.0 están operativos.
4. La ruta A puede usar un PHP independiente `8.5.12-1`, sin tocar Herd, PATH ni el PHP web.
5. S0-B sigue siendo un procedimiento de reparación/sustitución del PHP de Herd; no es un requisito del proyecto Laravel ni de la base de datos.

S0-B sigue siendo útil para estabilizar Herd, pero es una decisión independiente y no autorizada en esta fase. No debe presentarse como precondición del desarrollo.

## 4. Hallazgos que condicionan la decisión

### 4.1 PHP activo y PHP secundario

- `php` resuelve a `C:\Users\User\.config\herd\bin\php84\php.exe`, versión `8.4.23` NTS x64.
- `where php` también encuentra `C:\php\php.exe`, versión `8.3.33`; no es el PHP activo.
- El PHP 8.3.33 está en soporte de seguridad, no en soporte activo, y no incluye `redis`, `mongodb` ni `herd`.
- El PHP de Herd 8.4.23 tiene las extensiones necesarias para Laravel, pero no debe ser el runtime principal si se busca independencia.

### 4.2 Base de datos

- MySQL `8.0.46` está activo en el servicio `MySQL80`.
- MySQL 8.0 alcanzó End of Life en abril de 2026; `8.0.46` fue la última versión de esa rama.
- No se debe adoptar MySQL 8.0.46 como base de datos de un proyecto nuevo.
- MySQL 8.4 LTS es la ruta de actualización conservadora; PostgreSQL 18.7 es la alternativa estable si se prefiere una instalación nueva.

### 4.3 Docker y WSL

- Docker Desktop `4.86.0` está instalado, pero el motor está detenido.
- El contexto `desktop-linux` no responde y la distro WSL `docker-desktop` está detenida.
- Docker no es la ruta más simple: exige iniciar el motor, consumir recursos y mantener una capa adicional de configuración.

### 4.4 Workspace

- `C:\Users\desoft\Desktop\Sistemas\MB Barber` contiene solo `docs`; al inicio de la fase había 67 archivos y, tras crear los cinco documentos, 72.
- No existe `artisan` ni proyecto Laravel.
- El proyecto debe crearse en una subcarpeta limpia, por ejemplo `mb-barber`, para no mezclar el código con la documentación de fases.

### 4.5 Pendientes de 0.4.7

La fase 0.4.7 cerró con clasificación **APTO CON CONDICIONES** para S0-B. Esos pendientes se revisan aquí, pero no se convierten en PASS ni se ejecutan:

| Pendiente 0.4.7 | Estado | Impacto en el inicio de MB Barber | Tratamiento |
|---|---|---|---|
| C-04 runtime | PENDING | Ninguno si no se ejecuta S0-B | Solo se obtiene durante S0-B; no se marca PASS |
| Detención activa | PENDING | Ninguno para la ruta A | Prueba sintética no sustituye la detención real |
| R1/R2 activos | PENDING | Ninguno para la ruta A | Rollback activo sigue siendo condición de S0-B |
| C-05 a C-08 | No revisados | Ninguno para la ruta A | C-05 `php.json` atómico; C-06 contradicción hash/directivas; C-07 precondiciones que no abortan; C-08 cierre forzado. Revisar antes de S0-B |
| Integración Herd | Inferida | Bajo, porque Herd no será runtime del proyecto | No se certifica como soporte |
| Rollback tras éxito aparente | PENDING | Ninguno para la ruta A | Condición de S0-B |

Conclusión de los pendientes: **no bloquean la preparación del proyecto**, pero impiden declarar S0-B listo para ejecución. La clasificación B de 0.4.8 se debe a PHP/base de datos/proyecto, no a estos pendientes.

## 5. Condiciones para pasar de B a A

1. **PHP independiente:** descargar `PHP 8.5.12-1` NTS x64 desde php.net, verificar el SHA-256 `2a36a2edcb7a5b9252f638fd5e4cf84d7f6e066092654220dc0b63e5cf4e9723`, descomprimir en una ruta del usuario y validar extensiones.
2. **Base de datos soportada:** instalar/actualizar a MySQL 8.4 LTS o instalar PostgreSQL 18.7; crear base y usuario dedicados para MB Barber.
3. **Proyecto aislado:** crear Laravel 13 en `MB Barber\mb-barber`, con `.env` propio y sin depender de Herd.
4. **Control de versiones:** inicializar Git, `.gitignore` y primer commit vacío antes de agregar dominio.
5. **Calidad:** dejar operativos Pint, PHPUnit, Vitest y Playwright antes de implementar funcionalidades.

## 6. Riesgos y mitigaciones

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Usar MySQL 8.0.46 por comodidad | Deuda de seguridad y soporte | No usarlo como base del proyecto; migrar a 8.4 LTS o PostgreSQL 18.7 |
| Usar el PHP de Herd como runtime principal | Acoplamiento y cambios futuros de Herd | PHP 8.5.12 independiente, invocado por ruta absoluta |
| Instalar PHAR/dependencias con el PHP equivocado | Extensiones o versiones inconsistentes | Definir `PHP_EXE` y usarlo en todos los comandos |
| Iniciar Docker sin necesidad | Mayor complejidad y consumo | Descartar Docker para la ruta inicial |
| Mezclar documentación y código | Ruido, permisos y despliegues confusos | Proyecto en subcarpeta `mb-barber` |
| Adoptar versiones “latest” sin validar | Incompatibilidades de tooling | Pins y `composer.lock`/`package-lock.json`; validar con starter kit oficial |

## 7. Evidencia y fuentes

- PHP soportado: https://www.php.net/supported-versions.php
- PHP Windows 8.5: https://www.php.net/downloads.php?os=windows&version=8.5
- PHP 8.5.12: https://www.php.net/releases/8_5_12.php
- Laravel 13: https://laravel.com/docs/13.x/releases
- Laravel 13 y bases de datos: https://laravel.com/docs/13.x/database
- Laravel React starter kit: https://github.com/laravel/react-starter-kit
- MySQL 8.0 EOL: https://www.mysql.com/support/eol-notice.html
- PostgreSQL: https://www.postgresql.org/support/versioning/
- Node: https://nodejs.org/en/about/previous-releases

## 8. Conclusión

La ruta más simple y segura es independiente de S0-B: PHP 8.5.12 aislado, Laravel 13, React/Inertia, Tailwind y una base de datos soportada. La clasificación es **B — LISTO CON CONDICIONES** porque esas piezas aún no están instaladas y verificadas. S0-B puede posponerse o descartarse para el desarrollo; no bloquea el inicio.
