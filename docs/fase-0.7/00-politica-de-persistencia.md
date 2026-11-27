# Fase 0.7 - Política de persistencia

- **Fecha:** 2026-11-18
- **Estado:** Política vigente. La Fase 0.7 no se declara iniciada.
- **Tipo:** Decisión de infraestructura, no decisión de producto.

## 1. Decisión

MySQL 8.4 LTS es el único DBMS autorizado para MB Barber en todos los entornos: desarrollo, pruebas, CI, staging y producción.

- Versión de referencia: MySQL 8.4.13 LTS, publicada el 2026-10-20.
- Antes de instalar se debe confirmar que 8.4.13 sigue siendo la última revisión LTS disponible.
- MySQL 8.0.46 no es aceptable como motor del proyecto: alcanzó End of Life el 2026-04-21.
- SQLite queda prohibido, incluso para pruebas unitarias, pruebas de integración, CI o desarrollo local.
- No se autoriza PostgreSQL ni otro motor como sustituto.

## 2. Alcance

La política aplica a:

- `.env` y `.env.example`;
- `phpunit.xml` y `.env.testing`;
- migraciones, seeders y factories;
- pruebas automatizadas;
- pipelines de CI;
- documentación técnica y operativa.

## 3. Consecuencias

1. La configuración del proyecto debe usar `DB_CONNECTION=mysql`.
2. Las pruebas deben ejecutarse contra una base MySQL de testing separada.
3. No se permite `DB_CONNECTION=sqlite`, `:memory:` ni bases SQLite temporales.
4. MySQL 8.0.46 no puede usarse como solución provisional.
5. La Fase 0.7 permanece bloqueada hasta completar el gate de decisiones de producto. La verificación técnica de MySQL 8.4 LTS y sus credenciales ya está completada.
6. Cualquier excepción requiere autorización explícita y debe quedar registrada antes de aplicarse.

## 4. Estado de implementación

- Verificación técnica completada el 2026-11-18.
- MySQL 8.4.13 LTS está instalado en paralelo en `C:\Program Files\MySQL\MySQL Server 8.4`.
- El servicio `MySQL84` está `Running`, con inicio `Automatic` y cuenta `NT AUTHORITY\NetworkService`.
- La instancia escucha únicamente en `127.0.0.1:3307`, con MySQL X deshabilitado, `lower_case_table_names=1`, `server-id=2`, `utf8mb4_unicode_ci`, InnoDB y UTC.
- Las bases `mb_barber` y `mb_barber_testing` existen con `utf8mb4_unicode_ci`.
- Existen cuentas separadas: `mb_barber_app` (DML de runtime), `mb_barber_migrator` (DDL/DML de migraciones) y `mb_barber_test` (solo `mb_barber_testing`). `root` queda restringido a administración local.
- Las contraseñas viven fuera del repositorio y no se registran en documentación, logs ni control de versiones.
- Las migraciones base se aplicaron en ambas bases. Las 4 pruebas (36 aserciones), `npm run typecheck`, `npm run build` y Pint pasaron.
- `MySQL80` 8.0.46 continúa `Running` y `Automatic`; no se modificó su servicio, configuración, datos, credenciales ni puertos, y no se usó como respaldo.
- La Fase 0.7 no se declara iniciada. El gate de persistencia queda cumplido; el resto del gate de producto sigue pendiente.

## 5. Relación con las decisiones de producto

Esta política no crea, modifica ni reemplaza ninguna de las 22 decisiones de producto de la Fase 0.6.2. No altera sus estados ni sus conteos. Se registra como condición de infraestructura separada.

## 6. Referencias

- `docs/fase-0.4.8/FASE-0.4.8-STACK-MB-BARBER.md`
- `docs/fase-0.4.9/FASE-0.4.9-MYSQL-BASE-DATOS.md`
- `docs/fase-0.5/03-instalacion-y-versiones.md`
- `docs/fase-0.6.2/05-informe-de-cierre.md`
