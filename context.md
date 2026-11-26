# context.md — Documento de traspaso del proyecto

**Fecha:** 2026-11-26  
**Proyecto:** Laravel 12 (skeleton) en `C:\xampp3\htdocs\laravel`  
**Entorno:** XAMPP 3, PHP 8.2.12 (CLI en `C:\xampp3\php\php.exe`), SQLite, sin `git` disponible en el PATH (hay carpeta `.git`, pero el harness reporta que no es repo activo).  
**Estado:** Trabajo completado y verificado. No hay tareas pendientes obligatorias; este archivo existe para que otro agente pueda continuar sin perder contexto.

---

## 1. Resumen de lo implementado

El proyecto tiene **tres bloques funcionales** conviviendo:

1. **CRUD de productos sobre JSON** (preexistente, conservado).
2. **Login web con sesión + captcha de suma** (nuevo).
3. **API REST stateless con JWT** (nuevo).

Idea clave: la plataforma web usa **cookie de sesión del lado servidor**; la API usa **Bearer JWT** y no toca sesiones ni CSRF.

---

## 2. Comandos útiles

```powershell
# PHP no está en el PATH; usar siempre la ruta completa
$php = 'C:\xampp3\php\php.exe'

& $php artisan serve          # http://127.0.0.1:8000
& $php artisan test           # 12 pruebas / 61 aserciones (última ejecución: OK)
& $php artisan route:list     # 23 rutas registradas
& $php artisan migrate:status # 3 migraciones registradas como Ran
& $php composer.phar require ...
```

> `php -v` directo falla en PowerShell; usar `& C:\xampp3\php\php.exe -v`.

---

## 3. Archivos creados / modificados

### Autenticación compartida (web + API)

| Archivo | Contenido relevante |
|---|---|
| `database/usuarios.json` | Usuarios `admin` y `demo`, contraseñas **bcrypt cost 12**, campo `remember_token`. Credenciales de prueba: `admin / 123456`, `demo / demo123`. |
| `app/Models/UsuarioJson.php` | Implementa `Illuminate\Contracts\Auth\Authenticatable` vía trait. `getKeyName()` devuelve `usuario` (identificador de sesión/JWT). Métodos `desdeArray()`, `toArray()`, `tieneRol()`. |
| `app/Providers/JsonUserProvider.php` | Implementa `UserProvider`. Lee el JSON con `database_path('usuarios.json')`. `validateCredentials()` usa `Hash::check()` si el hash empieza con `$2y$`/`$argon2`, si no `hash_equals()` (texto plano, solo práctica). `updateRememberToken()` reescribe el JSON con `LOCK_EX`. `rehashPasswordIfRequired()` es no-op. |
| `app/Providers/AppServiceProvider.php` | En `register()` registra **dos** cosas: `Auth::provider('json', ...)` y `Auth::viaRequest('jwt', ...)`. El callback JWT lee `$request->bearerToken()`, valida con `JwtService`, toma `claims['sub']` y llama al provider `users` → `retrieveById()`. **No inicia sesión**. |
| `config/auth.php` | Guard `web` = `session` + provider `users`. Guard `api` = driver `jwt` + provider `users`. Provider `users` = `json` con ruta `database/usuarios.json`. Se conservó `eloquent_users` como alternativa. |

### Login web (sesión + captcha)

| Archivo | Contenido relevante |
|---|---|
| `app/Http/Controllers/LoginController.php` | `mostrarFormulario()`, `autenticar()`, `cerrarSesion()`, `panel()`, `generarCaptcha()`. El captcha guarda en sesión `login.captcha = ['a','b','respuesta' => Hash::make(sum)]`; solo se muestran `a` y `b`. Tras fallo se regenera. Usa `Auth::attempt(...)`, `redirect()->intended(route('panel'))`, `Auth::logout()` + `session()->invalidate()` + `regenerateToken()`. |
| `resources/views/login.blade.php` | Formulario con `@csrf`, errores, `old()`, suma, checkbox `recordar`. **Contiene credenciales de prueba visibles: quitar en producción.** |
| `resources/views/panel.blade.php` | Muestra `$usuario->nombre`, enlace a productos y formulario de logout. |
| `routes/web.php` | `/login` (GET/POST, POST con `throttle:10,1`), `/logout`, `/panel`, y **todo el CRUD de productos dentro de `Route::middleware('auth')`**. `/` y `/holaMundoCC` siguen públicos. |

### API REST con JWT

| Archivo | Contenido relevante |
|---|---|
| `composer.json` / `composer.lock` | `firebase/php-jwt: ^7.2` (instalado v7.2.2). La rama 6.x fue rechazada por aviso de seguridad `PKSA-y2cr-5h3j-g3ys`. |
| `.env` / `.env.example` | `JWT_SECRET=...` (valor local ya generado, **no copiar a un repo**), `JWT_TTL=60`, `JWT_ISSUER=http://localhost`. Si `JWT_SECRET` falta o tiene <32 caracteres, `JwtService` lanza `RuntimeException`. Regenerar con `php -r "echo bin2hex(random_bytes(32));"`. |
| `config/jwt.php` | `secret`, `ttl` (minutos), `algo` (`HS256`), `issuer`. |
| `app/Services/JwtService.php` | `emitir(UsuarioJson)` construye claims `iss, iat, nbf, exp, jti, sub, nombre, roles` y devuelve `access_token`, `token_type: Bearer`, `expires_in`, `exp`. `validar(string)` usa `JWT::decode` con `Key`, verifica firma/vigencia vía librería y comprueba `iss`; cualquier `Throwable` → `null`. |
| `app/Http/Controllers/Api/AuthController.php` | `login()` valida con `Validator` (422 JSON), usa el provider **directamente** (`retrieveByCredentials` + `validateCredentials`) para **evitar el guard web/sesión**, y devuelve token + perfil. `me()` devuelve `$request->user()`. `logout()` responde 200 informando que el cliente debe borrar el token. |
| `app/Http/Controllers/Api/ProductoController.php` | `index, store, show, update, destroy` sobre `App\Models\Producto`. Códigos: 200, 201, 204, 404, 422. Respuestas `{success, data}` / `{message, errors}`. |
| `routes/api.php` | `POST /api/login` público con `throttle:10,1`. Grupo `auth:api`: `GET /api/me`, `POST /api/logout`, `Route::apiResource('/productos', ProductoController::class)`. |
| `bootstrap/app.php` | En `withExceptions()` renderiza `AuthenticationException` → 401 JSON y `AuthorizationException` → 403 JSON cuando `$request->is('api/*')`. Esto evita que la API redirija a `/login` aunque el cliente no envíe `Accept: application/json`. |

### Productos (sin cambios relevantes)

`app/Models/Producto.php` usa métodos estáticos y la ruta fija `database_path('productos.json')`: `obtenerTodos()`, `crear()`, `eliminar()`, `obtenerPorId()`, `actualizar()`. No es Eloquent. `database/productos.json` conserva los 3 productos originales (ids 3, 7, 8).

### Pruebas

| Archivo | Pruebas |
|---|---|
| `tests/Feature/LoginTest.php` | 4 pruebas: panel protegido, login/logout, captcha incorrecto, contraseña incorrecta. |
| `tests/Feature/ApiLoginTest.php` | 6 pruebas: login+me, credenciales inválidas/validación, sin token, token modificado, token expirado, CRUD REST. **Guarda y restaura `database/productos.json` en `setUp()/tearDown()`**. |
| `phpunit.xml` | `SESSION_DRIVER=array`, `DB_DATABASE=:memory:`, `JWT_SECRET` de prueba fijo (44 chars), `JWT_TTL=60`, `JWT_ISSUER=http://localhost`. |

Último resultado: `Tests: 12 passed (61 assertions)`.

---

## 4. Rutas actuales

```text
GET|HEAD  /                         (pública, devuelve "Hola mundo")
GET|HEAD  holaMundoCC               (pública)
GET|HEAD  login                     LoginController@mostrarFormulario
POST      login                     LoginController@autenticar (throttle 10/min)
POST      logout                    LoginController@cerrarSesion (auth)
GET|HEAD  panel                     LoginController@panel (auth)
GET|HEAD  productos_json            ProductoController@index (auth)
POST      productos                 (auth)
DELETE    productos/{id}            (auth)
PUT       productos/{id}            (auth)
GET|HEAD  productos/{id}/edit       (auth)
POST      api/login                 Api\AuthController@login (throttle 10/min)
GET|HEAD  api/me                    (auth:api)
POST      api/logout                (auth:api)
GET|HEAD  api/productos             Api\ProductoController@index (auth:api)
POST      api/productos             (auth:api)
GET|HEAD  api/productos/{producto}  (auth:api)
PUT|PATCH api/productos/{producto}  (auth:api)
DELETE    api/productos/{producto}  (auth:api)
```

Nota: el parámetro de ruta se llama `{producto}` pero el controlador recibe `string $id`; Laravel lo pasa por posición, funciona correctamente.

---

## 5. Puntos delicados / decisiones tomadas

1. **La tabla `sessions` ya existe físicamente** en `database/database.sqlite` (columnas `id, user_id, ip_address, user_agent, payload, last_activity`), pero **no aparece en `migrate:status`**. No se añadió migración para no duplicarla. Si se parte de cero en otro equipo, hace falta `php artisan make:session-table && php artisan migrate`.
2. `SESSION_DRIVER=database` y `CACHE_STORE=database` en `.env`; el throttle depende del caché.
3. Ejecutar pruebas con `SESSION_DRIVER=database` + `DB_DATABASE=:memory:` falla con `no such table: sessions`. El default de `phpunit.xml` (`array`) es el correcto. Para probar con el driver real, apuntar `DB_DATABASE` al sqlite del proyecto.
4. El login de API **no usa `Auth::attempt()`**: eso activaría el guard `web`, sesión y CSRF. Por eso se llama al provider directamente.
5. `Auth::provider('json', ...)` y `Auth::viaRequest('jwt', ...)` se registran en el mismo `register()`; el orden no importa porque se resuelven en tiempo de petición.
6. `JwtService::validar()` no comprueba `sub`; lo comprueba el callback de `viaRequest`. Si se reutiliza el servicio en otro contexto, validar `sub` también.
7. El `logout` de la API es **stateless**: no hay denylist ni revocación. Si se requiere revocar tokens antes de `exp`, añadir `jti` a caché con TTL hasta `exp` y verificarlo en `viaRequest`.
8. `role` claims viajan en el token, pero `/api/me` y el guard recuperan el usuario **fresco desde el JSON**, así que cambios de roles se reflejan sin refrescar token.
9. `git` no está disponible en el PATH, así que no se pudo registrar un `git status`. La carpeta `.git` existe pero el entorno no la reconoce como repo activo.
10. Se usó `firebase/php-jwt` en vez de `tymon/jwt-auth` por compatibilidad con Laravel 12 y para no depender de comandos de publicación de configuración.

---

## 6. Cómo verificar que todo sigue bien

```powershell
$php = 'C:\xampp3\php\php.exe'
& $php artisan test
& $php artisan route:list

# Login API
curl -X POST http://127.0.0.1:8000/api/login `
  -H "Content-Type: application/json" -H "Accept: application/json" `
  -d '{"usuario":"admin","password":"123456"}'

# Copiar access_token y probar
curl http://127.0.0.1:8000/api/me -H "Authorization: Bearer <TOKEN>"
curl http://127.0.0.1:8000/api/productos -H "Authorization: Bearer <TOKEN>"
```

---

## 7. Posibles mejoras pendientes (no implementadas)

- Denylist de JWT por `jti` en caché para logout real / revocación.
- Refresh tokens (rotación), además del access token de 60 min.
- Middleware de roles para la API (ej. solo `admin` puede borrar).
- Quitar las credenciales de prueba de `resources/views/login.blade.php`.
- Mover usuarios de JSON a base de datos y hashear con `bcrypt` vía factory/seed.
- Documentación OpenAPI/Swagger de la API.
- En producción: `SESSION_SECURE_COOKIE=true`, HTTPS, `APP_DEBUG=false`, `JWT_SECRET` fuera del repo.

---

## 8. Estado final

Todo el código está escrito, sintácticamente validado y cubierto por pruebas. El último cambio fue la creación de este `context.md`. Si otro agente retoma el trabajo, debe empezar por ejecutar `artisan test` y leer las secciones 3 y 5 antes de tocar `config/auth.php`, `AppServiceProvider` o `JwtService`.
