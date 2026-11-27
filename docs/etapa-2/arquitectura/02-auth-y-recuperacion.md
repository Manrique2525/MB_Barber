# Autenticación y recuperación de acceso (Etapa 2 / B.1)

## Implementación
- **Login:** `POST /login` con `LoginRequest` (validación, normalización de correo, throttle por correo+IP, autenticación por `email_normalized`, auditoría de fallo/bloqueo).
- **Post-login:** regenera sesión, filtra membresías activas en tenants activos; sin acceso válido invalida sesión y devuelve error genérico; con una membresía vincula contexto y redirige al dashboard; con varias redirige a selección de tenant. Auditoría de éxito/selección cuando aplica.
- **Selección de tenant:** lista membresías activas del usuario autenticado; valida pertenencia, regenera sesión, vincula membership y audita.
- **Logout:** audita cierre, limpia contexto/sesión, invalida sesión y regenera token CSRF.
- **Recuperación:**
  - `GET/POST /forgot-password`: envío vía broker nativo `Password::sendResetLink(['email_normalized' => ...])`; respuesta uniforme `passwords.sent` para evitar enumeración (salvo error de throttling según estado), rutas con `throttle`.
  - `GET/POST /reset-password/{token}`: valida datos/token vía broker; al éxito actualiza contraseña (hash), rota `remember_token`, dispara evento `PasswordReset`, audita y redirige a login; errores controlados sin exponer existencia de cuenta.
- **Identidad:** `User::getEmailForPasswordReset()` devuelve `email_normalized`; requests de auth/reset normalizan correo. `config/auth.php` usa broker `users` (Eloquent) y tabla `password_reset_tokens`.
- **UI:** `resources/js/pages/Auth/{Login,ForgotPassword,ResetPassword,SelectTenant}.tsx` con estados de carga/feedback y textos en español.

## Sesiones y driver (estado real B.1)
- `config/session.php`: driver por defecto `database` (vía env), tabla `sessions`, `http_only` y políticas estándar.
- **Invalidación al restablecer:** `NewPasswordController` rota `remember_token` y, si `session.driver === 'database'`, intenta eliminar filas de la tabla de sesiones configurada para el usuario (`user_id`), con manejo tolerante (`try/catch` + `report`) para no bloquear el reset si el almacenamiento no es compatible.
- **Limitación conocida:** con drivers no `database` (`file`, `redis`, `cookie`, `array`, etc.) no se revocan de forma fiable todas las sesiones activas existentes desde este flujo; el restablecimiento y la rotación de `remember_token` siguen aplicándose. La revocación completa depende del driver/almacenamiento configurado y no se verificó en ejecución multi-driver.
- No se asume la existencia de tabla `sessions` cuando el driver no es `database`.

## Consideraciones y bloqueos
- Envío real de correo/SMTP no verificado ni modificado (configuración protegida).
- Compatibilidad efectiva del broker/tokens con `email_normalized`, expiración/uso único y comportamiento de sesiones en BD real no verificados por restricciones de bases protegidas/migraciones/Feature tests no ejecutados.
- Throttling y respuestas orientadas a no enumeración implementadas según broker/rutas; verificación de integración pendiente en entorno aislado autorizado.
