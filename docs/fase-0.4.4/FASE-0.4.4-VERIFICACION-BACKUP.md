# Fase 0.4.4 - Verificación del backup

- Fecha: 2026-11-12
- Estado: **backup verificado; no se restauraron originales.**
- Resultado: **G1 PASS.**
- Backup: `C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726`
- Este documento no autoriza S0-B.

## 1. Objetivo

Demostrar que el backup real contiene los archivos necesarios, que cada copia coincide con el origen y que el conjunto puede restaurarse en un entorno aislado sin alterar el runtime activo.

## 2. Resumen de verificación

| Verificación | Resultado |
|---|---|
| Archivos del manifiesto | 91 |
| Archivos de payload | 91 |
| Hashes SHA-256 coincidentes | 91/91 |
| Tamaños coincidentes | 91/91 |
| Fechas `LastWriteTimeUtc` coincidentes | 91/91 |
| Errores de hash | 0 |
| Errores de copia | 0 |
| Archivos de payload en solo lectura | 91/91 |
| Restauración en staging | 91/91 |
| Activo vs backup después de pruebas | 0 diferencias |

## 3. Manifiesto

Archivo:

```text
C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726\manifest-sha256.csv
```

SHA-256 del manifiesto:

```text
D522D60DF57C96DDDE9DCB3BEA09A9E8FF188E580C2DB20428C11504237A8B06
```

Cada fila contiene:

- `RelativePath`
- `Length`
- `LastWriteTimeUtc`
- `SHA256`

## 4. Hashes críticos del backup

| Archivo relativo | Bytes | SHA-256 |
|---|---:|---|
| `runtime-php84\php-cgi.exe` | 107.008 | `16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909` |
| `runtime-php84\php.exe` | 183.296 | `E36A102C5A7057A5A1832A418868D211EE5E8C2A02C8C23D888A2A089DDEDD84` |
| `runtime-php84\php8.dll` | 11.275.264 | `ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671` |
| `runtime-php84\php.ini` | 71.294 | `ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C` |
| `runtime-php84\brotlidec.dll` | 92.160 | `C78C4F70D5F4D3C0D09B0B8DFC258632250FB739879E79B095BA9BC5895FD5A3` |
| `runtime-php84\brotlicommon.dll` | 188.416 | `4C912442C03DEA80DA2D19F80A33A90DD949CE5D52E6D74A079FEFA651D378CA` |
| `config\php.json` | 61 | `6EDFECFAFB784AF181920CB6CD26C50EBFB0ED894770CE2EB4F97D75A4360DF8` |
| `config\config.json` | 1.399 | `07F8CB39EF5E9F097E7AE75728D64A0CB51B03739C7A49689F589B1193FF592B` |
| `config\valet\config.json` | 134 | `FB46D82F6D86AE73DBE279D339FDAD7486DF2FCBB6979A666BF58A78ACF5167C` |
| `config\php\cacert.pem` | 192.419 | `EB09DE8CF63229D1FFAA84B6C28A4A8B7801EECD88F8C28C1A0C3DF3A02919E4` |
| `config\nginx\nginx.conf` | 6.398 | `0CDFFFD1A8BCE024E31D733C655E998DC611D60348FB01E308799395A72224F3` |
| `config\nginx\herd.conf` | 2.335 | `CB8CA6032A3988F701F9DE3B02E35017FFF54852B8727CE82EAB76E788B88636` |
| `config\nginx\fastcgi_params` | 938 | `88A66A0E40760B381A222209D22BE2379BAAD8B1D84A245829B14B048FC649A2` |
| `config\pro\nginx\debug.conf` | 1.142 | `F2F136704E25B5695CC11CCB67C2562E8F0C140312333260BE5D8E7568AA6F8A` |
| `config\pro\nginx\adminer.conf` | 801 | `A038159D27D76434C38ED91A3B12014883BAE892C21E32F230C075449DBB1736` |
| `external-deps\phpredis\php_redis-8.4.dll` | 696.320 | `E571ABBB5AB59B1548484DB771E1515B06A8B9214D1768DC0962A358B02A8DC6` |
| `external-deps\phpmongodb\php_mongodb-8.4.dll` | 2.320.896 | `92EEF458F3614139E7A9D697F8B0AF0E5E3191AD6B35691EB43DF19EE8FCDDC5` |
| `external-deps\phpherd\php_herd-8.4.dll` | 16.384 | `B919AFAC7537DBDF1DBB0F9C290A3B34C2D650E3662FEAE45178E55EB6B4B1BB` |
| `auxiliary\openssl.cnf` | 110 | `78F78561511F5C98CC256DE13F68D047543AEABFD3D6535E77B72F9D44E216F1` |

## 5. Verificación copia vs origen

Archivo:

```text
verification-backup.txt
```

La verificación comparó para cada archivo:

- Existencia en origen y backup.
- SHA-256 del origen.
- SHA-256 del backup.
- Tamaño.
- `LastWriteTimeUtc`.

Resultado:

```text
Todas las comparaciones OK
0 errores
```

No se registraron:

- `HASH_MISMATCH`
- `MISSING_SOURCE`
- `MISSING_BACKUP`
- `TIME_DIFF`

## 6. Restauración en staging

Para probar la restaurabilidad sin tocar producción, el payload se copió a:

```text
C:\Users\desoft\AppData\Local\Temp\opencode\restore-dryrun-0.4.4-20261112-090726
```

Resultado:

| Dato | Valor |
|---|---|
| Archivos esperados | 91 |
| Archivos verificados | 91 |
| Bytes | 96.941.967 |
| Errores | 0 |
| Resultado | **RESTAURACIÓN DEL BACKUP VERIFICADA EN STAGING** |

Evidencia:

```text
evidence\restore-dryrun-staging.txt
```

Esta prueba demuestra que el backup es restaurable, pero **no** que el rollback activo haya sido probado.

## 7. Mapa de restauración

Archivo:

```text
restore-map.csv
```

Contiene 91 filas:

| Grupo | Filas |
|---|---:|
| Runtime | 75 |
| Configuración | 12 |
| DLL externas | 3 |
| Auxiliar | 1 |

Cada fila define:

- Ruta relativa dentro del backup.
- Ruta destino en el entorno activo.
- Grupo.

## 8. Protección

Los 91 archivos de payload están marcados como solo lectura. Los archivos de control y evidencia no se marcaron para permitir auditoría.

## 9. Verificación posterior a las pruebas

Después de la prueba aislada se comparó el entorno activo contra el manifiesto:

```text
RestoreMapRows=91
ActiveVsBackupErrors=0
```

Evidencia:

```text
evidence\integrity-after-tests.txt
```

El runtime y la configuración activos siguen coincidiendo con el backup.

## 10. Conclusión

- Backup completo: **SÍ**.
- Backup verificado: **SÍ**.
- Restauración en staging: **SÍ**.
- Rollback activo probado: **NO**.
- S0-B ejecutado: **NO**.

La fase cumple G1. El rollback activo queda documentado y pendiente de autorización.
