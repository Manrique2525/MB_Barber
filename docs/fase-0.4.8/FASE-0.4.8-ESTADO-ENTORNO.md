# Fase 0.4.8 — Estado del entorno

- **Fecha de auditoría:** 2026-11-13
- **Modo:** solo lectura
- **Cambios realizados:** ninguno fuera de la creación de este documento y de los otros cuatro documentos de la fase.
- **S0-B:** no ejecutado ni autorizado.

## 1. Resumen

El equipo tiene un runtime PHP funcional, Composer, Node, npm, Git y MySQL activos. El proyecto Laravel no existe todavía. La principal deuda es que el PHP activo pertenece a Herd y la base de datos activa es MySQL 8.0.46, que alcanzó End of Life en abril de 2026. Docker está instalado pero detenido y no es necesario para la ruta elegida.

## 2. Componentes

| Componente | Versión observada | Ruta / servicio | Estado | Observación |
|---|---|---|---|---|
| Windows | Windows 11 | — | Operativo | Usuario diario sin admin local |
| PHP CLI activo | 8.4.23 NTS x64 | `C:\Users\User\.config\herd\bin\php84\php.exe` | Operativo | Pertenece a Herd |
| PHP secundario | 8.3.33 NTS x64 | `C:\php\php.exe` | Operativo | No es el activo; rama en soporte de seguridad |
| Composer | 2.10.2 | `C:\composer\composer.bat` | Operativo | Ejecuta el `php` del PATH, hoy Herd 8.4.23 |
| Herd | 1.29.0 | `C:\Users\desoft\.config\herd` | Operativo | `autoUpdate:false`; PHP web 8.4.23 |
| PHP web Herd | 8.4.23 | `C:\Users\desoft\.config\herd\bin\php84` | Activo | `php.json` en `8.4.23 / 23` |
| Node.js | 24.16.0 | `C:\Program Files\nodejs\node.exe` | Operativo | Activo, no gestionado por NVM |
| npm | 11.13.0 | `C:\Program Files\nodejs\npm.cmd` | Operativo | — |
| NVM for Windows | 1.1.11 | `C:\Users\desoft\AppData\Roaming\nvm` | Instalado | Node 26.4.0 disponible pero no activo |
| Git | 2.52.0.windows.1 | PATH | Operativo | — |
| MySQL Server | 8.0.46 | Servicio `MySQL80` | Running / Automatic | EOL abril 2026 |
| Cliente MySQL | 8.0.46 | `C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe` | Operativo | — |
| PostgreSQL | No instalado | — | Ausente | Sin servicios ni binarios |
| Docker CLI | 29.7.2 | PATH | Operativo | Motor no disponible |
| Docker Desktop | 4.86.0 | Aplicación instalada | Detenido | `desktop-linux` sin endpoint |
| WSL | 2.7.3.0 | — | Operativo | Kernel 6.6.114.1-1 |
| WSL distro Docker | docker-desktop | — | Detenida | No iniciar en esta fase |
| Laravel | No instalado | — | Ausente | No hay `artisan` |
| Proyecto MB Barber | No inicializado | `C:\Users\desoft\Desktop\Sistemas\MB Barber` | Solo documentación | 67 archivos antes de la fase; 72 tras los cinco documentos |

## 3. PHP

### 3.1 PHP activo

```text
PHP 8.4.23 (cli) (built: Jul 1 2026 04:47:16) (NTS Visual C++ 2022 x64)
```

- `php` resuelve primero a Herd.
- Extensiones relevantes observadas: `bcmath`, `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_pgsql`, `pdo_sqlite`, `sodium`, `zip`, `redis`, `mongodb`, `herd`.
- `php.ini` usa `extension_dir = "ext"` y CA en `C:\Users\desoft\.config\herd\config\php\cacert.pem`.
- No se editó `php.ini` ni `php.json`.

### 3.2 PHP secundario

- `C:\php\php.exe` es `8.3.33` NTS VC++ 2019 x64.
- Tiene extensiones básicas para Laravel, pero no `redis`, `mongodb` ni `herd`.
- Su rama está en soporte de seguridad, no en soporte activo.
- No se modificó.

### 3.3 PHP propuesto

- `PHP 8.5.12-1` NTS x64, VS17, compilación Windows del 2026-10-26.
- ZIP: 34,63 MB.
- SHA-256: `2a36a2edcb7a5b9252f638fd5e4cf84d7f6e066092654220dc0b63e5cf4e9723`.
- Es una versión estable de la rama 8.5, con rebuild de Windows por el fix de Brotli.
- No instalar todavía: requiere autorización de la siguiente etapa.

## 4. Base de datos

### 4.1 MySQL

```text
Servicio: MySQL80
Estado: Running
Inicio: Automatic
Versión: 8.0.46
```

- MySQL 8.0 llegó a EOL en abril de 2026.
- `8.0.46` fue la última release de la rama.
- Puede servir para una prueba local temporal, pero no debe ser la base de datos del proyecto nuevo.
- No se inspeccionaron credenciales, bases ni usuarios; no se creó nada.

### 4.2 PostgreSQL

- No hay servicio, binarios ni cliente `psql`.
- PostgreSQL 18.7 es la versión estable recomendada si se elige esta ruta.
- PostgreSQL 19 está en RC2 al 2026-11-13; su GA está prevista para 2026-11-19. No usar RC.

## 5. Docker y WSL

- Docker CLI `29.7.2` responde, pero el motor no.
- Error observado: no se puede conectar a `npipe:////./pipe/dockerDesktopLinuxEngine`.
- Contexto activo: `desktop-linux`.
- La distro WSL `docker-desktop` está detenida.
- No se inició Docker Desktop ni la distro.
- Conclusión: Docker no es la ruta inicial más simple ni la de menor cambio.

## 6. Node, npm y NVM

- Node activo: `v24.16.0`.
- npm activo: `11.13.0`.
- NVM for Windows `1.1.11` gestiona Node `26.4.0`, pero no está activo.
- El Node activo está en `C:\Program Files\nodejs`, fuera del directorio de NVM.
- No se cambió la versión de Node.

## 7. Red, procesos y puertos

Última verificación de la fase 0.4.7, no repetida en 0.4.8:

- 25 procesos: `Herd=3`, `nginx=17`, `php-cgi=5`.
- Puertos activos: 80, 9001 y 9084.
- No se detuvieron procesos ni se cerraron puertos.

Esta evidencia sirve como línea base, no como certificación del estado actual. La próxima fase que intervenga el entorno debe volver a verificar procesos y puertos antes de mover archivos.

## 8. Workspace

```text
C:\Users\desoft\Desktop\Sistemas\MB Barber
└── docs
    ├── fase-0.2-etapa-4
    ├── fase-0.3
    ├── fase-0.4
    ├── fase-0.4.1
    ├── fase-0.4.2
    ├── fase-0.4.3
    ├── fase-0.4.4
    ├── fase-0.4.5
    ├── fase-0.4.6
    ├── fase-0.4.7
    └── fase-0.4.8
```

- No hay `artisan`, `composer.json`, `package.json` ni repositorio Git en la raíz.
- El código debe ir en una subcarpeta limpia, propuesta: `mb-barber`.
- La documentación de fases puede permanecer en `docs`.

## 9. Matriz de preparación

| Área | Estado | ¿Bloquea inicio? | Condición |
|---|---|---|---|
| PHP | Herd 8.4.23 funcional | No para probar; sí para baseline | Instalar/verificar PHP 8.5.12 aislado |
| Composer | 2.10.2 funcional | No | Usarlo con el PHP elegido |
| Node/npm | 24.16.0 / 11.13.0 | No | Mantener LTS |
| Git | 2.52.0 | No | Inicializar repo del proyecto |
| MySQL | 8.0.46 EOL | Sí para proyecto nuevo | MySQL 8.4 LTS o PostgreSQL 18.7 |
| PostgreSQL | Ausente | Solo si se elige | Instalar 18.7 |
| Docker | Motor detenido | No | Descartado para la ruta inicial |
| Laravel | Ausente | No | Scaffold en subcarpeta |
| S0-B | No ejecutado | No | No es requisito |

## 10. Limitaciones

- No se verificaron credenciales ni privilegios de MySQL.
- No se probó la instalación de PHP 8.5.12 ni sus extensiones.
- No se validó el starter kit de Laravel 13 en este equipo.
- No se ejecutaron pruebas de red, correo, colas ni almacenamiento.
- No se inspeccionó la configuración de Herd más allá de los datos ya documentados.
- La ausencia de un proyecto real impide una prueba end-to-end.

## 11. Conclusión

El entorno puede iniciar la preparación de MB Barber sin S0-B, pero no está listo para declarar un baseline de desarrollo. Faltan PHP 8.5.12 aislado, base de datos soportada y proyecto Laravel con Git. La clasificación es **B — LISTO CON CONDICIONES**.
