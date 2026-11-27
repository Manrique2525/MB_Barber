# Fase 0.4.9 - Node, npm y frontend

## 1. Resultado

Node y npm están operativos y son compatibles con el stack frontend, pero no se actualizaron. La validación se hizo con un proyecto temporal, sin inicializar Laravel ni tocar MB Barber.

| Dato | Valor |
|---|---|
| Node | `v24.16.0` |
| LTS | Krypton |
| Fecha de release | `2026-05-21` |
| Inicio de mantenimiento LTS | `2026-10-20` |
| Fin de soporte | `2028-04-30` |
| npm | `11.13.0` |
| Plataforma | `win32/x64` |
| OpenSSL de Node | `3.5.6` |
| V8 | `13.6.233.17-node.49` |
| Módulos ABI | `137` |
| Ejecutable | `C:\Program Files\nodejs\node.exe` |
| npm | `C:\Program Files\nodejs\npm.ps1` |
| Prefix npm | `C:\Users\desoft\AppData\Roaming\npm` |
| Caché npm | `C:\Users\desoft\AppData\Local\npm-cache` |
| Registry | `https://registry.npmjs.org/` |
| Proxy | No configurado |

## 2. Estado LTS

Node `24.16.0` es LTS Krypton, pero desde `2026-10-20` está en mantenimiento LTS. Sigue recibiendo soporte hasta `2028-04-30`.

NVM `1.1.11` reporta Node `26.4.0` instalado, pero no está activo. `nvm current` devuelve `v24.16.0`. No se cambió de versión.

`npm doctor` recomienda:

- Node `26.13.1`.
- npm `12.2.2`.

Esas recomendaciones no se aplicaron. No se modificó NVM, PATH, prefijo global ni configuración de npm.

## 3. Advertencias de npm doctor

| Verificación | Resultado |
|---|---|
| Conexión al registry | OK |
| Versión de npm | No actualizada; recomienda `12.2.2` |
| Versión de Node | No actualizada; recomienda `26.13.1` |
| Registry configurado | OK, registry oficial |
| Git en PATH | OK, `2.52.0` |
| Carpeta global en PATH | No está en PATH |
| Problemas encontrados | Recomendaciones y bin global fuera de PATH |

La carpeta `C:\Users\desoft\AppData\Roaming\npm` no está en PATH. No es bloqueante para builds locales, porque el proyecto usará `node_modules/.bin`, `npx` o scripts de npm. No se agregó al PATH.

Paquetes globales existentes:

- `@openai/codex@0.147.0`
- `@stripe/cli@1.52.1`
- `opencode-ai@1.19.3`

No se instalaron ni actualizaron paquetes globales.

## 4. Compatibilidad frontend validada

Se creó un proyecto temporal en `C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.4.9\frontend-smoke` con estas versiones exactas:

| Paquete | Versión |
|---|---|
| `react` | `19.3.1` |
| `react-dom` | `19.3.1` |
| `@inertiajs/react` | `3.11.0` |
| `@types/react` | `19.3.0` |
| `@types/react-dom` | `19.3.0` |
| `typescript` | `5.9.3` |
| `vite` | `8.3.8` |
| `laravel-vite-plugin` | `3.2.1` |
| `@vitejs/plugin-react` | `6.3.0` |
| `tailwindcss` | `4.3.5` |
| `@tailwindcss/vite` | `4.3.5` |

Resultados:

- `npm install`: 46 paquetes, sin conflictos de peer dependencies.
- `npm run typecheck`: `tsc --noEmit` sin errores.
- `npm run build`: Vite `8.3.8`, 581 módulos transformados.
- Salida JS: `347.70 kB` (`107.54 kB` gzip).
- Salida CSS: `4.78 kB` (`1.64 kB` gzip).
- `public/build/manifest.json` generado correctamente.
- Lockfile SHA-256: `6030e9ca541dae40b24c98e12783aa9223954706e5a04810ac5573aea9e58ff7`.

La prueba incluyó un componente React con `createRoot`, un `Link` de Inertia, TypeScript y Tailwind. No se creó Laravel ni una aplicación MB Barber.

## 5. Compatibilidad de versiones

| Requisito | Verificación |
|---|---|
| Vite 8 requiere Node `^20.19.0 || >=22.12.0` | Node `24.16.0` cumple |
| `laravel-vite-plugin` 3.2.1 requiere Vite `^8.0.0` | Vite `8.3.8` cumple |
| `@vitejs/plugin-react` 6.3.0 requiere Vite `^8.0.0` | Vite `8.3.8` cumple |
| `@tailwindcss/vite` 4.3.5 acepta Vite 5.2–8 | Vite `8.3.8` cumple |
| `@inertiajs/react` 3.11.0 requiere React `^19.0.0` | React `19.3.1` cumple |
| `@types/react-dom` 19.3.0 requiere `@types/react ^19.3.0` | `19.3.0` cumple |
| Laravel 13 skeleton usa Vite `^8.0` y Tailwind `^4.0` | Matriz alineada |
| TypeScript 5.9.3 con `@types/react` 19.3.0 | Typecheck OK |
| TypeScript 7.0.2 | Es la última versión, no validada en esta fase |

## 6. Diferencias frente a 0.4.8

- 0.4.8 fijó TypeScript 5.9; se validó `5.9.3`.
- La última versión publicada es TypeScript `7.0.2`; no se adoptó.
- React y React DOM están en `19.3.1`.
- Inertia React está en `3.11.0`; Inertia Laravel en `3.7.0`.
- Vite está en `8.3.8`, no en Vite 7.
- Tailwind CSS está en `4.3.5`.
- Node 24 ya es LTS de mantenimiento; Node 26 LTS está disponible pero no autorizado.

## 7. Pruebas ejecutadas

```powershell
node -v
npm -v
node -p "JSON.stringify({execPath:process.execPath,versions:process.versions,arch:process.arch,platform:process.platform,release:process.release},null,2)"
npm config get prefix
npm config get cache
npm config get registry
npm config get proxy
npm config get https-proxy
npm ls -g --depth=0
nvm list
nvm current
corepack --version
npm doctor
npm install --package-lock-only --ignore-scripts --no-audit --no-fund
npm install --no-audit --no-fund
npm run typecheck
npm run build
```

## 8. Evidencia

En `C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.4.9\evidence`:

- `node-version.txt`
- `npm-version.txt`
- `node-process.json`
- `npm-prefix.txt`
- `npm-cache.txt`
- `npm-registry.txt`
- `frontend-versions.txt`
- `frontend-typecheck.txt`
- `frontend-build.txt`

## 9. Condiciones

1. Node `24.16.0` es mantenimiento LTS, no LTS activo. Si el stack exige LTS activo, se debe autorizar Node 26 y actualizar NVM.
2. npm `11.13.0` funciona; no se actualizó a `12.2.2`.
3. TypeScript `5.9.3` es la versión validada. No cambiar a TS `7.0.2` sin una prueba específica de tipos y build.
4. El bin global de npm no está en PATH; usar scripts locales o `npx`.
5. No se instalaron dependencias frontend en el workspace de MB Barber.
6. No se inicializó Laravel.
