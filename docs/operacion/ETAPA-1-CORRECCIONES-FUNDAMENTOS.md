# Etapa 1: correcciones de fundamentos y desbloqueo del P0

- **Fecha de ejecución:** 7 de diciembre de 2026.
- **Revisión de estado:** 10 de diciembre de 2026.
- **Rama:** `feature/block-10.11-appointment-control-center`.
- **HEAD:** `a273e0dca8f87c49f7edb4d82505cfae80d45fce`.
- **Remoto:** `origin` = `https://github.com/Manrique2525/MB_Barber.git`.
- **Entorno autorizado:** `stage2integration` sobre MySQL `8.4.13`, `127.0.0.1:3310`, base `mb_barber_stage2_integration`.
- **Carácter:** ejecución autorizada de migraciones y verificación; sin commit ni push.

## 1. Resumen ejecutivo

Se aplicaron las tres migraciones pendientes en `mb_barber_stage2_integration` después de crear y verificar un respaldo fuera del repositorio. La tabla `appointment_incidents` ya existe, `tenants.timezone` quedó nullable conservando el default `UTC`, y `customers` completó el índice y la foreign key de fusión. `migrate:status --env=stage2integration` ya no muestra pendientes.

El P0 quedó desbloqueado a nivel de esquema y de servicios: una verificación directa contra `mb_barber_stage2_integration` confirmó que el Centro de actividad y el Centro de control resuelven con `available: true` y sin `SQLSTATE[42S02]`. La tabla de incidencias existe y está vacía; no se crearon datos de negocio en integración.

La suite dirigida se ejecutó en una base temporal aislada, no en una base protegida. Resultado: **62 pruebas, 50 aprobadas, 5 fallidas y 7 omitidas**. Las cinco fallas son preexistentes y no fueron causadas por las migraciones: una corresponde a una expectativa de validación, tres a expectativas de nombres que el servicio devuelve con apellido y una a un umbral de consultas N+1. No se modificaron pruebas ni código de aplicación para ocultarlas.

Decisiones vigentes conservadas:

- `loyalty_cards.manage` sigue sin asignación; no se cambiaron roles ni permisos.
- Staff sigue con alcance tenant-wide sobre horarios y ausencias; no se introdujo restricción por sucursal.
- No se modificaron `.env`, `phpunit.xml`, `config/database.php`, Docker ni contenedores.

Limitaciones principales: el contenedor de integración dejó de responder después de la verificación de servicios, por lo que no se repitió la matriz HTTP completa; la base temporal creada en el puerto `3311` quedó pendiente de eliminación porque ese servidor también dejó de responder.

## 2. Alcance y autorización

### 2.1 Autorizado

- Aplicar exactamente las tres migraciones pendientes en `mb_barber_stage2_integration`.
- Crear un respaldo verificable antes de migrar.
- Verificar esquema y servicios con lecturas.
- Preparar una base temporal aislada para Feature tests, sin usar bases protegidas.
- Documentar evidencia, hallazgos y limitaciones.

### 2.2 No autorizado o no ejecutado

- Modificar bases protegidas distintas de `mb_barber_stage2_integration`.
- Ejecutar seeders, crear usuarios, sucursales o memberships.
- Cambiar roles, permisos o asignaciones persistentes.
- Modificar archivos de entorno, `phpunit.xml` o configuración de base de datos.
- Reiniciar o administrar contenedores/Docker.
- Hacer commit, push, reset, clean, checkout, restore o stash.
- Crear datos de negocio persistentes en integración.

### 2.3 Cambios en el repositorio

No se modificó código de aplicación. El único archivo nuevo de esta etapa es este informe. Los cambios no publicados del Bloque 10.11 se conservaron intactos.

## 3. Entorno y salvaguardas

| Elemento | Valor observado |
|---|---|
| Base de integración | `mb_barber_stage2_integration` |
| Host/puerto de integración | `127.0.0.1:3310` |
| Puerto interno reportado por el servidor | `3306` |
| Versión MySQL | `8.4.13` |
| Usuario CLI de integración | `mb_barber_stage2_test` |
| Contenedor de integración | `mb-barber-mysql-integration` |
| Estado inicial de migraciones | 43 aplicadas, 3 pendientes |
| Estado final de migraciones | 46 aplicadas, 0 pendientes |
| Base temporal de pruebas | `mb_barber_etapa1_test_20261207_151111` en `127.0.0.1:3311` |

Salvaguardas aplicadas:

- Todos los comandos de integración declararon `--env=stage2integration`.
- Se verificó que la conexión efectiva fuera `mb_barber_stage2_integration` en `3310`, no el `.env` por defecto `3307/mb_barber`.
- El respaldo se guardó fuera del repositorio, en el directorio temporal autorizado.
- Las pruebas con escritura se ejecutaron contra una base temporal nueva, no contra integración ni contra `mb_barber_testing`.
- No se ejecutaron comandos de Docker.

## 4. Respaldo previo y verificación

| Dato | Valor |
|---|---|
| Archivo | `C:\Users\desoft\AppData\Local\Temp\opencode\mb-barber-etapa1-20261207-150711\mb_barber_stage2_integration.sql` |
| Tamaño | `198,180` bytes |
| SHA-256 | `F586627E5CE6C8630115E44121D5C9D9317610469189B92EE59D89DCCCC4804D` |
| Primera línea | `-- MySQL dump 10.13  Distrib 8.0.46, for Win64 (x86_64)` |
| Última línea | `-- Dump completed on 2026-12-07 15:08:37` |
| Tablas en el dump | `43` |
| Bloques `INSERT INTO` | `16` |

También se guardó `migrate-status-before.txt` con la evidencia de 43 migraciones aplicadas y 3 pendientes. El respaldo no se restauró porque no se autorizó una base destino adicional; su legibilidad se comprobó mediante los marcadores de inicio/cierre de `mysqldump`, el conteo de tablas y la metadata registrada en `backup-metadata.json`.

## 5. Migraciones aplicadas

Comando ejecutado:

```text
php artisan migrate --env=stage2integration --force --no-interaction --no-ansi
```

Salida:

```text
INFO Running migrations.

2026_11_26_000010_customer_identity_and_merge .. 212.91ms DONE
2026_12_01_000001_make_tenants_timezone_nullable .. 125.78ms DONE
2026_12_02_000001_create_appointment_incidents_table .. 243.23ms DONE
```

| Migración | Efecto | Resultado |
|---|---|---|
| `2026_11_26_000010_customer_identity_and_merge` | Completa índice y FK de fusión de clientes | Aplicada, batch `29` |
| `2026_12_01_000001_make_tenants_timezone_nullable` | Hace nullable `tenants.timezone` manteniendo `UTC` | Aplicada, batch `29` |
| `2026_12_02_000001_create_appointment_incidents_table` | Crea tabla, índices y FKs de incidencias | Aplicada, batch `29` |

Verificación posterior con `migrate:status --env=stage2integration`: las tres migraciones aparecen como `Ran` y no quedan pendientes.

## 6. Verificación de esquema posterior

### 6.1 `tenants.timezone`

| Columna | Tipo | Nullable | Default |
|---|---|---|---|
| `timezone` | `varchar(64)` | Sí | `UTC` |

### 6.2 `customers`

| Elemento | Estado |
|---|---|
| `merged_into_customer_id` | Existe, `bigint unsigned`, nullable, default `NULL` |
| `customers_tenant_id_id_unique` | Existe, único por `(tenant_id, id)` |
| `customers_merge_index` | Existe, índice por `(tenant_id, merged_into_customer_id)` |
| `customers_merge_tenant_fk` | Existe, `(tenant_id, merged_into_customer_id)` → `customers(tenant_id, id)`, `CASCADE` / `RESTRICT` |
| `customers_user_id_foreign` | Existe, `user_id` → `users(id)`, `SET NULL` |
| Filas | `5` |
| Filas con referencia de fusión | `0` |
| Referencias huérfanas de fusión | `0` |

### 6.3 `appointment_incidents`

Columnas verificadas:

| Columna | Tipo | Nullable | Default |
|---|---|---|---|
| `id` | `bigint unsigned` | No | — |
| `public_id` | `varchar(26)` | No | — |
| `tenant_id` | `bigint unsigned` | No | — |
| `appointment_id` | `bigint unsigned` | No | — |
| `reported_by_user_id` | `bigint unsigned` | Sí | `NULL` |
| `resolved_by_user_id` | `bigint unsigned` | Sí | `NULL` |
| `type` | `varchar(40)` | No | — |
| `status` | `varchar(20)` | No | `open` |
| `description` | `text` | No | — |
| `resolution_note` | `text` | Sí | `NULL` |
| `resolved_at_utc` | `datetime(6)` | Sí | `NULL` |
| `created_at` | `timestamp` | Sí | `NULL` |
| `updated_at` | `timestamp` | Sí | `NULL` |

Índices verificados:

- `PRIMARY (id)`.
- `appointment_incidents_public_id_unique (public_id)`.
- `appointment_incidents_appointment_created_idx (tenant_id, appointment_id, created_at)`.
- `appointment_incidents_status_created_idx (tenant_id, status, created_at)`.
- `appointment_incidents_resolved_idx (tenant_id, resolved_at_utc)`.
- Índices de soporte para `reported_by_user_id` y `resolved_by_user_id`.

Foreign keys verificadas:

- `appointment_incidents_tenant_appointment_fk`: `(tenant_id, appointment_id)` → `appointments(tenant_id, id)`, `CASCADE` / `CASCADE`.
- `appointment_incidents_tenant_id_foreign`: `tenant_id` → `tenants(id)`, `CASCADE` al eliminar.
- `appointment_incidents_reported_by_user_id_foreign`: `SET NULL` al eliminar usuario.
- `appointment_incidents_resolved_by_user_id_foreign`: `SET NULL` al eliminar usuario.

Conteos posteriores: `appointments = 0`, `appointment_incidents = 0`, `tenants = 2`.

## 7. Corrección del P0 de incidencias

### 7.1 Antes

`AppointmentIncidentService::forActivity()` consultaba `appointment_incidents` sin guardia de tabla. La tabla no existía y `/actividad` y `/control-citas` devolvían `500` con:

```text
SQLSTATE[42S02]: Base table or view not found:
Table 'mb_barber_stage2_integration.appointment_incidents' doesn't exist
```

### 7.2 Después

La tabla existe con la estructura esperada y la verificación directa de servicios contra `mb_barber_stage2_integration` devolvió:

```json
{
  "environment": "stage2integration",
  "database": "mb_barber_stage2_integration",
  "port": 3310,
  "tenant": "alfa",
  "activity": {
    "available": true,
    "items_total": 0,
    "incidents_open": 0,
    "incidents_history": 0
  },
  "control_center": {
    "available": true,
    "items_total": 0,
    "activity_incidents_open": 0,
    "activity_incidents_history": 0,
    "context_links": 6
  }
}
```

No se repitieron altas ni resoluciones de incidencias en integración porque eso habría creado datos de negocio persistentes. El flujo funcional se validó en la base temporal aislada mediante pruebas automatizadas.

## 8. Verificación funcional y pruebas ejecutadas

### 8.1 Infraestructura temporal

- Se creó la base `mb_barber_etapa1_test_20261207_151111` en el servidor `127.0.0.1:3311`.
- Se usó un archivo PHPUnit temporal fuera del repositorio, con rutas absolutas y overrides de entorno.
- No se modificaron `.env`, `.env.testing`, `.env.stage2integration`, `phpunit.xml` ni `config/database.php`.
- La base temporal se usó únicamente para Feature tests con `RefreshDatabase`.
- El servidor `3311` dejó de responder antes de la limpieza final; la base temporal queda pendiente de eliminación.

### 8.2 Cobertura dirigida

Archivos ejecutados:

- `tests/Feature/AppointmentIncidentTest.php`
- `tests/Feature/OperationalActivityTest.php`
- `tests/Feature/AppointmentControlCenterTest.php`
- `tests/Feature/Customers/CustomerIdentityModuleTest.php`
- `tests/Feature/Agenda/AgendaStage32HttpTest.php`
- `tests/Feature/Loyalty/LoyaltyCardValidationRoleTest.php`

Resultado agregado de la corrida válida: **62 pruebas, 50 aprobadas, 5 fallidas, 7 omitidas, 575 aserciones, 29.016 ms**.

Pruebas relevantes aprobadas:

- Alta de incidencia por Owner sin cambiar el estado de la cita.
- Resolución de incidencia con responsable, fecha y nota, sin doble cierre.
- Barbero limitado a su propia agenda para registrar y resolver incidencias.
- Permisos de consulta que no habilitan registro ni resolución.
- Incidencias que respetan sucursal, barbero y cita, pero no la fecha.
- Centro de control compuesto con citas, pulso, carga, incidencias y accesos.
- Filtros integrados por sucursal y barbero en el Centro de control.
- Barbero que solo recibe su agenda en el Centro de control.
- Aislamiento entre tenants y restricciones por sucursal en actividad.
- Identidad y fusión de clientes.
- Rutas HTTP de Agenda 3.2.
- Validación de tarjeta por Owner/Admin y rechazo para Staff/Barber.

### 8.3 Pruebas unitarias de permisos

También se ejecutaron, sin base de datos:

- `tests/Unit/Support/PermissionCatalogTest.php`: **1/1 aprobada**, 11 aserciones.
- `tests/Unit/Platform/PlatformPermissionCatalogTest.php`: **2/2 aprobadas**, 21 aserciones.

Estas pruebas confirman que `loyalty_cards.manage` sigue siendo el único permiso no asignado y que `loyalty_cards.validate` sigue limitado a Owner/Admin.

## 9. Fallas preexistentes de la suite dirigida

Las siguientes fallas no fueron causadas por las migraciones ni por los cambios del Bloque 10.11:

| Prueba | Falla observada | Clasificación | Evidencia de preexistencia |
|---|---|---|---|
| `AppointmentIncidentTest::test_valida_cita_tipo_y_descripcion_contra_ids_manipulados` | No aparece el error de `appointment`; solo `type` y `description` | FAIL de expectativa/validación | `StoreAppointmentIncidentRequest::withValidator()` retorna temprano si hay errores previos; código y prueba están en HEAD sin cambios locales |
| `OperationalActivityTest::test_no_genera_n_plus_one_en_relaciones` | `13` consultas frente al máximo `12` | FAIL de rendimiento/N+1 | El límite y el flujo están en HEAD; no se modificaron en esta etapa |
| `OperationalActivityTest::test_carga_operativa_por_barbero_y_sucursal_refleja_metricas_reales` | Espera `Luis`, `Ana`; recibe `Luis Pérez`, `Ana Pérez` | FAIL de expectativa de etiqueta | El servicio devuelve nombre completo; la prueba espera solo el nombre |
| `OperationalActivityTest::test_carga_operativa_respeta_filtros_y_aislamiento_del_tenant` | Falla en la misma expectativa de nombre antes de evaluar los filtros siguientes | FAIL de expectativa de etiqueta | Igual que la anterior |
| `OperationalActivityTest::test_carga_operativa_solo_enlaza_filtros_autorizados` | Espera `Propio`; recibe `Propio Pérez` | FAIL de expectativa de etiqueta | Igual que la anterior |

No se corrigieron estas pruebas ni el código asociado porque el alcance autorizado era el desbloqueo del P0 y la reproducibilidad del esquema. Cambiar expectativas o elevar el umbral N+1 sin análisis habría ocultado deuda real. Deben atenderse en un bloque separado con decisión explícita.

> Actualización Etapa 1.1: las cinco fallas fueron diagnosticadas y corregidas en código o expectativas según el contrato vigente. Ver sección 15.

## 10. Matriz de aislamiento tenant/sucursal

| # | Escenario | Tenant / sucursal / barbero | Evidencia | Resultado |
|---|---|---|---|---|
| 1 | Actividad no mezcla tenants | Alfa vs. tenant externo | `OperationalActivityTest::test_aislamiento_entre_tenants` | PASS |
| 2 | Actividad respeta restricción por sucursal | Sucursales del mismo tenant | `OperationalActivityTest::test_restricciones_por_sucursal` | PASS |
| 3 | Centro de control filtra por sucursal y barbero | Sucursal Norte/Sur, barberos del tenant | `AppointmentControlCenterTest::test_respeta_filtros_de_sucursal_y_barbero_en_las_fuentes_integradas` | PASS |
| 4 | Incidencias respetan sucursal, barbero y cita | Sucursal/Barbero/Cita seleccionados | `AppointmentIncidentTest::test_incidencias_respetan_sucursal_barbero_y_cita_pero_no_la_fecha` | PASS |
| 5 | Barbero solo recibe su agenda en control | Barbero propio vs. otro barbero | `AppointmentControlCenterTest::test_barbero_solo_recibe_su_agenda_en_el_centro_de_control` | PASS |
| 6 | Barbero solo opera incidencias de su agenda | Barbero propio vs. otro barbero | `AppointmentIncidentTest::test_barbero_solo_registra_y_resuelve_incidencias_de_su_agenda` | PASS |
| 7 | Cross-tenant HTTP | Owner Beta contra recursos de Alfa | Auditoría integral, matriz HTTP | PASS: `403` antes del model binding |
| 8 | Carga por barbero/sucursal | Norte/Sur, Luis/Ana | `OperationalActivityTest::test_carga_operativa_por_barbero_y_sucursal_refleja_metricas_reales` | FAIL solo por etiqueta `Luis Pérez` vs. `Luis`; no se alcanzó a evaluar toda la matriz |
| 9 | Filtros y aislamiento de carga | Alfa vs. tenant externo, Norte/Sur | `OperationalActivityTest::test_carga_operativa_respeta_filtros_y_aislamiento_del_tenant` | FAIL bloqueado por la misma expectativa de etiqueta antes de los filtros |
| 10 | Staff Alfa sobre horarios/ausencias | Barbero propio y barbero ajeno | Auditoría HTTP previa | PASS por diseño confirmado: Staff es tenant-wide; no se modificó |
| 11 | Servicios reales de integración | Alfa, sin datos operativos | Verificación directa `stage2-service-verification.txt` | PASS: `available: true`, sin `42S02` |

Lectura correcta de la matriz: las filas 8 y 9 no demuestran una fuga de datos; fallan antes por una expectativa de nombre desactualizada. El aislamiento sí está cubierto por las filas 1, 2, 3, 4, 5, 6 y 7.

## 11. Decisiones funcionales conservadas

### 11.1 `loyalty_cards.manage`

- No se asignó a ningún rol.
- No se modificaron `PermissionCatalog`, `PermissionSeeder`, policies, controladores ni rutas.
- `PermissionCatalog::unassigned()` sigue devolviendo únicamente `loyalty_cards.manage`.
- La emisión y rotación de tarjeta siguen sin un rol real que pueda ejecutarlas.
- D-LV-06 y la contradicción de UI/documentación siguen abiertas.

### 11.2 Staff tenant-wide

- No se agregó `branch_id` ni `default_branch_id` a `tenant_memberships`.
- No se creó `role_assignments` ni un vínculo usuario-sucursal.
- Staff conserva `appointments.view`, por lo que `mustLimitToOwnBarber()` sigue siendo falso.
- Staff puede ver horarios y ausencias de barberos propios y ajenos; la decisión se mantiene y queda documentada.
- No se crearon usuarios, sucursales ni memberships para pruebas.

## 12. Estado Git y archivos de evidencia

### 12.1 Git

- Rama actual: `feature/block-10.11-appointment-control-center`.
- HEAD: `a273e0dca8f87c49f7edb4d82505cfae80d45fce`.
- No se hizo commit, push, reset, clean, checkout, restore ni stash.
- Los cambios no publicados del Bloque 10.11 se conservaron.
- Publicación: este informe y los cambios de Etapa 1.1 se publican junto con el Bloque 10.11 en commits separados de implementación y documentación.
- Archivos modificados preexistentes: `OperationalActivityService.php`, `NavIcon.tsx`, `AppLayout.tsx`, `AppointmentCare/Index.tsx`, `types/index.ts`, `routes/web.php`.
- Archivos nuevos preexistentes del Bloque 10.11 y de la auditoría: controlador/servicio de control, componentes, página, prueba frontend, prueba Feature, documentación 10.11 y auditoría integral.
- Archivo nuevo de esta etapa: este informe.

### 12.2 Evidencia temporal

Directorio: `C:\Users\desoft\AppData\Local\Temp\opencode\mb-barber-etapa1-20261207-150711\`

| Archivo | Contenido |
|---|---|
| `mb_barber_stage2_integration.sql` | Respaldo previo |
| `backup-metadata.json` | Hash, tamaño y metadata del respaldo |
| `preflight.sql` / `preflight.txt` | Estado previo de migraciones y esquema |
| `migrate-after-backup.txt` | Salida de las tres migraciones |
| `migrate-status-before.txt` / `migrate-status-after.txt` | Estado antes y después |
| `postflight.sql` / `postflight.txt` | Verificación de esquema posterior |
| `stage2-service-verification.txt` | Verificación directa de servicios en integración |
| `feature-targeted.txt` | Primer intento con `--stop-on-failure` |
| `feature-targeted-all.txt` | Corrida dirigida completa con resultado agregado |
| `unit-permissions.txt` | Pruebas unitarias de catálogos de permisos |
| `phpunit.etapa1.xml` | Configuración temporal fuera del repositorio |
| `temp-db-name.txt` | Nombre de la base temporal creada |

### 12.3 Limitaciones

- El contenedor `mb-barber-mysql-integration` dejó de responder después de la verificación de servicios; no se repitió la matriz HTTP completa contra `3310`.
- El servidor temporal `3311` también dejó de responder; la base temporal no pudo eliminarse al cierre de esta revisión.
- El reintento de generar JUnit falló por conexión rechazada al puerto `3311`; ese intento no se usa como resultado funcional. La corrida válida es `feature-targeted-all.txt`.
- No se validaron exportaciones ni operaciones mutables.
- No existe credencial demo independiente para el rol `barber`; su alcance se cubrió con pruebas de Feature.
- Las cinco fallas de la sección 9 siguen abiertas.

## 13. Riesgos y pendientes

| Riesgo/pendiente | Impacto | Acción recomendada |
|---|---|---|
| Contenedor de integración detenido | No se puede repetir HTTP ni limpiar la base temporal | Restaurar el servicio por el responsable de infraestructura y reintentar la verificación |
| Base temporal `mb_barber_etapa1_test_20261207_151111` sin eliminar | Recurso temporal residual | Eliminar la base cuando `3311` vuelva a responder y confirmar que no existe |
| Cinco pruebas dirigidas fallidas | Ruido y posible deuda de validación/rendimiento | Abrir bloque separado; no ajustar expectativas sin decisión |
| `loyalty_cards.manage` sin asignar | Emisión/rotación no disponible para roles reales | Resolver D-LV-06 con producto y actualizar UI, pruebas y docs |
| Staff tenant-wide | Alcance operativo amplio sobre horarios/ausencias ajenos | Mantener decisión documentada o abrir cambio de alcance con migración de vínculo usuario-sucursal |
| `down()` incompleto de identidad/fusión | Rollback deja esquema parcial | Completar reversión o documentar que no es rollback total |
| Dashboard con “Citas del día” pendiente | Comunicación desactualizada | Actualizar tarjeta en bloque de UI |

## 14. Conclusión y criterios de salida

Estado de esta etapa: **P0 desbloqueado y esquema de integración reproducible; aceptación integral todavía no declarada**.

Criterios cumplidos:

- Las tres migraciones pendientes se aplicaron en `mb_barber_stage2_integration`.
- `migrate:status --env=stage2integration` no muestra pendientes.
- `appointment_incidents` existe con columnas, índices y FKs esperadas.
- `tenants.timezone` es nullable con default `UTC`.
- `customers` tiene el índice y la FK de fusión, sin huérfanos.
- Los servicios de actividad y control resuelven sin `42S02` en integración.
- El flujo de incidencias se validó en base temporal aislada.
- `loyalty_cards.manage` y el alcance tenant-wide de Staff se conservaron sin cambios.

Criterios pendientes para cerrar la aceptación:

- Restaurar el contenedor de integración y repetir la matriz HTTP completa con Owner/Admin/Staff/Beta.
- Eliminar la base temporal y confirmar limpieza.
- Decidir y corregir las cinco fallas preexistentes de la suite dirigida.
- Resolver D-LV-06 y la coherencia de UI/documentación de tarjeta.
- Documentar o cambiar formalmente el alcance Staff.
- Completar la reversión de la migración de identidad/fusión o aceptar su limitación.
- Actualizar el dashboard para no anunciar como pendiente un módulo ya disponible.

## 15. Etapa 1.1: resolución de las cinco fallas dirigidas

### 15.1 Contexto y método

- Rama: `feature/block-10.11-appointment-control-center`; HEAD `a273e0dca8f87c49f7edb4d82505cfae80d45fce`.
- Se conservaron todos los cambios no publicados del Bloque 10.11.
- No se hizo commit, push, reset, clean, checkout, restore ni stash.
- No se crearon migraciones, seeders, roles, permisos, usuarios ni memberships.
- No se modificaron `.env*`, `phpunit.xml` ni `config/database.php`.
- No se iniciaron, reiniciaron ni detuvieron Docker ni servicios.

### 15.2 Diagnóstico y decisión por falla

| # | Prueba | Causa raíz demostrada | Clase | Corrección aplicada |
|---|---|---|---|---|
| 1 | `AppointmentIncidentTest::test_valida_cita_tipo_y_descripcion_contra_ids_manipulados` | `StoreAppointmentIncidentRequest::withValidator()` retornaba si existía cualquier error; con `type`/`description` inválidos se omitía la verificación de existencia de la cita | Bug real de validación | El retorno temprano ahora depende solo de `errors()->has('appointment')`; la cita se verifica aunque `type`/`description` fallen |
| 2 | `OperationalActivityTest::test_no_genera_n_plus_one_en_relaciones` | `summary()` ejecutaba 5 consultas `count()` (una por sección) sobre `appointments`; no era un N+1 por fila | Rendimiento/deuda de consultas | `summary()` consolidado en 2 consultas agregadas: una para `attention`+`upcoming` y otra agrupada por estado para las secciones terminales |
| 3 | `OperationalActivityTest::test_carga_operativa_por_barbero_y_sucursal_refleja_metricas_reales` | El servicio devuelve nombre completo; la prueba de 10.9 esperaba solo el nombre | Expectativa desactualizada | Se actualizaron las expectativas a nombre completo |
| 4 | `OperationalActivityTest::test_carga_operativa_respeta_filtros_y_aislamiento_del_tenant` | Igual que la falla 3 | Expectativa desactualizada | Se actualizaron las expectativas a nombre completo |
| 5 | `OperationalActivityTest::test_carga_operativa_solo_enlaza_filtros_autorizados` | Igual que la falla 3 (`Propio` vs. `Propio Pérez`) | Expectativa desactualizada | Se actualizaron las expectativas a nombre completo |

### 15.3 Contrato de nombres (decisión)

El contrato vigente es **nombre completo** para la carga operativa por barbero:

- `AppointmentControlCenterTest` (Bloque 10.11, aprobada en la corrida válida) exige `'Luis Pérez'` en `workload.by_barber.*.name`.
- `OperationalActivityService` ya construye `trim(first_name.' '.last_name)` en carga, opciones, ítems y timeline.
- Las pruebas de 10.9 esperaban solo el primer nombre; eran las únicas desactualizadas.
- No se cambió el servicio para degradar a primer nombre: hacerlo habría roto el Bloque 10.11, que debe conservarse.
- No se elevó el umbral N+1 ni se relajó ninguna aserción de seguridad.

### 15.4 Verificación ejecutada

| Comprobación | Comando | Resultado |
|---|---|---|
| Sintaxis PHP | `php -l` sobre servicio, request y prueba | PASS |
| Estilo | `vendor/bin/pint --test` sobre los 3 archivos | PASS |
| Tipos frontend | `npm run typecheck` | PASS |
| Vitest | `OperationalActivity.test.tsx` + `AppointmentControlCenter.test.tsx` | PASS (12/12) |
| Feature dirigidas (3 clases) | `phpunit --filter 'OperationalActivityTest\|AppointmentIncidentTest\|AppointmentControlCenterTest'` | PASS (28/28, 474 aserciones) |
| Feature suite dirigida Etapa 1 (6 archivos) | Ver sección 8.2 | PASS (55/55, 7 skipped, 0 fallos, 619 aserciones) |

### 15.5 Base de datos usada y verificación pendiente

- Con autorización explícita del responsable se usó la base de pruebas del proyecto `mb_barber_testing` en `127.0.0.1:3307` mediante `phpunit.xml`, que aplica `RefreshDatabase` (reinicia esa base dedicada).
- No se usó `3306` (base de servicio real).
- Resultado: las cinco fallas dirigidas quedaron resueltas; la corrida de 6 archivos dio `55` PASS, `7` SKIPPED y `0` FAIL, consistente con la corrida válida previa (`50` PASS, `5` FAIL, `7` SKIPPED).
- La base temporal `mb_barber_etapa1_test_20261207_151111` sigue sin poder verificarse ni eliminarse mientras `3311` no responda; su limpieza permanece pendiente.
- La matriz HTTP completa con Owner/Admin/Staff/Beta sigue pendiente porque `3310` no responde.

### 15.6 Archivos modificados en Etapa 1.1

- `app/Http/Requests/App/StoreAppointmentIncidentRequest.php`
- `app/Services/Operations/OperationalActivityService.php`
- `tests/Feature/OperationalActivityTest.php`
- `docs/operacion/ETAPA-1-CORRECCIONES-FUNDAMENTOS.md`

### 15.7 Criterio de cierre de Etapa 1.1

Las cinco fallas dirigidas quedan **corregidas y verificadas en Feature sobre una base de pruebas autorizada**, sin regresiones en la suite dirigida (55/55). Etapa 1.1 queda cerrada en cuanto a código y pruebas dirigidas. Siguen pendientes, por infraestructura y no por código: la matriz HTTP completa (`3310` caído) y la limpieza de la base temporal (`3311` caído).
