# Fase 0.4.3 — Integridad y procedencia del paquete

- Fecha: 2026-11-11
- Estado: **investigación read-only; no se instaló ni reemplazó ningún archivo.**
- Resultado: **G0 PASS CON OBSERVACIONES.**
- Paquete evaluado: PHP oficial `8.4.27-1`, NTS, Win32, Visual C++ 2022, x64.
- Este documento no autoriza S0-B ni el reemplazo del runtime.

## 1. Objetivo

Demostrar que el paquete oficial que se usaría en una eventual S0-B es el artefacto publicado por el proyecto PHP, que su contenido coincide con la procedencia declarada y que sus dependencias son compatibles con la arquitectura del runtime web actual.

La compuerta G0 de esta fase es **integridad y procedencia**. No es la compuerta de autorización de la fase 0.4.2.

## 2. Fuente oficial y correspondencia de hash

| Dato | Valor |
|---|---|
| Página oficial | `https://windows.php.net/downloads/releases/` |
| Archivo | `php-8.4.27-1-nts-Win32-vs17-x64.zip` |
| URL de descarga | `https://windows.php.net/downloads/releases/php-8.4.27-1-nts-Win32-vs17-x64.zip` |
| SHA-256 publicado | `dbae154a0a89791f36c3d48e68bae797878333e7d6cb5721e74617de59b63ab7` |
| SHA-256 local | `DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7` |
| Tamaño local | 35.296.081 bytes |
| Tamaño publicado | 33,66 MB |
| Resultado | **Coincide exactamente** |

El hash se contrastó contra dos fuentes oficiales:

1. `https://windows.php.net/downloads/releases/sha256sum.txt`, línea:

   ```text
   dbae154a0a89791f36c3d48e68bae797878333e7d6cb5721e74617de59b63ab7 *php-8.4.27-1-nts-Win32-vs17-x64.zip
   ```

2. `https://windows.php.net/downloads/releases/releases.json`, entrada `8.4` → `nts-vs17-x64`:

   ```json
   {
     "path": "php-8.4.27-1-nts-Win32-vs17-x64.zip",
     "size": "33.66MB",
     "sha256": "dbae154a0a89791f36c3d48e68bae797878333e7d6cb5721e74617de59b63ab7"
   }
   ```

No se volvió a descargar el ZIP para esta fase. Se reutilizó el artefacto ya almacenado y se rehash-eó de forma local.

## 3. Identidad del binario

| Propiedad | Valor oficial |
|---|---|
| PHP | `8.4.27` |
| SAPI | `cgi-fcgi` para `php-cgi.exe`; `cli` para `php.exe` |
| Thread Safety | `disabled` (NTS) |
| Arquitectura | x64 |
| Compilador | Visual C++ 2022 |
| PHP API | `20240924` |
| PHP Extension | `20240924` |
| Zend Extension | `420240924` |
| Zend Extension Build | `API420240924,NTS,VS17` |
| PHP Extension Build | `API20240924,NTS,VS17` |
| Fecha de compilación | 2026-10-26 |
| Build de `php-cgi.exe` | `built: Oct 26 2026 09:50:21` |
| Build de `php.exe` | `built: Oct 26 2026 09:50:21` |

La compilación NTS es obligatoria para que el paquete sea compatible con el modelo de ejecución de PHP-CGI de Herd. El paquete TS no es equivalente y no debe usarse.

## 4. SBOM y Brotli

El ZIP oficial contiene:

```text
extras/sbom/php.cdx.json
extras/sbom/php.spdx.json
extras/sbom/php.openvex.json
```

Resultados:

| Comprobación | Resultado |
|---|---|
| CycloneDX declara `google/brotli@1.2.1` | **PASS** |
| CycloneDX declara `vcpkg/brotli@1.2.1` | **PASS** |
| SPDX declara `brotli@1.2.1` | **PASS** |
| Menciones de `brotli@1.2.0` en los SBOM | **0** |
| `php.cdx.json` incluye referencia `pkg:generic/google-brotli@1.2.1` | **PASS** |
| `php.cdx.json` incluye referencia `pkg:vcpkg/brotli@1.2.1?triplet=x64-windows` | **PASS** |

Esto corrige la dependencia afectada por CVE-2026-111497, que afecta a Brotli `1.0.3`–`1.2.0` y se corrige en `1.2.1`.

El paquete Herd `php84-win.zip` no es equivalente: contiene PHP 8.4.27 con Brotli `1.2.0`. Por eso no sirve para S0-B.

## 5. Hashes de los archivos críticos

### 5.1 Paquete oficial

| Archivo | SHA-256 |
|---|---|
| `php-cgi.exe` | `2ABF2039D2327D8F564CD29735E02F64DFDE8B44645E1EB888F4054D0C96B393` |
| `php.exe` | `69F59F1E561C24C5204800AD8ECC1585D79DFA03D07A644D66F4241C86B5991E` |
| `php8.dll` | `D3AB8A382818C1D937E8D88464BDA8C031AA73179AE092BA8A660F1C8FF87661` |
| `brotlidec.dll` | `3FF248840797380F91573C26F072B1173DE3AC29BC2565C96B73C68C8D9D386F` |
| `brotlicommon.dll` | `F9B7155A0A965FE6E07AA32034329F25ABDFCD420F61ACB2361609794665293F` |

### 5.2 Runtime actual, solo como línea base

El runtime instalado sigue siendo PHP `8.4.23`. No debe confundirse con el paquete oficial:

| Archivo | SHA-256 actual |
|---|---|
| `php-cgi.exe` | `16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909` |
| `php.exe` | `E36A102C5A7057A5A1832A418868D211EE5E8C2A02C8C23D888A2A089DDEDD84` |
| `php8.dll` | `ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671` |
| `brotlidec.dll` | `C78C4F70D5F4D3C0D09B0B8DFC258632250FB739879E79B095BA9BC5895FD5A3` |
| `brotlicommon.dll` | `4C912442C03DEA80DA2D19F80A33A90DD949CE5D52E6D74A079FEFA651D378CA` |

Los hashes actuales son diferentes porque la versión instalada es 8.4.23 y su Brotli es 1.2.0. La diferencia es esperada; no es un fallo del paquete oficial.

## 6. Dependencias PE

Se inspeccionaron las importaciones PE del paquete oficial:

| Archivo | Dependencias relevantes |
|---|---|
| `php-cgi.exe` | `php8.dll`, `WS2_32.dll`, `KERNEL32.dll`, `ADVAPI32.dll`, `VCRUNTIME140.dll`, CRT de Windows |
| `php8.dll` | DLL del sistema (`IPHLPAPI`, `WS2_32`, `CRYPT32`, `KERNEL32`, `ole32`, `ADVAPI32`, `DNSAPI`, `bcrypt`), `VCRUNTIME140.dll`, CRT |
| `ext\php_curl.dll` | `php8.dll`, `libcrypto-3-x64.dll`, `libssl-3-x64.dll`, `libssh2.dll`, `nghttp2.dll`, `brotlidec.dll`, DLL del sistema |
| `ext\php_openssl.dll` | `php8.dll`, `libcrypto-3-x64.dll`, `libssl-3-x64.dll`, `CRYPT32.dll` |
| `brotlidec.dll` | `brotlicommon.dll`, `VCRUNTIME140.dll`, CRT |
| `brotlicommon.dll` | `VCRUNTIME140.dll`, CRT |

La cadena `php_curl.dll` → `brotlidec.dll` → `brotlicommon.dll` es la que materializa el uso de Brotli 1.2.1 en cURL.

Las dependencias observadas coinciden con la arquitectura x64 y con el runtime actual. No se encontraron DLL de PHP inesperadas ni dependencias de una instalación TS.

## 7. Extensiones externas de Herd

El paquete oficial no incluye las extensiones propietarias o empaquetadas por Herd:

```text
C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpredis\php_redis-8.4.dll
C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpmongodb\php_mongodb-8.4.dll
C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpherd\php_herd-8.4.dll
```

Hashes de línea base:

| Extensión | SHA-256 |
|---|---|
| `php_redis-8.4.dll` | `E571ABBB5AB59B1548484DB771E1515B06A8B9214D1768DC0962A358B02A8DC6` |
| `php_mongodb-8.4.dll` | `92EEF458F3614139E7A9D697F8B0AF0E5E3191AD6B35691EB43DF19EE8FCDDC5` |
| `php_herd-8.4.dll` | `B919AFAC7537DBDF1DBB0F9C290A3B34C2D650E3662FEAE45178E55EB6B4B1BB` |

Estas DLL no forman parte del ZIP oficial y no serán sustituidas por S0-B. Su procedencia es el paquete de Herd, no el proyecto PHP. La validación realizada demuestra que cargan correctamente bajo el PHP oficial 8.4.27 NTS x64, pero su cadena de suministro queda fuera de la verificación oficial.

## 8. Firma Authenticode

| Archivo | Resultado |
|---|---|
| `php-cgi.exe` oficial | `NotSigned` |
| `php8.dll` oficial | `NotSigned` |
| `brotlidec.dll` oficial | `NotSigned` |
| `brotlicommon.dll` oficial | `NotSigned` |
| Los mismos archivos del runtime actual | `NotSigned` |

Los binarios de PHP para Windows no están firmados con Authenticode en este artefacto. La procedencia se sostiene por:

1. HTTPS y dominio oficial.
2. Hash publicado en `sha256sum.txt` y `releases.json`.
3. SBOM oficial.
4. Coincidencia de hashes internos y dependencias PE.

No se debe presentar la firma Authenticode como control disponible. Es una observación de riesgo residual, no una regresión de S0-B.

## 9. Prueba de ejecución del paquete oficial

El paquete se ejecutó en staging y en un Nginx aislado, sin tocar el runtime activo:

| Comprobación | Resultado |
|---|---|
| `php-cgi -v` | `PHP 8.4.27 (cgi-fcgi) ... (NTS Visual C++ 2022 x64)` |
| `php.exe -v` | `PHP 8.4.27 (cli) ... (NTS Visual C++ 2022 x64)` |
| cURL | `8.23.0` |
| Brotli | `brotli/1.2.1` |
| Brotli feature | `yes` |
| OpenSSL | `OpenSSL 3.0.22` |
| OPcache | Cargado |
| `ffi` | Cargado |
| `redis`, `mongodb`, `herd` | Cargados desde las DLL externas de Herd |
| HTTPS con CA de Herd | HTTP 200; `ssl_verify_result=0` |

La prueba HTTPS se hizo contra `https://windows.php.net/`, con verificación de certificado activada y el `cacert.pem` de Herd.

## 10. Observaciones de G0

1. **Paquete correcto:** hash, tamaño, SBOM y DLL coinciden con la publicación oficial.
2. **Brotli correcto:** 1.2.1, no 1.2.0.
3. **Arquitectura correcta:** NTS, x64, Visual C++ 2022, VS17.
4. **Dependencias compatibles:** `php-cgi` → `php8`; cURL → Brotli/OpenSSL/libssh2/nghttp2.
5. **Sin firma Authenticode:** riesgo de procedencia ya existente; se mitiga con hash publicado.
6. **Extensiones externas:** `php_redis`, `php_mongodb` y `php_herd` no son oficiales; se conservan desde Herd y se validó su carga.
7. **Hashes finales pendientes:** los hashes del runtime instalado solo se podrán declarar después de S0-B.
8. **`php.ini` vivo:** Herd puede regenerarlo; la prueba aislada usó un INI clonado, no el archivo vivo.

## 11. Decisión

| Pregunta | Respuesta |
|---|---|
| ¿El ZIP es el oficial? | **Sí; hash publicado coincide** |
| ¿El SBOM declara Brotli 1.2.1? | **Sí** |
| ¿Los binarios críticos coinciden con el ZIP? | **Sí** |
| ¿La arquitectura es la requerida? | **Sí; NTS x64 VS17** |
| ¿Las dependencias PE son coherentes? | **Sí** |
| ¿Hay firma Authenticode? | **No; observación** |
| ¿Se puede cerrar G0? | **Sí, con observaciones** |
| ¿Autoriza esto S0-B? | **No** |

**G0: PASS CON OBSERVACIONES.** La integridad del paquete oficial está demostrada. La operación de reemplazo sigue sin autorización y sin ejecutar.
