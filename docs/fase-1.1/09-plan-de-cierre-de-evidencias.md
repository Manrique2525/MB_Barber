# 09 — Plan de cierre de evidencias (Fase 1.1.2)

- **Proyecto:** MB Barber
- **Fecha:** 2026-11-19
- **Tipo:** plan de cierre de evidencias (solo documentación; sin ejecución de migraciones ni alteración de código, datos, infraestructura o documentos previos)
- **Alcance:** atender limitaciones señaladas en `docs/fase-1.1/08-auditoria-independiente-de-cierre.md` (veredicto **C — NO APROBADA**), en particular: estado/impacto de `public/build/`, reconciliación documental (Fase 0.2–1.1) y plan reproducible para validación de migraciones con datos preexistentes.
- **Restricciones respetadas:** inspección y consultas de solo lectura; sin commits/push/despliegues; sin creación/eliminación de bases de datos; sin ejecución de migraciones; sin modificación de `.env`, dependencias, configuración, código o documentación existente; sin `git checkout/restore/reset/clean` ni reversiones automáticas; sin uso de SQLite; sin exposición de credenciales/secretos. **No se declara Fase 1 ni Fase 1.1 cerrada/aprobada y no se inicia Etapa 2.**

## 1. Resumen ejecutivo

La auditoría de cierre (`08`) confirmó un estado técnico favorable del código/esquema actual (Laravel 13.42.0, MySQL 8.4.13, 18 tablas/10 migraciones aplicadas, controles B-1/C-1..C-14 implementados y verificados en alcance disponible, suite 67/371 en verde, calidad estática en verde), pero mantuvo veredicto **C — NO APROBADA** por evidencia insuficiente para cierre: escenarios dependientes de datos preexistentes **NO VERIFICABLES** en BD operativa vacía, desalineaciones documentales/localización, efectos colaterales del build (`public/build/`) y ausencia de baseline Git.

Este plan:
- documenta el estado observado de Git y `public/build/` y las opciones que requieren autorización explícita (conservación, regeneración controlada o eliminación futura autorizada) sin ejecutar ninguna acción;
- reconcilia la documentación de Fase 0.2–1.1 en una matriz de consistencia, contradicciones, ausencias y estado de correcciones;
- define escenarios con datos sintéticos y un procedimiento reproducible de validación de migraciones/prechequeos/backfill en un entorno MySQL temporal **independiente propuesto (no creado)**;
- establece riesgos, acciones sujetas a autorización y criterios objetivos para una nueva auditoría independiente.

**Limitación transversal:** el repositorio no tiene commits en `master` y el árbol de trabajo está mayoritariamente no rastreado; no existe baseline histórico confiable para inferir autoría o estado previo de artefactos.

## 2. Estado de Git y `public/build/`

### 2.1 Evidencia Git observada (solo lectura)

| Aspecto | Evidencia observada | Implicación |
|---|---|---|
| Rama / historial | `master` sin commits (`fatal: your current branch 'master' does not have any commits yet`) | Sin baseline versionado ni comparación histórica confiable. |
| Estado de trabajo | `git status --short`: `??` para `.editorconfig`, `.env.example`, `.gitattributes`, `.gitignore`, `.npmrc`, `.prettierignore`, `.prettierrc.json`, `README.md`, `app/`, `artisan`, `bootstrap/`, `composer.json`, `composer.lock`, `config/`, `database/`, `docs/`, `package-lock.json`, `package.json`, `phpunit.xml`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`, `tsconfig.json`, `vite.config.ts` | Contenido del proyecto no rastreado en su conjunto (incluye `public/` como directorio no rastreado). |
| Cambios staged/unstaged rastreados | `git diff --stat` y `git diff` vacíos | No hay deltas sobre archivos rastreados (no aplica por ausencia de tracking). |
| Ignorados relevantes | `git status --ignored --short`: `!! .env`, `!! .env.migration`, `!! .env.testing`, `!! .phpunit.result.cache`, `!! bootstrap/cache/*`, `!! node_modules/`, `!! public/build/`, `!! storage/framework/sessions/*`, `!! storage/framework/views/*` | Artefactos/entorno local ignorados presentes en disco. |
| Regla de ignore de build | `.gitignore` incluye `/public/build`; `git check-ignore -v public/build/manifest.json` → `.gitignore:19:/public/build` | `public/build/` está correctamente excluido del versionado por política actual. |

### 2.2 Estado de `public/build/`

| Elemento | Evidencia observada | Interpretación |
|---|---|---|
| Existencia y contenido | `public/build/` existe con `manifest.json` y `assets/*` (p.ej. `app-*.js`, `app-*.css`, páginas/componentes compilados; ~617 módulos según build de auditoría) | Artefactos de compilación frontend presentes. |
| Timestamps | Directorios/archivos listados con `LastWriteTime 19/11/2026 11:45:45 a. m.` | Coincide temporalmente con la ejecución de `npm run build` registrada en la auditoría (`08`, hallazgo A-05, Vite 8.3.8). |
| Tracking Git | No aparece como `?? public/build/...` en estado normal; aparece como `!! public/build/` en modo ignorados; `public/` aparece como `?? public/` | Al estar ignorado, no será incluido por un `git add` que respete `.gitignore`; su presencia es local/no versionada. No puede afirmarse versionado previo ni estado “antes” por falta de commits. |
| Origen de entradas | `vite.config.ts`: inputs `resources/css/app.css`, `resources/js/app.tsx` | Coherente con salida esperada de build Vite del proyecto (consistencia técnica plausible, no prueba de identidad binaria histórica). |

### 2.3 Hallazgos y limitaciones (Bloque A)

- **Estado determinado:** `public/build/` es un conjunto de artefactos generados, ignorado por Git, presente en disco con timestamps consistentes con el build de auditoría `08`. No hay evidencia de que esté versionado ni de su contenido previo.
- **Impacto:** riesgo de confusión sobre si los artefactos corresponden a una línea base aprobada o a una ejecución ad hoc; posible ruido en revisiones manuales; ninguna afectación al código fuente rastreable (dado que no hay tracking) pero sí a reproducibilidad si se asume como “oficial” sin criterio.
- **Limitaciones:** sin commits/baseline no es verificable si existían artefactos equivalentes, distintos o inexistentes antes de la auditoría; no se puede atribuir cambio a un autor/commit específico.
- **Acción automática:** ninguna. No se realizará `git checkout`, `git restore`, `git reset`, `git clean`, borrado ni regeneración sin autorización.

### 2.4 Opciones que requieren autorización explícita

| Opción | Cuándo considerarla | Riesgos / notas | Autorización requerida |
|---|---|---|---|
| **Conservar** tal cual (documentado) | Si se acepta como resultado conocido del build de auditoría y se desea evitar cambios adicionales | Puede no representar un build “de release” controlado; mantener trazabilidad solo documental | Sí, decisión explícita de conservación y alcance. |
| **Regenerar en contexto controlado** | Para obtener artefactos reproducibles con entorno/herramientas definidos y registro de evidencia | Puede sobrescribir archivos en `public/build/` (modificación local); debe hacerse en ventana controlada y con registro | Sí, incluir permiso para ejecutar build y definir entorno/comando de referencia. |
| **Eliminar `public/build/`** | Si la política es no mantener artefactos compilados localmente fuera de CI/release | Implica eliminación de archivos (fuera del alcance actual); puede afectar ejecución local si se depende de assets compilados | Sí, autorización explícita de eliminación y confirmación de impacto operativo. |
| **Incorporar a baseline versionada** | Solo si se decide versionar artefactos (contrario a `.gitignore` actual) | Requeriría cambio de política `.gitignore` y commit (no permitido ahora) | Sí, decisión de política + autorización de cambios de configuración/versionado. |

## 3. Reconciliación documental (Fase 0.2–1.1)

### 3.1 Inventario relevante inspeccionado

- **Presentes:** `docs/fase-0.2-etapa-4/*`, `docs/fase-0.3/*`, `docs/fase-0.4/*` y `docs/fase-0.4.8/*`, `docs/fase-0.5/*`, `docs/fase-0.6/*`, `docs/fase-0.6.1/*`, `docs/fase-0.6.2/*`, `docs/fase-0.7/*`, `docs/fase-1/00-informe-de-avance.md`, `docs/fase-1.1/01`–`05,07,08`.
- **Ausentes (según estructura observada y referencias de auditoría):** `docs/fase-0.2/` (existe `fase-0.2-etapa-4`), `docs/fase-0.6.3/`, `docs/fase-0.6.4/`.

### 3.2 Matriz de reconciliación

| Tema / área | Fuente(s) | Estado observado | Evidencia / notas | Clasificación | Acción propuesta (documental, sujeta a autorización) |
|---|---|---|---|---|---|
| Stack objetivo (Laravel/PHP/React/Inertia/Vite/Tailwind/MySQL) | `fase-0.4.8`, `fase-0.2-etapa-4` | Planificación histórica evaluó Laravel 12/13; objetivo consolidado en Laravel 13 + MySQL 8.4 LTS | `FASE-0.4.8-STACK-MB-BARBER.md`, `FASE-0.2-ETAPA-4.1` | Histórico coherente | Mantener como referencia histórica; no reescribir. |
| Stack real implementado | `README.md`, `composer.json/lock`, runtime, `fase-1*`, `fase-1.1/07,08` | **Laravel 13.42.0**, PHP CLI 8.5.12 (inspección), MySQL 8.4.13, React 19.3.1, Inertia React 3.11.0, TS 5.9.3, Vite 8.3.8, Tailwind 4.3.5 | `07`, `08` | Reconciliado (real) | Usar `07/08/09` como referencia de estado real. |
| Discrepancia “Laravel 12 vs 13” | Docs de planificación vs docs/estado actual | No se halló declaración vigente del proyecto como Laravel 12 en `fase-0.6*`, `fase-1*`, `fase-1.1*`; referencias a 12 son comparativas/históricas | `07` (§3) | Resuelta | Registrar resolución en futuras auditorías; ninguna corrección retroactiva automática. |
| Decisiones arquitectónicas aprobadas/pendientes | `fase-0.6.2/02,03,05` | Aprobadas: D-01, D-02 (cond.), D-07 (previa), D-14 (cond.), D-16 (cond.), D-18 (cond.), D-21 (cond.), D-22 (cond.). Pendientes: D-08, D-15, D-20 y dependencias asociadas | Documentos `fase-0.6.2` | Vigente | No inferir resolución; condicionar implementación/fusión a decisiones explícitas. |
| Alcance implementado Fase 1 | `fase-1/00-informe-de-avance.md`, código | Multi-tenancy (D-01), auth/selección tenant, RBAC, CRUD sucursales/clientes/servicios, settings, `/sistema`, MySQL 8.4.13; 41 pruebas/173 aserciones (histórico del informe) | `fase-1/00`, rutas/controladores/migraciones | Histórico consistente con evolución | Tratar conteos como snapshot temporal. |
| Correcciones Fase 1.1 (B-1, C-1..C-14) | `fase-1.1/01`–`05,07,08`, código, migraciones | Implementadas y verificadas en alcance disponible según `05/07/08`; suite 67/371 en verde (MySQL) | `08` (§4) | Corregido (evidencia actual) | Mantener evidencia en `08/09`; validar con datos preexistentes antes de cierre. |
| Estado de cierre/aprobación | `fase-1/00`, `fase-1.1/05`, `07`, `08` | Ningún documento debe leerse como aprobación/cierre formal automático; `08` veredicto C | Textos explícitos de no cierre | No aprobado / no cerrado | Cualquier cierre requiere auditoría independiente posterior con evidencia suficiente. |
| README vs estado real | `README.md`, `08` | README desactualizado respecto a estado funcional/infra actual (A-01) | `08` (§12, A-01) | Contradicción documental | Actualizar README en tarea autorizada. |
| Localización / mensajes de auth | `config/app.php`, ausencia `lang/` app, `08` | Locale `en`; mensajes auth pueden mostrarse en inglés (A-04) | `08` (A-04) | Desalineación menor | Homologar traducciones en tarea autorizada. |
| Estructura de documentación de fases | `docs/` | Ausentes `docs/fase-0.2`, `docs/fase-0.6.3`, `docs/fase-0.6.4` (A-02 para 0.6.4) | Inspección de directorios | Ausencia / referencia incompleta | Aclarar si son nomenclaturas sustituidas, pendientes o no aplicables; registrar en índice autorizado. |
| Artefactos de build | `public/build/`, `.gitignore`, `08` | Artefactos ignorados presentes; generación registrada como desviación de proceso (A-05) | Sección 2 | Observación de proceso | Definir política y acción autorizada (conservar/regenerar/eliminar). |
| Trazabilidad Git | `git log/status` | Sin commits, árbol no rastreado (A-06) | Sección 2.1 | Limitación de evidencia | Establecer baseline versionado cuando se autorice. |

## 4. Plan de validación de migraciones con datos preexistentes (propuesto, no ejecutado)

### 4.1 Objetivo

Verificar, de forma controlada y reproducible, que las migraciones y prechequeos/backfills relevantes se comportan correctamente ante **datos preexistentes representativos** (incluidos casos inválidos que deben bloquear con mensaje/condición esperada), cubriendo las limitaciones marcadas como **NO VERIFICABLE** en `08` (A-03, §9, C-14/B-1).

### 4.2 Alcance de migraciones críticas

| Migración / componente | Riesgo/condición a validar | Tipo de evidencia esperada |
|---|---|---|
| `0001_01_01_000000_create_users_table.php` | Base de usuarios y unicidad `email` | Esquema base consistente. |
| `2026_11_18_000001_create_tenancy_and_access_tables.php` | Tenancy, roles, memberships, pivotes y FKs base | Integridad relacional tenant-scoped. |
| `2026_11_18_000002_add_email_normalized_to_users_table.php` | Adición de `email_normalized` y backfill `LOWER(TRIM(email))` | Columna poblada; compatibilidad con datos existentes. |
| `2026_11_18_000003_create_branches_table.php`, `2026_11_18_000004_create_customers_table.php`, `2026_11_18_000005_create_services_table.php` | Tablas de negocio y restricciones por tenant | Unicidades/índices/FKs aplicables. |
| `2026_11_19_000001_tenant_integrity_constraints.php` | Prechequeos: memberships con rol de otro tenant; customers con `user_id` sin membership en su tenant; customers con membership inactiva. Creación de FKs compuestas/unique auxiliar | **Debe fallar** con error controlado ante datos inválidos; **debe pasar** ante datos válidos; esquema final correcto. |
| `2026_11_19_000002_normalize_email_columns.php` | Prechequeo de duplicados en `users.email_normalized`; backfill con `EmailNormalizer` en `users` y `customers` (`email_normalized` nullable) | **Debe fallar** ante duplicados normalizados; **debe pasar** y normalizar correctamente ante datos válidos/edge cases. |

### 4.3 Escenarios propuestos con datos sintéticos

> Datos ficticios, sin información real. Cada escenario debe ejecutarse en una base temporal limpia e independiente (ver Sección 5).

| ID | Estado de datos previo (punto de corte) | Datos sintéticos (ejemplo conceptual) | Migración/acción bajo prueba | Resultado esperado | Cobertura |
|---|---|---|---|---|---|
| M-01 | Esquema hasta antes de `2026_11_19_000001` con datos consistentes | Tenants/roles/memberships válidos del mismo tenant; customers con `user_id` nulo o con membership activa válida | Ejecutar `2026_11_19_000001` | Éxito; FKs compuestas y unique creadas; consultas de integridad sin violaciones | Camino feliz integridad tenant |
| M-02 | Igual a M-01 | `tenant_memberships.role_id` apunta a `roles.id` cuyo `tenant_id` difiere del membership | Ejecutar `2026_11_19_000001` | **Fallo esperado** en prechequeo (conteo > 0) antes de alterar esquema; BD queda en estado previo a la migración fallida según transaccionalidad/ejecución (verificar) | Prechequeo rol cross-tenant |
| M-03 | Igual a M-01 | `customers.user_id` no nulo sin fila correspondiente en `tenant_memberships` para `(tenant_id,user_id)` | Ejecutar `2026_11_19_000001` | **Fallo esperado** en prechequeo de membership faltante | B-1/C-13 datos previos |
| M-04 | Igual a M-01 | `customers.user_id` vinculado a `tenant_memberships.is_active = false` | Ejecutar `2026_11_19_000001` | **Fallo esperado** en prechequeo de membership inactiva | B-1/C-13 datos previos |
| M-05 | Esquema tras `2026_11_18_000002` (o estado equivalente) con usuarios válidos no duplicados tras normalización | Emails con mayúsculas/espacios: `" User@Example.com "`, `"user@example.com"` en filas distintas que colisionan al normalizar | Ejecutar `2026_11_19_000002` (o secuencia aplicable) | **Fallo esperado** por duplicados en `users.email_normalized` detectados en prechequeo | C-14 unicidad/backfill |
| M-06 | Estado compatible previo a `2026_11_19_000002` | Usuarios/clientes con emails normalizables sin colisión (`Foo@Bar.test`, `  baz@qux.test `, `NULL`/vacío tratado como `null` en customers según normalizador) | Ejecutar `2026_11_19_000002` | Éxito; `users.email_normalized` y `customers.email_normalized` normalizados coherentemente; constraints vigentes respetadas | C-14 camino feliz |
| M-07 | Esquema completo migrado (temp) | Intentos de inserción/actualización directa que violen FKs compuestas o unicidades (cross-tenant) | Consultas SQL/DML de verificación controladas (no migración) | Rechazo por constraints de BD | Defensa en profundidad B-1/C-13 |
| M-08 | Esquema completo migrado (temp) | Datos de servicios/clientes/sucursales con `tenant_id` correcto y casos límite de escala/valores monetarios (solo esquema/constraints, no UI) | Inserciones válidas/ inválidas según tipos/unsigned | Comportamiento acorde a tipos (`price_minor` bigint unsigned, `currency_scale` tinyint unsigned, etc.) | Coherencia D-18/C-4..C-6 a nivel BD |

**Notas:**
- Los puntos de corte exactos (hasta qué migración cargar antes de sembrar datos) deben definirse en la ejecución autorizada según el estado real de cada migración; el plan prioriza la lógica de prechequeo/backfill observada en `2026_11_19_000001` y `2026_11_19_000002`.
- M-02 a M-05 son pruebas de **fallo esperado**: el éxito del escenario es que la migración bloquee correctamente y no deje el esquema en estado inconsistente.

## 5. Entorno temporal MySQL independiente propuesto (no creado)

### 5.1 Principios

- **Aislamiento total:** no usar `mb_barber` (operativa) ni `mb_barber_testing` para pruebas destructivas o de migración experimental, salvo autorización expresa, verificación previa de que no hay datos/uso crítico y acuerdo de restauración.
- **No creación automática:** este documento **no crea** bases de datos, usuarios ni esquemas; cualquier creación/retiro requiere autorización explícita.
- **Trazabilidad:** registrar motor, versión, charset/collation, nombre de BD temporal, comandos ejecutados, resultados y artefactos de evidencia en un acta anexa autorizada.

### 5.2 Propuesta de entorno

| Parámetro | Propuesta | Observación |
|---|---|---|
| Motor | MySQL 8.4.x LTS (preferiblemente 8.4.13 para paridad) | Mismo motor que el proyecto; sin SQLite. |
| Host/puerto | Instancia local/controlada existente (p.ej. mismo host de desarrollo) o instancia aislada dedicada | No asumir disponibilidad; confirmar antes de ejecutar. |
| Base de datos temporal | Nombre dedicado y desechable, p.ej. `mb_barber_migtest_<fecha>_<id>` | Evitar colisión con `mb_barber` y `mb_barber_testing`. |
| Credenciales | Cuenta de prueba con permisos mínimos necesarios sobre la BD temporal únicamente | No reutilizar ni exponer credenciales de entornos existentes; gestionar fuera del repositorio. |
| Charset/collation | `utf8mb4` / `utf8mb4_unicode_ci` | Paridad con configuración observada. |
| Configuración de ejecución | Copia/derivación controlada de configuración (p.ej. entorno Laravel específico o variables efímeras) apuntando **solo** a la BD temporal | No modificar `.env`, `.env.testing`, `.env.migration` versionados/locales existentes sin autorización. |

### 5.3 Ciclo de vida propuesto

1. **Autorización** y definición de ventana, responsable y BD temporal.
2. **Creación** de BD temporal y cuenta/privilegios mínimos (acción autorizada, fuera de este plan ejecutado).
3. **Ejecución** del procedimiento de validación (Sección 6) con registro de evidencia.
4. **Revisión** de resultados (éxitos, fallos esperados, hallazgos).
5. **Retención o eliminación** de la BD temporal según autorización y necesidades de evidencia (eliminación es acción autorizada).

## 6. Procedimiento reproducible propuesto (Bloque D)

> Ejecutar solo bajo autorización explícita, en el entorno temporal independiente. No ejecutar en `mb_barber` ni de forma destructiva en `mb_barber_testing`.

### 6.1 Preparación

1. Confirmar versiones: PHP CLI compatible, Composer/npm si aplica, y MySQL 8.4.x; registrar `php -v`, `php artisan --version`, `SELECT @@version`.
2. Verificar que la conexión objetivo apunta **exclusivamente** a la BD temporal vacía.
3. Asegurar ausencia de migraciones pendientes no deseadas y que el código/migraciones evaluados correspondan al estado a auditar (sin modificar archivos).

### 6.2 Ejecución por escenarios

Para cada escenario M-01..M-08:
1. **Reset controlado de la BD temporal:** recrear esquema vacío en la BD temporal (según método autorizado) para garantizar independencia entre escenarios.
2. **Aplicar migraciones hasta el punto de corte** requerido por el escenario.
3. **Sembrar datos sintéticos** (SQL controlado o seed específico de prueba no versionado en repo sin autorización) que representen el estado previo.
4. **Ejecutar la migración/acción bajo prueba** (`php artisan migrate` con conexión/entorno apuntando a BD temporal, o paso equivalente autorizado).
5. **Registrar resultado:** éxito/fallo, mensaje de error, código de salida, y estado del esquema/datos.
6. **Verificar aserciones:** consultas de `information_schema`, conteos de integridad, y restricciones (p.ej. intentos de violación FK).
7. **Capturar evidencia:** logs/salidas y consultas de verificación (sin secretos).

### 6.3 Verificaciones complementarias recomendadas (si se autoriza)

- Reejecutar suite automatizada completa apuntando al entorno de pruebas apropiado (sin alterar `mb_barber`), confirmando paridad con `08` (67/371).
- Ejecutar `php artisan migrate:status` en BD temporal tras cada flujo exitoso.
- Documentar comportamiento de rollback (`migrate:rollback`) en BD temporal si se autoriza, como evidencia informativa (no requerida para cierre, pero útil por limitación señalada en `08` §9).

### 6.4 Criterios de éxito del procedimiento

- Caminos felices (M-01, M-06, M-07 válido, M-08 válido): migraciones/constraints se aplican sin error y el estado final es consistente.
- Caminos de fallo esperado (M-02..M-05): la migración/prechequeo bloquea la operación con la condición esperada y no produce un estado inconsistente no controlado.
- Evidencia completa, reproducible y trazada al entorno temporal utilizado.

## 7. Riesgos y restricciones

| Riesgo / restricción | Descripción | Mitigación propuesta |
|---|---|---|
| Ejecución accidental sobre BD incorrecta | Impacto sobre datos operativos/pruebas | Usar BD temporal dedicada, verificar conexión antes de cada corrida, no automatizar contra `mb_barber`. |
| Falta de baseline Git (A-06) | Dificulta trazabilidad de cambios y comparación histórica | Establecer baseline versionado autorizado; adjuntar hashes/artefactos de evidencia en actas. |
| Artefactos `public/build/` (A-05) | Ambigüedad sobre oficialidad/reproducibilidad | Decisión explícita de conservación/regeneración/eliminación y registro de contexto de build. |
| Datos sintéticos no representativos | Cobertura insuficiente de casos reales | Diseñar fixtures basados en prechequeos/constraints conocidos y ampliar con casos observados en producción cuando existan (sin copiar datos reales al repo). |
| Comportamiento transaccional/rollback en fallos DDL | Puede variar según operación MySQL | Observar y documentar estado tras fallos en BD temporal; no asumir reversión automática perfecta. |
| Decisiones pendientes (D-08, D-15, D-20) | Fusión/retención/vinculación fuera de alcance; afectan evolución de clientes/usuarios | No inferir; condicionar trabajo futuro a decisiones aprobadas. |
| Divergencia documental (A-01, A-02, A-04) | Riesgo de interpretación errónea del estado del sistema | Actualización documental controlada y referenciada a evidencia (`07/08/09`). |
| Reproducibilidad de entorno | Diferencias PHP/Composer/Node/MySQL pueden alterar resultados | Registrar versiones y entorno exacto en cada ejecución autorizada. |

## 8. Acciones que requieren autorización explícita

1. **`public/build/`:** decidir y ejecutar (si aplica) conservación documentada, regeneración controlada o eliminación; cualquier modificación/eliminación de archivos y cualquier ejecución de `npm run build` fuera de auditoría de solo lectura.
2. **Entorno MySQL temporal:** crear BD/usuario temporal, definir credenciales/almacenamiento seguro, y retirar recursos al finalizar.
3. **Ejecución de migraciones y sembrado de datos sintéticos:** únicamente en la BD temporal aprobada.
4. **Uso de `mb_barber_testing`:** solo si se confirma estado, se autoriza expresamente y se define restauración/aislamiento; por defecto, no usar.
5. **Actualizaciones documentales:** corregir `README.md`, localizar mensajes de auth, aclarar ausencia de `docs/fase-0.2`, `docs/fase-0.6.3`, `docs/fase-0.6.4` u otros ajustes en documentos existentes.
6. **Baseline Git:** inicializar commits, definir política de tracking (`.gitignore`, artefactos, `.env`) y cualquier operación de versionado.
7. **Reejecución de verificaciones:** suite completa, lint/typecheck/build en contextos de control de cambios, si se requieren como evidencia formal adicional.
8. **Cualquier re-auditoría de cierre:** alcance, criterios y ventana de ejecución.

## 9. Criterios para una nueva auditoría independiente

Una nueva auditoría de cierre podrá considerar la evidencia **suficiente** para evaluar aprobación únicamente cuando se cumplan, como mínimo, los siguientes criterios (además de mantener las restricciones de seguridad y alcance ya conocidas):

| # | Criterio | Evidencia mínima esperada |
|---|---|---|
| 1 | Validación de migraciones con datos preexistentes completada | Resultados trazables de M-01..M-08 (o conjunto equivalente aprobado) en BD temporal independiente, incluyendo fallos esperados y caminos felices. |
| 2 | Integridad y backfill verificados | Confirmación de prechequeos/normalización (B-1, C-13, C-14) ante datos sintéticos representativos y estado final consistente. |
| 3 | Sin regresiones en verificación automatizada | Suite de pruebas en verde sobre MySQL 8.4.x con registro de comando, conteos, entorno y fecha; verificaciones de calidad (Pint/typecheck/format/lint/build según política) con resultados documentados. |
| 4 | Gestión de `public/build/` resuelta | Decisión autorizada implementada (conservar/regenerar/eliminar) y documentada, con contexto reproducible si se regeneran artefactos. |
| 5 | Reconciliación documental crítica atendida | Desalineaciones relevantes (al menos A-01, A-02, A-04 según aplique) corregidas o explícitamente aceptadas con justificación y referencia. |
| 6 | Trazabilidad mínima establecida | Baseline/versionado o, en su defecto, paquete de evidencia inmutable acordado (archivos, hashes, actas) que permita auditoría reproducible. |
| 7 | Alcance y decisiones pendientes delimitados | Confirmación explícita de que D-08, D-15, D-20 y dependencias asociadas permanecen fuera de alcance/cierre si no han sido resueltas, sin inferencias. |
| 8 | Informe de auditoría independiente actualizado | Documento de auditoría que contraste evidencia nueva contra hallazgos previos (`07`, `08`, `09`), clasifique hallazgos/riesgos residuales y emita veredicto fundamentado sin declarar cierres no sustentados. |

**Nota final:** el cumplimiento de estos criterios habilita una reevaluación informada; no implica aprobación automática. Cualquier veredicto de cierre/aprobación corresponde exclusivamente a la auditoría independiente que revise la evidencia completa.

---
*Fin del documento. Plan emitido sin ejecución de migraciones, sin creación/eliminación de bases de datos y sin modificaciones a código, datos, infraestructura o documentación previa.*