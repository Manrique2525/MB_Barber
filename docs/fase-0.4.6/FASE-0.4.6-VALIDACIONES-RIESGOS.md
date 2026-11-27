# Fase 0.4.6 - Validaciones y riesgos

- Fecha: 2026-11-13
- Estado: **matriz documental; ninguna prueba de S0-B ejecutada.**
- Alcance: validación posterior, decisión de éxito y riesgos residuales.
- Regla: ninguna validación se considera PASS por estar definida; debe ejecutarse y registrar evidencia.

## 1. Matriz V1-V24 auditada

| ID | Prueba | Definida | Observación de auditoría |
|---|---|---|---|
| V1 | PHP 8.4.27, `cgi-fcgi`, NTS x64 | Sí | Correcta |
| V2 | Hash `php-cgi.exe` | Sí | Correcta |
| V3 | Hash `php.exe` | Sí | Correcta |
| V4 | Hash `php8.dll` | Sí | Correcta |
| V5 | `php.ini` preservado | Sí | **Contradicción C-06: hash exacto vs. directivas equivalentes** |
| V6 | Runtime 74 + `php.ini` | Sí | Correcta |
| V7 | Brotli 1.2.1 | Sí | Correcta |
| V8 | cURL 8.23.0 | Sí | Correcta |
| V9 | OpenSSL 3.0.22 | Sí | Correcta |
| V10 | `herd`, `redis`, `mongodb` | Sí | Correcta |
| V11 | OPcache | Sí | Correcta |
| V12 | `php.json` 8.4.27/27 | Sí | Correcta |
| V13 | API 1.29.0 | Sí | **`latest:8.4.23` y `updateAvailable:true`; no usar `latest`** |
| V14 | FastCGI 9084, 1 maestro + 4 hijos | Sí | **No se exige en la decisión final** |
| V15 | Nginx 1.25.2 y hash | Sí | **No se exige en la decisión final** |
| V16 | Adminer HTTP 200 y cabecera | Sí | **La decisión final solo busca la cabecera, no el 200** |
| V17 | Raíz HTTP 404, sin 502 | Sí | **No se exige en la decisión final** |
| V18 | `database.herd.test` → 127.0.0.1 | Sí | Correcta |
| V19 | CA intacta | Sí | Correcta; HTTPS N/A |
| V20 | Logs sin errores nuevos | Sí | **Los logs se copian en el cierre, después de declarar éxito** |
| V21 | Puertos esperados | Sí | **No se exige en la decisión final** |
| V22 | Sin endpoints permanentes | Sí | Correcta |
| V23 | CLI 8.4.23 / Composer 2.10.2 | Sí | Correcta; `where php` puede devolver dos rutas |
| V24 | Backup 91/91 | Sí | **No verifica atributos de solo lectura** |

## 2. Pruebas que faltan en el cierre

Además de V1-V24, la decisión final debe exigir:

1. `Remaining=0` antes de mover el runtime.
2. `$phpRoot` movido y nuevo runtime presente después de cada `Move-Item`.
3. Cero procesos `Herd`, `nginx` y `php-cgi` antes de mover.
4. HTTP 200 real de Adminer.
5. HTTP 404 real de la raíz.
6. Ausencia de 500/502 y errores nuevos en `nginx-error.log`.
7. Ausencia de errores nuevos de PHP/FastCGI en `main.log`.
8. PHP-CGI con 1 maestro + 4 hijos.
9. Nginx 1.25.2 con hash sin cambios.
10. Puertos 80/9084 en loopback y 9001 sin cambios.
11. Hash de `php.ini` o directivas equivalentes aprobadas.
12. DLL externas y CA con hashes esperados.
13. Backup 91/91 intacto.
14. `php.json` y `config.json` escribibles después del rollback.
15. `RestoredReadOnly=0` después de R2.
16. Documentación de la discrepancia de `php-versions.latest`.

## 3. Criterios de éxito corregidos

La comprobación `Success=True` debe incluir, como mínimo:

```powershell
$adminerOk = $adminer -match 'HTTP/1\.[01] 200'
$rootOk    = $root    -match 'HTTP/1\.[01] 404'
$logsOk    = -not ($logs -match 'PHP (Fatal|Parse) error|FastCGI sent in stderr|status: 502|status: 500')
$phpCgiOk  = (@(Get-CimInstance Win32_Process -Filter "Name='php-cgi.exe'").Count -eq 5)
```

Y además:

- `RuntimeMismatches=0`
- `ActiveFiles=75`
- `php.ini` correcto
- `php.json` 8.4.27/27
- API 1.29.0
- Nginx 1.25.2
- DLL externas/CA correctas
- backup 91/91
- sin puertos nuevos
- sin endpoints permanentes

No se debe declarar éxito con un FAIL de cualquier fila.

## 4. Riesgos principales

| ID | Riesgo | Prob. | Impacto | Severidad | Mitigación |
|---|---|---|---|---|---|
| R01 | Herd sobrescribe el runtime con una actualización nativa | Media | Alto | **Alta** | No ejecutar `php:update`; `autoUpdate:false`; vigilar aviso |
| R02 | Herd 2.x cambia rutas o metadatos | Media | Alto | **Alta** | No actualizar Herd; replanificar si ocurre |
| R03 | Reemplazo en caliente con PHP-CGI activo | Media | Alto | **Alta** | C-01: verificar 0 procesos antes de mover |
| R04 | Reemplazo parcial con DLL mezcladas | Media | Alto | **Alta** | Sustituir el directorio completo; V6 |
| R05 | `php.ini` se pierde o se sobrescribe | Baja | Alto | **Alta** | Copiar y verificar hash/directivas |
| R06 | `php.json` inválido o no atómico | Media | Medio | **Media** | C-05: temporal + validación + reemplazo |
| R07 | DLL externas no cargan | Baja | Alto | **Media** | Prueba aislada; validar módulos; rollback |
| R08 | Brotli no queda en 1.2.1 | Baja | Alto | **Media** | Usar paquete oficial; validar cURL |
| R09 | cURL/OpenSSL no cargan | Baja | Medio | **Media** | Runtime completo; validar |
| R10 | CA o rutas INI rotas | Baja | Medio | **Media** | Preservar `php.ini`; validar CA |
| R11 | Nginx no acepta FastCGI nuevo | Baja | Alto | **Media** | Prueba aislada; validar Adminer/raíz |
| R12 | Falta de sitios oculta regresión | Media | Medio | **Media** | Aceptar alcance o proyecto de prueba |
| R13 | Rollback activo no probado | Alta | Medio | **Alta** | R1/R2; dry-run; ventana |
| R14 | Backup no disponible o corrupto | Baja | Alto | **Media** | 91/91; solo lectura; verificar antes/después |
| R15 | Error del operador al mover directorios | Media | Alto | **Alta** | C-02: `-ErrorAction Stop` y poscondiciones |
| R16 | Falta de permisos para DLL externas | Media | Medio | **Media** | S0-B no las modifica |
| R17 | `HerdHelper` interfiere | Baja | Medio | **Baja** | No detenerlo; verificar procesos |
| R18 | Puerto 9084 residual | Baja | Medio | **Baja** | Verificar procesos/puertos |
| R19 | API 9001 expuesta en `::` | Media | Medio | **Media** | Preexistente; no modificar; revisar firewall |
| R20 | Binarios sin Authenticode | Alta | Medio | **Media** | Hash, SBOM y origen; aceptar |
| R21 | Actualización nativa reinstala Brotli 1.2.0 | Media | Alto | **Alta** | No aceptar aviso; no `php:update` |
| R22 | UI/API no detecta 8.4.27 | Media | Medio | **Media** | Actualizar `php.json`; validar; documentar |
| R23 | Extensión futura incompatible | Baja | Medio | **Baja** | Validar extensiones actuales |
| R24 | `php.bat` incidental cambia | Baja | Bajo | **Baja** | Documentar CLI web-only |
| R25 | Éxito declarado sin sitio real | Media | Medio | **Media** | C-04 y alcance documentado |
| R26 | Endpoint de diagnóstico permanente | Baja | Medio | **Baja** | Verificar Nginx; script en Temp |
| R27 | Cambio de firewall/ACL | Baja | Alto | **Media** | No modificar; validar |
| R28 | Herd no auditable por bytecode | Alta | Medio | **Media** | Evidencia estática + S0-B |
| R29 | Actualización de Herd antes de S0-B | Media | Alto | **Alta** | No actualizar; replanificar |
| R30 | Interrupción más larga | Media | Bajo | **Baja** | Ventana 30 min; R1 |
| **R31** | **Movimiento fallido deja runtime viejo + metadatos 8.4.27** | **Media** | **Alto** | **Crítica** | **C-02** |
| **R32** | **R2 restaura archivos de solo lectura** | **Alta** | **Alto** | **Crítica** | **C-03** |
| **R33** | **Éxito falso con 500/502 o logs con error** | **Media** | **Alto** | **Crítica** | **C-04** |
| **R34** | **`php.json` corrupto por escritura no atómica** | **Media** | **Medio** | **Media** | **C-05** |
| **R35** | **Precondiciones fallidas no abortan** | **Media** | **Alto** | **Alta** | **C-07** |
| **R36** | **Hash exacto de `php.ini` provoca rollback innecesario** | **Media** | **Medio** | **Media** | **C-06** |

## 5. Riesgos residuales después de S0-B

Aunque S0-B termine con PASS, quedan:

1. La configuración no está soportada por Herd.
2. Una actualización nativa puede reinstalar el PHP de Herd con Brotli 1.2.0.
3. Herd 2.x puede cambiar el modelo de runtime.
4. `php.json` puede ser reescrito.
5. No hay sitios de proyecto; cobertura limitada.
6. El rollback activo no está probado.
7. Los binarios oficiales siguen `NotSigned`.
8. La API 9001 escucha en `::`.
9. El CLI del PATH sigue en 8.4.23.
10. El error de licencia de Herd sigue en logs y no es causado por S0-B.

## 6. Riesgos que no se mitigan en 0.4.6

- Compatibilidad certificada por el fabricante.
- Rollback activo probado.
- Prueba con proyectos reales.
- Actualización futura de Herd.
- Exposición de red de la API.
- Firma Authenticode.
- Cambio del CLI efectivo.
- Persistencia de `php.json`/UI después de reiniciar Herd.

## 7. Clasificación de riesgo global

| Dimensión | Evaluación |
|---|---|
| Riesgo técnico de la sustitución | **Medio** |
| Riesgo de procedimiento | **Alto** por C-01/C-02/C-04 |
| Riesgo de rollback | **Alto** por C-03 |
| Riesgo de soporte | **Alto** |
| Riesgo de regresión funcional | **Medio** |
| Riesgo de actualización futura | **Alto** |
| Riesgo de seguridad de red | **Medio** |
| **Riesgo global** | **ALTO, no controlado con el texto actual** |

El riesgo no es aceptable mientras existan C-01 a C-04. Una vez corregidos, el riesgo puede bajar a **MEDIO-ALTO controlable con condiciones**.

## 8. Condiciones mínimas para reevaluar

1. Corregir C-01: abortar si quedan procesos.
2. Corregir C-02: movimientos con `-ErrorAction Stop` y poscondiciones.
3. Corregir C-03: limpiar y verificar atributos en R2.
4. Corregir C-04: decisión final con HTTP, logs, procesos, puertos, Nginx, `php.ini`, DLL externas, CA y backup.
5. Corregir C-05: `php.json` atómico.
6. Resolver C-06: un solo criterio para `php.ini`.
7. Aplicar C-07: precondiciones con `throw`.
8. Aplicar C-08: cierre elegante antes de `/F`.
9. Aceptar por escrito el alcance sin sitios de proyecto.
10. Aceptar que G4 y el rollback activo se validan durante S0-B.

## 9. Conclusión

La validación documental es amplia, pero la decisión de éxito es incompleta y el rollback R2 tiene un defecto crítico. El riesgo global es **ALTO** en el estado actual. No se debe declarar S0-B seguro hasta corregir C-01 a C-04.
