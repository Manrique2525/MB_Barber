# Fase 0.4.8 — Comparativa de alternativas

- **Fecha:** 2026-11-13
- **Objetivo:** elegir la ruta más simple y segura para iniciar MB Barber sin ejecutar S0-B.
- **Decisión:** Alternativa A, con condiciones.
- **Clasificación:** B — LISTO CON CONDICIONES.

## 1. Criterios

Se evalúan seis criterios con peso equivalente:

1. **Aislamiento:** no altera Herd, PATH ni el PHP web.
2. **Reproducibilidad:** mismo resultado en este equipo y en otro.
3. **Simplicidad:** pasos y piezas necesarias para la primera semana.
4. **Seguridad y soporte:** versiones estables y soportadas.
5. **Costo operativo:** RAM, disco, servicios y mantenimiento.
6. **Encaje Laravel:** compatibilidad con Laravel 13, React/Inertia y pruebas.

Escala: 1 = malo, 5 = excelente.

## 2. Alternativas

### A. PHP CLI independiente + MySQL 8.4 LTS / PostgreSQL 18.7

- PHP 8.5.12-1 NTS x64 en una ruta del usuario.
- Composer y Artisan ejecutados con ese PHP por ruta absoluta.
- Herd no se toca.
- Base de datos local soportada: MySQL 8.4 LTS o PostgreSQL 18.7.
- Laravel 13 + React/Inertia + Tailwind.
- Git para el proyecto.

**Ventajas**

- No depende de S0-B ni del PHP de Herd.
- No modifica PATH ni configuraciones globales.
- Versionado explícito y reproducible.
- Fácil de documentar y de repetir.
- Mantiene Herd para otras tareas sin acoplarlo al proyecto.

**Desventajas**

- Requiere descargar/descomprimir PHP y configurar un `php.ini` propio.
- Requiere instalar/actualizar la base de datos.
- Hay que recordar usar el PHP correcto en cada comando.

### B. Docker Desktop + Laravel Sail

- Levantar Docker Desktop y la distro WSL.
- Usar Sail para PHP, MySQL/PostgreSQL y servicios.
- Proyecto dentro de contenedores.

**Ventajas**

- Entorno reproducible.
- Aísla versiones y servicios.
- Útil si el equipo crece o se necesita CI idéntico.

**Desventajas**

- El motor está detenido y `desktop-linux` no responde.
- Consume más RAM y disco.
- Añade una capa de configuración y solución de problemas.
- Puede requerir permisos/administración.
- No es la ruta más simple para una primera versión.

### C. Herd web + PHP CLI independiente

- Usar Herd para servir el sitio.
- Usar un PHP independiente para Composer/Artisan.
- Mantener el PHP web de Herd en 8.4.23.

**Ventajas**

- Aprovecha Herd para HTTPS/local domains.
- No necesita Docker.
- Permite empezar rápido.

**Desventajas**

- Dos runtimes PHP que pueden divergir.
- El sitio queda acoplado a Herd y a su configuración.
- Herd no es completamente auditable por sus `.jsc`.
- Añade una variable más al diagnóstico.

### D. Otras variantes

- **Laravel Sail ligero:** sigue dependiendo de Docker.
- **SQLite para todo:** excelente para prototipos y pruebas, pero no representa producción.
- **Herd + MySQL 8.0.46:** arranca rápido, pero usa una base EOL.
- **Dos aplicaciones separadas (API + SPA):** más repos, autenticación y despliegues; no es necesario para el tamaño inicial.

## 3. Matriz comparativa

| Criterio | A | B | C | D |
|---|---:|---:|---:|---:|
| Aislamiento | 5 | 5 | 3 | 2 |
| Reproducibilidad | 4 | 5 | 3 | 2 |
| Simplicidad | 4 | 2 | 4 | 2 |
| Seguridad y soporte | 5 | 4 | 3 | 2 |
| Costo operativo | 4 | 2 | 4 | 3 |
| Encaje Laravel | 5 | 4 | 4 | 3 |
| **Total** | **27/30** | **22/30** | **21/30** | **14/30** |

## 4. Análisis

### 4.1 Por qué A y no B

Docker sería razonable si el equipo ya trabajara con contenedores o si el motor estuviera operativo. Hoy no lo está. Iniciarlo introduce un cambio de estado y una dependencia que no es necesaria para crear un Laravel 13 con React. A ofrece el mismo aislamiento lógico sin contenedores.

### 4.2 Por qué A y no C

C es viable y rápido, pero deja el proyecto atado a Herd. Si Herd cambia, se actualiza o falla, el proyecto puede verse afectado. A usa Herd solo como herramienta opcional, no como runtime del proyecto.

### 4.3 Por qué A y no D

Las variantes D o no aíslan lo suficiente, o usan MySQL 8.0 EOL, o separan frontend y backend sin necesidad. Para un negocio de barbería con un solo dominio y un solo equipo, un monolito Laravel + Inertia es más simple y suficiente.

### 4.4 MySQL 8.4 LTS frente a PostgreSQL 18.7

- **MySQL 8.4 LTS:** menor novedad operativa porque ya existe MySQL en el equipo; requiere actualizar desde 8.0.46. Es la opción principal.
- **PostgreSQL 18.7:** instalación nueva, estable y con soporte amplio; evita la deuda de MySQL 8.0 y permite separar el nuevo proyecto del servicio MySQL existente. Es la alternativa si la actualización de MySQL no es viable.

No se elige MySQL 8.0.46. Está EOL y no debe sostener un proyecto nuevo.

## 5. Decisión

Se adopta **A** con las siguientes condiciones:

1. PHP 8.5.12-1 independiente, sin tocar Herd ni PATH.
2. MySQL 8.4 LTS o PostgreSQL 18.7; nunca MySQL 8.0.46 para el proyecto.
3. Laravel 13 en `MB Barber\mb-barber`.
4. Git desde el primer día.
5. Pruebas y linters configurados antes del dominio.

## 6. Relación con S0-B

S0-B no forma parte de la comparativa como requisito. Es una intervención sobre Herd que puede hacerse después, o no hacerse, sin bloquear la ruta A. La decisión de S0-B debe seguir su propio proceso de auditoría y autorización.

## 7. Conclusión

La Alternativa A es la mejor relación entre simplicidad, aislamiento y soporte. No es una ruta “cero instalaciones”: exige preparar PHP y base de datos. Por eso la clasificación es **B — LISTO CON CONDICIONES**, no A.
