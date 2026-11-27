# 04 - Instrucciones para el administrador (aprovisionamiento temporal de auditoría)

**Proyecto:** MB Barber
**Fase:** 1.1.7 - Desbloqueo definitivo del aprovisionamiento y preparación de validación
**Alcance:** crear exclusivamente `mb_barber_migration_audit` y la cuenta temporal `mb_barber_audit@127.0.0.1` con permisos mínimos, sin ejecutar migraciones.
**Servidor objetivo:** MySQL 8.4.13, host `127.0.0.1`, puerto `3307`, servicio `MySQL84`.

## 1. Requisitos previos

- Ejecutar desde una cuenta administrativa legítima de MySQL (con permisos suficientes para inspeccionar `mysql.user`/`information_schema`, crear base de datos, crear usuario y otorgar privilegios de esquema).
- No usar la cuenta `mb_barber_migrator` para crear la base o la cuenta temporal.
- No modificar `.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/*`, código, servicios, PATH, Herd ni instalaciones globales.
- No modificar ni eliminar `mb_barber`, `mb_barber_testing`, ni las cuentas `mb_barber_app`, `mb_barber_migrator`, `mb_barber_test`.
- No almacenar la contraseña en archivos del proyecto, scripts versionados, logs ni mensajes.
- No ejecutar migraciones Laravel ni escenarios M-01 a M-08 en esta etapa.

## 2. Conexión segura al servidor

### Opción A - MySQL Workbench
1. Abrir MySQL Workbench y seleccionar/crear una conexión administrativa a `127.0.0.1`, puerto `3307`, usuario administrativo autorizado.
2. Usar el almacén seguro de credenciales de Workbench o introducir la contraseña cuando se solicite; no guardarla en archivos del repositorio.
3. Conectar y abrir una pestaña de consulta SQL.

### Opción B - Cliente `mysql` (línea de comandos)
1. Ejecutar el cliente contra TCP explícito para evitar ambigüedad de socket/nombre de host:
   - `mysql -h 127.0.0.1 -P 3307 -u <CUENTA_ADMIN> -p --protocol=tcp`
2. Introducir la contraseña únicamente cuando el cliente la solicite de forma interactiva (no incluir `-p<contraseña>` en la línea de comando).
3. Confirmar que la sesión está en el servidor correcto antes de continuar.

## 3. Verificación obligatoria del servidor (antes de cualquier cambio)

1. Ejecutar **primero** `01-verificacion-administrativa.sql`.
2. Confirmar en los resultados:
   - `version`/`VERSION()` corresponde a **8.4.13**.
   - `port`/`@@port` es **3307**.
   - `hostname` coherente con la instancia esperada (p.ej. `DESOFT`).
3. Revisar existencia real de esquemas:
   - `mb_barber` debe existir (base operativa, **no tocar**).
   - `mb_barber_testing`: registrar su estado real (existe/no existe) sin modificarla.
   - `mb_barber_migration_audit`: **debe no existir** para continuar con la creación.
4. Revisar existencia de cuenta `mb_barber_audit@127.0.0.1`: **debe no existir** para continuar.
5. Revisar cuentas operativas y sus privilegios como referencia (no modificarlas).

**Si la versión/puerto no coinciden, o si `mb_barber_migration_audit` o `mb_barber_audit@127.0.0.1` ya existen, o si hay cualquier discrepancia: DETENERSE y solicitar inspección. No ejecutar `02-aprovisionamiento-temporal.sql`.**

## 4. Ejecución del aprovisionamiento

1. Abrir `02-aprovisionamiento-temporal.sql`.
2. Ejecutar el **PASO 1** (prechequeos) y confirmar que no devuelve conflictos. Si devuelve filas, **detenerse**.
3. Ejecutar el **PASO 2** (creación de `mb_barber_migration_audit` con `utf8mb4`/`utf8mb4_unicode_ci`) solo si el prechequeo fue limpio. Verificar el resultado inmediato.
4. **PASO 3 - Crear la cuenta temporal con contraseña segura (manual):**
   - La contraseña debe ser robusta, generada/introducida de forma segura y no almacenada en el repositorio ni en archivos.
   - **MySQL Workbench:** puede crearse la cuenta desde *Server > Users and Privileges* (o equivalente) introduciendo la contraseña en el campo seguro de la interfaz, asegurando host `127.0.0.1`; **no otorgar privilegios globales ni administrativos** desde esa pantalla. Alternativamente, ejecutar el `CREATE USER` manualmente en la pestaña SQL escribiendo la contraseña solo en la sesión y sin guardarla en archivo.
   - **Cliente `mysql`:** ejecutar manualmente en la sesión interactiva (plantilla):
     ```sql
     CREATE USER 'mb_barber_audit'@'127.0.0.1'
       IDENTIFIED BY '<CONTRASEÑA_SEGURA_INTRODUCIDA_DE_FORMA_SEGURA>';
     ```
     Introducir/sustituir la contraseña de forma segura en el momento de ejecución y no dejarla registrada en historial de comandos del shell ni en archivos.
   - **Si la herramienta no permite introducir la contraseña de forma segura:** detenerse, crear la cuenta por el mecanismo administrativo seguro aprobado por la organización (que no persista la contraseña en texto plano en el proyecto) y solo después continuar con el PASO 4.
   - Verificar: `SELECT user, host FROM mysql.user WHERE user='mb_barber_audit' AND host='127.0.0.1';` debe devolver 1 fila.
5. Ejecutar el **PASO 4** (GRANTs mínimos sobre `mb_barber_migration_audit.*`) solo después de confirmar la cuenta creada. Ejecutar el `SHOW GRANTS` de verificación inmediata.

## 5. Verificación final

1. Ejecutar `03-verificacion-final.sql` desde la sesión administrativa.
2. Confirmar:
   - Base `mb_barber_migration_audit` existente con `utf8mb4` / `utf8mb4_unicode_ci`.
   - `tables_count = 0` en la base temporal.
   - Cuenta `mb_barber_audit@127.0.0.1` existente.
   - `SHOW GRANTS` limitado a privilegios mínimos sobre `mb_barber_migration_audit.*`.
   - Solo `USAGE` global, sin `GRANT OPTION`, sin privilegios de esquema sobre `mb_barber` ni `mb_barber_testing`.
   - Cuentas operativas (`mb_barber_app`, `mb_barber_migrator`, `mb_barber_test`) sin cambios.
3. **Prueba de aislamiento (recomendada, obligatoria antes de cualquier migración futura):** en una sesión separada conectada como `mb_barber_audit@127.0.0.1` a `127.0.0.1:3307`, ejecutar las pruebas indicadas en el bloque 10 de `03-verificacion-final.sql` y confirmar:
   - Puede operar dentro de `mb_barber_migration_audit` (crear/insertar/consultar/eliminar tabla de prueba propia).
   - No puede crear/escribir en `mb_barber` ni `mb_barber_testing` (operación de prueba debe ser denegada por permisos, sin efecto sobre datos operativos).

## 6. Manejo de discrepancias (detenerse)

- **`mb_barber_migration_audit` ya existe:** no eliminarla, no sobrescribirla, no reutilizarla. Inspeccionar propietario, contenido, fecha y propósito; solicitar revisión antes de cualquier acción.
- **`mb_barber_audit@127.0.0.1` ya existe:** no modificarla. Inspeccionar grants y uso; solicitar revisión.
- **Versión/puerto distintos de 8.4.13/3307:** detenerse inmediatamente.
- **Cualquier error de permisos inesperado o cambio no previsto:** detenerse, registrar la salida (sin secretos) y solicitar revisión.
- **Si una operación de aislamiento crea accidentalmente un objeto fuera del esquema temporal (no esperado):** detenerse y escalar; no continuar con migraciones.

## 7. Entregables de evidencia (sin secretos)

Informar únicamente:
- Servidor y puerto confirmados (`VERSION()`, `@@hostname`, `@@port`).
- Resultado de inspección de esquemas/cuentas (existencia/estado).
- Confirmación de creación de `mb_barber_migration_audit` (charset/collation).
- Confirmación de creación de `mb_barber_audit@127.0.0.1`.
- Privilegios concedidos y resultado de `SHOW GRANTS FOR 'mb_barber_audit'@'127.0.0.1'`.
- Resultado de verificación de aislamiento (éxito dentro del esquema temporal, denegación en bases operativas).
- Confirmación de que `mb_barber`, `mb_barber_testing` y las cuentas operativas no fueron modificadas.

No entregar contraseñas. No ejecutar migraciones. No eliminar la base temporal.
