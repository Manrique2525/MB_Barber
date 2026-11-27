# Fase 0.5 — Pendientes y siguiente paso

## Clasificación

**B — LISTO CON CONDICIONES**

La base técnica está operativa y validada sin base de datos. Las condiciones pendientes deben resolverse antes de declarar una integración real con persistencia o iniciar módulos funcionales.

## Pendientes prioritarios

### P0 — Antes de persistir datos

1. **Instalar o aprobar MySQL 8.4 LTS.** La instancia actual es MySQL 8.0.46 y está fuera de soporte extendido.
2. **Crear credenciales de desarrollo autorizadas.** No usar las credenciales ilustrativas de `.env.example`.
3. **Crear la base de datos y el usuario de mínimo privilegio.** No reutilizar cuentas administrativas.
4. **Ejecutar migraciones contra MySQL 8.4 LTS.** No usar SQLite como sustituto silencioso.
5. **Validar conexión, charset, collation y zona horaria.**
6. **Probar la página 500 con `APP_DEBUG=false`.**

### P1 — Antes de cerrar la validación de interfaz

1. Abrir `/` y `/sistema` en un navegador real.
2. Verificar navegación Inertia entre páginas.
3. Revisar responsive en móvil, tablet y escritorio.
4. Revisar foco de teclado, contraste y textos alternativos.
5. Confirmar que no existe `public/hot` sin servidor Vite activo.
6. Validar que el build se regenera desde cero en un entorno limpio.

### P2 — Antes de producción

1. Configurar identidad Git local y autorizar el commit inicial.
2. Definir estrategia de ramas y repositorio remoto.
3. Añadir integración continua para typecheck, build, Pint, PHPUnit y auditorías.
4. Definir cabeceras de seguridad, CSP y política de cookies.
5. Configurar respaldos y restauración de MySQL.
6. Definir logs, monitoreo y rotación.
7. Revisar permisos de archivos y directorios.
8. Establecer proceso de despliegue y variables de producción.

## Siguiente fase recomendada

Antes de escribir módulos, la Fase 0.6 debe producir una especificación funcional y un modelo de dominio aprobado:

- alcance del producto y actores;
- historias de usuario priorizadas;
- modelo de datos inicial;
- reglas de negocio;
- requisitos de autenticación y autorización;
- criterios de aceptación;
- estrategia de pruebas;
- decisiones de persistencia y migraciones.

No se recomienda agregar agenda, clientes, servicios, pagos o administración directamente sobre esta base sin ese acuerdo previo.

## Checklist de aceptación para la siguiente fase

- [ ] MySQL 8.4 LTS instalado o aprobado.
- [ ] Credenciales y base de datos creadas con mínimo privilegio.
- [ ] Migraciones ejecutadas y verificadas.
- [ ] Navegador real validado.
- [ ] Error 500 de producción validado.
- [ ] Identidad Git definida.
- [ ] Commit inicial autorizado.
- [ ] Especificación funcional aprobada.
- [ ] Modelo de datos revisado.
- [ ] Criterios de aceptación escritos.

## Estado de Git

El repositorio local está inicializado en la raíz del proyecto. No hay commits, no hay repositorio remoto y no se configuró identidad Git. `.env`, `vendor`, `node_modules`, `public/build` y `public/hot` están ignorados.

## Criterio de cierre

La Fase 0.5 puede considerarse aprobada para continuar con especificación funcional, pero no para operar con datos reales. El cambio a **A — LISTO PARA FASE 0.6** requiere resolver las condiciones P0 y P1 aplicables.
