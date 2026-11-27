# 08 — Estabilización e identidad de MySQL84 (investigación de solo lectura)

- **Proyecto:** MB Barber
- **Fase:** 1.1 — Etapa de estabilización e identidad de MySQL84
- **Tipo:** investigación de solo lectura (sin correcciones, sin DDL/DCL/DML, sin migraciones, sin reinicios, sin cambios de configuración/logs)
- **Fecha y hora de elaboración:** 2026-11-19 16:01:14 -06:00
- **Objetivo:** verificar independientemente identidad/estado actual de MySQL84 (127.0.0.1:3307), evaluar estabilidad en tres rondas consecutivas y contrastar la discrepancia documentada entre inspecciones 05, 06 y 07 con la evidencia disponible.
- **Restricciones cumplidas:** no se crearon/eliminaron/modificaron bases, usuarios, permisos, tablas ni registros; no se ejecutaron GRANT/REVOKE, migraciones ni scripts de aprovisionamiento; no se reiniciaron servicios; no se modificó \my.ini\ ni configuración; no se cambiaron contraseñas; no se habilitaron logs/auditorías; no se expusieron secretos.

## 1. Identidad del servidor

Conexión TCP explícita a \127.0.0.1:3307\ (misma sesión de consulta principal, EC=0):

| Campo | Valor |
|---|---|
| \VERSION()\ / version_mysql | 8.4.13 |
| \@@hostname\ | DESOFT |
| \@@port\ | 3307 |
| \@@server_uuid\ | 741b35c4-e380-11f1-a2bd-d843ae7bc832 |
| \@@server_id\ | 2 |
| \@@datadir\ | \C:\ProgramData\MySQL\MySQL Server 8.4\Data\ |
| \@@basedir\ | \C:\Program Files\MySQL\MySQL Server 8.4\ |
| \@@global.time_zone\ | +00:00 |
| \@@session.time_zone\ | +00:00 |
| \CURRENT_USER()\ | root@127.0.0.1 |
| \USER()\ | root@localhost |
| \CONNECTION_ID()\ | 64 (sesión principal; variable por conexión) |
| \NOW()\ (servidor) | 2026-11-19 21:58:21 |
| \UTC_TIMESTAMP()\ | 2026-11-19 21:58:21 |

**Evidencia (EC=0):** consulta de identidad en tabla única ejecutada correctamente sobre la instancia alcanzada en 127.0.0.1:3307.

## 2. Identidad del proceso

Inspección de procesos Windows (\mysqld.exe\, solo lectura):

| PID | PPID | Rol observado | Creación (sistema) | Ruta ejecutable / línea de comandos (CIM) |
|---:|---:|---|---|---|
| 5760 | 1668 | Proceso servicio MySQL80 (Win32_Service) | 2026-11-11 07:35:39 (local) | No disponible vía CIM en esta consulta |
| 6644 | 5760 | Hijo de 5760; escucha \::3306\ | 2026-11-11 07:35:39 (local) | No disponible vía CIM en esta consulta |
| 13508 | 1668 | Proceso servicio MySQL84 (Win32_Service) | 2026-11-19 15:21:42 (local) | No disponible vía CIM en esta consulta |
| 26280 | 13508 | Hijo de 13508; escucha \127.0.0.1:3307\ | 2026-11-19 15:21:42 (local) | No disponible vía CIM en esta consulta |

**Correlación:** el puerto \3307\ (127.0.0.1) es atendido por PID **26280**, proceso hijo del proceso de servicio **MySQL84** (PID 13508). Esto identifica al proceso que atiende 3307 como perteneciente al servicio \MySQL84\.

## 3. PID y servicio

| Servicio | Estado | Inicio | PID servicio (Win32_Service) | PathName | Cuenta de servicio | Puerto asociado observado |
|---|---|---|---:|---|---|---|
| \MySQL84\ | Running | Automatic | 13508 | \"C:\Program Files\MySQL\MySQL Server 8.4\bin\mysqld.exe" --defaults-file="C:\ProgramData\MySQL\MySQL Server 8.4\my.ini" MySQL84\ | NT AUTHORITY\NetworkService | 3307 (127.0.0.1) atendido por PID 26280 (hijo) |
| \MySQL80\ | Running | Automatic | 5760 | \"C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqld.exe" --defaults-file="C:\ProgramData\MySQL\MySQL Server 8.0\my.ini" MySQL80\ | NT AUTHORITY\NetworkService | 3306 (\::3306\) atendido por PID 6644 (hijo) |

- **Archivo de configuración (MySQL84, según PathName/inspección):** \C:\ProgramData\MySQL\MySQL Server 8.4\my.ini\ (existe). Parámetros observados: \port=3307\, \asedir=C:/Program Files/MySQL/MySQL Server 8.4/\, \datadir=C:/ProgramData/MySQL/MySQL Server 8.4/Data\.
- **MySQL80 (confirmación de instancia distinta, intacta):** servicio/proceso/ruta/puerto/datadir diferentes (\3306\, \C:/ProgramData/MySQL/MySQL Server 8.0/Data\ según su \my.ini\). No se realizaron cambios.

## 4. Datadir efectivo

| Elemento | Valor/estado |
|---|---|
| Datadir efectivo (\@@datadir\) | \C:\ProgramData\MySQL\MySQL Server 8.4\Data\ |
| Existencia del directorio | Sí (contenedor) |
| Última modificación (sistema) | 2026-11-19 15:21:42 -06:00 |
| Atributos | Directory, NotContentIndexed |
| Permisos (resumen, lectura) | SYSTEM (FullControl), BUILTIN\Administradores (FullControl), NT AUTHORITY\NETWORK SERVICE (FullControl), CREATOR OWNER, BUILTIN\Usuarios (ReadAndExecute/Synchronize/Write) — según \Get-Acl\ |
| Directorios de esquema \mb_barber*\ presentes | \mb_barber\ (2026-11-19 09:21:46 -06:00), \mb_barber_testing\ (2026-11-19 11:45:46 -06:00) |
| Directorio \mb_barber_migration_audit\ | **No existe** |
| Contenido interno de archivos InnoDB | No inspeccionado (no abierto/modificado) |

**Bases protegidas (evidencia de directorios, sin modificar):** \mb_barber\ y \mb_barber_testing\ contienen archivos \.ibd\/estructuras esperadas del esquema (18 tablas cada una) con marcas de tiempo observadas; no se infiere integridad lógica completa solo por presencia de archivos.

## 5. Resultados de las tres rondas

Tres rondas consecutivas de consultas de solo lectura, cada una obteniendo identidad y estado de objetos en conexiones/consultas independientes (misma credencial administrativa, TCP 127.0.0.1:3307). Sin esperas artificiales.

| Ronda | Inicio local | Fin local | Hora servidor / UTC | \server_uuid\ | \hostname\ | Puerto | \datadir\ | \CONNECTION_ID\ | PID escucha 3307 | BD \mb_barber_migration_audit\ (IS count / SHOW DBS hit) | \mb_barber_audit@127.0.0.1\ (count mysql.user) | \mb_barber_audit@localhost\ (count mysql.user) | EC consultas |
|---:|---|---|---|---|---|---:|---|---:|---:|---|---:|---:|---|
| 1 | 2026-11-19 15:58:21.486 -06:00 | 2026-11-19 15:58:23.400 -06:00 | 2026-11-19 21:58:21 / 21:58:21 | 741b35c4-e380-11f1-a2bd-d843ae7bc832 | DESOFT | 3307 | \C:\ProgramData\MySQL\MySQL Server 8.4\Data\ | 71 | 26280 | 0 / (sin coincidencia) | 0 | 0 | 0 |
| 2 | 2026-11-19 15:58:23.402 -06:00 | 2026-11-19 15:58:24.956 -06:00 | 2026-11-19 21:58:23 / 21:58:23 | 741b35c4-e380-11f1-a2bd-d843ae7bc832 | DESOFT | 3307 | \C:\ProgramData\MySQL\MySQL Server 8.4\Data\ | 76 | 26280 | 0 / (sin coincidencia) | 0 | 0 | 0 |
| 3 | 2026-11-19 15:58:24.956 -06:00 | 2026-11-19 15:58:26.494 -06:00 | 2026-11-19 21:58:25 / 21:58:25 | 741b35c4-e380-11f1-a2bd-d843ae7bc832 | DESOFT | 3307 | \C:\ProgramData\MySQL\MySQL Server 8.4\Data\ | 81 | 26280 | 0 / (sin coincidencia) | 0 | 0 | 0 |

**Observación:** no se detectaron cambios de identidad del servidor, datadir, PID de escucha ni del estado de los objetos investigados entre rondas.

## 6. Estado de las bases

Verificación independiente (EC=0 en consultas principales):

| Base | \information_schema.schemata\ | \SHOW DATABASES LIKE 'mb_barber%'\ | Charset / Collation |
|---|---|---|---|
| \mb_barber\ | Existe | Listada | utf8mb4 / utf8mb4_unicode_ci |
| \mb_barber_testing\ | Existe | Listada | utf8mb4 / utf8mb4_unicode_ci |
| \mb_barber_migration_audit\ | **No existe** (0 filas / ausente) | **No listada** | N/D |

## 7. Estado de las cuentas

Verificación independiente (sin exponer secretos):

| Cuenta | \mysql.user\ | \SHOW GRANTS\ | Estado |
|---|---|---|---|
| \mb_barber_audit@127.0.0.1\ | No existe (count 0) | No ejecutado (omitido por inexistencia en \mysql.user\; EC de conteo 0) | Inexistente |
| \mb_barber_audit@localhost\ | No existe (count 0) | No ejecutado (omitido por inexistencia en \mysql.user\; EC de conteo 0) | Inexistente |
| \mb_barber_audit\ (cualquier host) | No existe (consulta específica y por host) | N/D | Inexistente |

*Nota:* no se interpretó un error de \SHOW GRANTS\ como prueba única; se contrastó con \mysql.user\ (fuente autoritativa de existencia de cuenta) y se omitió \SHOW GRANTS\ al confirmarse ausencia.

## 8. Comparación de las inspecciones 05, 06 y 07

| Aspecto | 05 (previa) | 06 (creación controlada) | 07 (investigación) | 08 (presente) |
|---|---|---|---|---|
| Fecha/hora registrada | 2026-11-19 15:33:23 -05:00 | 2026-11-19 15:46:55 -06:00 (21:46:55Z) | 2026-11-19 15:55:04 -06:00 (según documento) | 2026-11-19 16:01:14 -06:00 (rondas ~15:58 -06:00) |
| Servidor declarado/observado | 8.4.13, 127.0.0.1:3307, DESOFT | 8.4.13, 127.0.0.1:3307, DESOFT, \oot@127.0.0.1\ | 8.4.13, 127.0.0.1:3307, DESOFT | 8.4.13, 127.0.0.1:3307, DESOFT, \oot@127.0.0.1\ |
| \server_uuid\ / \server_id\ / datadir | No registrados en 05 | No registrados en 06 | No registrados explícitamente como en 08 | 741b35c4-e380-11f1-a2bd-d843ae7bc832 / 2 / datadir 8.4 |
| PID 3307 / servicio | Listener 3307 PID 26280 (documentado) | Listener 3307 PID 26280 (documentado) | No resaltado | PID 26280 (MySQL84, hijo 13508) |
| \mb_barber_migration_audit\ | No existe | **Existe** (\utf8mb4\, \utf8mb4_unicode_ci\) | No existe | No existe |
| \mb_barber_audit@127.0.0.1\ | No existe | **Existe** | No existe | No existe |
| Acción declarada | Solo lectura | Prechequeos/lectura; **sin escrituras**; creación no ejecutada; veredicto C | Solo lectura; veredicto C | Solo lectura; 3 rondas estables |

**Contradicción factual:** 06 reporta presencia de base y cuenta que 05, 07 y 08 no observan. 05/06/08 comparten evidencia parcial de misma instancia de escucha (PID 26280, puerto/host/versión) y 08 confirma identidad completa y estable; sin embargo, 05/06/07 no registraron \server_uuid\, por lo que la identidad de instancia en esas inspecciones no es demostrable de forma completa solo con sus datos.

## 9. Evidencia histórica disponible

| Fuente | Hallazgo (lectura) | Valor para la discrepancia |
|---|---|---|
| Log de error MySQL84 (\...\Logs\mysql84.err\, cola) | Secuencia de apagados/inicios normales: ready 3307 (PID 20112) 21:04:12Z; shutdown 21:14:49Z; ready (25412) 21:15:02Z; shutdown 21:19:46Z; ready **(26280)** 21:21:43Z. Sin entradas posteriores de shutdown/arranque en la cola leída (última escritura 2026-11-19 15:21:43 -06:00). | **Alta relevancia:** indica que el proceso PID 26280 (instancia actual) ha permanecido en ejecución al menos desde 21:21:43Z, período que cubre las ventanas registradas de 05/06/07/08. No se observa reinicio durante dicho período en la evidencia disponible. |
| \general_log\ | OFF (\log_output=FILE\, archivo configurado pero general log desactivado) | No aporta historial de consultas/DDL/DCL. |
| Binary logs (\log_bin=ON\, \mysql84-bin.000001\–\ 00014\) | Inspección parcial en investigación previa (07): búsquedas de cadenas \mb_barber_migration_audit\/\mb_barber_audit\ en 000011–000014 (\SHOW BINLOG EVENTS\ y \mysqlbinlog\ decodificado) sin coincidencias (EC=0). Binlogs anteriores no inspeccionados exhaustivamente en esta etapa. | **No concluyente:** ausencia de coincidencias en muestra parcial no prueba ausencia de eventos de creación/eliminación en el conjunto completo ni en todas las formas de registro. |
| Plugins de auditoría | \sha2_cache_cleaner\, \mysqlx_cache_cleaner\ (tipo AUDIT de sistema; sin auditoría de actividad de usuario) | No existe rastro de auditoría de DDL/DCL de usuario. |
| Directorio de datos (filesystem) | No existe directorio \mb_barber_migration_audit\; existen \mb_barber\ y \mb_barber_testing\. | Consistente con estado actual; no demuestra inexistencia pasada. |
| Documentos 05/06/07 | Evidencias y conclusiones internas según citado en sección 8. | Permiten verificar la discrepancia reportada, no su causa raíz. |

**Limitación:** no se habilitaron logs/auditorías ni se accedió a fuentes externas; no es posible reconstruir historial completo de DDL/DCL/cambios administrativos con certeza.

## 10. Posibles causas y nivel de certeza

| Posible causa | Evidencia a favor | Evidencia en contra / limitaciones | Nivel de certeza |
|---|---|---|---|
| **Instancia diferente o cambio de datadir** durante 05/06/07 | Ninguna directa. | Misma versión/host/puerto/servicio y PID 26280 documentado en 05/06; 08 confirma \server_uuid\, datadir y PID estables; log de error sin reinicio tras 21:21:43Z cubriendo el período. | **Bajo** (poco compatible con evidencia disponible) |
| **Reinicio/cambio del servicio MySQL84** entre inspecciones que explique 06 | Ninguna en log de error disponible. | Log muestra continuidad del proceso 26280 desde 21:21:43Z; tres rondas actuales estables. | **Bajo** |
| **Operación administrativa externa (creación y posterior eliminación de BD/cuenta) sobre la misma instancia** | Explicaría transición ausente→presente→ausente en la misma instancia en ejecución; 02/04 contienen instrucciones capaces de crear dichos objetos. | No hay evidencia demostrable en logs disponibles (general log off, auditoría ausente, binlogs no concluyentes/parciales). | **Medio (hipótesis compatible, no demostrada)** |
| **Informe/lectura incorrecta o inconsistente en 06** (p.ej. error de interpretación, registro o contexto) | 06 declaró no ejecutar escrituras pero reportó objetos presentes; estado actual y 05/07 muestran ausencia. | 06 incluye resultados tabulares detallados (esquema/charset/collation/cuenta) consistentes internamente; sin acceso a sesión/artefactos originales de 06 no se puede confirmar error. | **Medio (hipótesis compatible, no demostrada)** |
| **Evidencia histórica insuficiente para determinar causa** | Ausencia de general log/auditoría; análisis binlog parcial; falta de \server_uuid\ en 05/06/07. | — | **Alto** (certeza sobre la insuficiencia de evidencia) |

**Conclusión causal:** la causa raíz de la discrepancia 05/06/07 **no puede determinarse** con la evidencia disponible. No se atribuyen responsabilidades ni acciones específicas.

## 11. Riesgos pendientes

| Riesgo | Descripción | Severidad |
|---|---|---|
| Causa de discrepancia no resuelta | La aparición/desaparición reportada de objetos de auditoría carece de explicación demostrada. | Alta |
| Posible actividad administrativa no trazada | Si existió actividad externa, podría repetirse sin detección dada la configuración actual de registros. | Media/Alta |
| Trazabilidad limitada | \general_log\ desactivado y sin auditoría de eventos de usuario; binlogs no concluyentes para este fin. | Media |
| Avance de aprovisionamiento sin control reforzado | Crear/reutilizar objetos sin revalidación inmediata y ventana controlada podría chocar con cambios externos. | Alta |
| Dependencia de evidencia documental incompleta | 05/06/07 no registraron \server_uuid\, reduciendo certeza de identidad histórica. | Media |

## 12. Recomendación técnica

1. **No aprovisionar ni ejecutar migraciones** hasta contar con nueva autorización explícita y condiciones controladas.
2. **Antes de cualquier operación futura autorizada:** repetir verificación de identidad (\server_uuid\, puerto, datadir, servicio/PID) y prechequeos de objetos (equivalentes a 01/02, usando \information_schema.schemata\, \SHOW DATABASES\, \mysql.user\) en la misma ventana operativa.
3. **Control operativo:** asegurar que no existan sesiones/procesos administrativos no coordinados sobre MySQL84 durante la ventana de aprovisionamiento/validación (medida organizativa).
4. **Trazabilidad (sujeto a autorización y evaluación de impacto, fuera de este alcance):** valorar habilitación temporal/controlada de mecanismos de registro/auditoría apropiados o procedimiento de evidencia para DDL/DCL durante intervenciones autorizadas.
5. **Registro de evidencia reforzado:** en futuras inspecciones/ejecuciones documentar \server_uuid\, \server_id\, datadir, PID/servicio y hora servidor/UTC.
6. **Tratamiento de 06:** considerar el hallazgo de 06 como inconsistencia no explicada hasta disponer de evidencia adicional; basar decisiones en el estado verificado actual e inmediatamente revalidado.

## 13. Veredicto

**B — IDENTIDAD CONFIRMADA CON OBSERVACIONES: hay estabilidad, pero persisten limitaciones históricas.**

**Fundamento:** las tres rondas consecutivas confirmaron la **misma instancia** (mismo \server_uuid\, hostname, puerto, datadir y PID de escucha 3307 asociado a MySQL84) y el **mismo estado** de los objetos investigados (\mb_barber_migration_audit\ y \mb_barber_audit\ ausentes). Sin embargo, persiste la discrepancia histórica documentada (05/06/07) sin causa raíz demostrable y existen limitaciones de evidencia (ausencia de general log/auditoría, inspección binlog no concluyente, falta de \server_uuid\ en informes previos) que impiden cerrar la explicación del cambio reportado en 06.

## 14. Detención obligatoria

- No se aprovisionó la base ni la cuenta.
- No se ejecutaron M-01 a M-08.
- No se avanzó automáticamente a ninguna etapa posterior.
- No se realizaron cambios de escritura, permisos, configuración ni reinicios.

**Se entrega el presente informe y se queda a la espera de autorización explícita.**