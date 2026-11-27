# FASE 0.2 / ETAPA 4 — Criterios de aceptación

**Estado:** planificación actualizada tras la Etapa 4.1. Los criterios se verifican en la ejecución futura; no se han ejecutado cambios.

## 1. Reglas de aceptación

- Un criterio se considera cumplido solo con evidencia verificable.
- Las pruebas se ejecutan desde `da_innovadores\desoft`, salvo las que requieran elevación.
- No se usan pruebas de escritura en `C:\Users\User` ni autenticación con contraseñas.
- La verificación del funcionamiento del perfil de `DESOFT\User` la realiza su propietario autorizado, sin que este equipo introduzca credenciales.
- Un criterio crítico fallido impide el cierre de la etapa.
- La aceptación final requiere firma del responsable técnico y del arquitecto.

## 2. Criterios funcionales

| ID | Criterio | Método de verificación | Evidencia | Prioridad |
|---|---|---|---|---|
| AC-F-01 | PHP CLI funciona desde `desoft` | `where php`; `php -v`; `php --ini`; `php -m` | Ruta `C:\Program Files\PHP\8.5\php.exe`; versión 8.5.12+; `php.ini` compartido; extensiones requeridas | Crítica |
| AC-F-02 | PHP CLI no depende de `C:\Users\User` | `where php`; búsqueda de rutas en PATH y variables | Ninguna ruta de `C:\Users\User` para PHP | Crítica |
| AC-F-03 | Composer funciona con el PHP seleccionado | `composer --version`; `composer diagnose`; `composer install` en proyecto de prueba | Composer 2.11.1; proceso con PHP 8.5.12; aviso interno de `symfony/filesystem` documentado y aceptado; sin avisos del proyecto sin tratar | Crítica |
| AC-F-04 | Composer no depende de `C:\Users\User` | `where composer`; contenido del lanzador; búsqueda de rutas | Lanzador invoca PHP 8.5.12 por ruta absoluta; sin rutas de `User` | Crítica |
| AC-F-05 | Node funciona desde `desoft` | `node -v`; `npm -v` | Node 24.22.2 LTS; npm funcional | Alta |
| AC-F-06 | NVM funciona desde `desoft` | `nvm version`; `nvm list`; `nvm current` | Único NVM, el de Herd bajo `desoft`; Node 24.22.2 activo; sin rutas de `User` | Alta |
| AC-F-07 | npm global funciona | `npm root -g`; `npm ls -g --depth=0`; ejecución de una herramienta global | Prefijo bajo `desoft`; paquetes esperados presentes | Alta |
| AC-F-08 | Herd web sigue funcionando y está parcheado | Abrir sitio local; revisar procesos `php-cgi`; validar PHP web | Sitio operativo; PHP web **8.4.27+** desde `C:\Users\desoft\.config\herd`; no 8.4.23 | Crítica |
| AC-F-09 | Herd no depende de `C:\Users\User` | Búsqueda de rutas en configuración y procesos | Sin referencias al Herd de `User` | Alta |
| AC-F-10 | El proyecto funciona | `composer install`; `npm ci`; `npm run build`; `php artisan` si aplica | Comandos exitosos desde `desoft` | Alta |
| AC-F-11 | UAC permanece habilitado | `EnableLUA`, `ConsentPromptBehaviorAdmin`, `PromptOnSecureDesktop` | UAC habilitado; sin cambios no autorizados | Crítica |
| AC-F-12 | `desoft` no es administrador | Pertenencia a grupos locales | Sin pertenencia a Administradores | Crítica |
| AC-F-13 | PHP CLI y web están en versiones corregidas | `php -v`; `php-cgi -v`; comparación con versiones mínimas | CLI 8.5.12+; web 8.4.27+; sin 8.4.23 ni 8.3.33 en uso | Crítica |

## 3. Criterios de seguridad

| ID | Criterio | Método de verificación | Evidencia | Prioridad |
|---|---|---|---|---|
| AC-S-01 | `desoft` no tiene FullControl sobre `C:\Users\User` | `icacls C:\Users\User`; revisión recursiva filtrada | Sin ACE de `da_innovadores\desoft`; sin escritura | Crítica |
| AC-S-02 | SYSTEM y Administradores conservan FullControl | `icacls C:\Users\User` | ACE de SYSTEM y Administradores intactas | Crítica |
| AC-S-03 | `DESOFT\User` conserva acceso a su perfil | `icacls`; verificación manual del propietario | Perfil cargable; acceso administrativo funcional | Crítica |
| AC-S-04 | No hay rutas de `C:\Users\User` en PATH ni variables | `where`; revisión de PATH máquina/usuario; `NVM_HOME`, `NVM_SYMLINK` | Ninguna referencia activa a `User` | Crítica |
| AC-S-05 | No hay dependencias en servicios, tareas o Startup | Revisión de servicios, tareas, Startup y accesos directos | Sin dependencias críticas de `User` | Alta |
| AC-S-06 | HerdHelper no fue alterado | Hash, firma/estado del servicio, fecha | Hash coincide con el baseline; servicio sin cambios | Alta |
| AC-S-07 | No se exponen secretos | Revisión de respaldos y permisos; no se inspecciona contenido sensible | Respaldos cifrados y restringidos | Crítica |
| AC-S-08 | No se agregó `desoft` a Administradores | Consulta de grupos | Sin cambios de privilegio | Crítica |
| AC-S-09 | No se deshabilitó UAC | Registro | `EnableLUA=1` | Crítica |
| AC-S-10 | El perfil administrativo no tiene herramientas de desarrollo activas | Inventario y búsqueda de configuraciones | Herramientas migradas o archivadas; sin uso por `desoft` | Alta |
| AC-S-11 | No quedan PHP vulnerables a php2shell | `php -v`; `php-cgi -v`; revisión de binarios y PATH | Todo PHP en uso es 8.5.12+, 8.4.27+, 8.3.36+ o 8.2.35+ | Crítica |

## 4. Criterios de datos y continuidad

| ID | Criterio | Método de verificación | Evidencia | Prioridad |
|---|---|---|---|---|
| AC-D-01 | Respaldo completo y verificable | Listado, hashes y restauración de muestra | Respaldo íntegro; muestra restaurada en ubicación aislada | Crítica |
| AC-D-02 | No se pierde el proyecto | Estado Git; archivos; pruebas de build | Proyecto presente y funcional | Crítica |
| AC-D-03 | No se pierden configuraciones | Comparación con baseline de Composer, npm, NVM, Herd y OpenCode | Configuraciones equivalentes o migradas | Alta |
| AC-D-04 | No se pierden paquetes globales | `npm ls -g --depth=0`; `composer global show` | Paquetes esperados presentes | Alta |
| AC-D-05 | Se conservan las versiones anteriores hasta la aceptación | Existencia de `C:\php`, `C:\composer` y versiones previas | Versiones anteriores disponibles para rollback | Alta |
| AC-D-06 | Los datos de `User` están respaldados | Verificación del respaldo cifrado | Respaldo disponible y restringido | Crítica |

## 5. Criterios operativos y de rollback

| ID | Criterio | Método de verificación | Evidencia | Prioridad |
|---|---|---|---|---|
| AC-O-01 | Rollback documentado y probado | Prueba de mesa; restauración de muestra | Plan validado; resultados registrados | Alta |
| AC-O-02 | Cada fase tiene evidencia | Checklist y logs por fase | Evidencia archivada | Alta |
| AC-O-03 | No hay errores críticos en logs | Revisión de logs de PHP, Composer, Herd y sistema | Sin errores críticos atribuibles al cambio | Alta |
| AC-O-04 | La documentación queda actualizada | Revisión de los cinco documentos | Documentos coherentes con el estado final | Media |
| AC-O-05 | Los riesgos residuales están aceptados | Firma del arquitecto | Matriz actualizada y aceptada | Alta |
| AC-O-06 | Existe administrador alternativo antes de tocar `User` | Verificación de cuentas administrativas | Acceso de recuperación disponible | Crítica |

## 6. Criterios de no aceptación

No se acepta el cierre si ocurre cualquiera de estos casos:

- `php`, `composer`, `node`, `npm` o `nvm` dependen de `C:\Users\User`.
- PHP CLI, PHP web o cualquier binario en uso sigue en 8.4.23, 8.3.33 o versiones anteriores afectadas por php2shell.
- Composer queda en 2.10.2 o inferior como estado final, o el aviso interno de 2.11.1 no está aceptado y monitoreado.
- `desoft` conserva FullControl o escritura sobre `C:\Users\User`.
- `User` no puede iniciar sesión o su perfil no carga.
- Herd web deja de funcionar.
- Se perdió un proyecto, configuración o paquete global sin respaldo.
- UAC fue deshabilitado o `desoft` fue agregado a Administradores.
- Se expusieron secretos.
- El rollback no puede ejecutarse por respaldo incompleto.
- Un riesgo crítico queda sin mitigación aceptada.

## 7. Evidencia mínima por criterio

- Salida de comandos con fecha, equipo y usuario.
- Captura o archivo de texto de `where`, versiones de CLI y web, `php --ini`, `php -m`, `composer diagnose`, `npm root -g`, `nvm list`, `nvm current`.
- Verificación explícita de que PHP web es 8.4.27+ y CLI es 8.5.12+.
- Registro de la advertencia interna de Composer 2.11.1 y de la aceptación del riesgo residual.
- Salida de `icacls` antes y después, con la ACE de `desoft` identificada.
- Hash de `HerdHelper.exe` y estado del servicio antes/después.
- Confirmación escrita del propietario de `DESOFT\User` sobre el funcionamiento del perfil.
- Inventario de respaldos y resultado de la restauración de muestra.
- Checklist firmado por fase.

## 8. Criterio de cierre de la Etapa 4

La Etapa 4 se considera cerrada cuando los cinco documentos están creados, son coherentes entre sí, el anexo `FASE-0.2-ETAPA-4.1-VALIDACION-COMPATIBILIDAD.md` está incorporado y el arquitecto aprueba el plan. **La aprobación de la Etapa 4 no autoriza la ejecución**; solo habilita la siguiente decisión del arquitecto.

## 9. Declaración de no ejecución

Este documento es de planificación. No se ejecutaron cambios de ACL, propietarios, cuentas, contraseñas, grupos, PATH, variables, instalaciones, archivos, Herd, tareas, servicios ni registro.
