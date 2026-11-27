# FASE 0.2 / ETAPA 4 — Plan de rollback

**Estado:** planificación actualizada tras la Etapa 4.1. No se ejecutaron cambios. El rollback no debe reinstalar PHP 8.4.23 ni 8.3.33 por php2shell.

**Objetivo:** permitir volver a un estado conocido y funcional si una fase de la migración falla, sin perder datos ni dejar el perfil administrativo en un estado inseguro o inaccesible.

## 1. Principios

1. **Respaldo antes de tocar:** ninguna fase comienza sin respaldo verificado.
2. **Instalación paralela:** la versión nueva no reemplaza a la anterior hasta la aceptación.
3. **Cambios pequeños:** una fase, una variable o un grupo de ACL por vez.
4. **Rollback probado:** se restaura una muestra en una ubicación aislada antes de confiar en el respaldo.
5. **Sin restablecimientos masivos:** no se usa `icacls /reset`; se restaura de forma selectiva.
6. **Detenerse ante duda:** si una prueba crítica falla, no se continúa a la fase siguiente.

## 2. Inventario de respaldo

| Elemento | Método propuesto | Ubicación sugerida | Privilegio |
|---|---|---|---|
| ACL de `C:\Users\User` | `icacls /save` y `Get-Acl` a XML/CLIXML; SDDL | `<BACKUP>\acl\user` | Administrador |
| Propietario de `C:\Users\User` | `Get-Acl` y salida de `icacls` | `<BACKUP>\acl\user` | Administrador |
| ACL de `C:\php` y `C:\composer` | Igual que el anterior | `<BACKUP>\acl\tools` | Administrador |
| ACL de `C:\Program Files\Herd` | Igual que el anterior | `<BACKUP>\acl\herd` | Administrador |
| PATH de máquina | Exportar valor y clave `HKLM\SYSTEM\CurrentControlSet\Control\Session Manager\Environment` | `<BACKUP>\env\machine` | Administrador |
| PATH de usuario | Exportar valor y clave `HKCU\Environment` | `<BACKUP>\env\user` | Usuario |
| `NVM_HOME`, `NVM_SYMLINK`, `PHP`, `COMPOSER_HOME` | Exportar valores efectivos y de registro | `<BACKUP>\env` | Administrador/usuario |
| Versiones actuales | `php -v`, `php-cgi -v`, `composer --version`, `node -v`, `npm -v`, `nvm version` | `<BACKUP>\baseline` | Usuario |
| Resolución de comandos | `where php`, `where composer`, `where node`, `where nvm`, `where npm` | `<BACKUP>\baseline` | Usuario |
| Herd | Copia de `C:\Users\desoft\.config\herd` y `C:\Users\desoft\AppData\Roaming\Herd` | `<BACKUP>\herd` | Usuario; cifrado |
| Composer | `COMPOSER_HOME`, configuración y lista global; `auth.json` cifrado | `<BACKUP>\composer` | Usuario; cifrado |
| npm global | Lista `npm ls -g --depth=0`; copia de `%APPDATA%\npm` si es necesario | `<BACKUP>\npm` | Usuario |
| NVM | `settings.txt`, lista de versiones y configuración | `<BACKUP>\nvm` | Usuario |
| Proyecto | Estado Git y copia del workspace | `<BACKUP>\project` | Usuario |
| Perfil `User` | Respaldo selectivo cifrado; sin inspeccionar secretos | `<BACKUP>\user-profile` | Administrador |
| Tareas programadas | Exportar XML, en especial `SoftLanding` | `<BACKUP>\tasks` | Administrador |
| Servicios | `sc query` y configuración relevante | `<BACKUP>\services` | Administrador |
| Punto de restauración | Punto del sistema | Sistema | Administrador |

`<BACKUP>` debe ser una ruta cifrada y con ACL restringida, preferentemente fuera del perfil de `desoft` o en una unidad externa. No se debe crear ni usar en esta etapa.

## 3. Disparadores de rollback

Se detiene la fase y se evalúa rollback cuando ocurre cualquiera de estos casos:

- `php`, `composer`, `node`, `npm` o `nvm` dejan de resolver o fallan en una prueba mínima.
- Composer no puede ejecutar con el PHP seleccionado o el proyecto de prueba falla por el cambio.
- Herd web deja de servir sitios o cambia de PHP sin autorización.
- Aparece una referencia activa a `C:\Users\User` que no puede eliminarse de forma controlada.
- La ACL de `C:\Users\User` queda sin acceso para `User`, SYSTEM o Administradores.
- `User` no puede iniciar sesión o su perfil no carga, según verificación del propietario.
- Se detecta pérdida de datos, exposición de secretos o modificación no autorizada.
- Una tarea o servicio crítico deja de funcionar.
- El respaldo no puede restaurarse en la prueba de muestra.

## 4. Orden de rollback

El rollback se aplica en orden inverso a la ejecución:

1. Fase 9 — restaurar datos/herramientas archivadas.
2. Fase 8 — reactivar `User` y restaurar tareas/configuraciones.
3. Fase 7 — restaurar ACL y propietario de `C:\Users\User`.
4. Fase 6 — repetir validación funcional.
5. Fase 5 — restaurar PATH y variables de máquina/usuario.
6. Fase 4 — restaurar NVM, `NVM_HOME`, `NVM_SYMLINK`, Node y paquetes globales.
7. Fase 3 — restaurar Composer anterior y su lanzador.
8. Fase 2 — volver a PHP 8.5.12 o 8.4.27; no a `C:\php` 8.3.33 ni a 8.4.23.
9. Fase 1 — usar el punto de restauración o el respaldo si el estado no es recuperable.
10. Fase 0 — cancelar la ejecución y documentar.

No es necesario ejecutar todos los pasos si la falla es localizada; se aplica el subconjunto correspondiente.

## 5. Rollback por fase

### Fase 2 — PHP CLI y PHP web

- Retirar del PATH las rutas nuevas si ya se agregaron.
- Dejar de usar `C:\Program Files\PHP\8.5`; no es necesario borrarlo de inmediato.
- **No restaurar 8.4.23 ni 8.3.33**: están afectados por php2shell. El rollback seguro es 8.5.12 o, como mínimo, 8.4.27.
- Restaurar variables `PHPRC`/`PHP` si se modificaron.
- Si la actualización del PHP web de Herd falla, volver a 8.4.27, no a 8.4.23; si no hay 8.4.27 disponible, aislar Herd y escalar.
- Verificar `php -v` y `php-cgi -v` de los binarios reales.

### Fase 3 — Composer

- Restaurar el `composer.bat` anterior o el de `C:\composer`.
- Restaurar `COMPOSER_HOME` y la caché si se cambiaron.
- Verificar `composer --version` con el PHP anterior.
- Conservar el Composer nuevo sin usar hasta el análisis.
- Volver a 2.10.2 solo como puente temporal y con los riesgos de `GHSA-rvx4`, `GHSA-c968` y `GHSA-fm2w` documentados; no es un estado final aceptable.

### Fase 4 — Node/NVM/npm

- Restaurar `NVM_HOME` y `NVM_SYMLINK` anteriores.
- Restaurar el PATH de usuario.
- Restaurar `%APPDATA%\npm` y la lista de paquetes globales.
- Verificar `node -v`, `npm -v`, `nvm version`, `nvm current` y una herramienta global.
- Si el enlace simbólico quedó roto, recrearlo solo con autorización.
- Si el NVM de Herd falla, usar Node 24.22.2 fijo como fallback y no instalar un segundo NVM.

### Fase 4.1 — Herd

- Restaurar la configuración de Herd desde `<BACKUP>\herd`.
- Restaurar la versión 1.29.0 si la actualización a 2.1.1 falló.
- Verificar PHP web 8.4.27+, servicios y sitios locales.
- No restaurar PHP 8.4.23; si el respaldo solo contiene esa versión, aislar Herd y escalar.

### Fase 5 — PATH y variables

- Restaurar el PATH de máquina y usuario desde el respaldo.
- Restaurar claves `HKLM\...\Environment` y `HKCU\Environment` si se exportaron.
- Abrir una consola nueva; no confiar en la sesión actual.
- Verificar `where` para todas las herramientas y confirmar que no quedan rutas de `C:\Users\User`.

### Fase 7 — ACL de `C:\Users\User`

- Restaurar la ACL desde el archivo de respaldo con importación selectiva, no con restablecimiento masivo.
- Restaurar el propietario solo si se cambió; el plan no contempla cambiarlo.
- Verificar que SYSTEM, Administradores y `DESOFT\User` conservan FullControl.
- Verificar que `desoft` recupera el acceso solo si era parte del estado original y si el rollback lo requiere.
- Confirmar que el perfil de `User` puede cargarse mediante verificación del propietario autorizado.
- Si el perfil queda inaccesible, restaurar los datos desde el respaldo antes de volver a aplicar ACL.

### Fase 8 — Cuenta administrativa

- Si `User` fue deshabilitada, reactivarla con elevación.
- Restaurar tareas `SoftLanding` y configuraciones exportadas.
- Restaurar derechos de inicio de sesión si se modificaron.
- Verificar que existe un administrador alternativo antes de cualquier nuevo intento.

### Fase 9 — Limpieza

- Restaurar los datos archivados desde el respaldo cifrado.
- Restaurar configuraciones de Herd, NVM, Composer y npm si se archivaron.
- No eliminar el respaldo hasta que la aceptación final esté firmada.

## 6. Verificación posterior al rollback

| Prueba | Resultado esperado |
|---|---|
| `where php`; `php -v` | Resuelve una versión corregida: 8.5.12+ o 8.4.27+; nunca 8.4.23/8.3.33. |
| `where composer`; `composer --version` | Composer 2.11.1 funciona con PHP 8.5.12; si se usó 2.10.2, el riesgo está documentado. |
| `node -v`; `npm -v`; `nvm version`; `nvm current` | Node 24.22.2, un solo NVM de Herd, npm funcional. |
| Herd web | Sitios locales operativos; PHP web 8.4.27+; sin exposición externa. |
| `icacls C:\Users\User` | ACL restaurada; `User`/SYSTEM/Administradores conservan acceso. |
| Inicio de sesión de `User` | Verificado manualmente por el propietario, sin credenciales de este equipo. |
| PATH | Sin rutas nuevas no deseadas; sin pérdida de entradas originales. |
| Datos | Proyecto, configuraciones y paquetes globales presentes. |

## 7. Comunicación y escalamiento

- Registrar hora, fase, cambio, síntoma, evidencia y acción tomada.
- Notificar al arquitecto y al responsable de la cuenta administrativa.
- Si hay exposición de secretos, revocar/rotar credenciales y tratarlo como incidente.
- Si el rollback no restaura el servicio, usar el punto de restauración y escalar a soporte de infraestructura.
- No improvisar cambios de ACL, contraseñas o eliminación de perfiles durante un rollback.

## 8. Prueba del plan

Antes de ejecutar la migración se debe hacer una prueba de mesa y, si se autoriza, una restauración de muestra en una carpeta aislada. La prueba no debe modificar el entorno real.

## 9. Declaración de no ejecución

Este documento es de planificación. No se han modificado ACL, propietarios, cuentas, contraseñas, PATH, variables, archivos, servicios, tareas ni registro. La ejecución requiere autorización expresa.
