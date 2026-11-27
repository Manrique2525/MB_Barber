# Publicación inicial en GitHub

## Resultado

| Campo | Valor |
| --- | --- |
| Repositorio | `https://github.com/Manrique2525/MB_Barber.git` |
| Rama publicada | `master` |
| Commit publicado | `1d347e165d4d3c9e5458548ff61d9c0a948548b3` |
| Mensaje del commit | `chore: initial MB Barber project baseline` |
| Autor del commit | `Manrique2525 <Manrique2525@users.noreply.github.com>` |
| Estado remoto antes del push | Vacío: `0` refs en `heads` y `tags` |
| Estado remoto después del push | `1` ref: `refs/heads/master` |
| Hash local | `1d347e165d4d3c9e5458548ff61d9c0a948548b3` |
| Hash remoto | `1d347e165d4d3c9e5458548ff61d9c0a948548b3` |
| Coincidencia local/remota | Sí |
| Push | Normal: `git push origin master` |
| Force push | No |
| Reescritura de historial | No |
| Fecha | 2026-11-27 |

## Conteo de archivos

| Concepto | Cantidad |
| --- | ---: |
| Inventario inicial de archivos | 908 |
| Archivos aprobados para publicación | 896 |
| Archivos excluidos | 12 |
| Archivos agregados al staging | 896 |
| Archivos confirmados en el commit | 896 |
| Archivos publicados | 896 |

El staging se realizó de forma exclusiva mediante:

`git add --pathspec-from-file="C:/Users/desoft/AppData/Local/Temp/opencode/mb-barber-git-evidence/manifiesto-incluir.txt"`

No se usaron `git add .`, `git add -A`, `git reset`, `git clean`, `git checkout`, `git restore`, `git push --force` ni `--force-with-lease`.

## Archivos excluidos

- `-w`
- `.env.agenda32-test`
- `.npmrc`
- `docs/fase-1.1/paquete-aprovisionamiento/01-verificacion-administrativa.sql`
- `docs/fase-1.1/paquete-aprovisionamiento/02-aprovisionamiento-temporal.sql`
- `docs/fase-1.1/paquete-aprovisionamiento/03-verificacion-final.sql`
- `phpunit.agenda32.xml`
- `phpunit.s0s1a.xml`
- `phpunit.s1-validation.xml`
- `tmp_check_users.php`
- `tmp_diag.php`
- `tmp_ro.mjs`

## Revisión de secretos y configuración

- Escaneo inicial: `scanned=907`, `suspect_files=11`.
- La única credencial real detectada estuvo en `phpunit.agenda32.xml`, archivo excluido del staging.
- `.env.agenda32-test` también quedó excluido por contener configuración sensible.
- No se imprimió ningún valor secreto en consola ni en evidencias.
- Escaneo sobre el contenido ya en staging: `staged_files=896`, `suspect_files=8`.
- Los 8 archivos sospechosos del staging fueron revisados y clasificados como seguros:
  - `docs/etapa-2/evidencias/entrega-2.9.5/seguridad-http/error.json`: referencia a variable de entorno en un comando fallido, no valor literal.
  - `infra/docker/mysql/README.md`: marcadores de configuración, no credenciales.
  - `resources/js/components/app/LoyaltyCardScanner.tsx`: tokens de código/variables, no secretos.
  - `resources/js/tests/CustomerModule.test.tsx`: token sintético de prueba.
  - `resources/js/tests/LoyaltyCardScanner.test.tsx`: token sintético de prueba.
  - `tests/Feature/Loyalty/LoyaltyLedgerEngineTest.php`: token sintético de prueba.
  - `tests/Unit/Loyalty/ExpireLoyaltyLotsCommandTest.php`: mensaje de excepción de prueba con token falso.
  - `tests/Unit/Loyalty/ValidateLoyaltyCardRequestTest.php`: rutas de prueba con token falso.
- Archivos de configuración incluidos y revisados:
  - `.env.example`: sin secretos reales; contraseñas y claves vacías o placeholders.
  - `infra/docker/mysql/.env.example`: solo placeholders.
- Archivos sensibles ignorados o excluidos: `.env`, `.env.testing`, `.env.stage2integration`, `.env.migration`, `infra/docker/mysql/.env`, variantes `phpunit.*.xml`, SQL, respaldos, logs, llaves/certificados, dependencias y artefactos locales.
- No se modificaron configuraciones de base de datos ni datos persistentes.
- No se ejecutaron migraciones ni pruebas sobre bases protegidas.

## Revisión de información personal

- Escaneo heurístico inicial: `52` archivos sospechosos.
- Los hallazgos corresponden en su mayoría a falsos positivos numéricos y ejemplos.
- `gmail.com` aparece únicamente como metadata de mantenedores en `composer.lock`.
- Dominios `.test` y `example.com` son ficticios.
- No se identificaron datos personales reales de clientes en el contenido publicado.

## Revisión de Pint y normalizaciones documentales

- Se revisaron `54` archivos señalados por Pint en la evaluación inicial.
- Pint marcó dos archivos generados no incluidos en el baseline:
  - `bootstrap/cache/packages.php`
  - `bootstrap/cache/services.php`
- Pint también marcó `resources/views/app.blade.php` por BOM UTF-8 preexistente; no se modificó su contenido para evitar cambios no esenciales.
- Pint aplicado sobre los `379` archivos PHP aprobados que no son Blade terminó correctamente en `4` lotes.
- Antes del commit, `git diff --cached --check` detectó espacios finales y una línea en blanco al final en documentos Markdown.
- Se normalizaron `20` documentos Markdown: espacios finales, saltos de línea CRLF a LF y una sola línea en blanco final.
- No se modificó lógica de negocio.
- `git diff --cached --check` final terminó con exit `0` y salida vacía.

## Validaciones

| Validación | Resultado |
| --- | --- |
| `php -l` sobre 380 archivos PHP (`379` `.php` aprobados + `artisan`) | `380` correctos, `0` fallos |
| Pint sobre 379 archivos PHP aprobados no-Blade | Correcto, `4` lotes |
| `npm run typecheck` | Correcto |
| `npm run format:check` | `All matched files use Prettier code style!` |
| `git diff --cached --check` | Correcto |
| Escaneo de secretos en staging | 8 sospechosos revisados, sin secretos reales |
| Archivos `.env` inesperados en staging | `0` |
| Artefactos, SQL, logs, dependencias o backups en staging | `0` |
| Verificación de remoto vacío antes del push | Correcto |
| `git push --dry-run origin master` | Correcto, `[new branch] master -> master` |
| Push normal | Correcto |
| Hash local vs remoto | Iguales |
| Número de refs remotas después del push | `1` |

## Confirmación de integridad

- El repositorio local estaba en la rama `master`, sin HEAD y sin objetos antes de la publicación.
- El repositorio remoto estaba vacío antes del push.
- Se configuró `origin` apuntando a `https://github.com/Manrique2525/MB_Barber.git`.
- No existía identidad Git configurada localmente; se usó identidad explícita no persistente para el commit.
- El commit contiene exactamente `896` archivos.
- El working tree quedó limpio después del commit.
- No se usó `--force`.
- No se borraron respaldos externos.
- No se eliminaron contenedores ni volúmenes protegidos.
- La publicación incluye el flujo permanente documentado en `docs/operacion/PUBLICACION-GIT-POR-INCREMENTO.md`.
- La publicación conserva el estado funcional verificado del Bloque 9.6.1.

## Pendientes técnicos documentados

- El módulo completo de lealtad no se declara terminado.
- D-05 permanece pendiente y no activado.
- No se encontró un documento específico del Bloque 9.4; sí se publicaron los documentos de 9.5, 9.5.1, 9.6 y 9.6.1.
- `resources/views/app.blade.php` conserva el BOM UTF-8 preexistente.
- Las evidencias temporales de integración 9.6.1 y las evidencias de esta publicación están fuera del repositorio, bajo `C:\Users\desoft\AppData\Local\Temp\opencode\`.
- Este informe se generó después del push para poder registrar el hash remoto verificado; por ese motivo no forma parte del primer commit publicado.
