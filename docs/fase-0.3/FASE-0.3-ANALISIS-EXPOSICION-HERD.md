# Fase 0.3 — Análisis de exposición de Herd y PHP

- Fecha de auditoría: 2026-11-10
- Alcance: servicios de Herd, Nginx, PHP-CGI, API de Herd, sitios configurados y reglas de firewall.
- Método: inventario de sockets, procesos, servicios, configuración de Nginx/Herd, perfil de red y comprobaciones TCP locales.
- Estado: auditoría completada. No se detuvieron servicios ni se modificó firewall, DNS, hosts o configuración.

## 1. Conclusión

La superficie HTTP de aplicaciones está limitada a loopback:

- Nginx escucha en `127.0.0.1:80`.
- PHP-CGI escucha en `127.0.0.1:9084`.
- No hay sitios de aplicación en Herd; `C:\Users\desoft\Herd` está vacío.
- El único hostlocal es `database.herd.test`, que sirve Adminer en loopback.

La API de Herd sí escucha en todas las interfaces (`::`) en el puerto `9001`. En el perfil de red actual (`DomainAuthenticated`) hay reglas de firewall de entrada que bloquean `Herd.exe` para perfiles Domain y Public. No existe una regla equivalente para el perfil Private. Por tanto, la protección de la API depende hoy del firewall y no del binding.

Riesgo actual:

- **PHP vulnerable con exposición HTTP remota directa:** no observada.
- **PHP vulnerable con exposición local:** sí. Cualquier proceso local o página capaz de alcanzar `127.0.0.1` puede interactuar con Nginx/PHP-CGI.
- **API de Herd:** binding amplio; firewall bloquea en Domain/Public; revisar si el equipo cambia a red Private.
- **Riesgo de los CVE de PHP:** crítico en cuanto a impacto (RCE), pero la exposición actual reduce la probabilidad remota. La actualización sigue siendo obligatoria porque no existen mitigaciones completas.

## 2. Sockets en escucha

| Dirección | Puerto | Proceso | Ruta | Evaluación |
|---|---:|---|---|---|
| `127.0.0.1` | 80 | `nginx.exe` | `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\nginx\nginx.exe` | Solo loopback |
| `127.0.0.1` | 9084 | `php-cgi.exe` | `C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe` | Solo loopback, 5 workers |
| `::` | 9001 | `Herd.exe` | `C:\Program Files\Herd\Herd.exe` | Todas las interfaces IPv6; firewall Domain/Public |
| `::` | 3306 | `mysqld` | MySQL 8.0.46 | Todas las interfaces; fuera del alcance de Herd |
| `::` | 33060 | `mysqld` | MySQL X Protocol | Todas las interfaces; fuera del alcance de Herd |

Comprobaciones TCP locales:

| Destino | Puerto 80 | Puerto 9001 | Puerto 9084 | Puerto 3306 |
|---|---:|---:|---:|---:|
| `127.0.0.1` | Abierto | Abierto | Abierto | Abierto |
| `10.254.4.4` (interfaz local) | Cerrado | Abierto | Cerrado | Abierto |

Interpretación:

- Nginx y PHP-CGI están correctamente limitados a loopback.
- El puerto 9001 acepta conexiones en la interfaz local, lo que confirma que el binding no es exclusivo de loopback.
- El puerto 3306 también acepta conexiones en la interfaz local. Es un hallazgo colateral, no causado por Herd, y debe revisarse en otra fase.

No se probó acceso desde otro equipo de la red; no se realizó escaneo remoto.

## 3. Firewall

Perfil actual:

- Nombre: `da.innovadores`
- Interfaz: Ethernet
- Categoría: `DomainAuthenticated`
- IPv4: Internet
- IPv6: sin tráfico

Perfiles de firewall:

| Perfil | Habilitado | Entrada por defecto | Salida por defecto |
|---|---|---|---|
| Domain | Sí | `NotConfigured` | `NotConfigured` |
| Private | Sí | `NotConfigured` | `NotConfigured` |
| Public | Sí | `NotConfigured` | `NotConfigured` |

Reglas relevantes:

| Regla | Dirección | Acción | Perfil | Programa | Protocolo |
|---|---|---|---|---|---|
| Herd | Inbound | Block | Public | `C:\program files\herd\herd.exe` | TCP |
| Herd | Inbound | Block | Public | `C:\program files\herd\herd.exe` | UDP |
| Herd | Inbound | Block | Domain | `C:\program files\herd\herd.exe` | TCP |
| Herd | Inbound | Block | Domain | `C:\program files\herd\herd.exe` | UDP |

En la consulta parcial no se localizaron reglas específicas para `php.exe`, `php-cgi.exe`, `nginx.exe`, MySQL ni el puerto 9001. La consulta global de reglas expiró a los 60 segundos, por lo que esta ausencia no es concluyente.

Riesgo:

- Con el perfil actual Domain, las reglas bloquean el tráfico entrante a `Herd.exe`, incluida la API 9001.
- Si el equipo se conecta a una red clasificada como Private, no hay regla Herd para ese perfil. Aunque el comportamiento por defecto de Windows suele bloquear entrada no solicitada, no debe asumirse; hay que verificar o crear una regla explícita.
- La API no debería escuchar en todas las interfaces para una instalación de desarrollo local. Si Herd no permite limitar el binding, el firewall debe ser la defensa en profundidad.

## 4. Sitios y enrutamiento

Configuración de Herd:

- TLD: `test`
- Loopback: `127.0.0.1`
- Paths: `C:\Users\desoft\Herd`
- `C:\Users\desoft\Herd`: vacío
- Hosts generado: `127.0.0.1 database.herd.test`

Nginx:

- `server` por defecto en `127.0.0.1:80`.
- `root /;`
- Front controller: `C:/Program Files/Herd/resources/app.asar.unpacked/resources/valet/server.php`.
- `fastcgi_pass $herd_sock`, resuelto a `127.0.0.1:9084`.
- Adminer en `database.herd.test`, también en `127.0.0.1:80`.
- En la revisión no se observaron configuraciones de sitios de aplicación en `config/valet/Nginx`.

Conclusión: no hay una aplicación Laravel servida por Herd en este momento. El único endpoint PHP es Adminer.

## 5. Respuesta HTTP observada

Se realizó una solicitud HEAD local a `http://database.herd.test/` sin credenciales:

```text
HTTP 200
Server: nginx/1.25.2
X-Powered-By: PHP/8.4.23
Content-Type: text/html; charset=utf-8
Cache-Control: no-cache
X-Frame-Options: deny
X-Content-Type-Options: nosniff
Referrer-Policy: origin-when-cross-origin
Content-Security-Policy: ...
```

Observaciones:

- No hay TLS; el sitio es HTTP en loopback.
- `X-Powered-By` revela la versión exacta de PHP.
- Adminer entrega una página de login; no se introdujeron credenciales.
- `Herd API` en `http://127.0.0.1:9001/` respondió 404. No se enumeraron endpoints ni se evaluó autenticación.

## 6. Procesos y privilegios

| Componente | Observación |
|---|---|
| `Herd.exe` | 1.29.0, firma válida de Beyond Code GmbH |
| `HerdHelper.exe` | Servicio `HerdHelper`, `LocalSystem`, inicio automático, binario no firmado |
| `nginx.exe` | Workers de Herd, sin servicio propio |
| `php-cgi.exe` | 5 procesos, ejecutados como `desoft`, escuchando solo loopback |

`HerdHelper` en `LocalSystem` es una superficie de privilegios elevados independiente de PHP2Shell. No se modificó ni se evaluó su binario en esta fase.

## 7. Evaluación de riesgo

| Hallazgo | Probabilidad actual | Impacto | Riesgo | Prioridad |
|---|---|---|---|---|
| PHP 8.4.23/8.3.33 con CVE-2026-109618/109619 | Media local; baja remota | Crítico (RCE) | Alto | Inmediata |
| DLL Brotli de julio de 2026 (CVE-2026-111497) | Baja; requiere cURL con descompresión automática | Crítico | Medio-alto | Inmediata junto con PHP |
| API Herd 9001 en todas las interfaces | Baja con firewall Domain/Public; incierta en Private | Alto | Medio | Alta |
| Adminer local sin TLS | Baja; loopback | Medio | Bajo-medio | Media |
| `X-Powered-By`/`expose_php` | Alta | Bajo | Bajo | Baja |
| MySQL 3306 en todas las interfaces | No evaluada | Alto | Fuera de alcance | Revisar aparte |
| `HerdHelper` LocalSystem no firmado | Baja | Alto | Medio | Revisar aparte |

## 8. Acciones requeridas

1. Actualizar PHP a 8.5.12 o 8.4.27 con paquetes Windows `-1`; no mantener 8.4.23/8.3.33.
2. Reiniciar los servicios de Herd para que los workers de PHP-CGI usen los binarios nuevos.
3. Verificar que `php-cgi.exe -v` y la respuesta de Adminer ya no reporten 8.4.23.
4. Mantener Nginx y PHP-CGI en loopback.
5. Revisar el firewall si el equipo cambia de red; añadir bloqueo explícito para el perfil Private o limitar la API de Herd a loopback si es posible.
6. No exponer Herd, Adminer ni la API a la LAN.
7. Evaluar por separado la exposición de MySQL 3306/33060 y el binario `HerdHelper`.
8. Opcional: `expose_php=Off` y `display_errors=Off` para el PHP web; no sustituye la actualización.

## 9. Limitaciones

- No se probó explotación de los CVE.
- No se probó acceso desde otro host.
- No se enumeraron endpoints de la API de Herd.
- No se evaluó la autenticación de Adminer ni se usaron credenciales.
- No se auditó MySQL, aunque se observó su binding.
- Las reglas de firewall se consultaron con el perfil actual; un cambio de red puede alterar la exposición.
