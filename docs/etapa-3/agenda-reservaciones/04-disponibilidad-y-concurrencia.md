# 04 — Disponibilidad y concurrencia

## 1. Objetivo
Definir cálculo de disponibilidad y estrategia de concurrencia para impedir reservaciones incompatibles por barbero, cumpliendo D-AR-01..D-AR-05, D-AR-08, D-AR-10..D-AR-15.

## 2. Disponibilidad

### 2.1 Entradas
- Tenant, sucursal, barbero(s), rango local.
- TZ efectiva: `branch.timezone ?? tenant.timezone` (D-AR-01).
- Horarios laborales: `barber_schedules` por `day_of_week` ISO 1-7, `start_time_local/end_time_local` TIME 24h (D-AR-11).
- Ausencias: `barber_time_offs`.
- Servicios seleccionados: duración real + buffers snapshot (D-AR-02/05/10).
- Citas bloqueantes: `pending, confirmed, checked_in, in_service` (D-AR-08).
- Config booking: `slot_interval_minutes=15`, `min_booking_notice_minutes=120`, `max_booking_horizon_days=60`, `allow_midnight_crossing` (D-AR-02/11/12/13).

### 2.2 Ocupación efectiva (D-AR-10)
- Atención: `[start_at_utc, end_at_utc)`, donde `end = start + suma(duraciones servicios)`.
- Buffer anterior efectivo = buffer antes del primer servicio.
- Buffer posterior efectivo = buffer después del último servicio.
- Ocupación bloqueante: `[occupied_start_at_utc, occupied_end_at_utc) = [start - buffer_before_eff, end + buffer_after_eff)`.
- El motor de conflictos usa ocupación bloqueante para citas anteriores y posteriores.

### 2.3 Cálculo de slots
1. Normalizar fecha/rango a TZ efectiva.
2. Obtener horarios del día ISO correspondiente; expandir cruces de medianoche solo si `allow_midnight_crossing=true`.
3. Convertir ventanas laborales a UTC.
4. Restar time offs y ocupaciones bloqueantes existentes.
5. Generar candidatos cada `slot_interval_minutes` (default 15).
6. Para cada candidato, verificar que duración real + buffers quepan en ventana disponible y no violen min notice/horizon/cierre.
7. Aplicar anticipación mínima: `candidate_start_local >= now_local + min_booking_notice_minutes` (D-AR-12).
8. Aplicar horizonte máximo: `candidate_start_local <= now_local + max_booking_horizon_days` (D-AR-13).
9. Devolver slots en local y UTC.

### 2.4 DST y horas locales (D-AR-01)
- **Inexistente**: rechazar con error claro.
- **Ambigua**: no adivinar; requerir desambiguación explícita o rechazar.
- Persistir UTC; presentar en TZ efectiva.

### 2.5 Cruce de medianoche (D-AR-11)
- Si `crosses_midnight=false`, `end_time_local > start_time_local` mismo día.
- Si `crosses_midnight=true` y config lo permite, fin pertenece al día siguiente en TZ efectiva; convertir cada segmento a UTC real considerando DST.
- Validar que no cree intervalo inválido o solapamiento interno inconsistente.

## 3. Concurrencia (crítico, D-AR-04)

### 3.1 Requisito
Impedir doble reserva incompatible para el mismo barbero, incluso sin citas previas en el intervalo. Protección no depende del frontend. Sin excepciones administrativas silenciosas.

### 3.2 Estrategia seleccionada
**Servicio central `AppointmentBookingService` + transacción InnoDB + tabla `barber_booking_locks` + lock pesimista por barbero + verificación de solape + escritura atómica.**

#### Flujo obligatorio
1. Autorizar y validar request (permisos, TZ, anticipación, horizonte, ventana cancelación/no-show según acción).
2. Resolver entidades tenant-scoped y calcular snapshots/ocupación.
3. Iniciar transacción.
4. **Garantizar fila de lock** para `(tenant_id, barber_id)`:
   - Ejecutar upsert idempotente: `INSERT INTO barber_booking_locks (tenant_id, barber_id, created_at, updated_at) VALUES (...) ON DUPLICATE KEY UPDATE updated_at = updated_at`.
   - Luego `SELECT id FROM barber_booking_locks WHERE tenant_id=? AND barber_id=? FOR UPDATE`.
   - **No asumir** que `SELECT ... FOR UPDATE` sobre fila inexistente serializa.
5. Con lock adquirido, consultar solapes bloqueantes:
   - estados bloqueantes `pending,confirmed,checked_in,in_service`.
   - solape si `existing.occupied_start_at_utc < new.occupied_end_at_utc AND existing.occupied_end_at_utc > new.occupied_start_at_utc`.
   - excluir cita actual en reprogramación.
6. Si hay solape, rollback y conflicto controlado.
7. Escribir `appointments`, `appointment_services`, `appointment_status_histories` y auditoría necesaria dentro de la consistencia transaccional definida.
8. Commit.

### 3.3 Operaciones que deben usar el mecanismo central
- Creación de reservación.
- Reprogramación.
- Cambio de barbero.
- Cambio de servicios/duración/buffers que afecten ocupación.
- Cancelación/no-show/completado cuando afecte ocupación (liberación).
- Cualquier cambio que altere `occupied_start/end`, estado bloqueante o barbero asignado.

### 3.4 Múltiples locks
- MVP: un barbero por reservación (D-AR-03), normalmente un lock.
- Si una operación futura requiere múltiples barberos/locks, adquirir en orden determinístico (ej. por `barber_id` asc) para reducir deadlocks.

### 3.5 Deadlocks, timeouts y reintentos
- Deadlock/lock wait timeout: máximo **3 reintentos controlados** (D-AR confirmada en instrucción).
- Solo reintentar operación idempotente o protegida por idempotency key/transacción completa repetible.
- Backoff corto incremental.
- Registrar logs/métricas: intento, tipo error, tenant, barber, operación, resultado.
- Tras agotar reintentos, devolver error controlado en español y no dejar escritura parcial.

### 3.6 Garantías y límites
**Garantías si se implementa correctamente**:
- Serialización por barbero para escritores que usan el servicio central.
- Verificación de solape sobre ocupación efectiva.
- Atomicidad de escritura de cita/servicios/historial.

**No garantía absoluta**:
- Si existe ruta alternativa de escritura fuera del servicio central.
- Si se ejecuta SQL manual.
- Si falla la disciplina de locks/reintentos.
- Si se usa lectura no autoritativa para decidir confirmación.

## 4. Casos borde
- **Cambio config**: no altera snapshots existentes; nuevas acciones validan config vigente.
- **Cita existente fuera de horizonte tras cambio**: permanece válida; reprogramación/nueva debe respetar horizonte actual (D-AR-13).
- **Cancelación fuera de ventana**: rechazar salvo excepción Owner/Admin autorizada, auditada (D-AR-14).
- **No-show antes de tolerancia**: rechazar (D-AR-15).
- **Cruce medianoche + DST**: convertir por fecha efectiva local a UTC.
- **Time off sobre citas**: detectar afectadas; no auto-cancelar.