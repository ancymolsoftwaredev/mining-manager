# Part 2 – Code review

## The original code

```php
public function updatePool(Request $request, $minerId)
{
    $miner = Miner::find($minerId);
    $miner->pool_url = $request->pool_url;
    $miner->worker = $request->worker;
    $miner->save();
    return back();
}

public function avatar(Request $request)
{
    $file = $request->file('avatar');
    $file->move(public_path('uploads'), $file->getClientOriginalName());
    return back();
}
```

## `updatePool()` – problems

| # | Problem | Why it matters |
|---|---------|----------------|
| 1 | **No authorization / ownership check.** Any logged-in user (or anyone, if the route has no `auth` middleware) can change any miner by guessing IDs. | IDOR. An attacker points every miner on the platform at their own pool and collects the hashrate. This is the most serious bug. |
| 2 | **No validation at all.** `pool_url` and `worker` are written as-is. | Any scheme (`http://`, `javascript:`), empty values, 10 MB strings, control characters. Bad data goes straight into miner configs. |
| 3 | **Pool URL protocol not restricted** to `stratum+tcp://` / `stratum+ssl://`. | Requirement. Also stops things like `stratum+tcp://user:pass@host` or URLs with paths/queries. |
| 4 | **`Miner::find()` can return `null`** → "Attempt to assign property on null" → 500 error (and a stack trace if `APP_DEBUG` is on in production). | Should be a clean 404. |
| 5 | **No audit log.** Nobody can tell who changed the pool, when, from where, or what it was before. | Requirement, and the first thing you want after a hijack. |
| 6 | **No rate limiting.** | Makes scripting the IDOR above (or brute-forcing IDs) trivial. |
| 7 | **Reads raw request properties** (`$request->pool_url`) instead of validated data. | Magic properties also fall back to route params / other input; easy to pick up something unexpected. Use `$request->validated()`. |
| 8 | **Column name mismatch / unclear field**: `worker` vs. the field the form actually sends (the spec calls it "worker name"). | If the column is `worker_name`, this silently writes nothing or throws, depending on strict mode. |
| 9 | **Untyped `$minerId`** instead of route-model binding. | Loses the 404 handling and type safety Laravel gives for free. |
| 10 | **Not atomic.** If audit logging is added naïvely after `save()`, a failure leaves the change without a log entry. Two concurrent edits can also both record the same "old value". | Wrap update + log in a transaction and lock the row. |
| 11 | **`return back()`** with no feedback; relies on the `Referer` header. | Minor: redirect to a known route with a status message. |

## `avatar()` – problems

| # | Problem | Why it matters |
|---|---------|----------------|
| 1 | **Stores into `public/uploads`** – the web root. | Combined with #2, uploading `shell.php` gives remote code execution: the attacker just browses to `/uploads/shell.php`. |
| 2 | **Uses `getClientOriginalName()`** – the attacker chooses the filename and extension. | `shell.php`, `shell.phtml`, `.htaccess` (Apache: make `.jpg` run as PHP), `../../something` path tricks, overwriting another user's file with the same name. |
| 3 | **No validation**: not required, no type, no size limit. | `$file` can be `null` → 500. Arbitrarily large uploads fill the disk. |
| 4 | **Trusts nothing / checks nothing about content.** Even with an extension check, a `.jpg` can contain PHP; and a valid JPEG can have PHP hidden in EXIF or appended after the image data. | Needs content checks *and* re-encoding. |
| 5 | **Not linked to the user.** The file is never saved on the user record, old files are never deleted. | Feature doesn't actually work; storage leaks. |
| 6 | **Served by the web server as a static file**, so content-type sniffing / SVG with `<script>` → stored XSS on our domain. | Serve through a controller with a fixed `Content-Type` and `nosniff`, or from a separate cookie-less domain. |
| 7 | **No rate limit.** | Disk/CPU abuse. |

## Fixed version

This is what the app actually uses (simplified into one place here so it's
easy to read; in the repo it's split into a FormRequest, a Policy and two
services).

```php
// routes/web.php
Route::middleware('auth')->group(function () {
    Route::patch('/miners/{miner}/pool', [MinerPoolController::class, 'update'])
        ->middleware('throttle:pool-update')
        ->name('miners.pool.update');

    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])
        ->middleware('throttle:avatar-upload')
        ->name('profile.avatar.update');
});
```

```php
// app/Http/Requests/UpdatePoolRequest.php
class UpdatePoolRequest extends FormRequest
{
    public function authorize(): Response
    {
        // MinerPolicy: owner only, otherwise 404 (don't leak that the ID exists)
        return Gate::inspect('update', $this->route('miner'));
    }

    public function rules(): array
    {
        return [
            'pool_url'    => ['required', 'string', 'max:255', new StratumUrl],
            'worker_name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/'],
        ];
    }
}
```

```php
// app/Http/Controllers/MinerPoolController.php
public function update(UpdatePoolRequest $request, Miner $miner, MinerService $miners): RedirectResponse
{
    $miners->changePool(
        $miner,
        $request->user(),
        $request->validated('pool_url'),
        $request->validated('worker_name'),
        $request,
    );

    return redirect()->route('miners.show', $miner)->with('status', 'Pool settings saved.');
}
```

```php
// app/Services/MinerService.php
public function changePool(Miner $miner, User $user, string $poolUrl, string $workerName, Request $request): Miner
{
    return DB::transaction(function () use ($miner, $user, $poolUrl, $workerName, $request) {
        $miner = Miner::query()->lockForUpdate()->findOrFail($miner->id);

        $changes = [];
        foreach (['pool_url' => $poolUrl, 'worker_name' => $workerName] as $field => $new) {
            if ($miner->{$field} !== $new) {
                $changes[$field] = [$miner->{$field}, $new];
            }
        }

        if ($changes === []) {
            return $miner;
        }

        $miner->update(['pool_url' => $poolUrl, 'worker_name' => $workerName]);

        foreach ($changes as $field => [$old, $new]) {
            $miner->auditLogs()->create([
                'user_id'    => $user->id,
                'field'      => $field,
                'old_value'  => $old,
                'new_value'  => $new,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 252),
            ]);
        }

        return $miner;
    });
}
```

```php
// app/Http/Controllers/ProfileController.php
public function updateAvatar(UpdateAvatarRequest $request, AvatarService $avatars): RedirectResponse
{
    // UpdateAvatarRequest: required|file|mimes:jpg,jpeg,png,webp|max:2048|dimensions:...
    $avatars->replace($request->user(), $request->file('avatar'));

    return redirect()->route('profile.edit')->with('status', 'Profile picture updated.');
}
```

```php
// app/Services/AvatarService.php (core of it)
$info = @getimagesizefromstring($bytes);
if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
    throw ValidationException::withMessages(['avatar' => 'The file must be a valid JPG, PNG or WebP image.']);
}

$source = imagecreatefromstring($bytes);          // decode to pixels
$canvas = imagecreatetruecolor($w, $h);
imagecopyresampled($canvas, $source, 0, 0, 0, 0, $w, $h, $info[0], $info[1]);

ob_start();
imagejpeg($canvas, null, 85);                     // re-encode: only pixels survive
$jpeg = ob_get_clean();

$path = 'avatars/'.Str::uuid().'.jpg';            // our name, our extension
Storage::disk('local')->put($path, $jpeg);        // storage/app/private, not public/
```

The image is then served by `ProfileController::avatar()` with
`Content-Type: image/jpeg` and `X-Content-Type-Options: nosniff`.

Defence in depth on the server side: Nginx only passes `index.php` to PHP-FPM
(see README), so even a `.php` file that somehow landed in `public/` would be
downloaded, not executed.
