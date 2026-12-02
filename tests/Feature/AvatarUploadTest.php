<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarUploadTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A harmless stand-in for a web shell. (A realistic one makes Windows
     * Defender quarantine this test file, which is a fun way to lose an hour.)
     */
    private const PHP_PAYLOAD = '<?php echo "AVATAR_PAYLOAD_RAN"; ?>';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_php_file_renamed_to_jpg_is_rejected(): void
    {
        $user = User::factory()->create();
        $fake = UploadedFile::fake()->createWithContent('avatar.jpg', self::PHP_PAYLOAD);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->post(route('profile.avatar.update'), ['avatar' => $fake])
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->avatar_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_double_extension_php_file_is_rejected(): void
    {
        $user = User::factory()->create();
        $fake = UploadedFile::fake()->createWithContent('shell.php.jpg', self::PHP_PAYLOAD);

        $this->actingAs($user)
            ->post(route('profile.avatar.update'), ['avatar' => $fake])
            ->assertSessionHasErrors('avatar');

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * The nastier case: a real JPEG that also carries PHP code (a
     * "polyglot"). It passes every "is this an image" check, so it has to be
     * neutralised rather than rejected.
     */
    public function test_valid_image_with_embedded_php_is_neutralised(): void
    {
        $user = User::factory()->create();

        $realJpeg = UploadedFile::fake()->image('photo.jpg', 300, 300)->getContent();
        $polyglot = UploadedFile::fake()->createWithContent('photo.php.jpg', $realJpeg.self::PHP_PAYLOAD);

        $this->actingAs($user)
            ->post(route('profile.avatar.update'), ['avatar' => $polyglot])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $path = $user->fresh()->avatar_path;

        // Our own random name and extension, nothing from the client.
        $this->assertMatchesRegularExpression('#^avatars/[0-9a-f-]{36}\.jpg$#', $path);
        $this->assertStringNotContainsString('photo', $path);

        $stored = Storage::disk('local')->get($path);
        $this->assertStringNotContainsString('<?php', $stored);
        $this->assertStringNotContainsString('AVATAR_PAYLOAD_RAN', $stored);

        // And it's still a real image, re-encoded down to the avatar size.
        $info = getimagesizefromstring($stored);
        $this->assertSame(IMAGETYPE_JPEG, $info[2]);
        $this->assertLessThanOrEqual(config('mining.avatar.output_size'), $info[0]);
    }

    public function test_avatar_is_not_stored_in_the_public_directory(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('me.png', 100, 100),
        ]);

        $path = $user->fresh()->avatar_path;

        $this->assertNotNull($path);
        $this->assertFileDoesNotExist(public_path($path));
        Storage::disk('local')->assertExists($path);
    }

    public function test_avatar_is_served_with_a_fixed_content_type(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('me.jpg', 100, 100),
        ]);

        $this->actingAs($user)
            ->get(route('profile.avatar'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_uploading_a_new_avatar_removes_the_old_file(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('one.jpg', 100, 100),
        ]);
        $first = $user->fresh()->avatar_path;

        $this->actingAs($user)->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('two.jpg', 100, 100),
        ]);

        Storage::disk('local')->assertMissing($first);
        $this->assertCount(1, Storage::disk('local')->allFiles('avatars'));
    }

    public function test_svg_is_rejected(): void
    {
        $user = User::factory()->create();
        $svg = UploadedFile::fake()->createWithContent(
            'avatar.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><circle r="4"/></svg>'
        );

        $this->actingAs($user)
            ->post(route('profile.avatar.update'), ['avatar' => $svg])
            ->assertSessionHasErrors('avatar');
    }
}
