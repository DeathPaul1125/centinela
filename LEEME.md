# Licencias Centinela

Gestor de licencias de Centinela: aquí se crean los clientes y sus licencias, y contra este
sitio validan su licencia las instalaciones de Centinela.

Laravel 12 + Inertia + Vue 3. Requiere PHP 8.2 o superior con las extensiones `sodium`,
`pdo_mysql` (o `pdo_sqlite`), `mbstring` y `openssl`.

## Cómo funciona

1. Creas un cliente y una licencia. La licencia tiene una **clave** (`CENT-XXXXX-XXXXX-XXXXX-XXXXX`).
2. El cliente escribe la clave en su consola de Centinela (Sistema → Licencia). Su servidor llama a
   este sitio, que le devuelve la licencia firmada y registra la activación.
3. Centinela revalida solo cada cierto tiempo. Si suspendes, revocas o dejas vencer la licencia,
   o liberas la activación, el servidor del cliente queda bloqueado en la siguiente revalidación.
4. Si el servidor del cliente no logra conectarse, la licencia sigue activa los "días sin conexión"
   de la licencia (14 por defecto) y después se bloquea.

Para servidores sin internet se puede emitir un **token sin conexión** desde la ficha de la
licencia, con la huella del servidor del cliente. Ese token no se puede revocar: vale hasta el
vencimiento.

La dirección de este sitio va fija dentro de Centinela (`LICENSE_SERVER_URL` en
`crates/centinela-server/src/config.rs`): no se configura en cada instalación ni se puede
cambiar desde `centinela.env`. Si el sitio cambia de dirección hay que recompilar Centinela.

## Subir al hosting

1. Genera el paquete: `powershell -ExecutionPolicy Bypass -File empaquetar.ps1`.
   Deja `instaladores\licencias-centinela-hosting.zip` con todo incluido (no hacen falta Composer
   ni Node en el hosting).
2. Crea una base de datos MySQL y un usuario en el panel del hosting.
3. Sube el zip y descomprímelo en la carpeta del dominio o subdominio.
   - Lo ideal es que la carpeta pública del dominio apunte a `public/`.
   - Si el hosting no lo permite, descomprime directamente en la carpeta del dominio: el
     `.htaccess` incluido envía todo a `public/`.
4. Edita el archivo `.env` (viene dentro del paquete) y completa:
   - `APP_URL`: la dirección del sitio, con `https://`.
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
   - `LICENSE_PRIVATE_KEY`: el contenido de `keys/license-private.key` (64 caracteres).
5. Abre `https://tu-sitio/instalar`. Crea las tablas y te lleva al registro.
   Con terminal en el hosting, el equivalente es `php artisan migrate --force`.
6. Registra tu cuenta. **Solo se puede registrar la primera**; después el registro se cierra.
7. En Resumen, comprueba que la "clave pública de firma" es la misma que lleva el programa
   (`crates/centinela-license/keys/public.key`). Si no coincide, Centinela rechazará las licencias.

Las carpetas `storage/` y `bootstrap/cache/` deben tener permiso de escritura.

### La clave privada

Quien tenga `LICENSE_PRIVATE_KEY` puede fabricar licencias. Vive solo en el `.env` del hosting;
no la subas a repositorios ni la envíes por correo. Guarda una copia aparte: si se pierde hay que
generar un par nuevo y recompilar Centinela con la nueva clave pública.

## Órdenes útiles

```
php artisan licencias:admin correo@dominio.com     # crea un usuario o le cambia la contraseña
php artisan licencias:clave --publica=<hex>        # comprueba la clave de firma
php artisan test                                   # pruebas automáticas
```

## Desarrollo local

```
composer install
npm install
copy .env.example .env && php artisan key:generate
php artisan migrate
npm run build        # o: npm run dev
php artisan serve --port=8001
```

En `.env` local, `LICENSE_PRIVATE_KEY_PATH=../keys/license-private.key` usa la clave del proyecto
sin copiarla.

## API

```
POST /api/v1/licenses/activate
POST /api/v1/licenses/validate
  { "license_key", "fingerprint", "product", "version", "hostname", "agents" }
200 { "token": "<datos>.<firma>" }
4xx { "message": "motivo" }
```

Centinela trata cualquier respuesta 4xx como un rechazo y desactiva la licencia; por eso el
límite de peticiones y los fallos de configuración responden 503.
