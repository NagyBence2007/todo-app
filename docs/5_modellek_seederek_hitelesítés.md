Fogalmak:
 - Modell: Az adatbázis rekordjait és kapcsolatait képviseli a php kódban.
 - Seeder: Ez példa adatokat hoz létre.
 - Auth és Sanctum: regisztráció, bejelentkezés és token-hitelesítés
 - Middleware: A http kérést ellenőrzi mielőtt az eljut a controllerhez.
 - Polici: Egy modelhez tartozó jogosultsági szabályokat határoz meg.
 - Controller: Feldolgozza a kérést és választ ad.
 - Route: Az url és http metódust a controller művelethez rendeli.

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

!!!Migráció és seedelés újra futtatása!!!:
 - `php artisan migrate:fresh --seed`

Migráció ellenőrzés:
 - `php artisan migrate:status`