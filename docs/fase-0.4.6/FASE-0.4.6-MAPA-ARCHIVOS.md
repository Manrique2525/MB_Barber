# Fase 0.4.6 - Mapa de archivos

- Fecha: 2026-11-13
- Estado: **verificación de solo lectura.**
- Alcance: paquete oficial PHP 8.4.27-1, runtime activo, respaldo 0.4.4 y destinos del rollback.
- Regla: ningún archivo activo fue modificado.

## 1. Resumen de conteos

| Conjunto | Archivos | Bytes |
|---|---:|---:|
| Paquete oficial extraído | 79 | 96.050.460 |
| Exclusiones no funcionales | 5 | No se instalan |
| Archivos funcionales del paquete | 74 | |
| `php.ini` preservado | 1 | 71.294 |
| Runtime activo | **75** | **93.702.481** |
| Respaldo 0.4.4 | **91** | **96.941.967** |

La regla correcta es:

```text
74 archivos funcionales del ZIP + php.ini preservado = 75 archivos activos
```

No es correcto decir 75 archivos del ZIP ni 76 activos.

## 2. Archivos excluidos del paquete

| Archivo | Motivo |
|---|---|
| `php.ini-development` | Plantilla, no configuración activa |
| `php.ini-production` | Plantilla, no configuración activa |
| `extras\sbom\php.cdx.json` | SBOM CycloneDX, no funcional |
| `extras\sbom\php.openvex.json` | OpenVEX, no funcional |
| `extras\sbom\php.spdx.json` | SBOM SPDX, no funcional |

El `php.ini` activo no viene en el ZIP. Se copia desde el runtime actual y se preserva con hash.

## 3. Comparación activo contra oficial

| Dato | Valor |
|---|---:|
| Archivos activos | 75 |
| Archivos oficiales | 79 |
| Archivos comunes | 74 |
| Hashes idénticos | 4 |
| Hashes diferentes | 70 |
| Solo en activo | `php.ini` |
| Solo en oficial | 3 SBOM + 2 plantillas `php.ini-*` |

Archivos idénticos entre activo y oficial:

- `extras\ssl\openssl.cnf`
- `README.md`
- `phar.phar.bat`
- `license.txt`

Los 70 archivos distintos incluyen binarios, DLL de la raíz, extensiones `ext\*.dll` y `extras\ssl\legacy.dll`. Por eso no es suficiente reemplazar `php-cgi.exe`, `php.exe` y `php8.dll`: el runtime debe tratarse como una unidad.

## 4. Hashes oficiales críticos

| Archivo | SHA-256 |
|---|---|
| `php-cgi.exe` | `2ABF2039D2327D8F564CD29735E02F64DFDE8B44645E1EB888F4054D0C96B393` |
| `php.exe` | `69F59F1E561C24C5204800AD8ECC1585D79DFA03D07A644D66F4241C86B5991E` |
| `php8.dll` | `D3AB8A382818C1D937E8D88464BDA8C031AA73179AE092BA8A660F1C8FF87661` |
| `brotlidec.dll` | `3FF248840797380F91573C26F072B1173DE3AC29BC2565C96B73C68C8D9D386F` |
| `brotlicommon.dll` | `F9B7155A0A965FE6E07AA32034329F25ABDFCD420F61ACB2361609794665293F` |
| `ext\php_curl.dll` | `FDC46C9A488143A72BE0AFC775ADBC6E98EC324202F2BBFE2DD384D46283FF8B` |
| `ext\php_opcache.dll` | `3DD1ACAC4ED8CACAE318729EA7B19138775F6E058052CD3D1CA6EEE191ED3C41` |

Hashes activos críticos:

| Archivo | SHA-256 |
|---|---|
| `php-cgi.exe` | `16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909` |
| `php.exe` | `E36A102C5A7057A5A1832A418868D211EE5E8C2A02C8C23D888A2A089DDEDD84` |
| `php8.dll` | `ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671` |
| `php.ini` | `ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C` |
| `php.json` | `6EDFECFAFB784AF181920CB6CD26C50EBFB0ED894770CE2EB4F97D75A4360DF8` |

## 5. Paquete y extracción

| Dato | Valor |
|---|---|
| ZIP | `C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-nts-Win32-vs17-x64.zip` |
| SHA-256 ZIP | `DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7` |
| Tamaño ZIP | 35.296.081 bytes |
| Extracción auditada | `C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-fase044` |
| Archivos extraídos | 79 |
| Bytes extraídos | 96.050.460 |
| Versión `php-cgi -v` | PHP 8.4.27 `cgi-fcgi`, NTS x64 |
| Brotli | 1.2.1 |
| SBOM | CycloneDX y SPDX con `brotli@1.2.1` |

El paquete oficial no está firmado con Authenticode. La verificación se basa en SHA-256, SBOM y origen. Es una observación, no un fallo de integridad del ZIP.

## 6. Respaldo y mapa de restauración

| Dato | Valor |
|---|---|
| Ruta | `C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726` |
| Archivos de payload | 91 |
| Bytes de payload | 96.941.967 |
| Filas `manifest-sha256.csv` | 91 |
| Filas `restore-map.csv` | 91 |
| Hash del manifiesto | `D522D60DF57C96DDDE9DCB3BEA09A9E8FF188E580C2DB20428C11504237A8B06` |
| Payload en solo lectura | 91/91 |
| Errores de payload | 0 |
| Destinos activos con hash distinto | 0 |
| Destinos activos faltantes | 0 |

Cabeceras verificadas:

```text
manifest-sha256.csv: RelativePath,Length,LastWriteTimeUtc,SHA256
restore-map.csv:    BackupRelative,RestoreTarget,Group
```

Grupos reales del mapa:

| Grupo | Archivos | Destino |
|---|---:|---|
| `runtime` | 75 | `C:\Users\desoft\.config\herd\bin\php84` |
| `config` | 12 | `C:\Users\desoft\.config\herd\config` |
| `external` | 3 | `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin` |
| `auxiliary` | 1 | `C:\Users\desoft\.config\herd\openssl.cnf` |
| **Total** | **91** | |

No usar `external-deps` como nombre de grupo. `external-deps` es el directorio del payload; el grupo es `external`.

## 7. DLL externas, CA y componentes de Herd

| Componente | SHA-256 |
|---|---|
| `php_herd-8.4.dll` | `B919AFAC7537DBDF1DBB0F9C290A3B34C2D650E3662FEAE45178E55EB6B4B1BB` |
| `php_redis-8.4.dll` | `E571ABBB5AB59B1548484DB771E1515B06A8B9214D1768DC0962A358B02A8DC6` |
| `php_mongodb-8.4.dll` | `92EEF458F3614139E7A9D697F8B0AF0E5E3191AD6B35691EB43DF19EEFCDDC5` |
| CA `cacert.pem` | `EB09DE8CF63229D1FFAA84B6C28A4A8B7801EECD88F8C28C1A0C3DF3A02919E4` |
| Nginx 1.25.2 | `F0A8678F90E449C72BAED65713D1E52308F6490ACCBA69BD948F28D13965E963` |
| Herd 1.29.0 | `BD3FBDE4D70CB8A51B1F5AD6A4C61E89D532A9C526D412BB0BEDC9969911DE9C` |

Las tres DLL externas no se copian al runtime ni se reemplazan en S0-B. `php.ini` las carga por ruta absoluta. R2 solo debe restaurarlas si su hash cambió, lo que requiere Administrador.

## 8. Archivos que deben preservarse

- `php.ini` actual, con hash `ED0FA920...BCE81C`.
- `extras\ssl\legacy.dll`.
- `extras\ssl\openssl.cnf`.
- Las tres DLL externas de Herd.
- `config.json`, `valet\config.json`, Nginx, CA, certificados y proyectos.
- El PHP del PATH (`C:\Users\User\...`) y `C:\php`.

`legacy.dll` y `openssl.cnf` **sí** forman parte de los 74 funcionales. No deben excluirse por ser de `extras`.

## 9. Conclusión

El mapa de archivos es correcto y está verificado. La única precisión que debe mantenerse en todos los documentos es:

```text
79 oficiales - 5 no funcionales = 74 funcionales
74 funcionales + php.ini preservado = 75 activos
```

El respaldo cubre 91 destinos, incluidos los 75 del runtime, 12 de configuración, 3 DLL externas y 1 auxiliar. El contenido coincide con la línea base; los atributos del backup son de solo lectura y deben gestionarse explícitamente en R2.
