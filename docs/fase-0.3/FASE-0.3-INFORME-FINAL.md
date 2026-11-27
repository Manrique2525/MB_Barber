# Fase 0.3 — Informe final de auditoría y planificación

- Fecha: 2026-11-10
- Versión: 2 (plan corregido tras revisión del usuario)
- Alcance: PHP, Herd, Composer y compatibilidad del entorno MB Barber.
- Resultado: **auditoría y planificación completadas. No se ejecutó ninguna remediación.**
- Estado: Fase 0.3 cerrada en solo lectura. Se requiere autorización expresa para la siguiente etapa.

## 1. Entregables

| Documento | Contenido |
|---|---|
| `FASE-0.3-INVENTARIO-PHP.md` | Instalaciones PHP, PATH, extensiones, INI, CA, procesos, Herd y Composer |
| `FASE-0.3-ANALISIS-EXPOSICION-HERD.md` | Listeners, firewall, sitios, Adminer, API 9001 y hallazgos colaterales |
| `FASE-0.3-VALIDACION-COMPATIBILIDAD.md` | PHP 8.5/8.4/8.3, Laravel, extensiones, Herd, Composer y Node |
| `FASE-0.3-ANALISIS-SEGURIDAD-COMPOSER.md` | Versiones, advisories y corrección en Composer 2.11.2 |
| `FASE-0.3-PLAN-REMEDIACION-PHP.md` | Plan corregido por etapas, respaldos, verificaciones y compuertas |
| `FASE-0.3-PLAN-ROLLBACK.md` | Disparadores, ensayo en seco, restauración y re-remediación |
| `FASE-0.3-INFORME-FINAL.md` | Este resumen ejecutivo |

## 2. Hallazgos críticos

1. **PHP 8.3.33 y 8.4.23 están afectados** por CVE-2026-109618 y CVE-2026-109619 (PHP2Shell, RCE crítico).
2. **Las DLL de Brotli son de julio de 2026**; falta el fix de CVE-2026-111497. Los paquetes Windows `-1` se publicaron el 2026-10-26 y las notas de reconstrucción indican Brotli 1.2.1.
3. **El PHP efectivo de la terminal es 8.4.23**, no 8.3.33, porque el PATH de máquina apunta al perfil `User`.
4. **El PHP web de Herd también es 8.4.23**; es un entorno distinto del CLI y requiere verificación propia.
5. **Composer 2.10.1/2.10.2 está afectado** y usa `symfony/filesystem` 5.4.45; la versión corregida es 2.11.2. No usar 2.11.1.
6. **La API de Herd escucha en todas las interfaces** en el puerto 9001; la protección actual depende de reglas de firewall para Domain/Public, sin regla Private.
7. **Nginx y PHP-CGI están limitados a loopback** y no hay sitios de aplicación; el único endpoint PHP es Adminer.
8. **MySQL 3306/33060 escucha en todas las interfaces**; hallazgo colateral fuera del alcance de Herd.
9. **HerdHelper corre como LocalSystem y no está firmado**; riesgo independiente de PHP2Shell.

## 3. Decisiones corregidas

| Componente | Decisión |
|---|---|
| PHP web | 8.5.12 o 8.4.27, paquete `-1`, verificado por hash de DLL |
| PHP CLI | 8.5.12 o 8.4.27, paquete `-1`, verificado por hash de DLL; preferentemente independiente de Herd |
| Composer | 2.11.2, con hash y firma verificados |
| Herd | Mantener 1.29.0; 2.1.1 solo tras superar una compuerta de disponibilidad, notas, Windows, firma, hash, backup y autorización |
| Laravel | 13.x para proyecto nuevo |
| Node | 24.22.2 LTS, fuera de la ventana de PHP |
| OPcache | Integrado en PHP 8.5; no usar `zend_extension` |
| Extensiones Herd | No copiar DLL 8.4 a 8.5 |

## 4. Verificación de disponibilidad

- **Herd 2.1.1:** existe en el changelog oficial (2026-11-06) y en la descarga oficial de Windows. La documentación oficial describe la actualización desde la bandeja/configuración y `herd php:update` para PHP. No se verificó firma, hash ni actualización real en este equipo; no se autoriza todavía.
- **Composer 2.11.2:** `getcomposer.org/download` la muestra como última estable con SHA-256 `dd158c0...`. El changelog indica 2026-11-11 y la tabla de descargas 2026-11-10; la diferencia es de fecha/zona horaria. Disponibilidad oficial confirmada.
- **PHP `-1`:** la reconstrucción con Brotli 1.2.1 está documentada en notas de rebuild; la verificación local contra el ZIP oficial sigue pendiente y es obligatoria antes de aceptar.

## 5. Secuencia corregida

1. **S0:** preflight, backup, hashes y ensayo de rollback en carpeta temporal.
2. **S1:** corregir el **PHP web** (Herd/PHP-CGI) y verificar DLL contra el ZIP oficial.
3. **S2:** corregir el **PHP CLI** de forma independiente y verificar DLL, PATH y extensiones.
4. **S3:** actualizar **Composer 2.11.2** después de corregir el CLI.
5. **S4:** actualizar Herd 2.1.1 solo si S1 no se puede completar y se supera la compuerta.
6. **S5:** validación final, Adminer, workers, Composer y rollback probado.

Actualizar el PHP web no corrige el CLI; actualizar el CLI no corrige el web. Composer usa el CLI.

## 6. Riesgo actual

| Área | Riesgo | Comentario |
|---|---|---|
| PHP | Alto | RCE crítico, exposición local; remota no observada |
| Brotli | Medio-alto | Requiere cURL con descompresión automática |
| Composer | Alto | Cadena de suministro y ejecución de paquetes |
| Herd API | Medio | Binding amplio; firewall Domain/Public |
| Adminer | Bajo-medio | Loopback, sin TLS |
| MySQL | Fuera de alcance | Binding amplio, revisar aparte |

## 7. Lo que no se hizo

- No se actualizó PHP, Composer ni Herd.
- No se ejecutó `composer self-update`.
- No se modificó `composer.lock`.
- No se instalaron paquetes ni extensiones.
- No se cambiaron PATH, variables, ACL, propietarios, cuentas, contraseñas, grupos, registro, servicios ni firewall.
- No se detuvieron servicios.
- No se ejecutaron pruebas de explotación.
- No se leyeron secretos, tokens, cookies ni `auth.json`.
- No se descargaron ZIP ni PHAR para instalar.

## 8. Limitaciones

- No se compararon directamente los binarios locales contra los ZIP oficiales `-1`; la verificación por hash de DLL queda para la ventana autorizada.
- No se verificó el número exacto de `symfony/filesystem` dentro de Composer 2.11.2; se basa en el release oficial.
- No se auditaron todas las reglas de firewall; la consulta global expiró.
- No se validaron dependencias reales porque MB Barber aún no tiene código.
- No se confirmó si Herd 1.29.0 ofrece exactamente 8.5.12/8.4.27 con Brotli 1.2.1; se comprobará en S1.
- No se probó la actualización de Herd 2.1.1 en este equipo.
- No se probó el rollback en el entorno activo; se añadió un ensayo en seco obligatorio.
- No se confirmó el comportamiento de NVM bajo `desoft` sin elevación diaria.

## 9. Próximo paso

No ejecutar cambios. Para avanzar se requiere autorización expresa de la etapa S0 y de la ruta de PHP:

1. **Web primero:** intentar 8.5.12 o 8.4.27 con Herd 1.29.0; si no hay paquete verificado, evaluar la compuerta de Herd 2.1.1.
2. **CLI independiente:** instalar 8.5.12 o 8.4.27 en `C:\Program Files\PHP` y corregir PATH.
3. **Composer:** 2.11.2 después del CLI.
4. **Herd 2.1.1:** solo si es imprescindible y se supera la compuerta.

Sin autorización, el entorno permanece en el estado auditado y vulnerable.
