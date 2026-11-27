# 10 — Evidencia de validación de migraciones (Fase 1.1.3)

- **Proyecto:** MB Barber
- **Fecha de ejecución:** 2026-11-19
- **Fase:** 1.1.3 — Validación de migraciones con datos preexistentes
- **Plan de referencia:** `docs/fase-1.1/09-plan-de-cierre-de-evidencias.md` (no modificado)
- **Alcance ejecutado:** preparación y verificación de precondiciones para crear la base temporal y ejecutar escenarios M-01 a M-08. **No se ejecutaron migraciones ni escenarios** debido a bloqueo en la creación de la base temporal (ver secciones 8 y 12).
- **Restricciones respetadas:** MySQL 8.4.13 como motor objetivo verificado; sin SQLite; sin modificaciones a `mb_barber`, `mb_barber_testing`, bases MySQL 8.0, cuentas existentes, servicios, PATH/Herd/PHP/Composer/instalaciones globales, código de aplicación, migraciones, dependencias, `.env` o configuraciones persistentes; sin commits/push/despliegues; sin exposición de credenciales en documentación/logs/archivos versionados. **No se declaran aprobadas Fase 1 ni Fase 1.1. No se inicia Etapa 2.**

## 1. Identificación del servidor y entorno temporal

### 1.1 Servidor MySQL (verificado por consulta de solo lectura)

| Campo | Valor observado |
|---|---|
| `@@version` | `8.4.13` |
| `@@version_comment` | `MySQL Community Server - GPL` |
| `@@hostname` | `DESOFT` |
| `@@port` | `3307` |
| Host de conexión usado | `127.0.0.1` |
| Confirmación de motor | MySQL 8.4.13 (compatible con la autorización) |

> Conexión realizada con el binario PHP CLI `C:\Users\desoft\Tools\PHP\8.5.12\php.exe` (8.5.12) y la configuración de conexión definida en `.env.migration` (valores sensibles no expuestos). No se modificó `.env.migration`.

### 1.2 Bases existentes observadas (servidor)

`information_schema`, `mb_barber`, `performance_schema`.

### 1.3 Entorno temporal previsto

| Elemento | Valor |
|---|---|
| Nombre de base temporal autorizada | `mb_barber_migration_audit` |
| Existencia previa (comprobada antes de crear) | **No existe** (`COUNT(*) = 0` en `information_schema.schemata` para ese nombre) |
| Estado de creación | **No creada** — intento fallido por privilegios insuficientes (`SQLSTATE[42000]`, error 1044, acceso denegado para crear la base con la cuenta configurada en `.env.migration`) |
| Recursos temporales en servidor creados por esta fase | **Ninguno** (la base no fue creada; no se crearon usuarios, servicios ni configuraciones globales) |

## 2. Procedimiento de aislamiento

### 2.1 Precondiciones verificadas

1. **Conexión al servidor MySQL 8.4.13:** confirmada (`@@version = 8.4.13`, puerto `3307`).
2. **Servidor esperado:** confirmado por versión, puerto y host reportados por el servidor (consistente con el entorno de proyecto conocido).
3. **Base temporal no existente:** confirmada antes del intento de creación (`target_exists = 0`).
4. **Bases existentes no utilizadas para pruebas:** no se ejecutaron migraciones ni DDL/DML de prueba sobre `mb_barber` ni `mb_barber_testing`; se tomó línea base de solo lectura.
5. **Línea base de integridad de bases originales (pre-intento):**
   - `mb_barber`: 18 tablas, 10 filas en `migrations`.
   - `mb_barber_testing`: **no existe** en este servidor.
6. **Determinación de ejecución de migraciones contra base temporal sin modificar `.env` ni configuraciones persistentes:**
   - **Método previsto:** ejecutar `php artisan migrate` (y pasos asociados) en un proceso hijo con variables de entorno de proceso sobrescribiendo la conexión objetivo (p. ej. `DB_CONNECTION`/`DB_HOST`/`DB_PORT`/`DB_DATABASE`/`DB_CHARSET`/`DB_COLLATION` y credenciales necesarias) apuntando exclusivamente a `mb_barber_migration_audit`, sin editar `.env`, `.env.migration`, `.env.testing`, `phpunit.xml` ni archivos de `config/`. Alternativamente, usar un archivo de entorno temporal **fuera del repositorio** (p. ej. en directorio temporal del sistema), no versionado y eliminado tras la fase, únicamente si su uso no persiste configuración del proyecto.
   - **Condición de seguridad:** verificar inmediatamente antes de cada ejecución que la base objetivo efectiva sea `mb_barber_migration_audit` (consulta `SELECT DATABASE()` / parámetros de conexión) y abortar ante cualquier desviación.
   - **Estado:** método identificado y documentado; **no aplicado** porque no fue posible crear/asegurar la base temporal autorizada.

### 2.2 Resultado de la preparación

- Intento de creación de `mb_barber_migration_audit` (charset `utf8mb4`, collation `utf8mb4_unicode_ci`): **fallido** por falta de privilegio de creación de base de datos.
- Verificación posterior: la base temporal **sigue sin existir**.
- **Imposibilidad de garantizar aislamiento operativo completo para la ejecución autorizada:** sin la base temporal creada, no es posible ejecutar migraciones en un entorno exclusivo e independiente conforme al plan; por tanto, la ejecución de M-01 a M-08 se detuvo en fase de preparación.

### 2.3 Procedimiento de limpieza (definido y aplicado en lo procedente)

- **Recursos temporales de servidor creados por esta fase:** ninguno; **no aplica eliminación de base temporal**.
- **Scripts auxiliares de inspección/sondeo:** creados únicamente en directorio temporal del sistema (`C:\Users\desoft\AppData\Local\Temp\opencode\`) para consultas de solo lectura e intento de creación autorizado; **eliminados tras su uso** (ver sección 11).
- **Credenciales:** no almacenadas en documentación, logs ni archivos versionados.
- **Cuentas/servicios/configuraciones globales:** no modificados ni eliminados.

## 3. Escenarios M-01 a M-08

> Definidos en `docs/fase-1.1/09-plan-de-cierre-de-evidencias.md` (§4.3). Ningún escenario fue ejecutado por el bloqueo de preparación indicado.

| ID | Estado inicial previsto | Datos sintéticos previstos (resumen del plan) | Procedimiento bajo prueba | Resultado esperado (plan) | Resultado real | Estado final / evidencia | Observaciones |
|---|---|---|---|---|---|---|---|
| M-01 | Esquema hasta antes de `2026_11_19_000001` con datos consistentes | Tenants/roles/memberships válidos del mismo tenant; customers con `user_id` nulo o membership activa válida | Ejecutar `2026_11_19_000001` | Éxito; FKs compuestas y unique creadas; integridad sin violaciones | **No obtenido** | No ejecutado | Bloqueado: base temporal no disponible. |
| M-02 | Igual a M-01 | `tenant_memberships.role_id` apunta a rol de `tenant_id` distinto al membership | Ejecutar `2026_11_19_000001` | **Fallo esperado** en prechequeo (rol cross-tenant) | **No obtenido** | No ejecutado | Escenario de fallo esperado no omitido intencionalmente; no ejecutable sin BD temporal. |
| M-03 | Igual a M-01 | `customers.user_id` no nulo sin membership correspondiente en su tenant | Ejecutar `2026_11_19_000001` | **Fallo esperado** en prechequeo (membership faltante) | **No obtenido** | No ejecutado | Idem. |
| M-04 | Igual a M-01 | `customers.user_id` vinculado a membership inactiva | Ejecutar `2026_11_19_000001` | **Fallo esperado** en prechequeo (membership inactiva) | **No obtenido** | No ejecutado | Idem. |
| M-05 | Estado compatible previo a `2026_11_19_000002` con usuarios no duplicados tras normalización | Emails que colisionan al normalizar (p. ej. `" User@Example.com "` y `"user@example.com"`) | Ejecutar `2026_11_19_000002` (secuencia aplicable) | **Fallo esperado** por duplicados normalizados detectados en prechequeo | **No obtenido** | No ejecutado | Idem. |
| M-06 | Estado compatible previo a `2026_11_19_000002` | Usuarios/clientes con emails normalizables sin colisión (incl. espacios/mayúsculas, nulos/vacíos en customers según normalizador) | Ejecutar `2026_11_19_000002` | Éxito; normalización coherente en `users`/`customers`; constraints respetadas | **No obtenido** | No ejecutado | Idem. |
| M-07 | Esquema completo migrado (temp) | Inserciones/actualizaciones que violen FKs compuestas o unicidades (cross-tenant) | DML de verificación controlada | Rechazo por constraints de BD | **No obtenido** | No ejecutado | Idem. |
| M-08 | Esquema completo migrado (temp) | Datos válidos/inválidos según tipos/unsigned (p. ej. `price_minor`, `currency_scale`, relaciones por tenant) | Inserciones de verificación | Comportamiento acorde a tipos/constraints | **No obtenido** | No ejecutado | Idem. |

## 4. Datos sintéticos utilizados

- **Ejecutados/aplicados:** ninguno (no se creó la base temporal ni se sembraron datos).
- **Previstos por el plan (`09`, §4.3):** datos ficticios y desechables por escenario (tenants, roles, memberships, users, customers, branches/services según corresponda), incluyendo casos válidos, colisiones de normalización de email, asociaciones cross-tenant/inconsistentes y valores límite de esquema. No se utilizaron datos reales ni información sensible.

## 5. Resultados esperados y reales

| Ámbito | Esperado | Real |
|---|---|---|
| Creación de BD temporal `mb_barber_migration_audit` | Base creada (charset/collation `utf8mb4`/`utf8mb4_unicode_ci`) | **Fallo:** privilegios insuficientes (error 1044) |
| Existencia de BD temporal tras intento | Creada y utilizable | **No existe** (verificado) |
| Ejecución M-01 a M-08 | Según matriz del plan (éxitos y fallos esperados controlados) | **No ejecutado** |
| Integridad de bases originales | Sin cambios | **Sin cambios observables** en línea base/post-verificación (ver sección 10) |
| Limpieza de recursos temporales creados por la fase | BD temporal eliminada si fue creada y verificada | **No aplica** (no creada); scripts temporales de sondeo eliminados |

## 6. Consultas SQL de verificación

> Consultas ejecutadas en modo lectura (o intento DDL autorizado fallido). No se incluyen credenciales.

### 6.1 Identificación del servidor
```sql
SELECT @@version AS version, @@version_comment AS version_comment, @@hostname AS hostname, @@port AS port;
```
**Resultado (resumen):** versión `8.4.13`, comentario `MySQL Community Server - GPL`, host `DESOFT`, puerto `3307`.

### 6.2 Inventario de bases
```sql
SELECT schema_name FROM information_schema.schemata ORDER BY schema_name;
```
**Resultado:** `information_schema`, `mb_barber`, `performance_schema`.

### 6.3 Precondición de base temporal (antes de crear)
```sql
SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name = 'mb_barber_migration_audit';
```
**Resultado:** `0` (no existe).

### 6.4 Intento de creación autorizado (fallido)
```sql
CREATE DATABASE `mb_barber_migration_audit` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
**Resultado:** error de privilegios `SQLSTATE[42000]: 1044 Access denied ... to database 'mb_barber_migration_audit'`.

### 6.5 Verificación posterior de no existencia
```sql
SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name = 'mb_barber_migration_audit';
SELECT schema_name, default_character_set_name, default_collation_name
FROM information_schema.schemata WHERE schema_name = 'mb_barber_migration_audit';
```
**Resultado:** `0` / sin filas.

### 6.6 Línea base y verificación de bases protegidas
```sql
SELECT COUNT(*) AS tables_count FROM information_schema.tables WHERE table_schema = 'mb_barber';
SELECT COUNT(*) AS tables_count FROM information_schema.tables WHERE table_schema = 'mb_barber_testing';
SELECT COUNT(*) AS migrations_rows FROM `mb_barber`.`migrations`;
```
**Resultado (pre/post):** `mb_barber` = 18 tablas y 10 filas en `migrations`; `mb_barber_testing` inexistente en el servidor.

## 7. Evidencia de integridad

- **Servidor correcto y motor autorizado:** MySQL 8.4.13 en `127.0.0.1:3307` confirmado por `@@version/@@port/@@hostname`.
- **No uso de bases protegidas para pruebas:** no se ejecutaron migraciones ni operaciones de escritura sobre `mb_barber` o `mb_barber_testing`.
- **Estado de `mb_barber`:** conteos de tablas (18) y de `migrations` (10) consistentes con la línea base conocida y sin variación observada tras el intento fallido.
- **Estado de `mb_barber_testing`:** ausente en el servidor observado (no creada, no modificada).
- **Base temporal:** no creada, por lo que no existe riesgo de residuo de esquema/datos temporales en el servidor.
- **Normalización de email, memberships/tenants, clientes y migraciones (comportamiento con datos preexistentes):** **NO VERIFICADOS** en ejecución real por no haberse podido correr M-01 a M-08; las verificaciones especiales solicitadas permanecen pendientes y requieren ejecución en base temporal autorizada y disponible.

## 8. Fallos encontrados

| ID | Severidad (operativa de la fase) | Descripción | Evidencia | Impacto |
|---|---|---|---|---|
| F-01 | **Bloqueante para esta fase** | No fue posible crear la base temporal `mb_barber_migration_audit` por privilegios insuficientes de la cuenta de conexión configurada (`SQLSTATE[42000]`, 1044). | Intento de `CREATE DATABASE ...`; error 1044; verificación posterior de inexistencia (`COUNT=0`). | Impide establecer el entorno aislado requerido y ejecutar los escenarios M-01 a M-08. |
| F-02 | **Derivado** | Escenarios M-01 a M-08 no ejecutados. | Matriz de sección 3 (todos en estado no ejecutado). | La evidencia de comportamiento ante datos preexistentes (prechequeos, backfill, constraints, fallos esperados) permanece **NO VERIFICABLE**. |

No se detectaron fallos de migración/código, dado que no se ejecutaron migraciones ni se modificó el repositorio.

## 9. Limitaciones

- **Permisos insuficientes:** la cuenta disponible no puede crear la base temporal requerida; no se modificaron cuentas existentes (prohibido).
- **Escenarios no ejecutados:** M-01 a M-08, incluyendo caminos felices y fallos esperados, no pudieron validarse.
- **Verificaciones especiales pendientes:** normalización de email (equivalencias, colisiones, nulos/vacíos, unicidad global, ausencia de fusiones automáticas, detención segura), memberships/tenants, clientes y verificaciones de migraciones (orden, estado final de esquema, FKs, uniques, índices, reversibilidad) no demostradas empíricamente en esta ejecución.
- **Sin recursos temporales de BD:** al no crearse la base, no fue posible validar el flujo completo de creación→ejecución→limpieza de base temporal.
- **Baseline Git y trazabilidad general:** persisten limitaciones ya documentadas en `07/08/09` (sin commits/baseline versionado), ajenas a esta ejecución pero relevantes para auditoría de cierre.

## 10. Confirmación del estado de las bases originales

| Base | Estado antes | Estado después | Conclusión |
|---|---|---|---|
| `mb_barber` | Existente, 18 tablas, 10 filas en `migrations` | Existente, 18 tablas, 10 filas en `migrations` (verificado por consultas) | **Sin cambios observados** |
| `mb_barber_testing` | No existente en el servidor observado | No existente | **Sin cambios observados** |
| Bases MySQL 8.0 | Fuera de alcance de conexión utilizada (servidor 8.4.13 en 3307) | No accedidas/modificadas | **No modificadas** por esta fase |

No se realizaron operaciones de escritura, migración ni eliminación sobre bases existentes.

## 11. Limpieza realizada

- **Base temporal `mb_barber_migration_audit`:** no creada; **ninguna eliminación realizada** (y ninguna requerida). Verificado que no existe al cierre de la fase.
- **Scripts temporales de apoyo (solo lectura/intento autorizado):** creados en `C:\Users\desoft\AppData\Local\Temp\opencode\` durante la fase y **eliminados** tras completar las verificaciones.
- **Usuarios, servicios, configuraciones globales, PATH/Herd/instalaciones:** no creados, modificados ni eliminados.
- **Recursos dudosos:** no se identificaron; no se eliminó ningún recurso cuya pertenencia exclusiva a esta fase no pudiera demostrarse.

## 12. Recomendación técnica

1. **Desbloquear el entorno temporal (acción autorizada requerida):** proporcionar o habilitar, sin modificar cuentas existentes fuera de autorización explícita, un mecanismo con privilegios suficientes para `CREATE DATABASE`/`DROP DATABASE` (y uso) limitado exclusivamente a `mb_barber_migration_audit` (o nombre equivalente aprobado), o bien que una persona autorizada cree previamente la base temporal vacía con `utf8mb4`/`utf8mb4_unicode_ci` y confirme permisos de migración sobre ella.
2. **Reejecutar Fase 1.1.3 completa:** una vez disponible la base temporal, ejecutar M-01 a M-08 según `09` con datos sintéticos, registrando estado inicial/final, SQL de verificación, fallos esperados (M-02..M-05) y caminos felices, y verificando expresamente normalización de email, memberships/tenants/clientes y propiedades de migraciones.
3. **Mantener aislamiento estricto:** usar variables de entorno de proceso o entorno temporal externo no persistente para apuntar solo a la BD temporal; verificar `DATABASE()` antes de cada paso; no tocar `mb_barber` ni `mb_barber_testing`.
4. **Completar limpieza al finalizar:** eliminar únicamente la base temporal creada para la fase, previa verificación de identidad y evidencia registrada.
5. **Actualizar evidencia para auditoría:** incorporar los resultados reales a una revisión del informe de evidencia (o anexo autorizado) y someterlos a nueva auditoría independiente junto con criterios del `09` (§9). Mientras M-01 a M-08 permanezcan sin ejecutar, el comportamiento con datos preexistentes seguirá **NO VERIFICABLE**.

---
**Condición de finalización:** no se corrigió código ni migraciones; no se modificaron documentos anteriores; no se inició Etapa 2; no se declaran aprobadas Fase 1 ni Fase 1.1. Ejecución detenida para revisión independiente debido al bloqueo documentado.