# Fase 0.4 — Versión objetivo y verificación de Brotli

- Fecha: 2026-11-11
- Estado: **evidencia de solo lectura. No se instaló ni reemplazó nada.**
- Resultado: **la actualización nativa de Herd 1.29.0 no cumple Brotli 1.2.1.** El PHP oficial `8.4.27-1` sí cumple y es el único objetivo verificado para S0-B.

## 1. Requisito

S0 debe dejar el PHP web en una versión que cumpla, como mínimo:

1. PHP 8.4.27 con las correcciones de PHP2Shell.
2. Brotli 1.2.1, que corrige el CVE de Brotli documentado en Fase 0.3
   (`CVE-2026-111497`).
3. Compatibilidad con las extensiones Herd 8.4 y con el `php.ini` actual.
4. Verificación por SBOM y hashes de DLL, no solo por `php -v`.

## 2. Matriz de evidencia

| Artefacto | Versión PHP | Fecha de build | Brotli declarado | ¿Cumple? |
|---|---|---|---|---|
| Runtime web instalado | 8.4.23 | 2026-07-01 | No acreditado como 1.2.1 | No |
| Paquete nativo de Herd 1.29.0 | 8.4.27 | 2026-10-20 | **1.2.0** | **No** |
| PHP oficial Windows `8.4.27-1` | 8.4.27 | 2026-10-26 | **1.2.1** | **Sí** |
| Herd 8.5.12 | 8.5.12 | No evaluado | No evaluado | Fuera de S0 |

## 3. Paquete nativo de Herd

- URL: `https://download.herdphp.com/8.4/php84-win.zip`
- `Last-Modified`: `Wed, 21 Oct 2026 14:59:29 GMT`
- SHA-256 del ZIP: `93BD8A815A52156606FB906D0573437908C61F96E2CC52C03A51E36A41BF5236`
- `snapshot.txt`: `Version: 8.4.27`, build del 2026-10-20.
- No incluye un `php.ini` generado; solo `php.ini-development` y
  `php.ini-production`. El `php.ini` del runtime lo administra Herd.
- SBOM `php.cdx.json`: declara `pkg:php-windows-deps/brotli@1.2.0` y
  `pkg:generic/google-brotli@1.2.0`.
- No contiene ninguna referencia a `brotli@1.2.1`.

Hashes del paquete Herd:

| Archivo | SHA-256 |
|---|---|
| `php-cgi.exe` | `5DA4BDF2D54912B0E3E7CD525458EF09D8DE64FDC26AC1F765F79E715D003D20` |
| `php8.dll` | `8B8B1C4D535A28204D27C86652F923C4B69F3196580B43D02307FE7060954CAC` |
| `brotlidec.dll` | `D6AA2B6651696A66EF00E43921AA7629907CA4F2F1A35DEEFF25FF921BC2EEED` |
| `brotlicommon.dll` | `E9673FC05441471721EA7B441D364E0386408227FDD15F9B1C6D817556E53F7F` |

**Conclusión:** `herd php:update 8.4` instalaría PHP 8.4.27 con Brotli 1.2.0. Corrige PHP2Shell, pero no el requisito de Brotli 1.2.1. Por eso S0-A queda rechazado.

## 4. PHP oficial Windows `8.4.27-1`

- URL: `https://windows.php.net/downloads/releases/php-8.4.27-1-nts-Win32-vs17-x64.zip`
- `Content-Length`: 35.296.081 bytes
- `Last-Modified`: `Mon, 26 Oct 2026 13:06:17 GMT`
- SHA-256: `DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7`
- El hash coincide con `sha256sum.txt` oficial.
- `snapshot.txt`: `Version: 8.4.27`, build del 2026-10-26 09:56:21 UTC.
- El sufijo `-1` identifica la reconstrucción; `php -v` seguirá mostrando `8.4.27`.
- SBOM `php.cdx.json`: declara `pkg:php-windows-deps/brotli@1.2.1`,
  `pkg:vcpkg/brotli@1.2.1?triplet=x64-windows` y
  `pkg:generic/google-brotli@1.2.1`.
- El SBOM referencia el commit upstream `db24a98aed38a16de78cc05ca15cdd8dc2a0d92d`.

Hashes del paquete oficial:

| Archivo | SHA-256 |
|---|---|
| `php-cgi.exe` | `2ABF2039D2327D8F564CD29735E02F64DFDE8B44645E1EB888F4054D0C96B393` |
| `php.exe` | `69F59F1E561C24C5204800AD8ECC1585D79DFA03D07A644D66F4241C86B5991E` |
| `php8.dll` | `D3AB8A382818C1D937E8D88464BDA8C031AA73179AE092BA8A660F1C8FF87661` |
| `brotlidec.dll` | `3FF248840797380F91573C26F072B1173DE3AC29BC2565C96B73C68C8D9D386F` |
| `brotlicommon.dll` | `F9B7155A0A965FE6E07AA32034329F25ABDFCD420F61ACB2361609794665293F` |

## 5. Runtime actual 8.4.23

| Archivo | SHA-256 |
|---|---|
| `php-cgi.exe` | `16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909` |
| `php8.dll` | `ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671` |
| `brotlidec.dll` | `C78C4F70D5F4D3C0D09B0B8DFC258632250FB739879E79B095BA9BC5895FD5A3` |
| `brotlicommon.dll` | `4C912442C03DEA80DA2D19F80A33A90DD949CE5D52E6D74A079FEFA651D378CA` |

No hay SBOM local del runtime 8.4.23 que acredite Brotli 1.2.1. Los hashes actuales no coinciden con el paquete oficial `-1`.

## 6. Por qué `php -v` no es suficiente

`php -v` informa la versión de PHP, no la de la biblioteca Brotli enlazada. El rebuild `-1` conserva `PHP 8.4.27`; la diferencia está en las DLL y en el SBOM. La aceptación debe basarse en:

1. SHA-256 del ZIP oficial.
2. SBOM con `brotli@1.2.1`.
3. Hash de `brotlidec.dll` y `brotlicommon.dll` contra el paquete oficial.
4. Hash de `php-cgi.exe` y `php8.dll` contra el paquete oficial.

`php -m`, `php -i` y `curl_version()` pueden mostrar que hay soporte Brotli, pero no prueban la versión 1.2.1.

## 7. Procedimiento de verificación del paquete oficial

```powershell
$zip = 'C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-nts-Win32-vs17-x64.zip'
$stage = 'C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-check'

Invoke-WebRequest `
  -Uri 'https://windows.php.net/downloads/releases/php-8.4.27-1-nts-Win32-vs17-x64.zip' `
  -OutFile $zip -UseBasicParsing

Get-FileHash -Algorithm SHA256 -LiteralPath $zip
```

Resultado esperado:

```text
DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7
```

Extraer y verificar:

```powershell
New-Item -ItemType Directory -Path $stage -Force | Out-Null
Expand-Archive -LiteralPath $zip -DestinationPath $stage -Force

Get-FileHash -Algorithm SHA256 -LiteralPath `
  "$stage\php-cgi.exe", `
  "$stage\php.exe", `
  "$stage\php8.dll", `
  "$stage\brotlidec.dll", `
  "$stage\brotlicommon.dll"

Select-String -LiteralPath "$stage\extras\sbom\php.cdx.json" `
  -Pattern 'brotli@1\.2\.1'
```

Resultado esperado: al menos una referencia a `brotli@1.2.1` y ningún `brotli@1.2.0` en el SBOM del paquete oficial.

## 8. Decisión

- **S0-A (Herd nativo):** rechazado. Brotli 1.2.0.
- **S0-B (manual con oficial `8.4.27-1`):** único candidato verificado para Brotli 1.2.1, condicionado a autorización y rollback.
- **S0-C (diferir):** válido mientras no se autorice S0-B.

No se debe usar el paquete de Herd como sustituto del oficial si el requisito Brotli 1.2.1 es obligatorio.
