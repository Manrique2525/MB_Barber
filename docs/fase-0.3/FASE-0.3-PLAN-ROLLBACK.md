# Fase 0.3 — Plan de rollback

- Fecha: 2026-11-10
- Estado: **diseñado, no probado. No ejecutar sin autorización expresa.**
- Objetivo: restaurar el entorno si la remediación de PHP/Composer/Herd causa una regresión, sin dejar permanentemente una versión vulnerable.
- Condición: el rollback de cada componente debe ensayarse en seco y en carpeta temporal antes de tocar el entorno activo. La prueba completa se hará en la ventana autorizada.

## 1. Principios

1. El rollback es para recuperar servicio, no para volver al estado vulnerable.
2. La única versión PHP aceptable en un rollback es 8.5.12, 8.4.27 o 8.3.36.
3. Volver a 8.4.23/8.3.33 solo se permite como emergencia temporal, con exposición aislada y re-remediación inmediata.
4. No se eliminan backups ni evidencias hasta cerrar el incidente.
5. No se hace rollback de `composer.lock` ni del proyecto si no se modificaron.
6. Cada acción debe registrarse con hora, comando, resultado y hash cuando aplique.

## 2. Disparadores

| Disparador | Gravedad | Acción |
|---|---|---|
| Herd no inicia tras actualizar | Alta | Rollback de Herd/PHP |
| `php-cgi.exe` no arranca o Adminer devuelve 502 | Alta | Rollback de PHP o corregir extensión |
| Extensión requerida no existe para 8.5 | Media | Instalar build 8.5; si no existe, usar 8.4.27 |
| Proyecto falla solo en 8.5 | Media | Rollback a 8.4.27, no a 8.4.23 |
| Composer 2.11.2 falla en el proyecto | Media | Diagnosticar; no volver a 2.11.1 |
| Regresión de rendimiento | Baja | Medir y ajustar OPcache/JIT |
| Pérdida de configuración | Alta | Restaurar `php.ini`/config de Herd |
| Sospecha de compromiso | Crítica | Aislar, preservar evidencia, no “arreglar” con rollback |

## 3. Backups requeridos

Antes de ejecutar la remediación, S0 debe haber creado:

```text
C:\Users\desoft\php-backups\MB-Barber-Fase-0.3-<timestamp>\
├─ PATH-USER.txt
├─ PATH-MACHINE.txt
├─ hashes-antes.csv
├─ php-8.3.33\
├─ herd-php84-desoft\
├─ herd-config-desoft\
├─ composer-2.10.2.phar
├─ php-composer-2.10.2.phar
└─ herd-composer-2.10.1.phar
```

Además, conservar:

- Instalador firmado de Herd 1.29.0.
- Instalador firmado de Herd 2.1.1, solo si se autoriza su evaluación.
- ZIP oficial de PHP 8.5.12/8.4.27 y su hash.
- PHAR de Composer 2.11.2 y su hash.
- Copia del `php.ini` de cada instalación.
- Después de instalar PHP nuevo y antes de editar su `php.ini`: copia de `php85\php.ini`, `php85\brotlidec.dll` y `php85\brotlicommon.dll`.

## 3.1. Ensayo de rollback antes de la ventana

El rollback no se considera “probado” solo por estar documentado. Antes de modificar el entorno activo:

1. Restaurar una copia de `php.ini` en una carpeta temporal y comparar el hash con el backup.
2. Ejecutar el PHAR respaldado desde una ruta temporal:
   ```powershell
   & 'C:\Program Files\PHP\8.5.12\php.exe' "$dir\composer-2.10.2.phar" --version
   ```
3. Ejecutar el `php.exe` respaldado con `-v` desde su ruta de backup.
4. Verificar que las cadenas de PATH guardadas son válidas, sin aplicarlas.
5. Verificar que el instalador firmado de Herd 1.29.0 está disponible y que su hash coincide con el registro.
6. Registrar el resultado de cada ensayo.

Criterio de ensayo superado:

```text
[ ] La copia de php.ini restaurada coincide por hash
[ ] El PHAR de rollback ejecuta --version
[ ] El php.exe de rollback ejecuta -v
[ ] Las cadenas de PATH son válidas
[ ] El instalador de Herd de rollback está disponible y verificado
[ ] No se modificó el entorno activo durante el ensayo
```

Si el ensayo falla, no iniciar la remediación.

## 4. Matriz de decisión

| Situación | ¿Rollback? | Destino |
|---|---|---|
| Falta una extensión en 8.5 | No | Instalar extensión 8.5 o mantener 8.4.27 |
| Laravel 13 no funciona en 8.5 | Sí, selectivo | PHP 8.4.27 |
| Laravel 13 no funciona en 8.4.27 | Sí, selectivo | PHP 8.3.36 |
| Herd 2.1.1 falla | Sí | Herd 1.29.0 + PHP 8.4.27 |
| Composer 2.11.2 falla | No inmediato | Diagnosticar; como último recurso 2.10.2 temporal |
| Adminer falla | Sí, PHP | PHP 8.4.27 |
| `where php` apunta mal | No | Corregir PATH |
| DLL bloqueada | No | Cerrar procesos o reiniciar |
| 8.4.27 no está disponible en Herd | No | Usar paquete standalone o actualizar Herd |

## 5. Procedimiento A — Rollback de PHP web en Herd

Aplicable si 8.5.12 causa una regresión y 8.4.27 está disponible. Este procedimiento revierte el PHP web; no revierte el CLI ni Composer. Esos se tratan en los procedimientos C y D.

1. Cerrar Herd desde la bandeja.
2. Restaurar `php.ini` si se modificó:

```powershell
$dir = 'C:\Users\desoft\php-backups\MB-Barber-Fase-0.3-<timestamp>'
Copy-Item -LiteralPath "$dir\php85-php.ini" `
  -Destination 'C:\Users\desoft\.config\herd\bin\php85\php.ini' -Force
```

Si no existe respaldo de `php85`, restaurar el `php.ini` original de `php84` solo como referencia y ajustar rutas; no copiar DLL.

3. Activar 8.4.27:

```text
herd use 8.4
herd restart
```

4. Verificar:

```powershell
& 'C:\Users\desoft\.config\herd\bin\php84\php.exe' -v
& 'C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe' -v
Get-FileHash -Algorithm SHA256 -LiteralPath `
  'C:\Users\desoft\.config\herd\bin\php84\brotlidec.dll', `
  'C:\Users\desoft\.config\herd\bin\php84\brotlicommon.dll'
Get-CimInstance Win32_Process -Filter "Name='php-cgi.exe'" |
  Select-Object ProcessId,ExecutablePath
```

Los hashes de Brotli deben coincidir con el ZIP oficial `-1`. `php-cgi.exe -v` por sí solo no lo demuestra.

5. Si Herd solo tiene 8.4.23:
   - **No reactivar 8.4.23 como estado normal.**
   - Detener la exposición web de Herd o bloquear el puerto 80 local mientras se instala 8.4.27.
   - Instalar 8.4.27 con Herd o con el paquete oficial.
   - Reanudar solo con 8.4.27.

## 6. Procedimiento B — Rollback de Herd 2.1.1 a 1.29.0

Aplicable si la actualización de Herd rompe el entorno.

1. Cerrar Herd.
2. Respaldar configuración actual:

```powershell
Copy-Item -LiteralPath 'C:\Users\desoft\.config\herd\config' `
  -Destination 'C:\Users\desoft\php-backups\herd-config-2.1.1' -Recurse
```

3. Desinstalar Herd 2.1.1 desde “Aplicaciones instaladas”.
4. Reinstalar el instalador firmado de Herd 1.29.0.
5. Restaurar la configuración respaldada de 1.29.0:

```powershell
$dir = 'C:\Users\desoft\php-backups\MB-Barber-Fase-0.3-<timestamp>'
Copy-Item -Path "$dir\herd-config-desoft\*" `
  -Destination 'C:\Users\desoft\.config\herd\config' -Recurse -Force
```

6. Abrir Herd y verificar `activeVersion`, `apiPort`, TLD y paths.
7. Instalar/activar PHP 8.4.27.
8. `herd restart`.

No restaurar una configuración de 1.29.0 sobre 2.1.1 sin revisar compatibilidad; hacerlo solo durante el downgrade.

## 7. Procedimiento C — Rollback de PHP CLI y PATH

1. Restaurar PATH de usuario:

```powershell
$dir = 'C:\Users\desoft\php-backups\MB-Barber-Fase-0.3-<timestamp>'
$userPath = Get-Content "$dir\PATH-USER.txt" -Raw
[Environment]::SetEnvironmentVariable('Path', $userPath.Trim(), 'User')
```

2. Restaurar PATH de máquina solo con autorización administrativa:

```powershell
$machinePath = Get-Content "$dir\PATH-MACHINE.txt" -Raw
[Environment]::SetEnvironmentVariable('Path', $machinePath.Trim(), 'Machine')
```

3. Abrir una terminal nueva y verificar:

```powershell
where.exe php
php -v
php -m
```

4. Verificar Brotli del CLI contra el ZIP oficial:
```powershell
Get-FileHash -Algorithm SHA256 -LiteralPath `
  'C:\Program Files\PHP\8.5.12\brotlidec.dll', `
  'C:\Program Files\PHP\8.5.12\brotlicommon.dll'
```
5. Si el PATH restaurado apunta a 8.4.23/8.3.33, corregirlo de inmediato a 8.4.27/8.5.12. No dejar la ruta vulnerable por comodidad.

## 8. Procedimiento D — Rollback de Composer

1. Restaurar el PHAR respaldado:

```powershell
$dir = 'C:\Users\desoft\php-backups\MB-Barber-Fase-0.3-<timestamp>'
Copy-Item -LiteralPath "$dir\composer-2.10.2.phar" `
  -Destination 'C:\composer\composer.phar' -Force
```

2. Restaurar Herd:

```powershell
Copy-Item -LiteralPath "$dir\herd-composer-2.10.1.phar" `
  -Destination 'C:\Users\desoft\.config\herd\bin\composer.phar' -Force
```

3. Verificar:

```powershell
composer --version
composer diagnose
```

4. **No usar 2.10.2/2.10.1 como estado final.** Es una medida temporal:
   - No ejecutar Composer sobre locks/paquetes no confiables.
   - Re-remediar a 2.11.2 en cuanto se identifique la causa.
   - No volver a 2.11.1.

## 9. Procedimiento E — Restauración completa del entorno

Solo si nada de lo anterior funciona:

1. Cerrar Herd.
2. Restaurar `C:\Users\desoft\.config\herd\config` desde S0.
3. Restaurar `C:\Users\desoft\.config\herd\bin\php84` desde S0.
4. Restaurar `C:\php` desde S0.
5. Restaurar PATH de usuario y máquina.
6. Reinstalar Herd 1.29.0 si es necesario.
7. Verificar que el entorno arranca.
8. Aislar de inmediato la exposición web si el entorno restaurado usa 8.4.23/8.3.33.
9. Inmediatamente planificar la re-remediación; no dejar 8.4.23/8.3.33 expuesto.

## 10. Verificación posterior al rollback

```text
[ ] Herd inicia
[ ] Nginx escucha en 127.0.0.1:80
[ ] php-cgi responde en 127.0.0.1:9084
[ ] Adminer carga
[ ] php -v reporta una versión corregida
[ ] php-cgi -v reporta una versión corregida
[ ] Los DLL de Brotli coinciden con el ZIP oficial `-1`
[ ] where php resuelve a la ruta esperada
[ ] Composer funciona
[ ] No hay procesos usando rutas del perfil User
[ ] No se perdió configuración de Herd
[ ] No se modificó el proyecto ni composer.lock
```

## 11. Re-remediación

Después de un rollback:

1. Documentar la causa exacta.
2. Corregir la causa (extensión, `php.ini`, PATH, Herd, Composer).
3. Volver a aplicar el plan de remediación.
4. No cerrar el incidente hasta que PHP y Composer estén en versiones corregidas.
5. Si la causa es una extensión sin build 8.5, usar 8.4.27; no abandonar la remediación.

## 12. Tiempos y escalamiento

- Inicio de rollback: inmediato tras confirmar la regresión.
- Objetivo de restauración del servicio: 30 minutos.
- Máximo permitido con una versión vulnerable activa: 24 horas, con exposición restringida.
- Si hay sospecha de compromiso: no hacer rollback destructivo; aislar, preservar logs y escalar.

## 13. Evidencias a conservar

- `hashes-antes.csv` y hashes posteriores.
- Salida de `php -v`, `php-cgi -v`, `php -m`, `composer --version`.
- Logs de Herd/Nginx/PHP de la ventana.
- Capturas o texto de errores.
- PATH antes/después.
- Lista de archivos restaurados y sus hashes.
- Hora de cada acción.

## 14. Criterio de cierre

El rollback se considera cerrado cuando:

- El servicio funciona.
- La causa está identificada.
- Existe un plan de re-remediación con fecha.
- No se está usando 8.4.23/8.3.33 ni Composer 2.10.x como estado final.
- Las evidencias están guardadas y el usuario ha sido informado.
