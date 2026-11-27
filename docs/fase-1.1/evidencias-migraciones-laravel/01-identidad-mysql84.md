# 01 — Identidad MySQL84

- **Fecha/hora de verificación:** 2026-11-19 16:52:31 -06:00
- **Fase:** 1.1 — Ejecución controlada de migraciones Laravel (Etapa 1)

## Instancia autorizada (verificada)

| Elemento | Esperado | Observado | Cumple |
|---|---|---|---|
| Motor / versión | MySQL 8.4.13 | 8.4.13 (MySQL Community Server - GPL) | Sí |
| Host de conexión | 127.0.0.1 | 127.0.0.1 (conexión TCP explícita) | Sí |
| Puerto | 3307 | `@@port = 3307` | Sí |
| Servicio Windows | MySQL84 | `MySQL84` en ejecución (StartType Automatic) | Sí |
| UUID esperado | 741b35c4-e380-11f1-a2bd-d843ae7bc832 | `@@server_uuid = 741b35c4-e380-11f1-a2bd-d843ae7bc832` | Sí |
| `@@server_id` | (referencia informe 08: 2) | 2 | Sí |
| Hostname | DESOFT (referencia) | `@@hostname = DESOFT` | Sí |
| Datadir esperado | `C:\ProgramData\MySQL\MySQL Server 8.4\Data\` | `@@datadir = C:\ProgramData\MySQL\MySQL Server 8.4\Data\` | Sí |
| Proceso que escucha 3307 | Pertenece a MySQL84 | `127.0.0.1:3307` OwningProcess PID **26280** (`mysqld.exe`, ParentProcessId 13508 = servicio MySQL84, creación 19/11/2026 03:21:42 p. m.) | Sí |
| Sesión de verificación | Instancia correcta | `CURRENT_USER() = root@127.0.0.1` (sesión administrativa de verificación, TCP 3307) | Sí |

## MySQL80 (fuera de alcance, intacto)

| Elemento | Observado |
|---|---|
| Servicio | `MySQL80` en ejecución (Automatic, PID servicio 5760) |
| Listener | `[::]:3306` OwningProcess PID 6644 (mysqld.exe, hijo de 5760) |
| Acción sobre MySQL80/3306 | Ninguna |

## Conclusión

La identidad de la instancia corresponde a la autorizada (MySQL84, 127.0.0.1:3307, UUID/datadir esperados) y el puerto 3307 es atendido por el proceso asociado a MySQL84. No se detectaron discrepancias de identidad antes de realizar escrituras controladas.