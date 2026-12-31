<?php

namespace Tests\Feature\Theme;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\StoreTestCase;

/** Appearance → Branding: the logo and the favicon. */
class BrandingTest extends StoreTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function save(UploadedFile $favicon)
    {
        return $this->asOwner()->from($this->url('admin/appearance'))->put($this->url('admin/appearance'), ['favicon_file' => $favicon]);
    }

    public function test_a_favicon_can_be_an_ico_file(): void
    {
        $this->save(new UploadedFile(public_path('brand/favicon.ico'), 'favicon.ico', null, null, true))->assertSessionHasNoErrors();
        $path = $this->tenant->refresh()->favicon_path;
        $this->assertMatchesRegularExpression("#^/storage/uploads/{$this->tenant->id}/branding/\w+\.ico$#", $path);
        Storage::disk('public')->assertExists(substr($path, strlen('/storage/')));

        // On the screen it was chosen on, and in the shopper's browser tab.
        $this->asOwner()->get($this->url('admin/appearance'))->assertOk()->assertSee('<img  src="' . $path . '"  alt="Favicon Preview" data-image-preview="favicon_file"', false);
        $this->shop('/')->assertSee('<link rel="icon" href="' . $path . '">', false);
    }

    public function test_a_favicon_can_be_any_ordinary_image(): void
    {
        foreach (['png', 'jpg', 'gif', 'webp'] as $type) {
            $this->save(UploadedFile::fake()->image("icon.{$type}", 48, 48))->assertSessionHasNoErrors();
            $this->assertStringEndsWith(".{$type}", $this->tenant->refresh()->favicon_path);
        }
    }

    public function test_a_favicon_can_not_be_something_that_runs(): void
    {
        $files = [
            'icon.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
            'icon.ico' => '<html><script>alert(1)</script></html>',
            'icon.php' => '<?php echo 1;',
        ];
        foreach ($files as $name => $content) {
            // A real file: a fake one reports the type of its name, not of its content.
            file_put_contents($file = tempnam(sys_get_temp_dir(), 'icon'), $content);
            $this->save(new UploadedFile($file, $name, null, null, true))
                ->assertSessionHasErrors(['favicon_file' => 'The favicon must be an ICO, PNG, JPG, GIF or WebP file.']);
        }
        $this->save(UploadedFile::fake()->image('icon.png')->size(600))->assertSessionHasErrors(['favicon_file' => 'The favicon can be at most 512 KB.']);
        $this->assertNull($this->tenant->refresh()->favicon_path);
    }

    public function test_without_a_favicon_the_screen_says_so(): void
    {
        $this->asOwner()->get($this->url('admin/appearance'))->assertOk()
            ->assertSee('<img  hidden  alt="Favicon Preview"', false)->assertSee('accept=".ico,.png,.jpg,.jpeg,.gif,.webp"', false);
    }
}
