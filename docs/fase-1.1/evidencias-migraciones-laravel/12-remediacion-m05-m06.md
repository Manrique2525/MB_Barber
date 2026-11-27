# 12 - Remediación M-05 y M-06 (Fase 1.1, ejecución controlada)

## Alcance y restricciones respetadas
- Remediación aplicada solo sobre `database/migrations/2026_11_19_000002_normalize_email_columns.php` (M-05/M-06). No se modificaron otras migraciones, `.env*`, `phpunit.xml`, `config/*.php`, dependencias, servicios/PATH/Herd globales ni recursos protegidos (`mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`, otras bases ajenas, `MySQL80`/3306).
- No se ejecutaron `migrate:fresh|refresh|reset|db:wipe`, ni commits/push/despliegues, ni `git reset/clean/checkout/restore`.
- Se conservaron `C:\Users\desoft\mysql84-recovery-secure\init_reset_20261119_144521.sql` y archivos de credenciales root MySQL84 existentes. No se expusieron contraseñas/secretos/PII en código, mensajes ni evidencias.
- Revalidación y pruebas focalizadas ejecutadas contra `mb_barber_migtest_20261119` en MySQL84 `127.0.0.1:3307` con `mb_barber_migtest@127.0.0.1` (credencial temporal rotada en memoria, no almacenada). `mb_barber_migtest_20261119` quedó en **0 tablas** al finalizar.

## Etapa 0 (obligatoria)
- Git: rama `master`, `git status --porcelain=v1 -b` = `## No commits yet on master` (todo `??`, sin HEAD). No había cambios rastreados/modificados ni conflictos que sobrescribir.
- Archivos objetivo inspeccionados y sin cambios respecto a auditoría al inicio:
  - `database/migrations/2026_11_19_000002_normalize_email_columns.php` SHA-256 inicial: `796CBEDFA56EF59261C0C67B1C81A9C5A64EBE25B180566EDDF6E0882CC78CB5`
  - `app/Support/EmailNormalizer.php` SHA-256 inicial (referencia, no modificado): `35B8FA380A22ACD666159C69F5DD6837497DD7D4D313F838E584DEF222F3EFA2`
- Entorno verificado (contexto de ejecución): PHP 8.4.23 (Herd CLI) / Laravel 13.42.0 / Composer 2.10.2. MySQL84 en `127.0.0.1:3307` (`@@server_uuid=741b35c4-e380-11f1-a2bd-d843ae7bc832`, datadir `C:\ProgramData\MySQL\MySQL Server 8.4\Data\`, `MySQL84` Running); `MySQL80` 3306 Running intacto. `mb_barber_migtest_20261119` en `utf8mb4`/`utf8mb4_unicode_ci`, 0 tablas al inicio; `mb_barber` y `mb_barber_testing` 18 tablas/10 migraciones cada una.

## M-05 - Corrección aplicada (detección preventiva antes de cualquier UPDATE)
- Se implementó detección preventiva exhaustiva de colisiones prospectivas en `users.email_normalized` **antes de cualquier `UPDATE`/modificación de datos**:
  1. Recorrido de `users` (`id,email`) por bloques (`chunkById(100)`) calculando el valor normalizado que realmente se almacenaría.
  2. Acumulación de conteos/valores colisionados en memoria; si se detecta cualquier colisión se realiza un segundo recorrido acotado a los valores colisionados para identificar **todos los grupos** y los **IDs** afectados.
  3. Se lanza `RuntimeException` en español y se aborta **sin realizar escrituras parciales**. El mensaje no incluye correos/PII (solo tabla, columna, cantidad de grupos e IDs por grupo).
- Solo si no hay colisiones se ejecuta el backfill dentro de una transacción DB:
  - `users.email_normalized = normalizarCorreo(email)` por bloques.
  - `customers.email_normalized = normalizarCorreoONulo(email)` por bloques (solo normalización/backfill controlado; no se agregan/relajan restricciones).
- No se fusionan/eliminan registros ni se relaja ninguna restricción única. El caso literal `users.email` igual salvo mayúsculas/espacios no es reproducible en coexistencia por la unicidad/colación previa de `users.email`; queda cubierto por la semántica preventiva sobre el valor normalizado y por pruebas que documentan el bloqueo estructural previo.

## M-06 - Corrección aplicada (alternativa B, explícitamente irreversible)
- `down()` es **explícitamente irreversible** y aborta de forma segura **antes de cualquier DDL/DML**:
  - Lanza `RuntimeException` con mensaje en español que indica: migración irreversible por transformar/normalizar datos; no se ejecutó ningún cambio de estructura ni de datos; recuperación vía **copia de seguridad verificada** o **migración correctiva hacia adelante**; no debe usarse `migrate:rollback` para restaurar valores originales (desarrollo, pruebas y producción).
- Se eliminó la lógica previa no restaurativa (`LOWER(TRIM(email))`) que podía alterar el estado real (p. ej. vacío→`''` en clientes). No se intenta restauración aproximada.

## Paridad, reproducibilidad histórica y regla congelada
- Para garantizar paridad con la semántica vigente y reproducibilidad histórica (independiente de cambios futuros en `App\Support\EmailNormalizer`), la migración congela la regla en métodos privados:
  - `normalizarCorreo(string $correo): string` → `mb_strtolower(trim($correo), 'UTF-8')` (equivalente a `EmailNormalizer::normalize`).
  - `normalizarCorreoONulo(mixed $correo): ?string` → `null` si el valor es `null` o vacío tras `trim`; en otro caso normaliza y devuelve `null` si el resultado queda vacío (equivalente a `EmailNormalizer::normalizeOrNull`).
- La misma función/ruta de normalización se usa para detección preventiva y para el valor efectivamente escrito (paridad detectado↔escrito). Comportamiento para `null`/vacíos en clientes: `null` se conserva como `null`; cadenas vacías o solo espacios se normalizan a `null` (sin alterar `email` original).

## Hashes y archivos modificados/creados (evidencia)
| Archivo | SHA-256 inicial | SHA-256 final | Estado |
|---|---|---|---|
| `database/migrations/2026_11_19_000002_normalize_email_columns.php` | `796CBEDFA56EF59261C0C67B1C81A9C5A64EBE25B180566EDDF6E0882CC78CB5` | `B1BED85F0055476773054657AD83F463AFA5EB928EF66623546F971D0BBC0A88` | Modificado (M-05/M-06) |
| `app/Support/EmailNormalizer.php` | `35B8FA380A22ACD666159C69F5DD6837497DD7D4D313F838E584DEF222F3EFA2` | `35B8FA380A22ACD666159C69F5DD6837497DD7D4D313F838E584DEF222F3EFA2` | Sin cambios |
| `tests/Feature/EmailNormalizationMigrationRemediationTest.php` | (nuevo) | `F7C2FC742BBA7B16366A15BB6824E2B262F8CB51F9C53B5AE4379B79B610EF29` | Creado (pruebas focalizadas) |
| `tests/Unit/EmailNormalizerTest.php` | (nuevo) | `F6607614899E1D9005E7169E8092EFFA5E73AE3F777DAC6E976B3815DDBF5B7F` | Creado (pruebas unitarias) |

Archivos de documentación/evidencia creados en esta remediación: `12-remediacion-m05-m06.md`, `13-pruebas-m05-m06.md`, `14-revalidacion-mysql84.md`, `15-regresion-y-cierre-tecnico.md`.

## Estado final de implementación
- Migración objetivo remediada, pruebas focalizadas y unitarias creadas y aprobadas, revalidación controlada ejecutada y temporal saneado (0 tablas). Bases protegidas y recursos sensibles preservados. Ver detalles en `13`–`15`.
- **No se declara Fase 1.1 cerrada ni se inicia Etapa 2.** No se infiere estado de D-08/D-15/D-20.
