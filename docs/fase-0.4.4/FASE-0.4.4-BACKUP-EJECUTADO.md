# Fase 0.4.4 - Backup ejecutado

- Fecha: 2026-11-12
- Estado: **backup real ejecutado; runtime activo sin cambios.**
- Resultado: **G1 PASS.**
- Destino: `C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726`
- Este documento no autoriza el reemplazo del runtime ni S0-B.

## 1. Objetivo

Crear un respaldo completo, verificable y restaurable del PHP web activo, su configuración y las dependencias externas necesarias para volver a PHP 8.4.23 si una S0-B autorizada falla.

## 2. Condiciones respetadas

| Condición | Cumplimiento |
|---|---|
| Crear carpeta nueva | **Sí** |
| No sobrescribir backups | **Sí** |
| No detener Herd | **Sí** |
| No reiniciar PHP-CGI/Nginx | **Sí** |
| No modificar `php.ini` activo | **Sí** |
| No modificar configuración activa | **Sí** |
| No ejecutar rollback | **Sí** |
| No ejecutar S0-B | **Sí** |

La copia se hizo con Herd en ejecución y sin detener procesos. No se encontraron errores de lectura.

## 3. Destino y momento

| Dato | Valor |
|---|---|
| Raíz de backups | `C:\Users\desoft\Backups` |
| Carpeta de fase | `C:\Users\desoft\Backups\Herd\fase-0.4.4` |
| Carpeta del backup | `C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726` |
| Creación | 2026-11-12 09:07:26 -06:00 |
| Copia de payload | 2026-11-12 09:08:24 -09:09:12 |
| Verificación | 2026-11-12 09:09:30 |
| Espacio libre observado | aproximadamente 491 GB al inicio |

La carpeta no existía. Se creó una ruta nueva y vacía antes de copiar.

## 4. Contenido respaldado

### 4.1 Runtime PHP web

Origen:

```text
C:\Users\desoft\.config\herd\bin\php84
```

Destino:

```text
...\20261112-090726\runtime-php84
```

Resultado:

- 75 archivos.
- 93.702.481 bytes.
- Incluye `php-cgi.exe`, `php.exe`, `php8.dll`, `php.ini`, `ext\`, Brotli, dependencias y archivos auxiliares del runtime.

### 4.2 Configuración

Origen:

```text
C:\Users\desoft\.config\herd\config
```

Destino:

```text
...\20261112-090726\config
```

Resultado:

- 12 archivos.
- 205.776 bytes.
- Incluye `config.json`, `php.json`, `valet\config.json`, `nginx\`, `pro\nginx\` y `php\cacert.pem`.
- Se preservaron los directorios vacíos de certificados y proxies.

### 4.3 DLL externas de Herd

Origen:

```text
C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpredis\php_redis-8.4.dll
C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpmongodb\php_mongodb-8.4.dll
C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpherd\php_herd-8.4.dll
```

Destino:

```text
...\20261112-090726\external-deps\phpredis\
...\20261112-090726\external-deps\phpmongodb\
...\20261112-090726\external-deps\phpherd\
```

Resultado: 3 archivos.

### 4.4 Auxiliar

Se copió:

```text
C:\Users\desoft\.config\herd\openssl.cnf
```

Destino:

```text
...\20261112-090726\auxiliary\openssl.cnf
```

Resultado: 1 archivo.

## 5. Totales

| Grupo | Archivos | Nota |
|---|---:|---|
| Runtime | 75 | PHP 8.4.23 |
| Configuración | 12 | Herd/Nginx/PHP/Valet |
| DLL externas | 3 | redis, mongodb, herd |
| Auxiliar | 1 | openssl.cnf |
| **Total** | **91** | **96.941.967 bytes** |

## 6. Método de copia

Se usó `robocopy` con conservación de fechas y sin espejo destructivo:

```text
robocopy <origen> <destino> /E /COPY:DAT /DCOPY:DAT /R:1 /W:1 /NP
```

No se usó `/MIR`. No se borraron archivos ni se modificó el origen.

Códigos de salida:

| Copia | Código | Interpretación |
|---|---:|---|
| Runtime | 1 | Archivos copiados correctamente |
| Configuración | 1 | Archivos copiados correctamente |
| DLL externas | N/A | `Copy-Item` directo, sin error |
| Auxiliar | N/A | `Copy-Item` directo, sin error |

## 7. Exclusions deliberadas

No se incluyeron:

- Logs de Herd/Nginx/PHP.
- Archivos `.pid`, temporales o caché.
- `php84` de otras versiones.
- Herd app completa.
- Proyectos o sitios.
- `herd.sqlite`.
- Credenciales, sesiones o datos de aplicación.

La razón es mantener un backup mínimo del entorno web y evitar secretos o datos innecesarios.

## 8. Protección

Después de verificar hashes y fechas:

- Se marcaron los 91 archivos de payload como **solo lectura**.
- Los manifiestos y logs de evidencia permanecen editables para auditoría.
- El backup no se modificó después de la verificación.

Para una restauración real, la copia se leerá desde el backup y se escribirán los destinos; no es necesario cambiar el atributo de solo lectura del backup.

## 9. Archivos de control

| Archivo | Propósito |
|---|---|
| `manifest-sha256.csv` | SHA-256, tamaño y fecha de los 91 archivos |
| `verification-backup.txt` | Comparación origen vs copia |
| `backup-metadata.txt` | Resumen del backup |
| `restore-map.csv` | Mapa backup → destino activo |
| `robocopy-runtime.log` | Log de copia del runtime |
| `robocopy-config.log` | Log de copia de configuración |
| `evidence\` | Evidencia previa, dry-run, bloqueos, pruebas e integridad |

## 10. Resultado

**Backup creado y verificado.**

- 91 archivos.
- 96.941.967 bytes.
- 0 errores de hash.
- 0 errores de copia.
- 91/91 archivos protegidos con solo lectura.
- Runtime activo intacto.

No se ejecutó rollback ni S0-B.
