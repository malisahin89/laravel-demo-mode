# Laravel Demo Mode

**[English](#english)** · **[Türkçe](#türkçe)** · by [malisahin89](https://github.com/malisahin89) · [malisahin.com](https://malisahin.com)

---

# English

A Composer package that puts your Laravel application into a **read-only demo mode** via `.env` settings.

Visitors can log in to the admin panel and list, search, filter and view records,
but nothing can be **created, changed or deleted**. You don't need to touch your existing
controllers, models or Livewire components.

Typical use case: sharing your project's admin panel credentials in a job interview or with a client.

```env
DEMO_MODE=true
DEMO_MODE_PROTECT_DATABASE=true
```

**In short:** database writes ✅ blocked · file uploads/deletes ✅ blocked · login, listing,
search and logging ✅ keep working.

## How does it work?

When demo mode is on, the package steps in whenever your application tries to **save, change or
delete data, or upload a file**, and stops the operation. The visitor sees the message
*"Demo modunda bu işlem gerçekleştirilemez."* ("This action cannot be performed in demo mode.";
change it with `DEMO_MODE_MESSAGE`). Your database and files stay untouched.

Browsing pages, logging in, listing, searching and viewing files work as usual.

When demo mode is off (`DEMO_MODE=false`), the package is completely inactive and your application runs normally.

## 5-minute setup (checklist)

- [ ] **1.** Install the package: `composer require malisahin89/laravel-demo-mode`
- [ ] **2.** Add to your `.env`:
  ```env
  DEMO_MODE=true
  DEMO_MODE_PROTECT_DATABASE=true
  DEMO_MODE_MESSAGE="This action is disabled in demo mode."
  ```
- [ ] **3.** Clear the config cache: `php artisan config:clear`
- [ ] **4.** Using Filament? Nothing else to do; every Resource is protected automatically.
  **Not** using Filament (classic Blade + Controller)? Add 3 lines to your layout to show the
  error message ([how?](#classic-laravel-projects-blade--controller)).
- [ ] **5.** Test it: log in to the admin panel and try to add a record, delete one and upload a file.
  You should get a warning each time.

That's it. The remaining sections cover special cases and fine-tuning.

## Features

- Turned on/off via `.env`; in normal mode it does not interfere with your application at all.
- **Eloquent protection:** `create`, `save`, `update`, `delete`, `forceDelete`, `restore`, `touch`, `increment`, `decrement` are blocked automatically.
- **Filament 4 / 5:** Create, Edit, Delete, Force Delete, Restore, Replicate, Reorder and bulk action buttons are hidden and rejected server-side. Relation managers become read-only.
- **Livewire:** blocked actions show a friendly notification instead of a 403 error modal.
- **File protection:** writes/deletes/moves through `Storage` and every HTTP request carrying a file are blocked; viewing and downloading files still works.
- **Logs keep working:** Laravel log files are always written; database logging is allowed via table/model exceptions.
- **Optional database protection:** bulk queries, `DB::table()`, raw SQL and `saveQuietly()` are caught too.
- **Login/logout work:** "Remember me" login and logout don't break in demo mode.
- JSON responses for API requests, the standard Laravel error page for web requests.
- Works on shared hosting without any extra services.

## Requirements

| | Version |
|---|---|
| PHP | 8.2+ (8.3+ for Laravel 13) |
| Laravel | 12.x, 13.x |
| Filament | 4.x, 5.x (optional) |
| Livewire | 4.x (optional; 3.x targeted but not yet tested) |
| Database | Any driver Laravel supports |

Filament and Livewire are optional; when installed, their integrations activate automatically.

## Installation

### 1. Install the package

```bash
composer require malisahin89/laravel-demo-mode
```

**Or straight from GitHub** (before it is published on Packagist), add to your `composer.json`:

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/malisahin89/laravel-demo-mode" }
    ]
}
```

```bash
composer require malisahin89/laravel-demo-mode:^1.0
```

The service provider and the `DemoMode` facade are **auto-discovered**; no manual registration needed.

### 2. (Optional) Publish the config file

```bash
php artisan vendor:publish --tag=demo-mode-config
```

This creates `config/demo-mode.php`. The defaults are fine for most projects.

### 3. Configure `.env`

**Recommended (full protection):**

```env
DEMO_MODE=true
DEMO_MODE_READONLY=true
DEMO_MODE_PROTECT_DATABASE=true
DEMO_MODE_LOG_CHANNEL=daily
```

| Line | What it does |
|---|---|
| `DEMO_MODE=true` | Turns demo mode on. Eloquent, filesystem (Storage) and upload protection are active **immediately** |
| `DEMO_MODE_READONLY=true` | Blocks writes (already `true` by default) |
| `DEMO_MODE_PROTECT_DATABASE=true` | Also blocks bulk queries, `DB::table()`, raw SQL, `saveQuietly()` and pivot operations. **Off by default; turn it on** |
| `DEMO_MODE_LOG_CHANNEL=daily` | Optional: logs blocked attempts under `storage/logs` |

With these settings:

- ✅ Nothing can be written to the database by any route (except session/cache/queue tables).
- ✅ No file can be uploaded, deleted or moved (including the `public` folder).
- ✅ Login/logout, listing, search, filtering and viewing/downloading files work.
- ✅ Log files keep being written.
- ⚠️ `file_put_contents()`, `File::put()`, e-mail, SMS and external API calls are not blocked automatically;
  see [What is and isn't protected?](#what-is-and-isnt-protected)

> If your application writes to another table on every request (notifications, logs, stats) after you
> enable database protection, add that table to `except_tables`; see [Writable tables](#writable-tables).

### 4. Refresh the config cache

If you use `config:cache` in production, `.env` changes only take effect after the cache is refreshed:

```bash
php artisan config:clear
# or
php artisan config:cache
```

## Quick reference

| What do you want? | What to do |
|---|---|
| Turn demo mode on | `.env` → `DEMO_MODE=true` |
| Turn demo mode off | `.env` → `DEMO_MODE=false` |
| Protect the Filament panel | Nothing: automatic |
| Close Create/Edit pages entirely | Add `create`, `update` to `blocked_abilities` |
| Hide Attach/Detach in relation managers | Add `use HasDemoModeRelationProtection;` |
| Also protect `DB::table()` / bulk queries | `.env` → `DEMO_MODE_PROTECT_DATABASE=true` |
| Protect a specific route | `->middleware('demo.readonly')` |
| Protect a specific block of code | `DemoMode::preventWrites();` |
| Run migrate/seed on the server | `.env` → `DEMO_MODE_PROTECT_CONSOLE=false` |

## Protection layers

| Layer | Default | What it does |
|---|---|---|
| Eloquent | On | Blocks every write made through model events |
| Authorization (Gate) | On | Hides Filament buttons, denies write abilities for `@can` / `authorize()` |
| Livewire | On | Shows blocked actions as a notification |
| Middleware | When added to a route | Closes specific routes entirely |
| Filesystem | On | Blocks writes/deletes/moves on `Storage` disks |
| Uploads | On | Rejects HTTP requests that carry files |
| Database | **Off** | Catches every SQL write statement before it runs |

Every blocked operation throws `MaliSahin89\DemoMode\Exceptions\DemoModeException`
(an `HttpException`, **403** by default). The operation is stopped before reaching the database.

## Filament integration

### Resources: nothing to do

Once the package is installed, **every Filament Resource is protected automatically**.

In demo mode:

- **Open but don't save:** Create and Edit pages. Visitors can see forms and change fields, but
  **nothing is saved when they hit "Save"** and a notification is shown.
- **Hidden and rejected:** Delete, Bulk delete, Force delete, Restore, Replicate, Reorder buttons.
- **Working:** listing, search, filtering, sorting, pagination, viewing.
- Works with Resources that have a policy, have none, or contain their own authorization code
  (`getAuthorizationResponse()`, `canEdit()` etc.); it doesn't conflict with your role/permission system.
- With demo mode off it changes nothing; your policies and role checks work as before.

> **How?** Filament consults Laravel's `Gate` on every authorization check. In demo mode the package
> denies abilities like `delete`, `restore`, `replicate` at the Gate level
> (`config('demo-mode.blocked_abilities')`). Saving is stopped at the database layer.

### Closing Create/Edit pages entirely

If visitors shouldn't see the forms at all, add `'create'` and `'update'` to `blocked_abilities` in
`config/demo-mode.php`. The Create/Edit buttons are then hidden and the pages return 403. Note: in
Resources without a View page, record details can't be viewed either.

### Relation managers and ManageRelatedRecords pages (optional)

Create/Edit/Delete buttons in relation managers are closed automatically through the Gate. However,
Filament does **not** consult the Gate for **Attach, Detach, Associate, Dissociate and Import**. To hide
those too, add the trait to the relation manager (without it the buttons stay visible but the operation
is still blocked by database protection):

```php
use Filament\Resources\RelationManagers\RelationManager;
use MaliSahin89\DemoMode\Filament\Concerns\HasDemoModeRelationProtection;

class CommentsRelationManager extends RelationManager
{
    use HasDemoModeRelationProtection;

    protected static string $relationship = 'comments';
}
```

The same trait works on `ManageRelatedRecords` pages.

### Custom Pages and Actions

Your own actions aren't protected automatically (the package can't know whether they change data).
Use `visible` to hide the button and `preventWrites` on the server side:

```php
use MaliSahin89\DemoMode\Facades\DemoMode;

Action::make('approve')
    ->visible(fn () => DemoMode::canWrite())
    ->action(function (Order $record) {
        DemoMode::preventWrites();   // visibility alone is not security

        $record->approve();
    });
```

## Classic Laravel projects (Blade + Controller)

The package works **as is** in projects built with classic controllers and Blade forms. No controller changes needed.

When a form is submitted in demo mode (Save, Update, Delete, Upload):

1. The operation is blocked; the database and files don't change.
2. The visitor is **sent back to the form page** (no 403 page).
3. The error message is flashed to `session('error')`.
4. Their input is kept (`old('title')` works; password fields are not kept, for security).

Show the message in your main layout (e.g. `resources/views/layouts/app.blade.php`):

```blade
@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
```

If you already use another key (e.g. `session('warning')`), change `flash_key` in the config.

Show a demo banner with the `@demomode` directive:

```blade
@demomode
    <div class="demo-banner">This is a demo. Creating, editing and deleting are disabled.</div>
@enddemomode
```

| Request | Result |
|---|---|
| Form submission (POST, PUT, PATCH, DELETE) | Redirect back + `session('error')` + old input |
| File upload form | Same redirect back, file not saved |
| `GET` link that changes data (e.g. `/posts/5/delete`) | 403 page (avoids redirect loops) |
| AJAX / API (`Accept: application/json`) | `{"message": "..."}` + 403 |
| Previous page unknown | 403 page |

For a 403 page every time instead of redirecting back: `'web_response' => 'abort'`.

## Livewire integration

Nothing to do. Eloquent writes in Livewire components are blocked automatically. Search, filter and
pagination requests are **not affected** (POST requests aren't blocked blindly).

Instead of a 403 error modal:

- **With Filament installed:** a red Filament notification is shown.
- **Without it:** a `demo-mode-blocked` browser event is dispatched. Catch it in your layout:

```html
<div x-data @demo-mode-blocked.window="alert($event.detail.message)"></div>
```

For components using the Query Builder, add `DemoMode::preventWrites();` or turn on
[database protection](#database-level-protection).
To get the classic 403 instead: `'protection' => ['livewire' => false]`.

## Route protection (middleware)

The package registers a `demo.readonly` middleware that closes a route entirely in demo mode:

```php
Route::middleware('demo.readonly')->group(function () {
    Route::post('/settings', [SettingsController::class, 'update']);
    Route::delete('/cache', [CacheController::class, 'clear']);
});
```

Web requests get Laravel's standard 403 page; JSON/API requests get `{ "message": "..." }`.

> Do **not** add this middleware globally: Livewire, search and AJAX requests also use POST.

## Database-level protection

Eloquent model events don't fire for some operations. To catch those as well:

```env
DEMO_MODE_PROTECT_DATABASE=true
```

**Every SQL statement** is then inspected and these are blocked:
`INSERT`, `UPDATE`, `DELETE`, `REPLACE`, `TRUNCATE`, `UPSERT`, `MERGE`, `ALTER`, `DROP`, `CREATE`, `RENAME`.
`WITH ... DELETE` (CTEs), queries prefixed with comments and multi-statement `DB::unprepared()` are caught too.

```php
User::where('active', false)->update(['active' => true]);
DB::table('users')->insert([...]);
DB::statement('DELETE FROM users');
$user->saveQuietly();
$post->tags()->attach(1);   // pivot operations
```

### Writable tables

Some tables must stay writable. Default list (Laravel's `database` session/cache/queue drivers):

```php
'except_tables' => [
    'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
],
```

| Usage | Table to add |
|---|---|
| Filament database notifications | `notifications` |
| spatie/laravel-activitylog | `activity_log` |
| Sanctum tokens (API login) | `personal_access_tokens` |
| Password reset | `password_reset_tokens` |
| Table prefix (`DB_PREFIX`) | Write it without the prefix; the package strips it |

Tables of models in `except_models` are writable automatically.

## File and upload protection

Both layers are **on by default**.

**1. Storage disks.** All built-in disks (`local`, `public`, `s3`, `ftp`, `sftp`) are protected:

| Blocked | Working |
|---|---|
| `put`, `putFile`, `putFileAs`, `writeStream` | `get`, `exists`, `missing` |
| `$file->store()`, `storeAs()`, `storePublicly()` | `url`, `temporaryUrl` |
| `append`, `prepend` | `download`, `response` |
| `delete`, `deleteDirectory`, `makeDirectory` | `files`, `allFiles`, `directories` |
| `move`, `copy`, `setVisibility` | `size`, `lastModified`, `mimeType` |

Filament `FileUpload`, Spatie Media Library and other packages using `Storage` are covered too.
Blocked operations throw `DemoModeException`; they don't silently return `false`.

**2. Requests carrying files.** Some uploads bypass `Storage`
(`$request->file('avatar')->move(public_path('uploads'))`), so a global middleware rejects
**every HTTP request carrying a file** with 403. Requests without files are unaffected.

**Exceptions:**

```php
'except_disks' => ['reports'],                  // disks writable in demo mode
'except_upload_paths' => ['api/telemetry/*'],   // paths allowed to receive uploads
```

To disable: `'protection' => ['filesystem' => false, 'uploads' => false]`.

> **Out of scope:** direct PHP/local file operations such as `file_put_contents()`, `fopen()`, the
> `File` facade, and custom drivers registered with `Storage::extend()`. Use `DemoMode::preventWrites()`
> for those. Laravel's own cache, session and compiled view files use this path and are intentionally not blocked.

## Logging in demo mode

File logs (`single`, `daily`, `stack`, `syslog`, `errorlog`, `slack`...) don't go through `Storage`
and are never affected. To log blocked attempts:

```env
DEMO_MODE_LOG_CHANNEL=daily
```

```text
[2026-12-06 10:15:02] production.NOTICE: Demo modunda yazma denemesi engellendi.
{"method":"POST","url":"https://site.com/admin/users","ip":"85.x.x.x","user_id":3}
```

Logs written to the database: add the model to `except_models`, or the table to `except_tables`
if written with the Query Builder. For a one-off write: `DemoMode::allowWrites(fn () => AuditLog::create([...]));`

## Manual protection and exceptions

```php
use MaliSahin89\DemoMode\Facades\DemoMode;

DemoMode::preventWrites();          // throws DemoModeException (403) in demo mode

if (DemoMode::canWrite()) { /* normal flow */ }

DemoMode::allowWrites(function () { // protection is restored afterwards, even on exceptions
    LoginLog::create(['user_id' => auth()->id()]);
});
```

Use `preventWrites()` for things the package can't catch: e-mail/SMS, external APIs, `File` facade operations.

```php
// config/demo-mode.php
'except_models' => [App\Models\VisitorLog::class],            // never add business data here
'allowed_attributes' => ['remember_token', 'last_login_at'],  // updates touching only these columns are allowed
```

## Configuration reference

### `.env` variables

| Variable | Default | Description |
|---|---|---|
| `DEMO_MODE` | `false` | Turns demo mode on |
| `DEMO_MODE_READONLY` | `true` | Blocks writes in demo mode. `false` = demo mode on but writes allowed |
| `DEMO_MODE_PROTECT_DATABASE` | `false` | Enables SQL-level protection |
| `DEMO_MODE_PROTECT_CONSOLE` | `true` | Protects Artisan commands too |
| `DEMO_MODE_LOG_CHANNEL` | `null` | Log channel for blocked attempts |
| `DEMO_MODE_MESSAGE` | `Demo modunda bu işlem gerçekleştirilemez.` | Message shown to the user |

### `config/demo-mode.php`

| Key | Default | Description |
|---|---|---|
| `enabled` | `env('DEMO_MODE', false)` | Demo mode |
| `readonly` | `env('DEMO_MODE_READONLY', true)` | Read-only |
| `protect_console` | `env('DEMO_MODE_PROTECT_CONSOLE', true)` | Protect console commands |
| `protection.eloquent` | `true` | Eloquent model events |
| `protection.middleware` | `true` | Register the `demo.readonly` alias |
| `protection.gate` | `true` | Deny write abilities at the Gate (Filament, `@can`, `authorize()`) |
| `protection.filament` | `true` | Enable the `HasDemoModeRelationProtection` trait |
| `blocked_abilities` | delete, restore, replicate, reorder, attach... | Abilities denied (buttons hidden) in demo mode |
| `protection.livewire` | `true` | Show notifications in Livewire |
| `protection.database` | `env('DEMO_MODE_PROTECT_DATABASE', false)` | SQL-level protection |
| `protection.filesystem` | `true` | Block writes on Storage disks |
| `protection.uploads` | `true` | Reject requests carrying files |
| `except_models` | `[]` | Writable models |
| `except_tables` | session/cache/queue tables | Writable tables under database protection |
| `except_disks` | `[]` | Writable Storage disks |
| `except_upload_paths` | `[]` | Paths allowed to receive uploads |
| `allowed_attributes` | `['remember_token']` | Columns allowed to change on their own |
| `log_channel` | `env('DEMO_MODE_LOG_CHANNEL')` | Log blocked attempts |
| `message` | `env('DEMO_MODE_MESSAGE', ...)` | Error message |
| `response_code` | `403` | HTTP status code |
| `web_response` | `'back'` | Classic forms: `'back'` redirects back, `'abort'` shows the 403 page |
| `flash_key` | `'error'` | Session key the message is flashed to |

> `protection.*` settings are read at boot; changing them at runtime has no effect.
> `enabled` and `readonly` are checked on every operation.

## API reference

`MaliSahin89\DemoMode\Facades\DemoMode` (or `app('demo-mode')`, or dependency injection via
`MaliSahin89\DemoMode\Contracts\DemoModeManager`):

| Method | Returns | Description |
|---|---|---|
| `enabled()` | `bool` | Is demo mode on? (Blade: `@demomode ... @enddemomode`) |
| `readonly()` | `bool` | Is read-only protection currently active? |
| `canWrite()` | `bool` | Can data be written right now? |
| `preventWrites()` | `void` | Throws `DemoModeException` if writing isn't allowed |
| `isExcluded(Model $model)` | `bool` | Is the model in `except_models`? |
| `allowWrites(callable $cb)` | `mixed` | Runs the callback with protection temporarily off |

## Shared hosting

1. Install locally with `composer require malisahin89/laravel-demo-mode`.
2. Upload together with `vendor` (or run `composer install --no-dev` on the server).
3. Add `DEMO_MODE=true` and `DEMO_MODE_PROTECT_DATABASE=true` to the server's `.env`.
4. Refresh the config cache. Without SSH, deleting `bootstrap/cache/config.php` is enough.

**Need to run migrate/seed?** Demo mode applies to the console too. Temporarily set
`DEMO_MODE_PROTECT_CONSOLE=false`, run the command, then revert it. Queue workers also run in the
console, so don't leave this `false` permanently in a demo environment.

## Recommended secure demo setup

This package is **application-level** protection. The safest setup for an interview or client demo:

1. Create a **separate copy** of the production database and point the demo at it (never at production).
2. Enable all layers with `DEMO_MODE=true` and `DEMO_MODE_PROTECT_DATABASE=true`.
3. If possible, give the demo database user write access only to the tables that need it.
4. Back up the demo database regularly.
5. Share demo account credentials, never real admin accounts.

## What is and isn't protected?

| Operation | Default layers | + Database layer |
|---|---|---|
| `Model::create()`, `save()`, `update()` | ✅ | ✅ |
| `delete()`, `forceDelete()`, `restore()` | ✅ | ✅ |
| `touch()`, `increment()`, `decrement()` | ✅ | ✅ |
| `saveQuietly()`, `deleteQuietly()` | ❌ | ✅ |
| `Model::where()->update()` / `->delete()` (bulk) | ❌ | ✅ |
| `Model::insert()`, `upsert()` | ❌ | ✅ |
| `attach()`, `detach()`, `sync()` (pivot) | ❌ | ✅ |
| `DB::table()->insert/update/delete()` | ❌ | ✅ |
| `DB::statement()`, `DB::unprepared()` | ❌ | ✅ |
| Filament Create/Edit/Delete/Restore/Bulk | ✅ (automatic) | ✅ |
| `@can('update')`, `$this->authorize('delete', $post)` | ✅ (returns false) | ✅ |
| "Remember me" login/logout | Allowed | Allowed |
| Reading, search, filtering, pagination | Works | Works |
| `Storage` writes/deletes/moves, `$file->store()` | ✅ (filesystem layer) | ✅ |
| HTTP requests carrying files (incl. `->move()`) | ✅ (upload layer) | ✅ |
| `File::put()`, `file_put_contents()` | ❌ → `preventWrites()` | ❌ → `preventWrites()` |
| Log files (`Log::info`) | Written | Written |
| E-mail, SMS, external APIs | ❌ | ❌ → `preventWrites()` |
| Writes inside stored procedures | ❌ | ❌ |

The package does **not** disable authentication, grant anyone permissions, wipe the database or modify demo data.

## Troubleshooting

**I set `DEMO_MODE=true` but nothing changed.** The config is cached. Run `php artisan config:clear`
or delete `bootstrap/cache/config.php`.

**I can't log in / I get 403 in demo mode.** Login probably updates a column other than
`remember_token` (e.g. `last_login_at`). Add it to `allowed_attributes`. With database protection on,
make sure your session table is in `except_tables`.

**Pages break after enabling database protection.** Your app writes to a table on every request.
Find it from the error and add the table to `except_tables` or the model to `except_models`.

**Filament buttons are still visible.** Delete, Restore, Replicate are hidden automatically
(Create/Edit stay open on purpose, saving is blocked); check that `protection.gate` is `true`.
For Attach/Detach use `HasDemoModeRelationProtection`; for custom actions use `->visible(fn () => DemoMode::canWrite())`.

**`php artisan migrate` / `db:seed` fails in demo mode.** Expected. Set `DEMO_MODE_PROTECT_CONSOLE=false` temporarily.

**Upload fields say "upload failed".** Expected. Use `except_upload_paths` to open a path.

**The form reloads but no message appears.** Your layout doesn't render `session('error')`; see
[Classic Laravel projects](#classic-laravel-projects-blade--controller) or change `flash_key`.

**Enabling demo mode in tests:**

```php
config(['demo-mode.enabled' => true, 'demo-mode.readonly' => true]);
```

## Local development and testing

To try the package locally, add to your project's `composer.json`:

```json
{
    "repositories": [
        { "type": "path", "url": "../laravel-demo-mode", "options": { "symlink": true } }
    ],
    "require": { "malisahin89/laravel-demo-mode": "@dev" }
}
```

Run the tests:

```bash
composer install
vendor/bin/phpunit
```

GitHub Actions runs the suite on a PHP 8.2–8.4 × Laravel 12/13 × Filament 4/5 matrix.

## License

MIT. See [LICENSE](LICENSE).

---

# Türkçe

Laravel uygulamanızı `.env` ayarlarıyla **salt okunur demo moduna** alan Composer paketi.

Admin paneline giriş yapılabilir, kayıtlar listelenir, aranır, filtrelenir ve detayları görüntülenir.
Ama hiçbir kayıt **oluşturulamaz, değiştirilemez, silinemez**. Mevcut controller, model veya
Livewire kodlarınızı değiştirmeniz gerekmez.

Tipik kullanım: projelerinizin admin paneli bilgilerini iş görüşmesinde veya müşteriye paylaşmak.

```env
DEMO_MODE=true
DEMO_MODE_PROTECT_DATABASE=true
```

**Kısaca:** veritabanına yazma ✅ engellenir · dosya yükleme/silme ✅ engellenir · giriş, listeleme,
arama ve log yazma ✅ çalışır.

---

## Nasıl çalışır?

Demo modunu açtığınızda paket, uygulamanız **veri kaydetmeye, değiştirmeye, silmeye veya dosya
yüklemeye** çalıştığı her anda araya girer ve işlemi durdurur. Ziyaretçi ekranda
*"Demo modunda bu işlem gerçekleştirilemez."* mesajını görür. Veritabanınız ve dosyalarınız olduğu gibi kalır.

Sayfaları gezmek, giriş yapmak, listelemek, aramak ve dosyaları görüntülemek her zamanki gibi çalışır.

Demo modunu kapattığınızda (`DEMO_MODE=false`) paket tamamen devre dışı kalır; uygulamanız normal çalışır.

---

## 5 dakikada kurulum (kontrol listesi)

- [ ] **1.** Paketi kurun: `composer require malisahin89/laravel-demo-mode`
- [ ] **2.** `.env` dosyasına ekleyin:
  ```env
  DEMO_MODE=true
  DEMO_MODE_PROTECT_DATABASE=true
  ```
- [ ] **3.** Ayar önbelleğini temizleyin: `php artisan config:clear`
- [ ] **4.** Filament kullanıyorsanız ek bir şey yapmanız gerekmez; bütün Resource'lar otomatik korunur.
  Filament **kullanmıyorsanız** (klasik Blade + Controller) layout dosyanıza hata mesajını
  gösteren 3 satır ekleyin ([nasıl?](#klasik-laravel-projeleri-blade--controller)).
- [ ] **5.** Test edin: admin paneline girip bir kayıt eklemeyi, silmeyi ve bir dosya yüklemeyi deneyin.
  Üçünde de uyarı almalısınız.

Hepsi bu. Geri kalan bölümler özel durumlar ve ince ayarlar içindir.

---

## Terimler

README'de geçen teknik kelimelerin kısa açıklamaları:

| Terim | Anlamı |
|---|---|
| **Eloquent / Model** | Laravel'de veritabanı tablolarıyla çalışan sınıflar (`User`, `Post`...) |
| **Query Builder / `DB::table()`** | Model kullanmadan doğrudan tabloya sorgu yazma yöntemi |
| **Storage / disk** | Laravel'in dosya kaydetme sistemi (`storage/app`, `public`, S3...) |
| **Trait** | Bir sınıfa `use ...;` satırıyla eklenen hazır kod parçası |
| **Facade** | `DemoMode::canWrite()` gibi kısa yoldan çağrılan yardımcı sınıf |
| **Middleware** | Bir isteği controller'a ulaşmadan önce kontrol eden ara katman |
| **Resource** | Filament'te bir tabloyu yöneten panel sayfaları (`UserResource` gibi) |
| **Relation manager** | Filament'te bir kaydın alt kayıtlarını (ör. yazının yorumları) yöneten tablo |
| **Config cache** | Laravel'in ayarları hızlanmak için önbelleğe alması; `.env` değişince yenilenmelidir |

---

## İçindekiler

**Temel**

1. [Özellikler](#özellikler)
2. [Gereksinimler](#gereksinimler)
3. [Kurulum (ayrıntılı)](#kurulum)
4. [Hızlı başlangıç](#hızlı-başlangıç)
5. [Filament entegrasyonu](#filament-entegrasyonu)
6. [Klasik Laravel projeleri (Blade + Controller)](#klasik-laravel-projeleri-blade--controller)
7. [Paylaşımlı hostingde kurulum](#paylaşımlı-hostingde-kurulum)
8. [Neler korunur, neler korunmaz?](#neler-korunur-neler-korunmaz)
9. [Sorun giderme](#sorun-giderme)

**İleri seviye**

10. [Koruma katmanları](#koruma-katmanları)
11. [Livewire entegrasyonu](#livewire-entegrasyonu)
12. [Route koruması (middleware)](#route-koruması-middleware)
13. [Veritabanı seviyesinde koruma](#veritabanı-seviyesinde-koruma)
14. [Dosya ve yükleme koruması](#dosya-ve-yükleme-koruması)
15. [Loglama demo modunda](#loglama-demo-modunda)
16. [Manuel koruma ve istisnalar](#manuel-koruma-ve-istisnalar)
17. [Konfigürasyon referansı](#konfigürasyon-referansı)
18. [API referansı](#api-referansı)
19. [Önerilen güvenli demo kurulumu](#önerilen-güvenli-demo-kurulumu)
20. [Yerel geliştirme ve test](#yerel-geliştirme-ve-test)
21. [Lisans](#lisans)

---

## Özellikler

- `.env` ile açılıp kapanır; normal modda uygulamanıza hiçbir şekilde müdahale etmez.
- **Eloquent koruması:** `create`, `save`, `update`, `delete`, `forceDelete`, `restore`, `touch`, `increment`, `decrement` otomatik engellenir.
- **Filament 4 / 5:** Create, Edit, Delete, Force Delete, Restore, Replicate, Reorder ve bulk action butonları demo modunda gizlenir ve sunucu tarafında reddedilir. Relation manager'lar salt okunur olur.
- **Livewire:** Engellenen işlemde 403 hata penceresi yerine kullanıcı dostu bildirim gösterilir.
- **Dosya koruması:** `Storage` üzerinden yazma/silme/taşıma ve dosya içeren tüm HTTP istekleri engellenir; dosyaları görüntüleme ve indirme çalışır.
- **Loglar çalışır:** Laravel log dosyaları her zaman yazılır; veritabanına log için tablo/model istisnası tanımlanır.
- **Opsiyonel veritabanı koruması:** Toplu sorgular, `DB::table()`, ham SQL ve `saveQuietly()` de yakalanır.
- **Giriş/çıkış çalışır:** "Beni hatırla" ile giriş ve çıkış demo modunda bozulmaz.
- API isteklerinde JSON, web isteklerinde standart Laravel hata sayfası.
- Paylaşımlı hostingde ek servis gerektirmeden çalışır.

---

## Gereksinimler

| | Sürüm |
|---|---|
| PHP | 8.2+ (Laravel 13 için 8.3+) |
| Laravel | 12.x, 13.x |
| Filament | 4.x, 5.x (isteğe bağlı) |
| Livewire | 4.x (isteğe bağlı; 3.x hedefleniyor, henüz test edilmedi) |
| Veritabanı | Laravel'in desteklediği tüm sürücüler |

Filament ve Livewire zorunlu değildir; kuruluysa entegrasyonlar otomatik devreye girer.

---

## Kurulum

### 1. Paketi yükleyin

**Packagist üzerinden:**

```bash
composer require malisahin89/laravel-demo-mode
```

**veya doğrudan GitHub'dan** (Packagist'te yayınlanmadan önce): `composer.json` dosyanıza ekleyin:

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/malisahin89/laravel-demo-mode" }
    ]
}
```

```bash
composer require malisahin89/laravel-demo-mode:^1.0
```

Service provider ve `DemoMode` facade'ı Laravel tarafından **otomatik keşfedilir**; elle kayıt gerekmez.

### 2. (İsteğe bağlı) Config dosyasını yayınlayın

Varsayılan ayarlar çoğu proje için yeterlidir. Değiştirmek isterseniz:

```bash
php artisan vendor:publish --tag=demo-mode-config
```

Bu komut `config/demo-mode.php` dosyasını oluşturur.

### 3. `.env` ayarlarını yapın

**Önerilen (tam koruma):**

```env
DEMO_MODE=true
DEMO_MODE_READONLY=true
DEMO_MODE_PROTECT_DATABASE=true
DEMO_MODE_LOG_CHANNEL=daily
```

| Satır | Ne yapar |
|---|---|
| `DEMO_MODE=true` | Demo modunu açar. Eloquent, dosya (Storage) ve dosya yükleme koruması **hemen** aktif olur |
| `DEMO_MODE_READONLY=true` | Yazmayı engeller (varsayılan zaten `true`) |
| `DEMO_MODE_PROTECT_DATABASE=true` | Toplu sorgular, `DB::table()`, ham SQL, `saveQuietly()`, pivot işlemlerini de engeller. **Varsayılan kapalıdır, mutlaka açın** |
| `DEMO_MODE_LOG_CHANNEL=daily` | İsteğe bağlı: engellenen denemeleri `storage/logs` altına yazar |

Bu ayarlarla:

- ✅ Veritabanına hiçbir yoldan yazılamaz (session/cache/queue tabloları hariç).
- ✅ Hiçbir dosya yüklenemez, silinemez, taşınamaz (`public` klasörü dahil).
- ✅ Giriş/çıkış, listeleme, arama, filtreleme, dosya görüntüleme/indirme çalışır.
- ✅ Log dosyaları yazılmaya devam eder.
- ⚠️ `file_put_contents()`, `File::put()`, e-posta, SMS ve harici API çağrıları otomatik engellenmez,
  bkz. [Neler korunur, neler korunmaz?](#neler-korunur-neler-korunmaz)

> Veritabanı korumasını açtıktan sonra uygulamanız başka bir tabloya her istekte yazıyorsa
> (bildirim, log, istatistik) o tabloyu `except_tables`'a ekleyin, bkz. [Yazılabilir tablolar](#yazılabilir-tablolar).

### 4. Config önbelleğini yenileyin

Canlı sunucuda `config:cache` kullanıyorsanız `.env` değişikliği ancak önbellek yenilenince etkili olur:

```bash
php artisan config:clear
# veya
php artisan config:cache
```

Kurulum bu kadar. Veritabanı, dosya ve yükleme koruması hemen aktiftir.
Filament Resource'ları da otomatik korunur; ek kod gerekmez.

---

## Hızlı başlangıç

| Ne yapmak istiyorsunuz? | Ne yapmalısınız? |
|---|---|
| Demo modunu açmak | `.env` → `DEMO_MODE=true` |
| Demo modunu kapatmak | `.env` → `DEMO_MODE=false` |
| Filament panelini korumak | Hiçbir şey: otomatik |
| Oluştur/Düzenle sayfalarını tamamen kapatmak | `blocked_abilities`'e `create`, `update` ekleyin |
| Relation manager'da Attach/Detach butonlarını gizlemek | `use HasDemoModeRelationProtection;` ekleyin |
| `DB::table()` / toplu sorguları da korumak | `.env` → `DEMO_MODE_PROTECT_DATABASE=true` |
| Özel bir route'u korumak | `->middleware('demo.readonly')` |
| Özel bir kod bloğunu korumak | `DemoMode::preventWrites();` |
| Sunucuda migrate/seed çalıştırmak | `.env` → `DEMO_MODE_PROTECT_CONSOLE=false` |

---

## Koruma katmanları

Paket birbirini tamamlayan katmanlarla çalışır:

| Katman | Varsayılan | Ne yapar |
|---|---|---|
| Eloquent | Açık | Model olaylarıyla yapılan tüm yazmaları engeller |
| Yetki (Gate) | Açık | Filament butonlarını gizler, `@can` / `authorize()` yazma yetkilerini reddeder |
| Livewire | Açık | Engellenen işlemi bildirim olarak gösterir |
| Middleware | Route'a eklenince | Belirli route'ları tamamen kapatır |
| Dosya sistemi | Açık | `Storage` disklerinde yazma/silme/taşımayı engeller |
| Yükleme | Açık | Dosya içeren HTTP isteklerini reddeder |
| Veritabanı | **Kapalı** | Her SQL yazma ifadesini çalışmadan önce yakalar |

Engellenen her işlem `MaliSahin89\DemoMode\Exceptions\DemoModeException` fırlatır
(`HttpException`, varsayılan **403**). İşlem veritabanına ulaşmadan durdurulur.

---

## Filament entegrasyonu

### Resource'lar: hiçbir şey yapmanız gerekmez

Paket kurulduğunda **bütün Filament Resource'ları otomatik korunur**. Resource dosyalarınıza
kod eklemeniz gerekmez.

Demo modunda:

- **Açılır ama kaydetmez:** Oluştur ve Düzenle sayfaları. Ziyaretçi kayıt detaylarını ve formları
  görebilir, alanları değiştirebilir; **"Kaydet"e bastığında hiçbir şey kaydedilmez** ve
  *"Demo modunda bu işlem gerçekleştirilemez."* bildirimi çıkar.
- **Gizlenir ve reddedilir:** Sil, Toplu sil, Kalıcı sil, Geri yükle, Kopyala, Sırala butonları.
- **Çalışır:** Listeleme, arama, filtreleme, sıralama, sayfalama, görüntüleme.
- Policy'si olan, olmayan ve kendi yetki kodunuzu (`getAuthorizationResponse()`, `canEdit()` vb.)
  içeren Resource'ların hepsinde çalışır; projenizin rol/yetki sistemiyle çakışmaz.
- Demo modu kapalıyken hiçbir şeyi değiştirmez; policy ve rol kontrolleriniz aynen çalışır.

> **Nasıl?** Filament her yetki kontrolünde Laravel'in `Gate` sistemine danışır. Paket, demo modunda
> `delete`, `restore`, `replicate` gibi yetkileri Gate seviyesinde reddeder
> (`config('demo-mode.blocked_abilities')`). Kaydetme ise veritabanı katmanında durdurulur.

### Oluştur/Düzenle sayfalarını tamamen kapatmak

Ziyaretçinin formları hiç görmemesini istiyorsanız `config/demo-mode.php`'de `blocked_abilities`
listesine `'create'` ve `'update'` ekleyin. Bu durumda Oluştur/Düzenle butonları gizlenir ve sayfalar
403 döner. Dikkat: View sayfası olmayan Resource'larda kayıt detayları da görüntülenemez.

### Relation manager ve ManageRelatedRecords sayfaları (isteğe bağlı)

Relation manager'lardaki Oluştur/Düzenle/Sil butonları da Gate ile otomatik kapanır. Ancak Filament
**Attach, Detach, Associate, Dissociate ve Import** butonları için Gate'e danışmaz. Bu butonları da
gizlemek için ilgili relation manager'a trait ekleyin (eklemezseniz butonlar görünür ama işlem
veritabanı korumasıyla yine engellenir):

```php
use Filament\Resources\RelationManagers\RelationManager;
use MaliSahin89\DemoMode\Filament\Concerns\HasDemoModeRelationProtection;

class CommentsRelationManager extends RelationManager
{
    use HasDemoModeRelationProtection;

    protected static string $relationship = 'comments';
}
```

Aynı trait `ManageRelatedRecords` sayfalarında da kullanılır. Demo modunda relation manager
tamamen salt okunur olur.

### Özel Page ve Action'lar

Kendi yazdığınız action'lar otomatik korunmaz (veri değiştirip değiştirmediği bilinemez).
Butonu gizlemek için `visible`, sunucu tarafı için `preventWrites` kullanın:

```php
use MaliSahin89\DemoMode\Facades\DemoMode;

Action::make('approve')
    ->visible(fn () => DemoMode::canWrite())
    ->action(function (Order $record) {
        DemoMode::preventWrites();   // görünürlük tek başına güvenlik değildir

        $record->approve();
    });
```

> Action Eloquent ile kayıt yazıyorsa Eloquent katmanı zaten engeller; `preventWrites()`
> özellikle dosya işlemleri, harici API çağrıları ve `DB::table()` için önemlidir.

---

## Klasik Laravel projeleri (Blade + Controller)

Filament veya Livewire kullanmayan, klasik controller ve Blade formlarıyla yazılmış projelerde de
paket **aynen çalışır**. Controller kodunuzu değiştirmeniz gerekmez.

### Ziyaretçi ne görür?

Demo modunda bir form gönderildiğinde (Kaydet, Güncelle, Sil, Dosya yükle):

1. İşlem engellenir, veritabanı ve dosyalar değişmez.
2. Ziyaretçi **formun bulunduğu sayfaya geri döner** (403 hata sayfası görmez).
3. Hata mesajı `session('error')` içine yazılır.
4. Forma girdiği bilgiler korunur (`old('title')` çalışır; şifre alanları güvenlik için saklanmaz).

### Mesajı göstermek (tek seferlik)

Ana layout dosyanıza (ör. `resources/views/layouts/app.blade.php`) ekleyin:

```blade
@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
```

Projenizde zaten `session('error')` gösteriliyorsa hiçbir şey eklemenize gerek yok.
Farklı bir anahtar kullanıyorsanız (ör. `session('warning')`) config'de `flash_key` ayarını değiştirin.

### Demo bilgi çubuğu

Ziyaretçiye demo olduğunu belirtmek için `@demomode` direktifini kullanın:

```blade
@demomode
    <div class="demo-banner">
        Bu bir demo uygulamasıdır. Kayıt ekleme, düzenleme ve silme kapalıdır.
    </div>
@enddemomode
```

### Davranış özeti

| İstek | Sonuç |
|---|---|
| Form gönderimi (POST, PUT, PATCH, DELETE) | Önceki sayfaya dönüş + `session('error')` + eski form verileri |
| Dosya yükleme formu | Aynı şekilde geri dönüş, dosya kaydedilmez |
| `GET` ile veri değiştiren link (ör. `/posts/5/delete`) | 403 sayfası (yönlendirme döngüsünü önlemek için) |
| AJAX / API (`Accept: application/json`) | `{"message": "..."}` + 403 |
| Önceki sayfa bilinmiyorsa | 403 sayfası |

Geri dönüş yerine her zaman 403 sayfası istiyorsanız: `'web_response' => 'abort'`.
403 sayfasını özelleştirmek için `resources/views/errors/403.blade.php` oluşturun.

---

## Livewire entegrasyonu

Ek bir şey yapmanız gerekmez. Livewire component'lerinde Eloquent ile yapılan yazmalar otomatik engellenir:

```php
public function save()
{
    User::create([...]);   // demo modunda engellenir
}
```

Arama, filtreleme ve sayfalama gibi Livewire istekleri **etkilenmez** (POST istekleri körü körüne engellenmez).

Engellenen işlemde 403 hata penceresi yerine:

- **Filament kuruluysa:** kırmızı Filament bildirimi gösterilir.
- **Değilse:** tarayıcıya `demo-mode-blocked` olayı gönderilir. Layout'unuzda yakalayın:

```html
<div x-data @demo-mode-blocked.window="alert($event.detail.message)"></div>
```

Query Builder kullanan component'lerde manuel koruma ekleyin
(veya [veritabanı korumasını](#veritabanı-seviyesinde-koruma) açın):

```php
public function updateUser()
{
    DemoMode::preventWrites();

    DB::table('users')->where('id', 1)->update(['name' => 'Test']);
}
```

Bu davranışı kapatıp klasik 403 hatası istiyorsanız: `'protection' => ['livewire' => false]`.

---

## Route koruması (middleware)

Paket `demo.readonly` adında bir middleware kaydeder. Demo modunda route'u tamamen kapatır:

```php
Route::post('/orders/import', [OrderController::class, 'import'])
    ->middleware('demo.readonly');

Route::middleware('demo.readonly')->group(function () {
    Route::post('/settings', [SettingsController::class, 'update']);
    Route::delete('/cache', [CacheController::class, 'clear']);
});
```

Yanıt:

- Web isteğinde Laravel'in standart 403 sayfası (`resources/views/errors/403.blade.php` ile özelleştirilebilir).
- JSON / API isteğinde:

```json
{ "message": "Demo modunda bu işlem gerçekleştirilemez." }
```

> Middleware global olarak **eklenmemelidir**: Livewire, arama ve AJAX istekleri de POST kullanır.
> Yalnızca açıkça korumak istediğiniz route'larda kullanın.

---

## Veritabanı seviyesinde koruma

Eloquent model olayları bazı işlemlerde tetiklenmez. Bunları da yakalamak için:

```env
DEMO_MODE_PROTECT_DATABASE=true
```

Açıkken çalıştırılan **her SQL ifadesi** kontrol edilir ve şu ifadeler engellenir:
`INSERT`, `UPDATE`, `DELETE`, `REPLACE`, `TRUNCATE`, `UPSERT`, `MERGE`, `ALTER`, `DROP`, `CREATE`, `RENAME`.
`WITH ... DELETE` (CTE), başına yorum eklenmiş sorgular ve `DB::unprepared()` ile çoklu ifadeler de yakalanır.

Bu sayede şunlar da korunur:

```php
User::where('active', false)->update(['active' => true]);
User::query()->delete();
DB::table('users')->insert([...]);
DB::statement('DELETE FROM users');
$user->saveQuietly();
$post->tags()->attach(1);   // pivot işlemleri
```

### Yazılabilir tablolar

Uygulamanın çalışması için bazı tabloların yazılabilir kalması gerekir. Varsayılan liste
(Laravel'in `database` session/cache/queue sürücüleri):

```php
'except_tables' => [
    'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
],
```

Uygulamanız başka tablolara da yazıyorsa ekleyin. Örnekler:

| Kullanım | Eklenecek tablo |
|---|---|
| Filament veritabanı bildirimleri | `notifications` |
| spatie/laravel-activitylog | `activity_log` |
| Sanctum token'ları (API girişi) | `personal_access_tokens` |
| Şifre sıfırlama | `password_reset_tokens` |
| Tablo öneki (`DB_PREFIX`) | Önek olmadan yazın; paket öneki kendisi düşer |

`except_models` içindeki modellerin tabloları da otomatik olarak yazılabilir sayılır.

---

## Dosya ve yükleme koruması

Demo kullanıcısının sunucuya dosya bırakması (özellikle `public` klasörüne) en ciddi risklerden biridir.
Paket bunu iki katmanla engeller; ikisi de **varsayılan olarak açıktır**.

### 1. Storage diskleri

Tüm yerleşik diskler (`local`, `public`, `s3`, `ftp`, `sftp`) korunur. Demo modunda:

| Engellenir | Çalışır |
|---|---|
| `put`, `putFile`, `putFileAs`, `writeStream` | `get`, `exists`, `missing` |
| `$file->store()`, `storeAs()`, `storePublicly()` | `url`, `temporaryUrl` |
| `append`, `prepend` | `download`, `response` |
| `delete`, `deleteDirectory`, `makeDirectory` | `files`, `allFiles`, `directories` |
| `move`, `copy`, `setVisibility` | `size`, `lastModified`, `mimeType` |

Filament `FileUpload`, Spatie Media Library ve `Storage` kullanan diğer paketler de bu sayede korunur.
Engellenen işlemde `DemoModeException` fırlar (Livewire'da bildirim olarak görünür); sessizce `false` dönmez.

### 2. Dosya içeren istekler

`Storage` kullanmayan yüklemeler de vardır:

```php
$request->file('avatar')->move(public_path('uploads'));   // Storage'dan geçmez
```

Bu yüzden paket global bir middleware ekler: demo modunda **dosya içeren her HTTP isteği** 403 ile reddedilir.
Dosya içermeyen istekler (form, arama, Livewire) etkilenmez. Filament/Livewire dosya seçme alanları
demo modunda "yükleme başarısız" hatası gösterir.

### İstisnalar

```php
// config/demo-mode.php
'except_disks' => ['reports'],                  // demo modunda da yazılabilir diskler
'except_upload_paths' => ['api/telemetry/*'],   // dosya yüklemeye izin verilen yollar
```

Kapatmak için: `'protection' => ['filesystem' => false, 'uploads' => false]`.

> **Kapsam dışı:** `file_put_contents()`, `fopen()`, `Illuminate\Filesystem\Filesystem` (`File` facade)
> gibi doğrudan PHP/yerel dosya işlemleri ve `Storage::extend()` ile tanımlanmış özel sürücüler.
> Bunlar için kodda `DemoMode::preventWrites()` kullanın. Laravel'in kendi cache, session ve
> derlenmiş view dosyaları da bu yolu kullandığı için bilinçli olarak engellenmez.

---

## Loglama demo modunda

Demo modunda **iş verileri** kilitlenir, logların yazılması gerekir. Paket buna göre tasarlanmıştır:

### Dosya logları (`storage/logs`) — ek ayar gerekmez

Laravel'in `single`, `daily`, `stack`, `syslog`, `errorlog`, `slack` gibi log kanalları `Storage`
diskleri üzerinden değil, doğrudan yazar. Hiçbir koruma katmanı bunları etkilemez:

```php
Log::info('Demo kullanıcısı sipariş listesini açtı');   // demo modunda da yazılır
```

Engellenen denemeleri loglamak isterseniz `.env`'ye bir log kanalı yazın:

```env
DEMO_MODE_LOG_CHANNEL=daily
```

Her engellenen işlem için şu kayıt yazılır:

```text
[2026-12-06 10:15:02] production.NOTICE: Demo modunda yazma denemesi engellendi.
{"method":"POST","url":"https://site.com/admin/users","ip":"85.x.x.x","user_id":3}
```

> `DemoModeException` bir `HttpException` olduğu için Laravel onu kendi log'una **yazmaz**,
> `report()` callback'leri de çalışmaz. Bu yüzden kayıt paket tarafından yazılır.
> Log kanalı veritabanına yazıyor olsa bile bu kayıt engellenmez ve döngüye girmez.

### Veritabanına yazılan loglar

Eloquent modeli ile yazılıyorsa (ör. `ActivityLog`, `VisitorLog`):

```php
'except_models' => [App\Models\VisitorLog::class, App\Models\ActivityLog::class],
```

Query Builder ile yazılıyorsa ve veritabanı koruması açıksa, tabloyu ekleyin:

```php
'except_tables' => ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'error_logs'],
```

Tek seferlik bir log için config değiştirmek yerine:

```php
DemoMode::allowWrites(fn () => AuditLog::create([...]));
```

### Ayrı bir log diski

Logları/raporları `Storage` diskine yazıyorsanız o diski istisna yapın:

```php
// config/filesystems.php
'disks' => [
    'reports' => ['driver' => 'local', 'root' => storage_path('app/reports')],
],

// config/demo-mode.php
'except_disks' => ['reports'],
```

---

## Manuel koruma ve istisnalar

### Herhangi bir yerde engelleme

```php
use MaliSahin89\DemoMode\Facades\DemoMode;

DemoMode::preventWrites();   // demo modundaysa DemoModeException (403) fırlatır
```

E-posta/SMS gönderme, harici API çağrısı, `File` facade ile dosya işlemleri gibi paketin otomatik yakalamadığı işlemlerde kullanın.

### Koşullu davranış

```php
if (DemoMode::canWrite()) {
    // normal işlem
}
```

```blade
@if (app('demo-mode')->enabled())
    <div class="alert">Bu bir demo uygulamasıdır. Değişiklikler kaydedilmez.</div>
@endif
```

### Hariç tutulan modeller

Demo modunda da yazılabilir olması gereken modeller (ziyaretçi logları, sayaçlar):

```php
// config/demo-mode.php
'except_models' => [
    App\Models\VisitorLog::class,
    App\Models\PageView::class,
],
```

> Bu bir güvenlik istisnasıdır. Demo kullanıcısının değiştirebileceği iş verilerini **asla** buraya eklemeyin.

### Geçici izin

Tek bir işlem için bilinçli olarak yazmaya izin vermek:

```php
DemoMode::allowWrites(function () {
    LoginLog::create(['user_id' => auth()->id()]);
});
```

Callback bittiğinde (hata fırlasa bile) koruma tekrar aktif olur.

### İzinli kolonlar

Yalnızca belirli kolonları değiştiren güncellemelere izin verilir. Varsayılan olarak `remember_token`
izinlidir; bu sayede "Beni hatırla" ile giriş ve çıkış demo modunda çalışır. Başka bir kolonla
birlikte değiştirilirse güncelleme yine engellenir.

```php
'allowed_attributes' => ['remember_token', 'last_login_at'],
```

---

## Konfigürasyon referansı

### `.env` değişkenleri

| Değişken | Varsayılan | Açıklama |
|---|---|---|
| `DEMO_MODE` | `false` | Demo modunu açar |
| `DEMO_MODE_READONLY` | `true` | Demo modunda yazmayı engeller. `false` ise demo modu açık ama yazma serbest |
| `DEMO_MODE_PROTECT_DATABASE` | `false` | SQL seviyesinde korumayı açar |
| `DEMO_MODE_PROTECT_CONSOLE` | `true` | Artisan komutlarını da korur |
| `DEMO_MODE_LOG_CHANNEL` | `null` | Engellenen denemelerin yazılacağı log kanalı |
| `DEMO_MODE_MESSAGE` | `Demo modunda bu işlem gerçekleştirilemez.` | Kullanıcıya gösterilen mesaj |

### `config/demo-mode.php`

| Anahtar | Varsayılan | Açıklama |
|---|---|---|
| `enabled` | `env('DEMO_MODE', false)` | Demo modu |
| `readonly` | `env('DEMO_MODE_READONLY', true)` | Salt okunur |
| `protect_console` | `env('DEMO_MODE_PROTECT_CONSOLE', true)` | Konsol komutlarını koru |
| `protection.eloquent` | `true` | Eloquent model olayları |
| `protection.middleware` | `true` | `demo.readonly` alias'ını kaydet |
| `protection.gate` | `true` | Yazma yetkilerini Gate seviyesinde reddet (Filament, `@can`, `authorize()`) |
| `protection.filament` | `true` | `HasDemoModeRelationProtection` trait'i aktif |
| `blocked_abilities` | delete, restore, replicate, reorder, attach... | Demo modunda reddedilen (butonu gizlenen) yetki adları |
| `protection.livewire` | `true` | Livewire'da bildirim göster |
| `protection.database` | `env('DEMO_MODE_PROTECT_DATABASE', false)` | SQL seviyesinde koruma |
| `protection.filesystem` | `true` | Storage disklerinde yazmayı engelle |
| `protection.uploads` | `true` | Dosya içeren istekleri reddet |
| `except_models` | `[]` | Yazılabilir modeller |
| `except_tables` | session/cache/queue tabloları | Veritabanı korumasında yazılabilir tablolar |
| `except_disks` | `[]` | Yazılabilir Storage diskleri |
| `except_upload_paths` | `[]` | Dosya yüklemeye izin verilen yollar |
| `allowed_attributes` | `['remember_token']` | Tek başına değişmesine izin verilen kolonlar |
| `log_channel` | `env('DEMO_MODE_LOG_CHANNEL')` | Engellenen denemeleri logla |
| `message` | `env('DEMO_MODE_MESSAGE', ...)` | Hata mesajı |
| `response_code` | `403` | HTTP durum kodu |
| `web_response` | `'back'` | Klasik formlarda: `'back'` önceki sayfaya dön, `'abort'` 403 sayfası |
| `flash_key` | `'error'` | Geri dönüşte mesajın yazıldığı session anahtarı |

> `protection.*` ayarları (eloquent, database, filesystem, uploads, middleware, livewire)
> uygulama açılışında okunur; çalışma sırasında değiştirmek etkisizdir. `enabled` ve `readonly`
> ise her işlemde anlık kontrol edilir.

---

## API referansı

`MaliSahin89\DemoMode\Facades\DemoMode` (veya `app('demo-mode')`, veya
`MaliSahin89\DemoMode\Contracts\DemoModeManager` ile dependency injection):

| Metot | Dönüş | Açıklama |
|---|---|---|
| `enabled()` | `bool` | Demo modu açık mı? (Blade'de: `@demomode ... @enddemomode`) |
| `readonly()` | `bool` | Salt okunur koruma şu an aktif mi? |
| `canWrite()` | `bool` | Şu an veri yazılabilir mi? |
| `preventWrites()` | `void` | Yazılamıyorsa `DemoModeException` fırlatır |
| `isExcluded(Model $model)` | `bool` | Model `except_models` içinde mi? |
| `allowWrites(callable $cb)` | `mixed` | Callback'i koruma geçici olarak kapalıyken çalıştırır |

Exception'ı kendiniz yakalamak isterseniz:

```php
use MaliSahin89\DemoMode\Exceptions\DemoModeException;

try {
    $order->save();
} catch (DemoModeException $e) {
    return back()->with('error', $e->getMessage());
}
```

---

## Paylaşımlı hostingde kurulum

1. Projeyi yerelde `composer require malisahin89/laravel-demo-mode` ile kurun.
2. `vendor` klasörüyle birlikte (veya sunucuda `composer install --no-dev`) yükleyin.
3. Sunucudaki `.env` dosyasına ekleyin:

   ```env
   DEMO_MODE=true
   DEMO_MODE_READONLY=true
   DEMO_MODE_PROTECT_DATABASE=true
   ```

4. Config önbelleğini yenileyin. SSH yoksa `bootstrap/cache/config.php` dosyasını silmeniz yeterlidir.
5. Admin paneline giriş yapıp bir kayıt oluşturmayı deneyin; bildirim veya 403 almalısınız.

**Migrate / seed çalıştırmanız gerekirse:** demo modu konsolda da geçerlidir. Geçici olarak
`DEMO_MODE_PROTECT_CONSOLE=false` yapın, komutu çalıştırın, sonra geri alın.

> Queue worker (`queue:work`) da konsolda çalışır. `protect_console=false` iken demo kullanıcısının
> tetiklediği job'lar veri yazabilir. Demo ortamında bu ayarı kalıcı olarak `false` bırakmayın.

---

## Önerilen güvenli demo kurulumu

Bu paket **uygulama seviyesinde** bir korumadır. Mülakat veya müşteri demosu için en güvenli yöntem:

1. Canlı veritabanının **ayrı bir kopyasını** oluşturun.
2. Demo uygulamasını bu kopyaya bağlayın (canlı veritabanına asla bağlamayın).
3. `DEMO_MODE=true` ve `DEMO_MODE_PROTECT_DATABASE=true` ile tüm katmanları açın.
4. Mümkünse demo veritabanı kullanıcısına yalnızca gerekli tablolarda yazma yetkisi verin.
5. Demo veritabanının düzenli yedeğini alın.
6. Demo hesaplarının şifrelerini paylaşın; gerçek yönetici hesaplarını paylaşmayın.

---

## Neler korunur, neler korunmaz?

| İşlem | Varsayılan katmanlar | + Veritabanı katmanı |
|---|---|---|
| `Model::create()`, `save()`, `update()` | ✅ | ✅ |
| `delete()`, `forceDelete()`, `restore()` | ✅ | ✅ |
| `touch()`, `increment()`, `decrement()` | ✅ | ✅ |
| `saveQuietly()`, `deleteQuietly()` | ❌ | ✅ |
| `Model::where()->update()` / `->delete()` (toplu) | ❌ | ✅ |
| `Model::insert()`, `upsert()` | ❌ | ✅ |
| `attach()`, `detach()`, `sync()` (pivot) | ❌ | ✅ |
| `DB::table()->insert/update/delete()` | ❌ | ✅ |
| `DB::statement()`, `DB::unprepared()` | ❌ | ✅ |
| Filament Create/Edit/Delete/Restore/Bulk | ✅ (otomatik) | ✅ |
| `@can('update')`, `$this->authorize('delete', $post)` | ✅ (false döner) | ✅ |
| "Beni hatırla" giriş/çıkış | İzinli | İzinli |
| Okuma, arama, filtreleme, sayfalama | Çalışır | Çalışır |
| `Storage` ile yazma/silme/taşıma, `$file->store()` | ✅ (dosya katmanı) | ✅ |
| Dosya içeren HTTP istekleri (`->move()` dahil) | ✅ (yükleme katmanı) | ✅ |
| `File::put()`, `file_put_contents()` | ❌ → `preventWrites()` | ❌ → `preventWrites()` |
| Log dosyaları (`Log::info`) | Yazılır | Yazılır |
| E-posta, SMS, harici API | ❌ | ❌ → `preventWrites()` |
| Stored procedure içindeki yazmalar | ❌ | ❌ |

Paket ayrıca şunları **yapmaz**: kimlik doğrulamayı kapatmaz, kimseye yetki vermez,
veritabanını temizlemez veya demo verilerini değiştirmez.

---

## Sorun giderme

**`.env`'de `DEMO_MODE=true` yaptım ama hiçbir şey değişmedi.**
Config önbelleğe alınmış. `php artisan config:clear` çalıştırın veya `bootstrap/cache/config.php` dosyasını silin.

**Demo modunda giriş yapamıyorum / 403 alıyorum.**
Giriş sırasında `users` tablosunda `remember_token` dışında bir kolon güncelleniyor olabilir
(ör. `last_login_at`). O kolonu `allowed_attributes`'a ekleyin. Veritabanı koruması açıksa session sürücünüzün
tablosunun `except_tables` içinde olduğundan emin olun.

**Veritabanı korumasını açınca sayfa açılmıyor.**
Uygulamanız her istekte bir tabloya yazıyor (bildirim, log, istatistik). Hata mesajındaki işlemi bulup
tabloyu `except_tables`'a, modeli `except_models`'a ekleyin.

**Filament'te butonlar hâlâ görünüyor.**
Sil, Geri yükle, Kopyala gibi butonlar otomatik gizlenir (Oluştur/Düzenle bilerek açıktır, kaydetme engellenir); `protection.gate` ayarının `true` olduğundan
emin olun. Relation manager'daki Attach/Detach butonları için `HasDemoModeRelationProtection` ekleyin.
Kendi yazdığınız action'lar için `->visible(fn () => DemoMode::canWrite())` kullanın.

**`php artisan migrate` / `db:seed` demo modunda hata veriyor.**
Beklenen davranış. Geçici olarak `DEMO_MODE_PROTECT_CONSOLE=false` yapın veya `DEMO_MODE=false` ile çalıştırın.

**Profil fotoğrafı / dosya yükleme alanı "yükleme başarısız" diyor.**
Beklenen davranış: demo modunda dosya yüklenemez. Bir yolu açmak için `except_upload_paths` kullanın.

**Kendi kodum bir diske rapor/export yazıyor ve demo modunda hata veriyor.**
O diski `except_disks`'e ekleyin veya işlemi `DemoMode::allowWrites(fn () => ...)` ile sarın.

**Log dosyalarım yazılıyor mu?**
Evet. Laravel log kanalları paketten etkilenmez. Veritabanına log yazıyorsanız [bkz.](#veritabanına-yazılan-loglar)

**Livewire'da bildirim yerine 403 penceresi çıkıyor.**
`protection.livewire` ayarının `true` olduğundan emin olun. Bildirim yalnızca Livewire action'larında
fırlayan hatalarda devreye girer; sayfa yüklemesi sırasında fırlayan hatalar normal 403 olarak gösterilir.

**Form gönderince sayfa yenileniyor ama hiçbir mesaj çıkmıyor.**
Layout'unuzda `session('error')` gösterilmiyor. [Mesajı göstermek](#mesajı-göstermek-tek-seferlik) bölümündeki
3 satırı ekleyin veya `flash_key` ayarını projenizin kullandığı anahtarla değiştirin.

**Bir test ortamında demo modunu açmak istiyorum.**

```php
config(['demo-mode.enabled' => true, 'demo-mode.readonly' => true]);
```

---

## Yerel geliştirme ve test

Paketi bir Laravel projesinde yerelden denemek için projenin `composer.json` dosyasına:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../laravel-demo-mode",
            "options": { "symlink": true }
        }
    ],
    "require": {
        "malisahin89/laravel-demo-mode": "@dev"
    }
}
```

```bash
composer update malisahin89/laravel-demo-mode
```

Paket üzerinde yaptığınız değişiklikler projeye anında yansır.

### Testleri çalıştırma

```bash
composer install
vendor/bin/phpunit
```

Test kapsamı: konfigürasyon, Eloquent koruması, middleware, veritabanı koruması ve SQL ayrıştırıcı,
dosya sistemi ve yükleme koruması, loglama,
Filament Resource ve relation manager yetkileri, Livewire component'leri, giriş/çıkış akışı.
Her engellenen işlemde veritabanının değişmeden kaldığı da doğrulanır.

GitHub Actions; PHP 8.2–8.4 × Laravel 12/13 × Filament 4/5 matrisinde testleri çalıştırır.

---

## Lisans

MIT. Ayrıntılar için [LICENSE](LICENSE) dosyasına bakın.
