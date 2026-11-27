# Fase 0.4.5 - Matriz de riesgos

- Fecha: 2026-11-12
- Estado: **evaluación documental; S0-B no ejecutado.**
- Alcance: sustitución manual del PHP web 8.4.23 por PHP oficial 8.4.27-1, manteniendo Herd 1.29.0.
- Escala: probabilidad e impacto cualitativos; severidad resultante.

## 1. Escala

| Nivel | Criterio |
|---|---|
| **Alta** | Puede romper el servicio, dejar el runtime inconsistente o impedir el rollback |
| **Media** | Puede causar degradación, pérdida de una función o requerir intervención manual |
| **Baja** | Efecto acotado, detectable y reversible con el procedimiento |

## 2. Riesgos principales

| ID | Riesgo | Prob. | Impacto | Severidad | Mitigación | Residual |
|---|---|---|---|---|---|---|
| R01 | Herd sobrescribe el runtime con una actualización nativa | Media | Alto | **Alta** | No ejecutar `php:update`; `autoUpdate:false`; actualizar `php.json`; vigilar aviso | Alto: el aviso nativo sigue existiendo |
| R02 | Herd se actualiza a 2.x y cambia rutas, metadatos o regenera configuración | Media | Alto | **Alta** | No actualizar Herd durante S0-B; validar después de cualquier actualización | Alto: fuera de control |
| R03 | Reemplazo en caliente con `php-cgi` activo | Baja si se sigue el plan | Alto | **Alta** | Detener Herd y verificar 0 procesos antes de mover archivos | Bajo |
| R04 | Reemplazo parcial: `php-cgi.exe` nuevo con DLL 8.4.23 | Media si se copia selectivamente | Alto | **Alta** | Sustituir el directorio completo, no archivos sueltos; verificar V6 | Bajo |
| R05 | `php.ini` se pierde o se sobrescribe | Baja | Alto | **Alta** | Copiar el `php.ini` actual al staging; hash obligatorio; comprobar tras arrancar | Bajo |
| R06 | Metadatos `php.json` no reflejan 8.4.27 | Media | Medio | **Media** | Escribir ambos campos; validar JSON; comprobar API/UI | Medio si Herd usa caché |
| R07 | DLL externas de Herd no cargan con el oficial | Baja | Alto | **Media** | Prueba aislada 0.4.4; validar `herd`, `redis`, `mongodb`; rollback | Bajo |
| R08 | Brotli no queda en 1.2.1 | Baja | Alto | **Media** | Reemplazar `brotlicommon.dll` y `brotlidec.dll` del paquete; validar cURL | Bajo |
| R09 | cURL/OpenSSL no cargan o cambian de versión | Baja | Medio | **Media** | Sustituir dependencias completas; validar `curl_version()` | Bajo |
| R10 | CA de Herd o rutas INI se rompen | Baja | Medio | **Media** | Preservar `php.ini`; no tocar `cacert.pem`; validar rutas | Bajo |
| R11 | Nginx no acepta FastCGI con el nuevo PHP | Baja | Alto | **Media** | Prueba aislada 0.4.4; validar Adminer 200 y ausencia de 502 | Bajo |
| R12 | Falta de sitios de proyecto oculta una regresión | Media | Medio | **Media** | Documentar alcance; solo Adminer/raíz; validar en un proyecto de prueba si se autoriza | Medio |
| R13 | Rollback activo no probado | Alta | Medio | **Alta** | R1 con copia anterior; R2 con 91 archivos; dry-run 0.4.4; ventana y autorización | Medio |
| R14 | El respaldo no está disponible o se corrompe | Baja | Alto | **Media** | Backup 91/91 verificado; solo lectura; verificar antes y después | Bajo |
| R15 | Error del operador al mover directorios | Media | Alto | **Alta** | Comandos exactos; comprobar rutas; preservar `php84.old`; no borrar evidencia | Media |
| R16 | Falta de permisos para restaurar DLL externas | Media | Medio | **Media** | S0-B no las modifica; si se restauran, usar Administrador | Bajo |
| R17 | Servicio `HerdHelper` interfiere o requiere elevación | Baja | Medio | **Baja** | No detenerlo; no se necesita para el runtime | Bajo |
| R18 | Puerto 9084 ocupado por un proceso residual | Baja | Medio | **Baja** | Verificar 0 procesos y puerto libre antes de arrancar | Bajo |
| R19 | API 9001 expuesta en `::` | Media | Medio | **Media** | Es preexistente; no modificarla; revisar firewall; no añadir puertos | Medio |
| R20 | Binarios oficiales sin Authenticode | Alta | Medio | **Media** | Verificar SHA-256, SBOM y origen; aceptar como observación | Medio |
| R21 | Actualización nativa de PHP instala Brotli 1.2.0 | Media | Alto | **Alta** | No ejecutar `herd php:update`; no aceptar el aviso; validar después | Alto |
| R22 | Herd no detecta el binario y muestra 8.4.23 | Media | Medio | **Media** | Actualizar `php.json`; reiniciar; validar API/UI; no actualizar | Medio |
| R23 | El runtime oficial no es compatible con una extensión futura | Baja | Medio | **Baja** | Validar extensiones actuales; repetir tras cambios de Herd | Bajo |
| R24 | El cambio incidental de `php.bat` afecta a un script | Baja | Bajo | **Baja** | Documentar que el CLI del PATH no cambia; revisar scripts que invoquen `php.bat` | Bajo |
| R25 | Se declara éxito sin probar un sitio real | Media | Medio | **Media** | Criterio V12-V24; aceptar limitación documentada | Medio |
| R26 | Se deja un endpoint o script de diagnóstico permanente | Baja | Medio | **Baja** | Verificar config Nginx y mantener scripts solo en Temp | Bajo |
| R27 | Cambio de firewall/ACL no autorizado | Baja | Alto | **Media** | No modificar firewall/ACL; validar puertos y reglas | Bajo |
| R28 | Fuente completa de Herd no auditable por bytecode | Alta | Medio | **Media** | Evidencia estática + CLI + comportamiento; validar en S0-B | Medio |
| R29 | Actualización de Herd 1.29.0 a una versión 2.x antes de S0-B | Media | Alto | **Alta** | No actualizar; si ocurre, replanificar y repetir 0.4.5 | Alto |
| R30 | Interrupción más larga de lo estimado | Media | Bajo | **Baja** | Ventana de 30 min; rollback R1; comunicación | Bajo |

`autoUpdate:false` desactiva la actualización automática de la aplicación Herd; **no impide** que la interfaz o el CLI ofrezcan actualizar PHP. La prohibición de `herd php:update 8.4` sigue siendo obligatoria.

## 3. Riesgos residuales después de S0-B

Aunque S0-B termine con PASS, quedan estos riesgos:

1. **Soporte:** la configuración sigue siendo no soportada por Herd.
2. **Actualización nativa:** un clic o comando puede reinstalar el PHP de Herd.
3. **Actualización de la aplicación:** Herd 2.x puede cambiar el modelo de runtime.
4. **Metadatos:** `php.json` puede ser reescrito por una actualización.
5. **Cobertura:** no hay sitios de proyecto; la validación es limitada.
6. **Rollback:** el rollback activo no está probado; solo el staging.
7. **Firma:** los binarios siguen `NotSigned`.
8. **Red:** el binding 9001 en `::` es preexistente y debe revisarse aparte.
9. **CLI:** el CLI del PATH sigue en 8.4.23; no se corrige con S0-B.
10. **Observabilidad:** el error de licencia de Herd sigue en logs y no es causado por S0-B.

## 4. Riesgos que no se mitigan en 0.4.5

Estos riesgos no se resuelven en la fase de planificación y no deben declararse cerrados:

- Compatibilidad certificada por el fabricante.
- Rollback activo probado.
- Prueba con proyectos reales.
- Actualización futura de Herd.
- Exposición de red de la API.
- Firma Authenticode.
- Cambio del CLI efectivo.

## 5. Clasificación de riesgo global

| Dimensión | Evaluación |
|---|---|
| Riesgo técnico de la sustitución | **Medio** |
| Riesgo de soporte | **Alto** |
| Riesgo de regresión funcional | **Medio** |
| Riesgo de rollback | **Medio** |
| Riesgo de actualización futura | **Alto** |
| Riesgo de seguridad de red | **Medio** |
| **Riesgo global** | **MEDIO-ALTO, controlable con condiciones** |

La sustitución es técnicamente viable, pero no es una operación de bajo riesgo ni una configuración soportada. La autorización debe aceptar explícitamente el riesgo residual de actualización de Herd y la ausencia de rollback activo probado.

## 6. Condiciones mínimas para aceptar el riesgo

1. Autorización escrita.
2. Ventana de mantenimiento.
3. Backup 91/91 verificado.
4. Copia inmediata `php84.old`.
5. Hash del ZIP y de los binarios críticos.
6. Reemplazo completo del directorio.
7. Preservación de `php.ini`.
8. Actualización de `php.json`.
9. Pruebas V1-V24.
10. Rollback R1/R2 disponible.
11. Prohibición de `herd php:update`.
12. Monitoreo posterior.

Sin estas condiciones, la clasificación debe ser **NO APTO**.
