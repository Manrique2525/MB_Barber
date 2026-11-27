# Fase 0.4.4 - Rollback en seco

- Fecha: 2026-11-12
- Estado: **rollback documentado y dry-run ejecutado; rollback activo NO ejecutado.**
- Resultado: **G2 PASS DRY-RUN.**
- Backup: `C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726`
- Este documento no autoriza detener Herd ni restaurar el runtime activo.

## 1. Objetivo

Validar que existe un backup restaurable y definir el orden, los comandos y las comprobaciones de un rollback futuro hacia PHP 8.4.23, sin reemplazar los archivos originales en esta fase.

## 2. Alcance realizado

| Actividad | Estado |
|---|---|
| Verificar manifiesto | **PASS** |
| Verificar estructura | **PASS** |
| Restaurar copia en staging aislado | **PASS** |
| Comprobar mapa de destinos | **PASS** |
| Comprobar riesgo de bloqueo | **PASS** |
| Simular orden y validaciones | **PASS** |
| Detener Herd | **NO EJECUTADO** |
| Reemplazar archivos activos | **NO EJECUTADO** |
| Rollback real | **NO EJECUTADO** |

## 3. Resultado del dry-run

| Dato | Valor |
|---|---|
| Staging | `C:\Users\desoft\AppData\Local\Temp\opencode\restore-dryrun-0.4.4-20261112-090726` |
| Archivos esperados | 91 |
| Archivos verificados | 91 |
| Bytes restaurados en staging | 96.941.967 |
| Errores | 0 |
| Resultado | **restauración del backup verificada en staging** |

Evidencias:

- `evidence\restore-dryrun-staging.txt`
- `evidence\rollback-dryrun-summary.txt`
- `evidence\rollback-dryrun-plan.txt`
- `restore-map.csv`

## 4. Bloqueos observados

La comprobación de acceso exclusivo de lectura no modificó archivos.

Estado relevante:

- `php-cgi.exe`, `php8.dll`, Brotli y las DLL `redis`, `mongodb` y `herd` están cargados en cinco procesos `php-cgi`.
- El proceso padre es `16984`; los hijos son temporales.
- Nginx mantiene su árbol de workers.
- No se intentó abrir para escritura, renombrar ni borrar ningún binario activo.

Conclusión:

> El reemplazo en caliente no se intentó. Windows puede impedir sobrescribir o renombrar binarios cargados. Un rollback real requiere detener Herd/PHP-CGI/Nginx con autorización expresa.

Evidencias:

- `evidence\lock-check.txt`
- `evidence\loaded-modules-check.txt`
- `evidence\processes-before.txt`

## 5. Orden planificado

Este orden está documentado, no ejecutado.

1. Obtener autorización escrita para detener Herd y reemplazar el runtime.
2. Registrar PIDs, puertos, hashes y estado HTTP actual.
3. Crear un snapshot pre-rollback independiente del runtime y la configuración activos.
4. Detener Herd desde su interfaz.
5. Confirmar que no queden procesos `php-cgi`, `nginx`, `Herd` ni `HerdHelper`.
6. Confirmar que los puertos 80, 9001 y 9084 estén libres.
7. Restaurar el runtime desde `runtime-php84` al directorio activo.
8. Restaurar `config` al directorio de configuración de Herd.
9. Restaurar las tres DLL externas a `C:\Program Files\Herd\...`.
10. Restaurar `openssl.cnf`.
11. Verificar 91/91 hashes contra `manifest-sha256.csv`.
12. Revisar atributos de solo lectura en los destinos.
13. Iniciar Herd.
14. Validar PHP 8.4.23, FastCGI, CA, Brotli, extensiones, HTTP y logs.
15. Validar Composer y PHP CLI.
16. Si falla cualquier validación, restaurar el snapshot pre-rollback y detenerse.

## 6. Comandos de referencia

Los siguientes comandos son parte del plan y **no fueron ejecutados** en esta fase.

### 6.1 Comprobaciones previas

```powershell
Get-Process php-cgi,nginx,Herd,HerdHelper -ErrorAction SilentlyContinue
Get-NetTCPConnection -State Listen |
  Where-Object { $_.LocalPort -in 80,9001,9084 }
```

### 6.2 Restauración planificada

```powershell
robocopy C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726\runtime-php84 C:\Users\desoft\.config\herd\bin\php84 /E /COPY:DAT /DCOPY:DAT /R:1 /W:1
robocopy C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726\config C:\Users\desoft\.config\herd\config /E /COPY:DAT /DCOPY:DAT /R:1 /W:1
```

No se debe usar `/MIR` sin una decisión explícita sobre archivos extraños.

### 6.3 DLL externas

```powershell
Copy-Item C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726\external-deps\phpredis\php_redis-8.4.dll "C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpredis\"
Copy-Item C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726\external-deps\phpmongodb\php_mongodb-8.4.dll "C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpmongodb\"
Copy-Item C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726\external-deps\phpherd\php_herd-8.4.dll "C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpherd\"
Copy-Item C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726\auxiliary\openssl.cnf C:\Users\desoft\.config\herd\openssl.cnf
```

### 6.4 Verificación de hashes

```powershell
$manifest = Import-Csv C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726\manifest-sha256.csv
foreach ($m in $manifest) {
  $p = Join-Path C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726 $m.RelativePath
  (Get-FileHash -Algorithm SHA256 -LiteralPath $p).Hash -eq $m.SHA256
}
```

## 7. Validaciones posteriores al rollback

| Validación | Criterio |
|---|---|
| Archivos | 91/91 hashes |
| PHP web | 8.4.23, CGI/FastCGI, NTS x64 |
| INI | `C:\Users\desoft\.config\herd\bin\php84\php.ini` |
| Extensiones | herd, redis, mongodb, opcache |
| Brotli | 1.2.0 |
| CA | 121 certificados; HTTPS con `ssl_verify_result=0` |
| Nginx | 1.25.2 |
| HTTP raíz | 404 esperado sin sitio |
| Adminer | 200 en `database.herd.test` |
| Cabecera | `X-Powered-By: PHP/8.4.23` |
| Logs | Sin errores nuevos de FastCGI/PHP/Nginx |
| Composer | 2.10.2 |
| CLI | PHP 8.4.23 |
| Proyectos | Sin cambios |

## 8. Limitaciones

- No se probó un reemplazo real.
- No se midió RTO de rollback activo.
- No se probó la reacción de Herd ante un reemplazo de runtime.
- No se ejecutó S0-B.
- No se puede afirmar "rollback probado"; la afirmación correcta es "backup y restauración en staging verificados".

## 9. Conclusión

El backup es restaurable en staging y el procedimiento está documentado. El rollback activo requiere una autorización distinta y una ventana de mantenimiento.

**G2 queda PASS DRY-RUN, no PASS de rollback activo.**
