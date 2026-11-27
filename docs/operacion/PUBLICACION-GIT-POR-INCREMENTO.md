# Procedimiento permanente de publicación Git por módulo o incremento

Este procedimiento aplica a cada publicación de código, migraciones, pruebas o documentación. Una publicación cubre un módulo o incremento verificable; nunca un workspace completo sin clasificar.

## 1. Estado Git previo

Antes de preparar cualquier commit:

1. Verificar rama, commits, referencias y remotos con comandos de solo lectura.
2. Ejecutar revisión del estado del workspace y contar archivos con seguimiento, modificados y untracked.
3. Comprobar que el repositorio local y el remoto forman una historia segura y compatible.
4. Consultar el remoto en modo lectura para identificar ramas, commits e historial existente.
5. No inicializar Git, crear commits ni publicar mientras no exista una base histórica acordada.
6. No usar `git reset`, `git clean`, `git checkout`, `git restore`, `git add .` ni force push para resolver dudas de alcance.

Si el remoto contiene historial, la integración debe preservarlo. Si el remoto está vacío y el workspace local no tiene historial, se requiere autorización explícita para definir el commit inicial y el conjunto exacto de archivos.

## 2. Alcance funcional

Cada publicación debe declarar por escrito:

- Módulo o incremento cubierto.
- Archivos de código, migraciones, pruebas y documentación que lo integran.
- Decisiones pendientes que permanecen sin activar.
- Funcionalidades explícitamente fuera del alcance.
- Entornos y bases de datos autorizados para validación.

No se declara terminado un módulo completo cuando sólo se cierra un incremento técnico. No se publican módulos incompletos, decisiones pendientes activadas ni cambios de otros módulos.

## 3. Validaciones y pruebas

Antes del commit deben ejecutarse, según corresponda:

- Verificación sintáctica y de estilo de los archivos modificados.
- Pruebas unitarias y Feature del incremento.
- Pruebas de concurrencia o integridad cuando el incremento las requiera.
- Migraciones y verificación de esquema en un entorno desechable autorizado.
- Revisión de que no existen pruebas `risky`, `skipped` o fallidas sin justificación documentada y evidencia.
- Verificación de regresiones sobre la suite pertinente.

Los resultados deben conservarse como evidencia con fecha, comando ejecutado y resultado.

## 4. Archivos incluidos y excluidos

Se debe revisar uno por uno el diff y la lista exacta de archivos que entrarán al commit.

### Incluir sólo cuando corresponda

- Código fuente del incremento.
- Migraciones revisadas y validadas.
- Pruebas unitarias, Feature y de concurrencia del incremento.
- Documentación técnica necesaria para mantener el incremento.
- Cambios mínimos de configuración autorizados y sin secretos.

### Excluir siempre salvo autorización explícita

- `.env`, `.env.*` con valores reales o de prueba y cualquier configuración local.
- Credenciales, llaves, tokens, `auth.json` y archivos bajo `storage/*.key`.
- Respaldos, dumps, logs, trazas y evidencia local con datos sensibles.
- Dependencias y artefactos generados: `vendor`, `node_modules`, `public/build`, cachés y compilados.
- Archivos temporales, scripts de diagnóstico y resultados de prueba locales.
- Documentación de accesos locales y cualquier archivo sensible señalado por `.gitignore`.
- Trabajo ajeno al incremento, aunque esté en el workspace.

Si un archivo sensible aparece como untracked, se excluye y se registra el motivo. `.gitignore` debe revisarse antes de cada publicación; si no cubre un patrón sensible, se propone corregirlo en un cambio separado o autorizado.

## 5. Protección de entornos

- No conectar a bases protegidas ni entornos de producción, staging, auditoría o integración sin autorización explícita.
- Usar entornos desechables con guard fail-closed que verifique base, host y puerto antes de conectar.
- No imprimir contraseñas, claves ni variables de entorno completas.
- Conservar respaldos inicial y final cuando se modifique un entorno desechable.
- Eliminar únicamente los recursos desechables creados para la validación.

## 6. Commit descriptivo

El mensaje de commit debe indicar el alcance verificable, por ejemplo:

`fix(loyalty): corrige introspección MySQL y estabiliza prueba D-08`

El commit debe incluir únicamente los archivos revisados y validados. Antes de crearlo se verifica el diff final, el estado del workspace y la ausencia de secretos.

## 7. Push y verificación remota

- Publicar en una rama apropiada, nunca directamente en una rama protegida salvo autorización.
- No usar `--force`, reescritura de historial ni sobrescritura de archivos remotos.
- Después del push, comparar el hash local y el remoto.
- Registrar rama, hash completo, URL de publicación y evidencia de las validaciones.
- Si los hashes no coinciden o el historial no es seguro, detener la publicación y documentar el bloqueo.

## 8. Registro y evidencia

Cada publicación debe dejar un registro con:

- Fecha y incremento.
- Rama y repositorio.
- Hash local y remoto.
- Lista de archivos incluidos y excluidos.
- Comandos y resultados de pruebas.
- Backup y limpieza del entorno desechable cuando aplique.
- Decisiones pendientes que continúan desactivadas.

## 9. Prohibiciones permanentes

- Prohibido publicar módulos incompletos.
- Prohibido publicar cambios ajenos al incremento.
- Prohibido incluir secretos, respaldos, logs o artefactos generados.
- Prohibido usar comandos destructivos o que reescriban historial para forzar una publicación.
- Prohibido declarar completado un módulo cuando sólo se validó un incremento parcial.
- Prohibido publicar sin historial local y remoto seguro, o sin autorización explícita para crear un historial inicial.

## 10. Flujo permanente de publicación por incremento verificado

1. Trabajar sobre el repositorio con historial local y remoto verificados.
2. Revisar rama, estado, commits y remoto antes de cada incremento.
3. Identificar exclusivamente los archivos pertenecientes al incremento y construir un manifiesto explícito.
4. Ejecutar pruebas, lint, formato, typecheck y validaciones de seguridad aplicables al incremento.
5. Revisar el staging completo y repetir la búsqueda de secretos sobre los archivos staged.
6. Crear un commit descriptivo que cubra sólo ese incremento verificado.
7. Hacer push normal a la rama correspondiente, sin force push ni reescritura de historial.
8. Verificar que el hash local y el remoto coinciden exactamente.
9. Registrar fecha, módulo, alcance, comandos, resultado, hash y decisiones pendientes.

Cada módulo o incremento se publica cuando está completo y verificado, no cuando está a medias. Nunca se publican archivos ajenos al incremento.
