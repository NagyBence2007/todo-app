# Modellek, seederek és hitelesítés

Fogalmak:
 - Modell: Az adatbázis rekordjait és kapcsolatait képviseli a php kódban.
 - Seeder: Ez példa adatokat hoz létre.
 - Auth és Sanctum: regisztráció, bejelentkezés és token-hitelesítés
 - Middleware: A http kérést ellenőrzi mielőtt az eljut a controllerhez.
 - Polici: Egy modelhez tartozó jogosultsági szabályokat határoz meg.
 - Controller: Feldolgozza a kérést és választ ad.
 - Route: Az url és http metódust a controller művelethez rendeli.

## 1. Modellek

A modell felépítése:
 - use-ok
 - fillable: azok a mezők amiket az adatfelvétel során mi akarunk módosítani
 - hiddem: restapi által készített json-ban nem akarunk vissza adni
 - cast-olások: adott mezőhöz forduláskor mindig vérehajtandó típus módosításak
 - kapcsolatok: egy a többhöz-nél has many és belongsto

 <Todo modell>

 ```
    <?php

    namespace App\Models;

    use Illuminate\Database\Eloquent\Model;
    use Illuminate\Database\Eloquent\Relations\BelongsTo;

    class Todo extends Model
    {
        protected $fillable = [
            'user_id',
            'title',
            'description',
            'completed',
        ];

        protected $casts = [
            'completed' => 'boolean',
        ];

        public function user(): BelongsTo
        {
            return $this->belongsTo(User::class);
        }
    }

 ```

 <User modell>

 ```
    <?php

    namespace App\Models;

    // use Illuminate\Contracts\Auth\MustVerifyEmail;
    use Database\Factories\UserFactory;
    use Illuminate\Database\Eloquent\Factories\HasFactory;
    use Illuminate\Database\Eloquent\Relations\HasMany;
    use Illuminate\Foundation\Auth\User as Authenticatable;
    use Illuminate\Notifications\Notifiable;

    class User extends Authenticatable
    {
        /** @use HasFactory<UserFactory> */
        use HasFactory, Notifiable;

        /**
         * The attributes that are mass assignable.
         *
         * @var list<string>
         */
        protected $fillable = [
            'name',
            'email',
            'password',
            'role',
        ];

        /**
         * The attributes that should be hidden for serialization.
         *
         * @var list<string>
         */
        protected $hidden = [
            'password',
            'remember_token',
        ];

        /**
         * Get the attributes that should be cast.
         *
         * @return array<string, string>
         */
        protected function casts(): array
        {
            return [
                'email_verified_at' => 'datetime',
                'password' => 'hashed',
            ];
        }

        public function todos(): HasMany
        {
            return $this->hasMany(Todo::class);
        }

        public function isAdmin(): bool
        {
            return $this->role == 'admin';
        }
    }

 ```

## 2. Seederek:

Seederelés/seederek:
 - én állítom elő a mező értékeket, nem pedig magától
 - factory: nem én állítom elő, hanem valami gyár és ez megy bele majd az adatbázisba
 - seederelés: 2 opció amikor én töltöm fel, és amikor meghívom a factoryt
 - `php artisan make:seeder UserSeeder`
 - `php artisan make:seeder TodoSeeder`

Seeder létrehozása:
 - UserSeeder elkészítése
 - Parancs: `User::create([]);`
 - az asszociatív tömbben a feltöltendő mezőket, és azok mint kulcsokat és azok értékeit adjuk meg ilyen nyíllal (=>) elválesztva

 ```
 User::create([
     'name' => 'Admin Attila',
     'email' => 'admin@example.com',
     'password' => 'adminpw',
     'role' => 'admin',
 ]);
 
 User::create([
     'name' => 'User Ubul',
     'email' => 'user@example.com',
     'password' => 'userpw',
 ]);
 ```

TodoSeeder létrehozása:
 ```
  DB::transaction(function() {
      $admin = User::where('email', 'admin@example.com')->firstOrFail();
      $user = User::where('email', 'user@example.com')->firstOrFail();
 
      Todo::firstOrCreate([
          'user_id' => $admin->id,
          'title' => 'Admin Task 1',
      ]);
 
      Todo::firstOrCreate([
          'user_id' => $user->id,
          'title' => 'User Task 1',
      ]);
  });
 ```

 - A DB:transaction az atomizálást jelenti, tehát vagy az egész lefut vagy semmi, de működik ez nélkül is
 - firstOrFail megkeresi az első illeszkedő rekordot vagy hibát ad ki
 - firstOrCreate megkeresi a kapcsolt rekordot és csak uttána hoz létre új elemet

DatabaseSeeder létrehozása:
 ```
 $this->call([
     UserSeeder::class,
 ]);
 ```

Seeder meghívása:
 - `php artisan db:seed`

Seeder ellenőrzése:
 - a localhost:8081-és adminer-ben

> [!CAUTION]
> !!!Migráció és seedelés újra futtatása!!!:
> - `php artisan migrate:fresh --seed`

Migráció ellenőrzés:
 - `php artisan migrate:status`

## 3. Middleware és policy

Middleware: útvonal védi az auth:sanctum-mal hitelesít, hogy az adott felhasználó elérheti-e az adott végpontot

Policy: Az adott modellen végzett műveletet ellenőrzi, hogy például törölhet-e feladatot

Példák:
 - token nélkül valaki feladatot törölne: middleware
 - normál user, más feladatát törölné: policy
 - az admin, más feladatát törölné: policy
 - normál user, az admin listát szeretné lekérni: middleware

Middleware létrehozása:
 - `php artisan make:middleware EnsureAdmin`

Middle ware tartalma:
```
if (!$request->user() || !$request->user()->isAdmin()) {
    return response()->json(['message' => 'Nincs hozzá jogod kisbarát.'], 403);
}

return $next($request);
```

Policy létrehozása:
 - `php artisan make:policy TodoPolicy --model=Todo`

TodoPolicy tartalma:
```
<?php

namespace App\Policies;

use App\Models\Todo;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TodoPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Todo $todo): bool
    {
        return $user->id === $todo->user_id;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Todo $todo): bool
    {
        return $user->id === $todo->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Todo $todo): bool
    {
        return $user->id === $todo->user_id;
    }
}
```

Middleware alias és json hibák a backend/bootstrap/app.php-ban:
```
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => App\Http\Middleware\EnsureAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn ($request, $exceptions) => 
             $request->is('api/*') || $request->expectsJson()
        );
    })->create();

```

## 4. Kontroller létrehozása
 - `php artisan make:controller Api/UserController --api`
 - `php artisan make:controller Api/UserController --api`
 - `php artisan make:controller Api/AuthController`

AuthController elkészítése:

```
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $data['name'] ,
            'email' => $data['email'],
            'password' => bcrypt($data['password']),
        ]);

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('api')->plainTextToken,
        ], 201);
    }
```

Ehhez a függvényhez tartozó végpont létrehozása az api.php-ben:
 - `use App\Http\Controllers\Api\AuthController;`
 - `Route::post('/register', [AuthController::class, 'register']);`

Javítások:
 - User modelben:
 - `use Laravel\Sanctum\HasApiTokens;`
 - `use HasFactory, Notifiable, HasApiTokens`

 - AuthControllerben:
 - `use Laravel\Sanctum\PersonalAccessToken;`
 - `use Illuminate\Support\Facade\Hash;`

Végpont tesztelése postman-el
 - register (POST):
    - {{base_url}}/register

    - Headers:
        - Accept | application/json
        - Content-Type | application/json
    
    - Body:
        - raw
        - ```
        {
          "name": "Boxy",
          "email": "boxy@admin.com",
          "password": "boxyadmin123",
          "password_confirmation": "boxyadmin123"
        }
        ```

 - login (POST):
    - {{base_url}}/login

    - Headers:
        - Accept | application/json
        - Content-Type | application/json
    
    - Body:
        - raw
        - ```
        {
          "email": "paimon@user.com",
          "password": "foodforever123"
        }
        ```

 - me (GET):
    - {{base_url}}/me

    - Authorization:
        - Bearer Token

    - Headers:
        - Accept | application/json
        - Content-Type | application/json

 - logout (POST):
     - {{base_url}}/logout

    - Authorization:
        - Bearer Token

api.php:
 - `Route::post('/register', [AuthController::class, 'register']) -> middleware('throttle:10,1');`
 - `Route::post('/login', [AuthController::class, 'login']);`
 - `Route::get('/me', [AuthController::class, 'me'])->middleware('auth:sanctum');`
 - `Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');`

```
    // user bejelentkezése
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (!auth()->attempt($credentials)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $user = auth()->user();
        return response()->json([
            'user' => $user,
            'token' => $user->createToken('api')->plainTextToken,
        ]);
    }
```

```
    // user adatainak lekérése
    public function me(Request $request)
    {
        return response()->json($request->user());
    }
```

```
    // user kijelentkezése
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => $request->user()->name . ' logged out successfully']);
    }
```