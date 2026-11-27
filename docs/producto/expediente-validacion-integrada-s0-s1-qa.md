# Expediente operativo de validación integrada S0–S1

Estado del documento: preparación operativa. No ejecuta validación sobre bases de datos, no concede autorizaciones y no declara producto validado, aceptado ni listo para producción.

Protocolo obligatorio de referencia: `docs/etapa-3/agenda-reservaciones/21-protocolo-operativo-respaldos-y-pruebas.md`.

## A. Estado real de S0–S1

- Implementación técnica de S0 y S1-A hasta S1-G: completada en código.
- Etiquetas S1-C a S1-G: equivalencia operativa por módulo; el repositorio documenta formalmente S1-A y S1-B. No implican aprobación documental adicional.
- Unit sin BD: aprobado previamente con `32 tests / 106 assertions`. No repetir salvo cambio de código PHP.
- Frontend: aprobado previamente con `62/62`. Tras la corrección mínima de logout se ejecutó únicamente `resources/js/tests/PlatformLayout.test.tsx`: `5/5`. No se repitió la suite completa.
- Feature Platform: 82 pruebas preparadas con `DatabaseTransactions`. Ninguna ejecutada sobre base QA; bloqueadas por autorización, respaldo e identidad QA.
- Migraciones: 7 migraciones platform preparadas, no ejecutadas. El estado físico real de ninguna base fue verificado.
- Verificación visual autenticada: pendiente.
- Corrección realizada durante esta revisión: el botón «Cerrar sesión» del layout platform usaba `POST /logout`, endpoint del guard tenant; ahora usa `POST /sistema/salida`, que corresponde al guard y cookie de plataforma. Evidencia: `resources/js/layouts/PlatformLayout.tsx:221`, `routes/platform.php:56-57`, prueba en `resources/js/tests/PlatformLayout.test.tsx:149`.
- No se crearon usuarios, no se asignaron permisos, no se conectó a BD, no se ejecutaron migraciones ni Feature tests.

## B. Matriz de pruebas

| Módulo | Archivo de pruebas | Pruebas | BD | Tipo | Estado | Comando exacto | Riesgo cubierto |
|---|---|---:|---|---|---|---|---|
| Unit transversal | `tests/Unit/AuditLoggerSanitizationTest.php` | 3 | No | Unit sin BD | Ejecutada; no repetir | `vendor/bin/phpunit tests/Unit/AuditLoggerSanitizationTest.php` | Saneamiento recursivo, no escalares y límite de profundidad. |
| Unit transversal | `tests/Unit/ExampleTest.php` | 1 | No | Unit sin BD | Ejecutada; no repetir | `vendor/bin/phpunit tests/Unit/ExampleTest.php` | Smoke test base. |
| Unit transversal | `tests/Unit/MoneyTest.php` | 7 | No | Unit sin BD | Ejecutada; no repetir | `vendor/bin/phpunit tests/Unit/MoneyTest.php` | Conversión monetaria sin floats, escalas y overflow. |
| Unit transversal | `tests/Unit/EmailNormalizerTest.php` | 3 | No | Unit sin BD | Ejecutada; no repetir | `vendor/bin/phpunit tests/Unit/EmailNormalizerTest.php` | Normalización de correo y nulos/vacíos. |
| Unit transversal | `tests/Unit/PhoneNormalizerTest.php` | 3 | No | Unit sin BD | Ejecutada; no repetir | `vendor/bin/phpunit tests/Unit/PhoneNormalizerTest.php` | Normalización E.164 y rechazo de entradas inválidas. |
| Unit catálogo | `tests/Unit/Platform/PlatformPermissionCatalogTest.php` | 2 | No | Unit sin BD | Ejecutada; no repetir | `vendor/bin/phpunit tests/Unit/Platform/PlatformPermissionCatalogTest.php` | Catálogo platform cerrado; rechazo de permisos tenant/desconocidos. |
| Unit detalle organización | `tests/Unit/Platform/PlatformOrganizationDetailsTest.php` | 3 | No | Unit sin BD | Ejecutada; no repetir | `vendor/bin/phpunit tests/Unit/Platform/PlatformOrganizationDetailsTest.php` | Propietario único/ausente/ambiguo sin elección arbitraria. |
| Unit contexto S0 | `tests/Unit/Platform/PlatformContextTest.php` | 2 | No | Unit sin BD | Ejecutada; no repetir | `vendor/bin/phpunit tests/Unit/Platform/PlatformContextTest.php` | Contexto inmutable, sin campos tenant y request id. |
| Unit auditoría | `tests/Unit/Platform/PlatformAuditDirectoryTest.php` | 3 | No | Unit sin BD | Ejecutada; no repetir | `vendor/bin/phpunit tests/Unit/Platform/PlatformAuditDirectoryTest.php` | Whitelist de detalles, secretos ignorados y orden/límite. |
| Unit administradores | `tests/Unit/Platform/PlatformAdminDirectoryTest.php` | 3 | No | Unit sin BD | Ejecutada; no repetir | `vendor/bin/phpunit tests/Unit/Platform/PlatformAdminDirectoryTest.php` | References opacas/estables y rechazo de valores malformados. |
| Unit saneamiento S0 | `tests/Unit/Platform/AuditContextSanitizerTest.php` | 2 | No | Unit sin BD | Ejecutada; no repetir | `vendor/bin/phpunit tests/Unit/Platform/AuditContextSanitizerTest.php` | Saneamiento de contexto platform, secretos y profundidad. |
| S0 identidad/aislamiento | `tests/Feature/Platform/PlatformIsolationTest.php` | 23 | `DatabaseTransactions` | Feature con transacciones | Bloqueada: sin autorización QA/respaldo | `vendor/bin/phpunit -c phpunit.s0s1a.xml --filter PlatformIsolationTest` | Guard/cookie separado, CSRF, throttling, revocación, auditoría, reset y contaminación tenant. |
| S1-A organizaciones | `tests/Feature/Platform/PlatformOrganizationsTest.php` | 8 | `DatabaseTransactions` | Feature con transacciones | Bloqueada: sin autorización QA/respaldo | `vendor/bin/phpunit -c phpunit.s0s1a.xml --filter PlatformOrganizationsTest` | Permiso `organizations.view`, sesión tenant rechazada, búsqueda, filtros, orden y paginación. |
| S1-B alta organización | `tests/Feature/Platform/PlatformOrganizationCreationTest.php` | 12 | `DatabaseTransactions` | Feature con transacciones | Bloqueada: sin autorización QA/respaldo | `vendor/bin/phpunit -c phpunit.s0s1a.xml tests/Feature/Platform/PlatformOrganizationCreationTest.php` | Slug/public_id duplicados, normalización, owner, membresía, rollback y auditoría. |
| S1-C detalle organización | `tests/Feature/Platform/PlatformOrganizationDetailsTest.php` | 9 | `DatabaseTransactions` | Feature con transacciones | Bloqueada: sin autorización QA/respaldo | `vendor/bin/phpunit -c phpunit.s0s1a.xml tests/Feature/Platform/PlatformOrganizationDetailsTest.php` | Detalle por `public_id`, 404 para ID interno, sin secretos ni datos operativos. |
| S1-D administradores | `tests/Feature/Platform/PlatformAdminsTest.php` | 9 | `DatabaseTransactions` | Feature con transacciones | Bloqueada: sin autorización QA/respaldo | `vendor/bin/phpunit -c phpunit.s0s1a.xml tests/Feature/Platform/PlatformAdminsTest.php` | Directorio/detalle con reference opaco, filtros, paginación estable y sin secretos. |
| S1-E auditoría | `tests/Feature/Platform/PlatformAuditTest.php` | 10 | `DatabaseTransactions` | Feature con transacciones | Bloqueada: sin autorización QA/respaldo | `vendor/bin/phpunit -c phpunit.s0s1a.xml tests/Feature/Platform/PlatformAuditTest.php` | Eventos seguros, permiso, filtros, rango, ULID y separación de `audit_logs` tenant. |
| S1-F dashboard | `tests/Feature/Platform/PlatformDashboardTest.php` | 11 | `DatabaseTransactions` | Feature con transacciones | Bloqueada: sin autorización QA/respaldo | `vendor/bin/phpunit -c phpunit.s0s1a.xml tests/Feature/Platform/PlatformDashboardTest.php` | Métricas reales, conteos, límites, estado vacío y denegación auditada. |
| Frontend transversal | `resources/js/tests/theme.test.tsx` | 4 | No | Frontend | Ejecutada; no repetir | `npm test -- resources/js/tests/theme.test.tsx` | Persistencia de tema y `prefers-color-scheme`. |
| Frontend transversal | `resources/js/tests/DatePicker.test.tsx` | 12 | No | Frontend | Ejecutada; no repetir | `npm test -- resources/js/tests/DatePicker.test.tsx` | Fechas, min/max, español, rangos, UTC y ARIA. |
| S1-G breadcrumbs | `resources/js/tests/PlatformBreadcrumbs.test.tsx` | 2 | No | Frontend | Ejecutada; no repetir | `npm test -- resources/js/tests/PlatformBreadcrumbs.test.tsx` | Enlaces navegables, ruta actual y ausencia de enlaces no autorizados. |
| Frontend transversal | `resources/js/tests/FlashMessages.test.tsx` | 4 | No | Frontend | Ejecutada; no repetir | `npm test -- resources/js/tests/FlashMessages.test.tsx` | No duplicar toasts y re-anuncio ARIA. |
| Frontend transversal | `resources/js/tests/DeleteButton.test.tsx` | 7 | No | Frontend | Ejecutada; no repetir | `npm test -- resources/js/tests/DeleteButton.test.tsx` | Confirmación cancelable y estados de respuesta. |
| S1-G navegación | `resources/js/tests/PlatformLayout.test.tsx` | 5 | No | Frontend | Ejecutada tras corrección: 5/5 | `npm test -- resources/js/tests/PlatformLayout.test.tsx` | Skip link, módulos permitidos/activos, empty state, drawer y endpoint platform de logout. |
| Frontend transversal | `resources/js/tests/AvailabilityIndex.test.tsx` | 2 | No | Frontend | Ejecutada; no repetir | `npm test -- resources/js/tests/AvailabilityIndex.test.tsx` | Resultados obsoletos y mensaje seguro. |
| Frontend transversal | `resources/js/tests/FormField.test.tsx` | 3 | No | Frontend | Ejecutada; no repetir | `npm test -- resources/js/tests/FormField.test.tsx` | Label, hints, errores y ARIA. |
| Frontend transversal | `resources/js/tests/alerts.test.ts` | 8 | No | Frontend | Ejecutada; no repetir | `npm test -- resources/js/tests/alerts.test.ts` | Confirmación, mensajes permitidos y anti-duplicados. |
| Frontend transversal | `resources/js/tests/AdvancedSelect.test.tsx` | 14 | No | Frontend | Ejecutada; no repetir | `npm test -- resources/js/tests/AdvancedSelect.test.tsx` | Filtrado, selección, ARIA, debounce y respuestas obsoletas. |
| Frontend transversal | `resources/js/tests/AppLayout.test.tsx` | 2 | No | Frontend | Ejecutada; no repetir | `npm test -- resources/js/tests/AppLayout.test.tsx` | Skip link y drawer tenant con foco/Escape. |
| Verificación visual | Sin archivo automatizado | 0 | Sesión QA | Verificación visual | Pendiente: requiere autorización e identidad QA | Procedimiento F.8; sin comando automático | Render real, responsive, tema, navegación condicionada y ausencia de errores críticos. |
| Identidad QA | Sin archivo automatizado | 0 | Sí | Validación que requiere identidad QA | Pendiente/bloqueada | Procedimiento F.6; sin creación en este expediente | Uso de identidad previamente autorizada, guard platform y permisos reales. |

Totales preparados: Unit 32, Feature 82, Frontend 63. No repetir la suite Unit completa ni la suite Frontend completa sin cambio que lo justifique. No incluir `tests/Feature/TechnicalPagesTest.php` en este alcance: usa `RefreshDatabase` y pertenece a páginas técnicas tenant.

## C. Consistencia de rutas y permisos

### Rutas verificadas

| Ruta | Nombre | Middleware relevante | Permiso | Controlador | Componente Inertia |
|---|---|---|---|---|---|
| `GET /sistema/acceso` | `platform.login` | `platform.guest` | — | `PlatformSessionController::create` | `Platform/Auth/Login` |
| `POST /sistema/acceso` | `platform.login.store` | `platform.guest` | Validado en controlador | `PlatformSessionController::store` | Redirección |
| `GET /sistema/panel` | `platform.dashboard` | auth + activo + no-tenant + contexto + permiso | `platform.dashboard.view` | `PlatformDashboardController::index` | `Platform/Dashboard` |
| `GET /sistema/organizaciones` | `platform.organizations.index` | ídem + permiso | `platform.organizations.view` | `PlatformOrganizationController::index` | `Platform/Organizations/Index` |
| `GET /sistema/organizaciones/crear` | `platform.organizations.create` | ídem + permiso | `platform.organizations.manage` | `PlatformOrganizationController::create` | `Platform/Organizations/Create` |
| `GET /sistema/organizaciones/{tenant}` | `platform.organizations.show` | ídem + permiso | `platform.organizations.view` | `PlatformOrganizationController::show` | `Platform/Organizations/Show` |
| `POST /sistema/organizaciones` | `platform.organizations.store` | ídem + permiso | `platform.organizations.manage` | `PlatformOrganizationController::store` | Redirección |
| `GET /sistema/auditoria` | `platform.audit.index` | ídem + permiso | `platform.audit.view` | `PlatformAuditController::index` | `Platform/Audit/Index` |
| `GET /sistema/administradores` | `platform.admins.index` | ídem + permiso | `platform.admins.view` | `PlatformAdminController::index` | `Platform/Admins/Index` |
| `GET /sistema/administradores/{platformAdmin}` | `platform.admins.show` | ídem + permiso | `platform.admins.view` | `PlatformAdminController::show` | `Platform/Admins/Show` |
| `POST /sistema/salida` | `platform.logout` | auth + activo + no-tenant + contexto | — | `PlatformSessionController::destroy` | Redirección |

Evidencia: `routes/platform.php:14-57`, `bootstrap/app.php:38-56`, `app/Support/Platform/PlatformPermissionCatalog.php:7-17`.

### Resultado estático

- Rutas sin página: solo `platform.login.store` y `platform.logout`, ambas de redirección. No son defecto.
- Páginas sin ruta: ninguna.
- Permisos usados sin definición: ninguno.
- Componentes Inertia referenciados existentes: 8/8.
- Requests presentes: `PlatformLoginRequest` y `StorePlatformOrganizationRequest`; controladores de solo lectura usan `Request` para filtros whitelistados.
- Servicios/support verificados: `PlatformContext`, `PlatformAccessService`, `PlatformAuditLogger`, `PlatformOrganizationDirectory`, `PlatformOrganizationDetails`, `PlatformOrganizationProvisioner`, `PlatformDashboardMetrics`, `PlatformAuditDirectory`, `PlatformAdminDirectory`, `PlatformAdminDetails`.
- Tipos Inertia y props: coincidencias confirmadas en `resources/js/types/index.ts:52-62`, `:110-117`, `:223-381`.
- Navegación: los cuatro módulos de `resources/js/components/platform/platformNavigation.ts:16-42` corresponden a rutas GET reales y están filtrados por permisos.
- Modelos: `User::platformAdmin()` ↔ `PlatformAdmin::user()`; `PlatformAdmin::permissions()` usa `platform_admin_permission` con `permission` tipo string; `Tenant::branches()` y el scope tenant son evitados correctamente en consultas platform.
- Corrección aplicada: logout platform, detallada en la sección A.
- Hallazgo 000002 cerrado por inspección puntual: no existe incompatibilidad string/bigint. No se aplicó corrección de código porque la migración ya declara ambos extremos como string(100). Detalle en el apéndice de esta sección.

### Apéndice: verificación puntual de la migración 000002

| Extremo | Tabla/columna | Tipo declarado | Evidencia |
|---|---|---|---|
| Referenciada | `platform_permissions.slug` | `string(100)`, `PRIMARY KEY` | `database/migrations/2026_11_25_000002_create_platform_permissions_table.php:14` |
| Referenciante | `platform_admin_permission.permission` | `string(100)`, FK a `platform_permissions.slug`, `cascadeOnUpdate`, `cascadeOnDelete` | `database/migrations/2026_11_25_000002_create_platform_permissions_table.php:23` |
| Otra FK de la pivote | `platform_admin_permission.platform_admin_id` | `foreignId`, FK a `platform_admins.id`, `cascadeOnDelete` | `database/migrations/2026_11_25_000002_create_platform_permissions_table.php:22` |
| Referenciada por la otra FK | `platform_admins.id` | `id()` Laravel, bigint unsigned auto-increment | `database/migrations/2026_11_25_000001_create_platform_admins_table.php:12` |
| Motor declarado | MySQL por defecto (`utf8mb4`, `utf8mb4_unicode_ci`, `strict`) | Compatible con FK string-string y bigint-bigint | `config/database.php:20`, `:35-49`; `phpunit.s0s1a.xml:17-20` |

- Ambos extremos de la FK de permisos tienen longitud 100 y tipo string; `slug` es primaria, por lo que ya está indexada. La pivote conserva `unique(['platform_admin_id','permission'])` en `:26`.
- Eloquent coincide: `PlatformPermission::$primaryKey = 'slug'`, `$incrementing = false`, `$keyType = 'string'` (`app/Models/PlatformPermission.php:11-15`) y `PlatformAdmin::permissions()` usa `permission` como related pivot key (`app/Models/PlatformAdmin.php:51-58`).
- Consultas directas comparan string contra string (`app/Support/Platform/PlatformAdminDetails.php:38-42`) y `PlatformAdminService::sync()` usa la relación Eloquent (`app/Services/Platform/PlatformAdminService.php:40`).
- Conclusión: no había incompatibilidad real en el código. No se modificaron migraciones, modelos ni relaciones; el hallazgo previo fue un error de lectura del tipo en `:23`.

### Discrepancias abiertas

| Severidad | Discrepancia | Evidencia | Acción recomendada |
|---|---|---|---|
| Media | El fallback del wordmark apunta a `/sistema`, ruta técnica web, no al panel platform. Afecta cuentas sin módulos visibles. | `resources/js/layouts/PlatformLayout.tsx:23-27`, `routes/web.php:32-34` | Revisar durante QA visual; no cambiar sin decisión de producto. |
| Baja | `platform.admins.manage` está definido pero no usado por ruta/UI; la administración es solo lectura. | `PlatformPermissionCatalog.php:11`, `routes/platform.php:48-54` | Confirmar si se conserva como permiso reservado. |
| Baja | Permisos duplicados como literales TS y PHP; hoy alineados. | `platformNavigation.ts:20,27,33,39,67`, catálogo PHP | No corregir en esta tarea; vigilar deriva futura. |
| Baja | `000005`-`000007` reinsertan permisos ya sembrados por `000002`. | Migraciones 000002, 000005, 000006, 000007 | Aceptable; verificar que no sobrescriba metadatos relevantes. |
| Baja | `{tenant}` es `public_id`, no modelo enlazado; nomenclatura engañosa. | `routes/platform.php:36-38`, `PlatformOrganizationController.php:43-47` | Documentar en QA; no cambiar ruta sin decisión. |
| Baja | `PlatformSharedProps.url/appName` y `platform.permissions` no son consumidos; doble fuente aparente de permisos. | `types/index.ts:52-59`, `:110-117` | Limpieza futura, no bloqueante. |
| Baja | Breadcrumb del Dashboard hardcoded, sin `platformRootBreadcrumb`. | `Dashboard.tsx:64` | Uniformizar en mantenimiento posterior. |

## D. Migraciones pendientes y dependencias

Estado documental: pendientes/no verificadas físicamente. No se ejecutó `migrate:status`; aunque se ejecute con autorización, no debe interpretarse como prueba definitiva del estado físico sin el procedimiento de entorno del protocolo 21.

Prerrequisitos previos al lote platform:

1. `0001_01_01_000000_create_users_table.php` — tabla `users`.
2. `2026_11_18_000001_create_tenancy_and_access_tables.php` — `tenants`, `tenant_slugs`, `roles`, `permissions`, `permission_role`, `tenant_memberships`; requerido por S1-A/S1-B.

Orden platform: `000001 → 000002 → 000003 → 000004 → 000005 → 000006 → 000007`. Rollback inverso: `000007 → 000006 → 000005 → 000004 → 000003 → 000002 → 000001`.

| # | Archivo | Tablas/cambios | Dependencias | `up()` | `down()` | Aditiva | Riesgo | Condiciones |
|---:|---|---|---|---|---|---|---|---|
| 1 | `database/migrations/2026_11_25_000001_create_platform_admins_table.php` | `platform_admins` | `users` | Crea tabla con `user_id` único FK cascade, rol, estado, granted/revoked y timestamps. | `dropIfExists('platform_admins')`. | Sí, esquema | Medio; cascade puede borrar perfil platform al borrar usuario; rollback falla si hay dependencias. | `users` existente, tabla no existente, backup verificado, autorización. No crea administradores. |
| 2 | `database/migrations/2026_11_25_000002_create_platform_permissions_table.php` | `platform_permissions`, `platform_admin_permission`, seed del catálogo | `000001`, catálogo PHP | Crea catálogo y pivot con FK string-string y FK bigint-bigint; siembra los seis permisos. | Elimina pivot y catálogo. | Sí, esquema + datos | Medio: `updateOrInsert` reescribe metadatos; sin incompatibilidad de tipos. | Tablas no existentes; backup verificado; autorización. |
| 3 | `database/migrations/2026_11_25_000003_create_platform_sessions_table.php` | `platform_sessions` | `users`; orden por nombre tras 000002 | Crea tabla de sesiones platform con payload, ip, user_agent y `last_activity` indexado. | `dropIfExists('platform_sessions')`. | Sí, esquema | Medio; rollback invalida sesiones platform. | `users` existente, tabla no existente, configuración platform ya apuntando a esta tabla. |
| 4 | `database/migrations/2026_11_25_000004_create_platform_audit_logs_table.php` | `platform_audit_logs` | `users`, `000001` | Crea auditoría platform con actores, acción, resultado, entidad, request_id, JSON y 7 índices. | `dropIfExists('platform_audit_logs')`. | Sí, esquema | Medio-alto; rollback destruye evidencia. | Motor con JSON; tablas no existentes; backup verificado; no confundir con `audit_logs` tenant. |
| 5 | `database/migrations/2026_11_25_000005_add_organizations_view_platform_permission.php` | Fila `platform.organizations.view` | `000002`, catálogo | `updateOrInsert` por slug. | `DELETE` por slug; cascada borra asignaciones. | Sí, datos | Medio; revoca acceso y asignaciones al revertir. | `platform_permissions` existente; slug definido; autorización. |
| 6 | `database/migrations/2026_11_25_000006_add_organizations_manage_platform_permission.php` | Fila `platform.organizations.manage` | `000002`, catálogo | `updateOrInsert` por slug. | `DELETE` por slug; cascada borra asignaciones. | Sí, datos | Medio-alto; habilita mutación de organizaciones. | S0/S1-A aprobados; identidad QA; permiso real auditado; autorización. |
| 7 | `database/migrations/2026_11_25_000007_add_audit_view_platform_permission.php` | Fila `platform.audit.view` | `000002`, catálogo; funcionalmente `000004` | `updateOrInsert` por slug. | `DELETE` por slug; cascada borra asignaciones. | Sí, datos | Medio; expone auditoría central si se asigna sin aprobación. | `platform_permissions` existente; no confundir con `audit.view` tenant; autorización. |

No existe migración platform que cree una tabla `organizations` ni que modifique esquema tenant en el lote `2026_11_25`.

## E. Riesgos bloqueantes

1. Sin autorización para base QA, respaldo, migraciones, Feature tests, identidad QA, permisos y verificación visual. Ninguna autorización implica las demás.
2. No hay evidencia de estado físico de bases; no debe afirmarse qué migraciones están aplicadas.
3. No hay ejecución Feature; Unit y estática no sustituyen aislamiento real, sesión real ni permisos reales.
4. No hay verificación visual autenticada; navegación responsive, breadcrumbs y estados no pueden declararse validados.
5. Identidad QA no autorizada; no crear administradores ni asignar permisos en este expediente.
6. `platform.admins.manage` permiso huérfano y duplicación de siembra requieren decisión, aunque no bloquean S0/S1-A.
7. Fallback del wordmark y breadcrumb del Dashboard son inconsistentes; requieren revisión visual/decisión, no corrección automática.

## F. Procedimiento de validación QA

No ejecutar. Debe realizarse solo cuando existan todas las autorizaciones de la sección G.

1. **Reglas previas.** Prohibido conectar a bases protegidas, SQL manual, `migrate:fresh|refresh|reset`, `db:wipe`, seeders, modificar `.env`, `phpunit.xml` o `config/database.php`, crear usuarios, asignar permisos ni restaurar sin autorización específica. Sin credenciales, tokens ni hashes en evidencia. No declarar éxito sin resultado verificable.

2. **Entorno.** Registrar autorización, operador, fecha/hora, repositorio/commit observado y entorno efectivo. Verificar `DB_DATABASE`, `DB_HOST`, `DB_PORT`, versión MySQL y entorno real desde Laravel y desde MySQL. Confirmar contenedor/instancia y que la BD sea QA autorizada. Excluir `mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit` y `mb_barber_stage2_integration`.

3. **Identificación inequívoca.** Registrar base exacta, host, puerto, contenedor, versión real, usuario como identificador sin credenciales, entorno y si la BD contiene datos a conservar. Cualquier discrepancia detiene el procedimiento.

4. **Respaldo completo.** Antes de migrar o ejecutar Feature tests, generar volcado completo con esquema, datos, routines, triggers y events, fuera del repositorio. Usar ruta única sin sobrescribir; capturar stdout y stderr por separado; verificar código de salida, archivo no vacío y ausencia de errores.

5. **SHA-256 e integridad.** Calcular hash del respaldo con `Get-FileHash -Algorithm SHA256`. Verificar marcadores de dump, `CREATE DATABASE`, `USE` con la BD exacta y `Dump completed` mediante lectura parcial UTF-8. Registrar ruta, tamaño, hash, fecha y resultado. No importar el dump. Si falla, detener.

6. **Migraciones.** Verificar estado documental autorizado; aplicar únicamente las pendientes de la sección D, en orden y sin DDL destructivo. La FK de permisos de 000002 quedó verificada estáticamente como string-string. Registrar comando, salida, estado final y respaldo asociado. No asumir que `migrate:status` demuestra estado físico sin los controles previos.

7. **Identidad QA.** Utilizar solo identidad previamente autorizada. Verificar guard `platform`, sesión aislada y permisos reales. No crear administradores ni asignar permisos sin autorización separada. Registrar identificador sin credenciales y evento de auditoría correspondiente.

8. **Feature tests secuenciales.** Sin concurrencia y con `DatabaseTransactions`. Orden recomendado: S0 `PlatformIsolationTest`, S1-A `PlatformOrganizationsTest`, luego S1-B, detalle organización, administradores, auditoría y dashboard, según autorización. Registrar comando, BD, host, puerto, exit code, pruebas, fallos, errores, skipped, assertions y duración. Diferenciar fallo de infraestructura de defecto funcional.

9. **Verificación visual.** Con sesión QA autenticada: `/sistema/acceso`, panel y módulos autorizados. Revisar escritorio, tablet y móvil; claro y oscuro. Confirmar active state, drawer, breadcrumbs, ausencia de enlaces no permitidos, endpoint de logout y consola sin errores críticos. No navegar contra otra BD. Adjuntar capturas sin secretos.

10. **Evidencia y aceptación.** Adjuntar matriz, inventario de entorno, respaldo con hash, comandos/resultados, estado final documental y cualquier incidente. Aceptación S0: 23 Feature en verde, guard/sesión aislados, rechazo de tenant/no autenticado/sin permiso, sin contaminación de `TenantContext` y auditoría central. Aceptación S1-A: 8 Feature en verde, directorio limitado a columnas y filtros aprobados, sin rutas de mutación ni datos operativos. No declarar S1-B..S1-G aceptados sin sus propias evidencias.

11. **Plan de parada.** Detener si falta autorización, cambian BD/host/puerto/contenedor/versión, falla respaldo o hash, aparece migración inesperada, falta identidad QA, evidencia Feature incompleta o hay error visual crítico. No reintentar sobre entorno equivocado, no ocultar desviaciones y no restaurar sin autorización. Documentar incidente con alcance, evidencia, clasificación e impacto.

## G. Autorizaciones concretas que faltan

| Autorización | Estado | Requisito específico |
|---|---|---|
| Usar la base QA | Falta | Identificar base QA autorizada, distinta de las protegidas, con referencia de aprobación. |
| Respaldo de la base QA | Falta | Autorización explícita para volcado completo y almacenamiento fuera del repositorio. |
| Aplicar migraciones | Falta | Autorización por lote/migración; sin riesgo de tipos pendiente en 000002. |
| Ejecutar Feature tests | Falta | Autorización para operaciones con `DatabaseTransactions` sobre la base QA autorizada. |
| Utilizar identidad QA existente | Falta | Identidad previamente aprobada; no crear administradores. |
| Asignar permisos | Falta | Autorización separada para cualquier asignación real; este expediente no la realiza. |
| Verificación visual autenticada | Falta | Autorización para iniciar sesión QA, navegar y capturar evidencia. |

Una autorización no habilita ninguna de las demás.

## H. Recomendación de orden de ejecución

1. Obtener las siete autorizaciones de forma independiente y registrarlas.
2. Verificar entorno e identidad inequívoca de base/contenedor; detener ante discrepancia.
3. Generar respaldo completo, SHA-256 y verificación de legibilidad/integridad.
4. Aplicar migraciones platform en orden estricto, registrando evidencia por paso; el riesgo DDL de 000002 quedó descartado por inspección, no por ejecución.
5. Verificar identidad QA existente y permisos reales sin crear usuarios ni asignar permisos no autorizados.
6. No repetir Unit ni suite Frontend completa; ejecutar solo el archivo frontend modificado si hay nuevo cambio.
7. Ejecutar Feature tests secuencialmente, empezando por S0 y S1-A; continuar solo si no hay incidentes.
8. Realizar verificación visual autenticada.
9. Consolidar evidencias, criterios de aceptación e incidentes; emitir conclusión solo con soporte verificable. El presente documento no declara validación, aceptación ni disponibilidad para producción.
