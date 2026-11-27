# Fase 0.4.4 - Integridad final

- Fecha: 2026-11-12
- Estado: **verificación final completada; entorno activo sin cambios.**
- Resultado: **G3 PASS.**
- Backup: `C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726`
- Este documento no autoriza S0-B.

## 1. Objetivo

Comprobar, después del backup y de las pruebas aisladas, que:

1. El backup sigue íntegro.
2. El runtime activo sigue siendo PHP 8.4.23.
3. Herd no se actualizó ni se reinició.
4. Composer y PHP CLI siguen funcionando.
5. No se modificaron proyectos, sitios, configuración ni servicios.
6. No se ejecutó un rollback real ni S0-B.

## 2. Backup

| Verificación | Resultado |
|---|---|
| Archivos del manifiesto | 91 |
| Archivos de payload | 91 |
| Bytes | 96.941.967 |
| Errores de hash del backup | 0 |
| Errores de copia | 0 |
| Archivos en solo lectura | 91/91 |
| SHA-256 del manifiesto | `D522D60DF57C96DDDE9DCB3BEA09A9E8FF188E580C2DB20428C11504237A8B06` |

Evidencia:

```text
evidence\final-integrity.txt
```

## 3. Activo vs backup

Se compararon los 91 destinos del mapa de restauración contra el manifiesto:

```text
RestoreMapRows=91
ActiveVsBackupErrors=0
```

Ningún archivo activo difiere del backup.

Evidencias:

```text
evidence\integrity-after-tests.txt
evidence\final-integrity.txt
```

## 4. Runtime web

| Dato | Valor |
|---|---|
| Versión | PHP 8.4.23 |
| SAPI | CGI/FastCGI |
| Thread Safety | NTS |
| Arquitectura | x64 |
| Compilador | Visual C++ 2022 |
| `php.ini` cargado | `C:\Users\desoft\.config\herd\bin\php84\php.ini` |
| `extension_dir` | `ext` |
| FastCGI | `127.0.0.1:9084` |
| Proceso padre | `php-cgi.exe` PID 16984 |

Hashes:

| Archivo | SHA-256 |
|---|---|
| `php-cgi.exe` | `16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909` |
| `php.exe` | `E36A102C5A7057A5A1832A418868D211EE5E8C2A02C8C23D888A2A089DDEDD84` |
| `php8.dll` | `ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671` |
| `php.ini` | `ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C` |
| `php.json` | `6EDFECFAFB784AF181920CB6CD26C50EBFB0ED894770CE2EB4F97D75A4360DF8` |
| `config.json` | `07F8CB39EF5E9F097E7AE75728D64A0CB51B03739C7A49689F589B1193FF592B` |
| `valet\config.json` | `FB46D82F6D86AE73DBE279D339FDAD7486DF2FCBB6979A666BF58A78ACF5167C` |
| `cacert.pem` | `EB09DE8CF63229D1FFAA84B6C28A4A8B7801EECD88F8C28C1A0C3DF3A02919E4` |

Metadata:

```json
{
  "installed_8.4": "8.4.23",
  "installed_internal_8.4": 23
}
```

Configuración:

```text
autoUpdate=False
activeVersion=8.4
apiPort=9001
basePhpPort=9000
```

## 5. Herd

| Dato | Valor |
|---|---|
| Versión | 1.29.0 |
| Hash de `Herd.exe` | `BD3FBDE4D70CB8A51B1F5AD6A4C61E89D532A9C526D412BB0BEDC9969911DE9C` |
| Cambio de versión | No |
| Reinicio | No |
| Procesos | Herd, HerdHelper y árbol Nginx activos |

El log principal muestra:

```text
[2026-11-12 09:09:14.315] [info] Update available for 8.4: true
```

Ese aviso no instaló ninguna actualización. `php.json` sigue en 8.4.23 / 23 y Herd sigue en 1.29.0.

El mismo log contiene un error previo de `LicenseManager` relacionado con `MachineGuid` a las 08:09, anterior a esta fase. No se modificó ni se intentó corregir.

## 6. Composer y CLI

| Elemento | Valor |
|---|---|
| Composer | 2.10.2 |
| PHP CLI efectivo | `C:\Users\User\.config\herd\bin\php84\php.exe` |
| Versión CLI | 8.4.23 |
| Hash CLI | `E36A102C5A7057A5A1832A418868D211EE5E8C2A02C8C23D888A2A089DDEDD84` |
| `composer.bat` | Sin cambios |
| `composer.phar` | Sin cambios |

Todos los hashes de CLI/Composer comparados contra la línea base resultaron `OK`.

## 7. Nginx

| Dato | Valor |
|---|---|
| Versión | 1.25.2 |
| Hash del binario | `F0A8678F90E449C72BAED65713D1E52308F6490ACCBA69BD948F28D13965E963` |
| Configuración activa | Sin cambios |
| `nginx-error.log` | 0 bytes |
| `fastcgi_keep_conn` | No configurado |

El hash del binario y los hashes de `nginx.conf`, `herd.conf`, `fastcgi_params`, `debug.conf` y `adminer.conf` coinciden con la línea base.

## 8. Puertos y servicios

| Puerto | Estado |
|---|---|
| 80 | Escuchando en Nginx de Herd |
| 9001 | Escuchando en Herd |
| 9084 | Escuchando en PHP-CGI activo |
| 8082 | Cerrado |
| 9086 | Cerrado |

No se detuvo, inició ni reinició ningún servicio de Herd.

## 9. HTTP activo

Raíz:

```http
HTTP/1.1 404 Not Found
Server: nginx/1.25.2
X-Powered-By: PHP/8.4.23
```

Adminer:

```http
HTTP/1.1 200 OK
Server: nginx/1.25.2
X-Powered-By: PHP/8.4.23
```

Resultado esperado: 404 en la raíz sin sitio y 200 en `database.herd.test`.

## 10. Sitios y proyectos

| Elemento | Valor |
|---|---|
| `C:\Users\desoft\Herd` | Vacío |
| Configuraciones de sitios en `config\valet\Nginx` | 0 |
| Dominios de proyecto | Ninguno |
| Adminer | `database.herd.test` |

No se crearon, modificaron ni eliminaron sitios o proyectos.

## 11. Logs

| Log | Resultado |
|---|---|
| `C:\Users\desoft\.config\herd\Log\nginx-error.log` | 0 bytes |
| Logs PHP de prueba | Sin errores |
| Logs Nginx de prueba | Sin `[error]`, `[crit]` ni `[alert]` |
| Log principal de Herd | Aviso de actualización; error previo de licencia |

No hay evidencia de errores nuevos causados por la fase.

## 12. Cambios prohibidos verificados

| Cambio | Estado |
|---|---|
| Reemplazo de PHP/DLL | **No realizado** |
| Modificación de `php.ini` | **No realizada** |
| Modificación de Nginx activo | **No realizada** |
| Actualización de Herd | **No realizada** |
| Detención/reinicio de Herd | **No realizada** |
| Cambio de PATH/ACL/firewall | **No realizado** |
| Cambio de servicios/cuentas | **No realizado** |
| Cambio de proyectos | **No realizado** |
| Rollback real | **No ejecutado** |
| S0-B | **No ejecutado** |

## 13. Conclusión

**G3 PASS.**

El backup está íntegro, el entorno activo coincide con la línea base, Herd/Composer/CLI/Nginx siguen intactos y las pruebas aisladas no dejaron procesos ni puertos abiertos.

La fase no autoriza S0-B.
