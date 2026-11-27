# FASE 0.2 / ETAPA 4 — Plan de migración

**Actualizado:** 2026-11-10 tras la validación de compatibilidad 4.1.

**Estado:** planificación actualizada tras la Etapa 4.1. No ejecutar ninguna acción de este documento sin autorización expresa del arquitecto.

**Objetivo:** migrar PHP CLI, Composer, Node, NVM y npm a rutas estables bajo el control de `da_innovadores\desoft`, conservar Herd web, eliminar la dependencia de `C:\Users\User` y retirar el FullControl de `desoft` sobre el perfil administrativo.

## 1. Reglas de ejecución

- Cada fase debe cerrarse con evidencias y aprobación antes de iniciar la siguiente.
- Los cambios que requieren elevación se ejecutan con una consola administrativa abierta explícitamente, no con `desoft` elevado de forma permanente.
- Se instala en paralelo; no se sobrescribe ni elimina la versión anterior hasta la aceptación final.
- No se usa `icacls /reset` ni eliminaciones masivas de ACL.
- No se leen ni copian secretos de forma legible; los respaldos que puedan contenerlos se cifran y se restringen.
- No se prueba autenticación con `DESOFT\User` ni escritura en `C:\Users\User`.
- Cualquier desviación se detiene y se evalúa con la matriz de riesgos y el plan de rollback.

## 2. Línea base que debe capturarse antes de cambiar algo

| Elemento | Evidencia propuesta | Privilegio |
|---|---|---|
| ACL y propietario de `C:\Users\User` | `icacls` a archivo, `Get-Acl` a XML/CLIXML, SDDL | Administrador |
| ACL de `C:\php`, `C:\composer`, `C:\Program Files\Herd` | Igual que el anterior | Administrador |
| PATH de máquina y usuario | Exportar valor y clave de registro | Administrador para máquina; usuario para HKCU |
| Variables `NVM_HOME`, `NVM_SYMLINK`, `PHP`, `COMPOSER_HOME` | Exportar valores efectivos y de registro | Administrador/usuario |
| Versiones actuales | `php -v`, `composer --version`, `node -v`, `npm -v`, `nvm version` | Usuario; algunas rutas pueden requerir lectura |
| Resolución actual | `where php`, `where composer`, `where node`, `where nvm`, `where npm` | Usuario |
| Herd | Exportar configuración de sitios y datos de `C:\Users\desoft\.config\herd` | Usuario; respaldo cifrado |
| Paquetes globales | `npm ls -g --depth=0`, `composer global show` | Usuario |
| Tareas y servicios | Exportar XML de tareas, especialmente `SoftLanding`; `sc query` | Administrador |
| Datos de `User` | Respaldo selectivo del perfil, cifrado, sin inspección de secretos | Administrador |
| Proyecto | Estado Git y respaldo del workspace | Usuario |
| Punto de restauración | Crear punto de restauración del sistema | Administrador |

## 3. Orden exacto de ejecución

### Fase 0 — Aprobación y congelamiento

- **Objetivo:** autorizar el plan, definir ventana de cambio y responsables.
- **Dependencias:** este documento aprobado.
- **Acciones:** congelar cambios de entorno; confirmar que no hay una remediación en curso; designar administrador de respaldo; acordar criterio de aborto.
- **Elevación:** no.
- **Respaldo:** no aplica.
- **Pruebas:** ninguna.
- **Aceptación:** autorización escrita y responsable de ejecución designado.
- **Rollback:** no aplica; se cancela la etapa.

### Fase 1 — Respaldo y línea base

- **Objetivo:** poder restaurar ACL, PATH, variables, configuraciones y datos.
- **Dependencias:** Fase 0.
- **Acciones:** ejecutar la captura de la sección 2; crear punto de restauración; respaldar `C:\Users\User` de forma cifrada; respaldar `C:\php`, `C:\composer`, Herd y el workspace; verificar que el respaldo sea legible por el responsable autorizado.
- **Elevación:** sí para ACL de perfiles, tareas, servicios, punto de restauración y respaldo de `User`.
- **Riesgos:** respaldo incompleto, exposición de secretos, copia inconsistente.
- **Pruebas:** listar y verificar hashes/archivos del respaldo; restaurar una muestra en una carpeta aislada, no sobre el original.
- **Aceptación:** respaldo íntegro y restauración de muestra validada.
- **Rollback:** restaurar desde el respaldo; no hay cambios de entorno todavía.

### Fase 2 — PHP CLI compartido y PHP web seguro

- **Objetivo:** disponer de PHP **8.5.12** estable en `C:\Program Files\PHP\8.5` sin depender de `C:\Users\User`, y dejar el PHP web de Herd en **8.4.27+**.
- **Dependencias:** Fase 1; definir versión de Laravel y extensiones con el proyecto.
- **Acciones propuestas:**
  1. Actualizar el PHP web de Herd de 8.4.23 a 8.4.27+; si Herd 1.29.0 no lo permite, actualizar Herd a 2.1.1 con respaldo previo.
  2. Instalar PHP 8.5.12 en `C:\Program Files\PHP\8.5` con elevación.
  3. Configurar `php.ini` con `extension_dir` absoluto, CA bundle, límites y extensiones aprobadas; no declarar `zend_extension` de OPcache en 8.5.
  4. Aplicar ACL: Administradores/SYSTEM FullControl; Usuarios lectura/ejecución; sin escritura para `desoft`.
  5. No modificar todavía el PATH ni el `php.ini` de Herd, salvo la actualización de seguridad del PHP web.
  6. Fijar `config.platform.php=8.4.27` en los proyectos mientras el PHP web sea 8.4.27.
- **Elevación:** sí.
- **Riesgos:** extensión faltante, DLL incompatible, CA incorrecto, diferencia entre CLI 8.5 y web 8.4, regresión de Herd.
- **Respaldo:** `C:\php` intacto, configuración de Herd y PATH actual exportados.
- **Pruebas:** `& 'C:\Program Files\PHP\8.5\php.exe' -v`, `--ini`, `-m`; validar `openssl`, `curl`, `pdo_pgsql`, `intl`, `zip`, `gd`; `php -r "echo PHP_VERSION;"`; prueba TLS sin credenciales; verificar PHP web 8.4.27+; `composer check-platform-reqs` en proyecto de prueba.
- **Aceptación:** PHP CLI 8.5.12 ejecuta, carga el `php.ini` compartido y tiene las extensiones requeridas; PHP web es 8.4.27+; no queda ningún PHP 8.4.23/8.3.33 en uso.
- **Rollback:** retirar la nueva carpeta o dejarla sin usar; para web, volver a 8.4.27, nunca a 8.4.23. El PATH aún apunta a lo anterior hasta la Fase 5.

### Fase 3 — Composer compartido

- **Objetivo:** usar **Composer 2.11.1** verificado con el PHP compartido, sin ambigüedad de PATH.
- **Dependencias:** Fase 2; revisar avisos de seguridad y notas de la versión 2.11.1.
- **Acciones propuestas:**
  1. Instalar Composer 2.11.1 verificado en `C:\Program Files\Composer`.
  2. Crear `composer.bat` que invoque `C:\Program Files\PHP\8.5\php.exe` por ruta absoluta.
  3. Configurar `COMPOSER_HOME` para `desoft`.
  4. Conservar `C:\composer` y su versión 2.10.2 como respaldo hasta la aceptación; no usarlo como versión final.
- **Elevación:** sí para escribir en `Program Files`; no para la configuración de usuario.
- **Riesgos:** regresión de Composer, incompatibilidad con el proyecto, aviso interno de `symfony/filesystem` 5.4.54.
- **Respaldo:** `C:\composer` y `C:\Users\desoft\AppData\Roaming\Composer` (cifrado si contiene `auth.json`).
- **Pruebas:** `composer --version`, `composer diagnose`; verificar que el proceso use PHP 8.5.12; en un proyecto de prueba, `composer install`, `composer audit` y `composer check-platform-reqs`.
- **Aceptación:** Composer 2.11.1 funciona con PHP compartido; los avisos propios de Composer están corregidos; la advertencia interna de `symfony/filesystem` está documentada y aceptada como riesgo residual; no hay avisos del proyecto sin tratar.
- **Rollback:** restaurar el lanzador anterior y el PATH; conservar el nuevo Composer sin usar. No volver a 2.10.2 como estado permanente.

### Fase 4 — Node.js, NVM y npm

- **Objetivo:** Node 24.22.2 y un único NVM, el de Herd, operativos desde `desoft`, con paquetes globales bajo su perfil.
- **Dependencias:** Fase 1; verificar permiso de enlace simbólico y la ruta que Herd usa para NVM.
- **Acciones propuestas:**
  1. Verificar `whoami /priv` y el estado del Modo desarrollador.
  2. Confirmar/instalar el NVM propio de Herd bajo `desoft`; no instalar un segundo `nvm-windows`.
  3. Definir `NVM_HOME` y `NVM_SYMLINK` en el entorno de usuario, fuera de `C:\Program Files`.
  4. Instalar y activar **Node 24.22.2 LTS** con el NVM de Herd.
  5. Configurar `npm` global en `C:\Users\desoft\AppData\Roaming\npm` y caché en `C:\Users\desoft\AppData\Local\npm-cache`.
  6. Reinstalar los paquetes globales necesarios desde la lista respaldada; no copiar `node_modules` globales a ciegas.
- **Elevación:** normalmente no para NVM de usuario; puede requerirse para habilitar Modo desarrollador, crear el enlace o modificar variables de máquina.
- **Riesgos:** conflicto con NVM existente, falta de privilegio de symlink, paquetes globales incompatibles, PATH incorrecto, Herd sin soporte para Node 26.
- **Respaldo:** `settings.txt` de NVM, lista de paquetes globales, `%APPDATA%\npm` y configuración de npm.
- **Pruebas:** `nvm version`, `nvm list`, `nvm current`, `node -v`, `npm -v`, `npm root -g`, `npm ls -g --depth=0`, ejecución de una herramienta global; verificar que `node` sea 24.22.2 y que no haya un segundo `nvm`.
- **Aceptación:** Node 24.22.2 y npm funcionan; `npm root -g` está bajo `desoft`; el único NVM es el de Herd y no usa `C:\Users\User`.
- **Rollback:** restaurar `NVM_HOME`, `NVM_SYMLINK`, PATH de usuario y paquetes globales; conservar la instalación anterior. Si el NVM de Herd falla, usar Node 24 fijo como fallback.

### Fase 5 — Corte de PATH y variables de entorno

- **Objetivo:** hacer que `php`, `composer`, `node`, `npm` y `nvm` resuelvan las rutas nuevas.
- **Dependencias:** Fases 2, 3 y 4 verificadas.
- **Acciones propuestas:**
  1. Respaldar PATH de máquina y usuario.
  2. Retirar del PATH de máquina las entradas de `C:\Users\User` para Herd, PHP y NVM.
  3. Agregar `C:\Program Files\PHP\8.5` y `C:\Program Files\Composer` antes de cualquier ruta heredada.
  4. En el PATH de usuario agregar `%NVM_SYMLINK%` y `%APPDATA%\npm`.
  5. Ajustar `NVM_HOME` y `NVM_SYMLINK` a las rutas de `desoft`; no dejar un NVM segundo activo.
  6. Abrir una consola nueva y comprobar la resolución.
- **Elevación:** sí para PATH/variables de máquina; no para variables de usuario.
- **Riesgos:** romper otras aplicaciones, orden incorrecto, variables persistidas en otro lugar.
- **Respaldo:** PATH de máquina/usuario, claves `HKLM\SYSTEM\CurrentControlSet\Control\Session Manager\Environment` y `HKCU\Environment`.
- **Pruebas:** `where php`, `where composer`, `where node`, `where npm`, `where nvm`; verificar que ninguna ruta apunte a `C:\Users\User`; `php -v`, `composer --version`, `node -v`, `npm -v`.
- **Aceptación:** todas las herramientas resuelven las rutas objetivo y no hay rutas de `User` en PATH.
- **Rollback:** restaurar PATH y variables desde el respaldo; reiniciar la consola.

### Fase 6 — Validación funcional y de dependencias

- **Objetivo:** confirmar que la migración funciona antes de tocar ACL.
- **Dependencias:** Fase 5.
- **Acciones:**
  1. Validar PHP, Composer, Node, NVM y npm desde `desoft`.
  2. Validar Herd web y sus sitios.
  3. Buscar referencias a `C:\Users\User` en PATH, variables, servicios, tareas, accesos directos y configuraciones de herramientas.
  4. Ejecutar las pruebas del proyecto en un entorno de prueba.
  5. Verificar que el PHP web de Herd siga siendo el de `C:\Users\desoft`.
- **Elevación:** no para pruebas de usuario; sí para consultar tareas/servicios completos.
- **Riesgos:** dependencia oculta no detectada.
- **Pruebas:** comandos de la sección 4 y pruebas del proyecto; revisión de logs.
- **Aceptación:** no queda dependencia funcional de `C:\Users\User` para las herramientas de desarrollo.
- **Rollback:** revertir Fase 5 y las fases necesarias.

### Fase 7 — Remediación de ACL de `C:\Users\User`

- **Objetivo:** retirar el FullControl de `desoft` sobre el perfil administrativo sin afectar a `User`, SYSTEM ni Administradores.
- **Dependencias:** Fase 6 aprobada; respaldo de ACL verificado.
- **Acciones propuestas:**
  1. Respaldar de nuevo ACL y propietario de `C:\Users\User`.
  2. Identificar ACE explícitas e heredadas; confirmar que la ACE de `desoft` es explícita en la raíz y que los hijos la heredan.
  3. Retirar únicamente la ACE de `da_innovadores\desoft` en `C:\Users\User`.
  4. Revisar si algún hijo tiene una ACE explícita de `desoft`; si existe, tratarla de forma individual.
  5. No cambiar propietario, no usar `/reset`, no usar eliminación masiva recursiva.
  6. Verificar estáticamente que `desoft` ya no tenga FullControl ni escritura.
- **Elevación:** sí.
- **Riesgos:** rotura de una dependencia no migrada, eliminación excesiva de permisos, perfil de `User` inaccesible.
- **Respaldo:** ACL completa, propietario, SDDL y respaldo de datos del perfil.
- **Pruebas:** `icacls C:\Users\User` y revisión recursiva filtrada por `desoft`; verificación de que SYSTEM y Administradores conservan FullControl; verificación de que `User` conserva acceso; verificación manual del inicio de sesión de `User` por su propietario, sin que este equipo introduzca credenciales.
- **Aceptación:** `desoft` no tiene ACE ni acceso de escritura sobre `C:\Users\User`; `User` sigue funcionando; UAC sigue habilitado.
- **Rollback:** restaurar la ACL desde el respaldo con importación selectiva; si el perfil queda inaccesible, restaurar el respaldo de datos y la ACL original.

#### Procedimiento ACL propuesto (no ejecutar)

```powershell
# 1. Respaldo de DACL y propietario. Requiere elevación.
icacls "C:\Users\User" /save "<BACKUP>\acl\User-ACL.txt" /T /C
Get-Acl -LiteralPath "C:\Users\User" | Export-Clixml "<BACKUP>\acl\User-Acl.xml"
(Get-Acl -LiteralPath "C:\Users\User").Sddl | Set-Content "<BACKUP>\acl\User-Sddl.txt"

# 2. Identificación de ACE de desoft (solo lectura).
icacls "C:\Users\User"
icacls "C:\Users\User" /T /C | Select-String -Pattern "desoft"

# 3. Retiro puntual de la ACE explícita de desoft en la raíz. Requiere elevación.
icacls "C:\Users\User" /remove:g "da_innovadores\desoft"

# 4. Verificación estática. No se hacen pruebas de escritura.
icacls "C:\Users\User" /T /C | Select-String -Pattern "desoft"
Get-Acl -LiteralPath "C:\Users\User" | Format-List Owner,AccessToString

# 5. Rollback selectivo si es necesario. Requiere elevación.
icacls "C:\Users\User" /restore "<BACKUP>\acl\User-ACL.txt"
```

Reglas adicionales:

- No usar `icacls /reset`.
- No eliminar la ACE de SYSTEM, Administradores ni `DESOFT\User`.
- No cambiar el propietario.
- Si aparece una ACE explícita de `desoft` en un hijo, tratarla individualmente después de identificar por qué existe.
- La restauración con `/restore` debe probarse antes en una copia o entorno aislado; no se usa a ciegas.

### Fase 8 — Aislamiento de `DESOFT\User`

- **Objetivo:** dejar la cuenta administrativa como cuenta de elevación, sin herramientas de desarrollo ni dependencias cruzadas.
- **Dependencias:** Fase 7 y revisión de dependencias administrativas.
- **Acciones propuestas:**
  1. Investigar tareas `SoftLanding` y software instalado bajo `User`.
  2. Confirmar que no hay servicios, tareas o aplicaciones críticas que dependan de `User` para el desarrollo.
  3. Revisar derechos de inicio de sesión y política de contraseña con el administrador autorizado.
  4. Mantener `User` habilitada y con contraseña fuerte; no compartir credenciales.
  5. Evaluar deshabilitar `User` solo después de un periodo de observación y con aprobación; no eliminar el perfil.
- **Elevación:** sí para consultar tareas/servicios y para cambios de cuenta.
- **Riesgos:** dependencia desconocida, pérdida de acceso administrativo, tareas que dejen de ejecutarse.
- **Respaldo:** perfil `User`, tareas exportadas, lista de software y configuraciones.
- **Pruebas:** inicio de sesión administrativa manual por el propietario; ejecución de una tarea de elevación; verificación de que `desoft` no depende de `User`.
- **Aceptación:** `User` funciona como cuenta administrativa aislada; `desoft` no la necesita para desarrollar; UAC habilitado.
- **Rollback:** reactivar la cuenta si se deshabilitó; restaurar tareas/configuraciones; restaurar ACL.

### Fase 9 — Retiro de dependencias heredadas y limpieza

- **Objetivo:** archivar las herramientas y datos de `C:\Users\User` que ya no se usan.
- **Dependencias:** Fase 8 y aceptación funcional.
- **Acciones propuestas:**
  1. Archivar `C:\Users\User\.config\herd`, `C:\Users\User\AppData\Roaming\Herd`, NVM y configuraciones de herramientas, con respaldo previo.
  2. Retirar referencias residuales de PATH, variables y configuraciones de `desoft`.
  3. No eliminar el perfil ni los datos hasta cumplir el periodo de retención acordado.
- **Elevación:** sí para acceder/archivar el perfil de `User`.
- **Riesgos:** eliminar algo necesario, pérdida de datos.
- **Respaldo:** completo y verificado antes de archivar/eliminar.
- **Pruebas:** repetir búsqueda de referencias a `C:\Users\User`; validar herramientas y Herd.
- **Aceptación:** no hay referencias activas a `C:\Users\User`; respaldos conservados.
- **Rollback:** restaurar desde el archivo/respaldo.

### Fase 10 — Validación final y cierre

- **Objetivo:** demostrar el cumplimiento de los criterios de aceptación.
- **Dependencias:** todas las fases anteriores.
- **Acciones:** ejecutar la matriz de aceptación, registrar evidencias, revisar riesgos residuales y actualizar la documentación.
- **Elevación:** no para pruebas; sí para verificaciones administrativas.
- **Riesgos:** cierre prematuro con pruebas incompletas.
- **Pruebas:** todas las de `FASE-0.2-ETAPA-4-CRITERIOS-ACEPTACION.md`.
- **Aceptación:** firmas del responsable técnico y del arquitecto.
- **Rollback:** según el plan de rollback, si alguna prueba crítica falla.

## 4. Pruebas mínimas por herramienta

| Herramienta | Comandos de verificación | Resultado esperado |
|---|---|---|
| PHP CLI | `where php`; `php -v`; `php --ini`; `php -m` | Ruta compartida; 8.5.12; `php.ini` compartido; extensiones requeridas. |
| PHP web | `php-cgi -v` del binario de Herd; `phpinfo` local | 8.4.27+; sin 8.4.23. |
| Composer | `composer --version`; `composer diagnose`; `composer install` en prueba | 2.11.1; PHP 8.5.12; advertencia interna de `symfony/filesystem` documentada. |
| Node | `node -v`; `npm -v` | Node 24.22.2; npm funcional. |
| NVM | `nvm version`; `nvm list`; `nvm current` | Único NVM de Herd bajo `desoft`; versiones listadas. |
| npm global | `npm root -g`; `npm ls -g --depth=0` | Ruta bajo `desoft`; paquetes esperados. |
| Herd web | Abrir un sitio local; revisar procesos `php-cgi` | Sitio operativo; PHP web 8.4.27+ desde `C:\Users\desoft`. |
| ACL | `icacls C:\Users\User`; búsqueda de `desoft` | Sin ACE de `desoft`; SYSTEM/Administradores/User conservados. |
| PATH | `where` y revisión de variables | Sin rutas de `C:\Users\User`. |

## 5. Acciones que requieren privilegios administrativos

- Crear punto de restauración y respaldar perfiles/tareas/servicios.
- Instalar o actualizar PHP y Composer en `C:\Program Files`.
- Actualizar el PHP web de Herd a 8.4.27+ o actualizar Herd a 2.1.1 si es necesario.
- Aplicar ACL en `C:\Users\User`, `C:\php`, `C:\composer` o `Program Files`.
- Cambiar PATH y variables de entorno de máquina.
- Consultar o exportar tareas `SoftLanding` y servicios.
- Habilitar Modo desarrollador o crear enlaces simbólicos si la política lo exige.
- Cambiar contraseña, grupos, derechos de inicio de sesión, habilitar/deshabilitar o eliminar `DESOFT\User`.
- Archivar o eliminar datos del perfil `User`.
- Modificar Herd/HerdHelper, Docker/WSL o instalar PostgreSQL, si se autoriza en el futuro.

## 6. Dependencias administrativas que deben investigarse antes de tocar `User`

1. **Tareas `SoftLanding`:** principal `User`, acciones no legibles. Exportar y revisar antes de deshabilitar la cuenta.
2. **Software bajo `User`:** Kiro, VS Code, herramientas npm, OpenCode y configuraciones. Determinar qué se migra, qué se archiva y qué se reinstala.
3. **Herd de `User`:** es la dependencia CLI actual; debe quedar reemplazada por PHP compartido. No confundir con el Herd web de `desoft`.
4. **Proyectos y datos:** inventariar antes de archivar; no asumir que el perfil está vacío.
5. **Dependencias del sistema:** servicios, tareas, Startup, accesos directos y variables. No se encontraron dependencias críticas, pero debe repetirse la búsqueda.
6. **Datos que requieran respaldo:** perfil, `AppData`, configuraciones, paquetes globales y posibles secretos. Respaldo cifrado y restringido.

## 7. Alternativas evaluadas

| Criterio | A. Migración gradual con ambas cuentas | B. Consolidar desarrollo en `desoft` y aislar `User` | C. Dos cuentas con separación estricta y herramientas compartidas |
|---|---|---|---|
| Seguridad | Media | Alta | Alta |
| Impacto operativo | Bajo | Medio | Medio |
| Complejidad | Media | Alta | Alta |
| Mantenimiento | Medio | Bajo | Medio |
| Reversibilidad | Alta | Media | Media |
| Riesgo principal | Dependencia cruzada persiste | Migración incompleta | Mayor esfuerzo de administración |
| Recomendación | Usar como secuencia | Objetivo de identidad | Objetivo de herramientas |

**Decisión:** adoptar **B como objetivo de identidad** y **C como modelo de herramientas compartidas**, ejecutando **A como estrategia gradual**. Esto permite migrar sin big bang, mantener reversibilidad y terminar con `desoft` diario, `User` aislada y binarios compartidos administrados.

## 8. Riesgos residuales y condiciones de parada

- `HerdHelper.exe` sigue sin firma verificada; se monitorea y se valida su hash/origen.
- Las dependencias de Composer fijadas en proyectos pueden seguir vulnerables aunque Composer esté actualizado.
- Herd puede cambiar su PHP al actualizarse; se requiere validación posterior.
- `DESOFT\User` sigue existiendo como cuenta administrativa; su contraseña y derechos deben mantenerse bajo control.
- Si una prueba crítica falla, se detiene la ejecución y se aplica el rollback de la fase.

## 9. Declaración de no ejecución

Este documento es exclusivamente de análisis y planificación. No se han modificado ACL, propietarios, cuentas, contraseñas, grupos, PATH, variables, instalaciones, archivos, Herd, tareas, servicios ni registro. La ejecución queda pendiente de autorización expresa del arquitecto.
