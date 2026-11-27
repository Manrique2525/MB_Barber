# 21 - Protocolo operativo de respaldos y pruebas

## Estado
- **Documento**: operativo, vigente desde 23/11/2026.
- **Alcance**: Etapa 3 y etapas futuras de MB Barber.
- **Naturaleza**: procedimiento obligatorio; **no** autoriza por sí mismo modificar archivos protegidos, ejecutar restauraciones, crear/eliminar BDs fuera de autorización expresa, ni alterar infraestructura.

## 1. Principios
- Ninguna operación potencialmente destructiva sobre datos QA sin respaldo previo verificable.
- Verificar conexión efectiva antes de cualquier prueba/migración/seeder.
- No basarse solo en nombre de `.env`; confirmar host/puerto/BD/usuario/versión/entorno reales.
- No revelar credenciales, hashes de secretos, tokens ni PII en evidencia.
- Restauración nunca automática; siempre con autorización específica y preferentemente en instancia aislada.

## 2. Inventario previo obligatorio
Antes de intervenir una BD, registrar:
| Campo | Valor |
|---|---|
| Nombre BD | exacto |
| Host | exacto |
| Puerto | exacto |
| Contenedor/instancia | si aplica |
| Versión MySQL | real |
| Usuario conexión | identificador, sin credenciales |
| Entorno | dev/test/qa/prod |
| Protegida | sí/no |
| Contiene datos QA a conservar | sí/no/desconocido |
| Conexión verificada desde Laravel | comando/resultado |
| Conexión verificada desde MySQL | comando/resultado |

## 3. Respaldo previo obligatorio
Aplica antes de: migraciones, pruebas con `RefreshDatabase`, seeders, imports, scripts SQL, o cualquier operación que pueda modificar datos/esquema.

### Procedimiento
1. Confirmar que la BD contiene información que debe conservarse o que la operación puede alterar estado.
2. Generar respaldo completo **fuera del repositorio** (esquema + datos + rutinas/triggers/events según aplique).
3. Ubicación preferente: `%USERPROFILE%\Documents\MB Barber Backups\`. Crear solo si no existe.
4. Nombre: `<db>-<proposito>-<yyyyMMdd-HHmmss>.sql` (o formato equivalente inequívoco).
5. Conservar respaldos anteriores; no sobrescribir.
6. Generar SHA-256 y registrar fecha/hora, BD, host, puerto, tamaño, hash, ruta.
7. Verificar que el archivo exista y sea legible.
8. Verificar integridad estructural sin restaurar (p.ej. marcadores de dump, lectura de tail, comprobación de formato; no importar).
9. Registrar resultado en evidencia de ejecución del bloque/etapa.
10. No guardar respaldos en repo ni agregarlos a Git. No imprimir credenciales.

### Bloqueo
Si el respaldo no se puede generar o verificar: **detener** cualquier operación que pueda modificar la BD y documentar bloqueo.

## 4. Protección de bases
- BDs protegidas: `mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`, `mb_barber_stage2_integration` (y cualquier otra declarada protegida). No usarlas para pruebas destructivas.
- No `migrate:fresh|refresh|reset|db:wipe` sobre bases persistentes.
- No SQL manual para simular migraciones ni `foreign_key_checks=0`.
- No reutilizar base compartida para pruebas destructivas cuando exista alternativa autorizada desechable.
- Crear/eliminar BDs solo con autorización expresa. Si pruebas requieren BD desechable no autorizada: detener y solicitar autorización.

## 5. Pruebas automatizadas
- Confirmar `DB_DATABASE`, `DB_HOST`, `DB_PORT` efectivos antes de PHPUnit.
- `RefreshDatabase` modifica esquema/datos: requiere respaldo previo según sección 3.
- Capturar evidencia completa: comando, fecha/hora, BD, host, puerto, exit code, tests, passed, failed, errors, skipped, assertions, duración.
- No declarar PASS sin evidencia verificable.
- Distinguir fallo de infraestructura vs defecto funcional.

## 6. Migraciones
- Solo en BD autorizada y con respaldo previo verificado.
- Usar `php artisan migrate` (o comando aprobado) con conexión verificada.
- No editar migraciones históricas aplicadas; correcciones vía nueva migración autorizada si es imprescindible.
- Registrar salida, estado y backup.

## 7. Seeders
- Ejecutar solo con autorización/alcance definido.
- Idempotentes y controlados; sin PII/secrets reales.
- Respaldo previo si pueden modificar datos conservables.
- No ejecutar seeders destructivos en bases protegidas.

## 8. Restauración
- **Nunca automática**. Requiere autorización específica con alcance, responsable, ventana y destino.
- Preferir instancia aislada/BD nueva de recuperación; nunca sobre base protegida ni sobre única copia existente.
- Validar integridad/conteos antes de promover.
- Registrar hash del respaldo usado y evidencia.

## 9. Conservación de datos QA
- Antes de pruebas destructivas, evaluar si hay datos QA conservables.
- Si existen y no hay respaldo verificado: no ejecutar.
- Si se pierde estado QA, documentar incidente con clasificación y no declarar validaciones dependientes como equivalentes al estado previo.

## 10. Evidencia de ejecución
Cada bloque/etapa con ejecución sobre BD debe incluir:
- Inventario de conexión.
- Respaldo: ruta, tamaño, SHA-256, verificación, fecha/hora.
- Comandos ejecutados y resultados.
- Estado final BD (tablas/migraciones/conteos relevantes cuando aplique).
- Incidentes/desviaciones.

## 11. Manejo de incidentes
- Detener operaciones de riesgo ante anomalía.
- No ocultar ni “corregir” silenciosamente.
- Documentar en documento de auditoría/incidente: qué ocurrió, alcance, evidencia, clasificación, impacto, acciones autorizadas requeridas.
- No restaurar ni ejecutar recuperación sin autorización.

## 12. Cumplimiento
El incumplimiento de este protocolo invalida la confiabilidad de la evidencia de la ejecución afectada y debe consignarse explícitamente.
