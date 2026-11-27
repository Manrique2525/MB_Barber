# FASE 0.2 / ETAPA 4 — Matriz de riesgos

**Estado:** planificación actualizada tras la Etapa 4.1. No se ejecutaron cambios.

## 1. Metodología

- **Probabilidad:** Baja, Media, Alta.
- **Impacto:** Bajo, Medio, Alto, Crítico.
- **Severidad:** combinación de probabilidad e impacto; Crítica cuando puede afectar la seguridad del perfil administrativo o provocar pérdida de datos.
- **Residual:** riesgo que permanece después de aplicar las mitigaciones planificadas.
- **Disparador:** señal que obliga a detener la fase y evaluar rollback.

## 2. Matriz principal

| ID | Fase | Riesgo | Causa | Prob. | Impacto | Severidad | Mitigación | Contingencia / rollback | Residual |
|---|---|---|---|---|---|---|---|---|---|
| R-01 | F6-F7 | Dependencia oculta de `C:\Users\User` | Herramienta o configuración no inventariada | Media | Alto | Alta | Búsqueda de rutas en PATH, variables, tareas, servicios, configuraciones y procesos; validación funcional previa a ACL | Restaurar ACL y volver a la ruta anterior; migrar la dependencia | Medio |
| R-02 | F5 | PATH roto o resolución ambigua | Orden incorrecto, entradas duplicadas o consola sin reiniciar | Media | Alto | Alta | Respaldo de PATH; cambios por fases; consola nueva; `where` explícito | Restaurar PATH de máquina/usuario | Bajo |
| R-03 | F2-F3 | PHP/Composer incompatibles con el proyecto | Versión, extensión o configuración distinta | Media | Medio | Media | Instalación paralela; validar Laravel/Composer; pruebas en proyecto de prueba | Volver a 8.4.27/8.5.12 y Composer 2.11.1; no a versiones vulnerables | Bajo |
| R-04 | F2 | Extensión requerida ausente | `php.ini` o DLL incorrectos | Media | Medio | Media | Lista explícita; `php -m`; prueba de funciones; revisar logs | Corregir extensión o revertir a PHP anterior | Bajo |
| R-05 | F2-F3 | Fallo de CA/TLS | `cacert.pem` ausente o ruta incorrecta | Media | Medio | Media | CA administrado; `curl.cainfo` y `openssl.cafile` absolutos; prueba TLS sin credenciales | Restaurar CA anterior o deshabilitar la ruta nueva | Bajo |
| R-06 | F3 | Composer actualizado pero dependencias del proyecto siguen vulnerables | `composer.lock` fija versiones afectadas | Alta | Medio | Alta | `composer audit`; actualización controlada de paquetes; no confundir con actualizar Composer | Revertir Composer y planificar actualización del proyecto | Medio |
| R-07 | F4 | NVM no puede crear enlaces simbólicos | Falta `SeCreateSymbolicLinkPrivilege` o Modo desarrollador | Media | Medio | Media | Precheck `whoami /priv`; usar el NVM de Herd; decidir entre Modo desarrollador, elevación puntual o Node 24 fijo | Usar Node 24 fijo o restaurar NVM anterior | Medio |
| R-08 | F4 | Paquetes globales de npm faltantes o incompatibles | Migración incompleta o versión de Node distinta | Media | Medio | Media | Inventario `npm ls -g`; reinstalación selectiva; prueba de herramientas | Restaurar `%APPDATA%\npm` y versión anterior | Bajo |
| R-09 | F5-F7 | Herd web deja de funcionar | Cambio de PATH, PHP o configuración de Herd | Baja | Medio | Media | No modificar Herd; validar antes y después; respaldar configuración | Restaurar configuración de Herd y PATH anterior | Bajo |
| R-10 | F7 | Perfil de `User` inaccesible | ACL eliminada en exceso o propietario modificado | Baja | Alto | Alta | No cambiar propietario; retirar solo ACE de `desoft`; respaldo; verificación manual del propietario | Restaurar ACL y datos desde respaldo | Bajo |
| R-11 | F1-F9 | Pérdida de datos | Respaldo incompleto, borrado prematuro o archivo erróneo | Media | Crítico | Crítica | Respaldo cifrado y verificado; retención; no eliminar hasta aceptación | Restaurar desde respaldo; detener fase | Bajo |
| R-12 | F1 | Exposición de secretos | Copia legible de `auth.json`, tokens o claves | Media | Alto | Alta | Respaldo cifrado; acceso restringido; no inspeccionar contenido; limpiar temporales | Revocar/rotar credenciales afectadas; incidente de seguridad | Medio |
| R-13 | F7 | ACL masiva incorrecta | Uso de `/reset`, `/T` con eliminación o scripts no revisados | Baja | Crítico | Crítica | Prohibir restablecimientos masivos; comandos revisados; respaldo | Restaurar ACL desde respaldo; no improvisar | Bajo |
| R-14 | F8 | Tareas `SoftLanding` dejan de funcionar | Dependencia del perfil o de `User` | Media | Medio | Media | Exportar y revisar tareas antes; no deshabilitar `User` sin análisis | Reactivar `User` o restaurar tareas | Medio |
| R-15 | F8 | Pérdida de acceso administrativo | `User` deshabilitada sin administrador alternativo | Baja | Alto | Alta | Confirmar otra cuenta administrativa; no deshabilitar sin aprobación | Reactivar `User` desde recuperación | Bajo |
| R-16 | Todas | Rollback falla | Respaldo incompleto o no probado | Media | Alto | Alta | Verificar restauración de muestra; conservar versiones anteriores; documentar | Escalar a recuperación manual; usar punto de restauración | Medio |
| R-17 | Continuo | `HerdHelper.exe` no firmado o alterado | Origen no verificado | Baja | Alto | Alta | Hash, origen y comportamiento; monitoreo; no modificar sin análisis | Aislar/reinstalar Herd desde fuente oficial; revisar servicio | Medio |
| R-18 | Continuo | Actualización de Herd cambia PHP/rutas/NVM | Autoactualización o cambio de versión | Media | Alto | Alta | Política de actualización controlada; respaldo; pin de 1.29.0; validar PHP web, NVM y Node | Restaurar configuración y versión anterior | Medio |
| R-19 | F2-F5 | Otras aplicaciones dependen de `C:\php` o del PHP de `User` | Dependencia no inventariada | Media | Alto | Alta | Inventario de aplicaciones y tareas; no usar `C:\php` 8.3.33; actualizar a 8.3.36 o retirar; cambios paulatinos | Restaurar una versión corregida y aislar la vulnerable | Medio |
| R-20 | F5 | Variables de máquina persistentes o contradictorias | Registro, `setx`, políticas o perfil | Media | Alto | Alta | Exportar registro; revisar `HKLM`/`HKCU`; consola nueva; `where` | Restaurar claves y PATH | Bajo |
| R-21 | F4 | Modo desarrollador o symlink no disponible | Política de seguridad del equipo | Media | Medio | Media | Precheck; fallback a Node compartido; no forzar | Usar Node compartido o elevar solo la creación | Medio |
| R-22 | F8 | `User` se deshabilita y luego se necesita | Cambio de cuenta prematuro | Baja | Alto | Alta | No deshabilitar en la primera iteración; periodo de observación; aprobación | Reactivar cuenta y restaurar perfil | Bajo |
| R-23 | F3-F4 | Paquetes globales o herramientas CLI se pierden | Ruta global distinta o migración incompleta | Media | Medio | Media | Inventario y reinstalación; conservar versiones anteriores | Restaurar rutas y paquetes | Bajo |
| R-24 | F1-F10 | Error humano por prisa o cambio fuera de ventana | Ejecución sin checklist | Media | Alto | Alta | Checklist por fase; dos personas para ACL; ventana aprobada; detenerse ante duda | Rollback de fase y revisión | Medio |
| R-25 | F2 | PHP vulnerable a php2shell | Herd web 8.4.23 y `C:\php` 8.3.33 sin parche | Alta | Crítico | Crítica | Actualizar PHP web a 8.4.27+ y CLI a 8.5.12; no exponer; verificar binarios reales | Aislar el servicio; actualizar; no volver a 8.4.23/8.3.33 | Medio |
| R-26 | F3 | Composer 2.11.1 con dependencia interna vulnerable | `symfony/filesystem` 5.4.54 afectado por GHSA-6prc-h956-hxjq | Media | Medio | Media | No ejecutar como admin; repositorios confiables; monitorear 2.11.2+; documentar aceptación | Revertir a 2.10.2 solo como puente y con riesgo mayor | Medio |
| R-27 | F2-F6 | Divergencia PHP CLI 8.5 / web 8.4 | Herd 1.29.0 no usa 8.5 | Media | Medio | Media | `config.platform.php=8.4.27`; probar en ambas versiones; evitar features exclusivas de 8.5 | Igualar versiones actualizando Herd | Bajo |
| R-28 | F4-F5 | Conflicto de dos NVM | NVM de Herd más `nvm-windows` independiente | Media | Medio | Media | Un solo NVM; no instalar v2 en paralelo; revisar `NVM_HOME`/`NVM_SYMLINK` | Retirar el NVM no usado y restaurar variables | Medio |
| R-29 | F4 | Node 26 no soportado por Herd | Herd documenta 24/22/20/18/16 | Media | Medio | Media | Node 24.22.2 como base; Node 26 solo tras validación | Volver a Node 24.22.2 | Bajo |
| R-30 | F2 | Actualización de Herd necesaria para PHP 8.4.27 | Herd 1.29.0 puede no ofrecer el parche | Media | Alto | Alta | Respaldo; actualizar a 2.1.1 solo si es necesario; validar PHP/NVM/Node | Restaurar Herd y usar PHP 8.5 CLI para desarrollo | Medio |

## 3. Riesgos específicos de seguridad

| ID | Riesgo | Evaluación | Tratamiento |
|---|---|---|---|
| S-01 | `desoft` conserva escritura sobre `C:\Users\User` | Alto si permanece | Retirar ACE tras migrar dependencias; verificar estáticamente. |
| S-02 | `DESOFT\User` con contraseña débil o compartida | Alto | Revisión por administrador autorizado; contraseña fuerte; no compartir. |
| S-03 | UAC deshabilitado o elevación permanente | Alto | Mantener `EnableLUA=1`; no agregar `desoft` a Administradores. |
| S-04 | Herramientas escribibles por `desoft` en `Program Files` | Medio | ACL administrada; Usuarios solo lectura/ejecución. |
| S-05 | HerdHelper no firmado | Medio | Verificar hash/origen; monitorear; no modificar sin análisis. |
| S-06 | Secretos en respaldos | Alto | Cifrado, ACL restringida, retención y borrado seguro posterior. |
| S-07 | Dependencias de proyecto vulnerables | Medio | `composer audit`, `npm audit`, actualización controlada. |
| S-08 | Persistencia en Startup o perfil administrativo | Medio | Revisar Startup, perfiles de PowerShell y tareas; no crear archivos en `User`. |
| S-09 | PHP 8.4.23/8.3.33 con RCE crítico | Crítico | Actualizar a 8.4.27+/8.5.12; no exponer Herd; verificar versión real de CLI y web. |

## 4. Mapa de calor resumido

| Severidad | Riesgos |
|---|---|
| Crítica | R-11, R-13, R-25 |
| Alta | R-01, R-02, R-06, R-10, R-12, R-15, R-16, R-17, R-18, R-19, R-20, R-22, R-24, R-30 |
| Media | R-03, R-04, R-05, R-07, R-08, R-09, R-14, R-21, R-23, R-26, R-27, R-28, R-29 |
| Baja | R-02 residual, R-03 residual, R-04 residual, R-05 residual, R-08 residual, R-09 residual, R-10 residual, R-11 residual, R-13 residual, R-15 residual, R-20 residual |

## 5. Criterios de aceptación de riesgos residuales

- Los riesgos residuales deben ser revisados y aceptados por el arquitecto antes de cerrar la etapa.
- `HerdHelper.exe` no firmado se acepta solo con verificación de hash/origen y monitoreo, o se reemplaza por una instalación oficial verificada.
- Las vulnerabilidades de paquetes de proyecto no se consideran resueltas por actualizar Composer; requieren plan de dependencias.
- La cuenta administrativa `DESOFT\User` puede permanecer habilitada si se aísla, se protege con contraseña fuerte y no tiene dependencias de desarrollo.
- Cualquier riesgo crítico no mitigado detiene la ejecución.

## 6. Revisión

La matriz debe actualizarse al finalizar cada fase, registrando evidencia, cambios de probabilidad/impacto y riesgos nuevos. No se ejecutó ningún cambio durante la elaboración de este documento.
