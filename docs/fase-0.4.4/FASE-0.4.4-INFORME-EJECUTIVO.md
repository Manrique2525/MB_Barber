# Fase 0.4.4 - Informe ejecutivo

- Fecha: 2026-11-12
- Estado: **fase ejecutada; S0-B no ejecutado; runtime activo sin cambios.**
- Clasificación final: **LISTO CON OBSERVACIONES.**
- Condición: **no autoriza el reemplazo del runtime ni S0-B.**

## 1. Resumen

La Fase 0.4.4 ejecutó el respaldo real del runtime PHP web, verificó su integridad y restaurabilidad, validó un rollback en seco y repitió la prueba aislada de Nginx 1.25.2 con una copia independiente de PHP oficial 8.4.27-1.

Resultado:

- **G1 PASS.** Backup real creado y verificado: 91 archivos, 96.941.967 bytes, 91/91 SHA-256 coincidentes.
- **G2 PASS DRY-RUN.** Restauración del backup verificada en staging aislado; rollback activo no ejecutado ni probado.
- **G3 PASS.** Runtime, configuración, Herd, Composer y CLI sin cambios.
- **G4 PASS AISLADO.** Nginx 1.25.2 ejecutó PHP 8.4.27-1 por FastCGI con HTTP 200, TLS válido y extensiones Herd cargadas.
- **G4 HERD PENDIENTE.** La integración final dentro de Herd sigue reservada para una S0-B autorizada.

No se reemplazó PHP, no se modificó `php.ini`, no se tocó Nginx activo, no se detuvo Herd y no se ejecutó S0-B.

## 2. Resultados principales

| Área | Resultado | Evidencia |
|---|---|---|
| Backup | **PASS** | `C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726` |
| Manifiesto | **PASS** | 91/91 hashes; `manifest-sha256.csv` |
| Restauración staging | **PASS** | 91/91 archivos; 96.941.967 bytes |
| Rollback activo | **NO EJECUTADO** | Solo dry-run documental y staging |
| Prueba aislada | **PASS** | HTTP 200; `X-Powered-By: PHP/8.4.27` |
| TLS/CA | **PASS** | HTTP 200; `ssl_verify_result=0` |
| Brotli | **PASS** | `brotli/1.2.1` |
| Extensiones Herd | **PASS** | `herd`, `redis`, `mongodb`, `Zend OPcache` |
| Integridad final | **PASS** | Activo vs backup: 0 diferencias |
| S0-B | **NO EJECUTADO** | Fuera de alcance |

## 3. Backup real

| Dato | Valor |
|---|---|
| Destino | `C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726` |
| Fecha de creación | 2026-11-12 09:07-09:09 |
| Runtime | 75 archivos, 93.702.481 bytes |
| Configuración | 12 archivos, 205.776 bytes |
| DLL externas | 3 archivos |
| Auxiliar | `openssl.cnf` |
| Total | 91 archivos, 96.941.967 bytes |
| Errores de copia | 0 |
| Protección | 91/91 archivos de payload en solo lectura |
| Resultado | **VERIFICADO** |

El backup incluye `runtime-php84`, `config`, las DLL externas de Herd y `openssl.cnf`. No se incluyeron logs ni datos innecesarios.

## 4. Rollback en seco

Se validó:

- Integridad del manifiesto: 91/91.
- Restauración del backup en un staging aislado: 91/91.
- Mapa de restauración hacia el runtime, configuración, DLL externas y auxiliar.
- Riesgo de reemplazo: los binarios están cargados por cinco procesos `php-cgi`.

No se ejecutó ningún reemplazo sobre archivos activos. No se puede declarar "rollback activo probado"; el resultado correcto es **backup verificado + restauración en staging verificada + rollback activo documentado y no ejecutado**.

## 5. Prueba aislada

| Elemento | Valor |
|---|---|
| Paquete | `php-8.4.27-1-nts-Win32-vs17-x64.zip` |
| SHA-256 | `DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7` |
| Extracción | `C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-fase044` |
| Nginx | 1.25.2, mismo binario de Herd |
| HTTP | `127.0.0.1:8082` |
| FastCGI | `127.0.0.1:9086` |
| Resultado | **PASS** |
| Puertos al finalizar | 8082 y 9086 cerrados |

La prueba confirmó PHP 8.4.27 NTS x64, SAPI `cgi-fcgi`, cURL 8.23.0, Brotli 1.2.1, OpenSSL 3.0.22, CA de Herd, `herd` 1.0.0, `redis` 6.1.0, `mongodb` 1.21.2 y OPcache habilitado.

## 6. Observaciones

1. **Rollback activo no probado.** Solo se verificó la restauración en staging; el reemplazo real requiere detener Herd y autorización adicional.
2. **Binarios cargados.** Cinco procesos `php-cgi` mantienen `php8.dll`, Brotli y las DLL externas; no se intentó reemplazo en caliente.
3. **Firma Authenticode.** Los binarios oficiales y actuales figuran como `NotSigned`; es una observación de procedencia ya conocida.
4. **Aviso de actualización de Herd.** El log principal muestra "Update available for 8.4: true"; no se instaló ninguna actualización y `php.json` sigue en 8.4.23 / 23.
5. **Primer arnés de prueba.** Un primer intento agotó el tiempo del shell después de obtener HTTP 200; sus procesos se cerraron y la prueba se repitió en limpio con PASS. No hubo cambios en el entorno activo.
6. **Sin sitios de proyecto.** `C:\Users\desoft\Herd` está vacío y no hay configuraciones de sitios; solo Adminer responde en `database.herd.test`.
7. **Integración Herd pendiente.** La prueba aislada no sustituye una validación dentro de Herd; eso corresponde a S0-B.

## 7. Lo que no se hizo

- No se reemplazó `php-cgi.exe`, `php8.dll`, `php.ini` ni ninguna DLL del runtime.
- No se modificó la configuración activa de Nginx.
- No se detuvo ni reinició Herd, PHP-CGI, Nginx ni servicios.
- No se cambió PATH, ACL, firewall, cuentas de Windows ni proyectos.
- No se actualizó Herd ni PHP.
- No se ejecutó un rollback real.
- No se ejecutó S0-B.

## 8. Conclusión

El backup y la prueba aislada están técnicamente verificados. La fase queda **LISTO CON OBSERVACIONES** para solicitar una autorización S0-B independiente, no para ejecutarla.

Antes de S0-B se debe autorizar expresamente:

1. Detener Herd y sus procesos.
2. Reemplazar el runtime de forma controlada.
3. Validar la integración dentro de Herd.
4. Ejecutar el rollback si falla cualquier validación.

## 9. Evidencia

- Backup: `C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726`
- Manifiesto: `manifest-sha256.csv`
- Verificación: `verification-backup.txt`
- Metadatos: `backup-metadata.txt`
- Mapa: `restore-map.csv`
- Dry-run: `evidence\restore-dryrun-staging.txt`
- Bloqueos: `evidence\lock-check.txt`
- Prueba aislada: `evidence\isolated-test-0.4.4\logs\test-summary.txt`
- Integridad final: `evidence\final-integrity.txt` y `evidence\final-integrity-extra.txt`
