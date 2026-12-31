<?php

namespace Tests\Feature\Regression;

use App\Models\Product;
use App\Services\Catalog\ProductVideo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\StoreTestCase;

/** The video of a product: a link or a file, never both. And the days to return. */
class ProductVideoTest extends StoreTestCase
{
    private const LINK = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';
    private const MP4 = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom\x00\x00\x00\x08mdat";

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->product = Product::first();
    }

    private function save(array $fields, ?Product $product = null)
    {
        $product ??= $this->product;

        return $this->asOwner()->put($this->url("admin/products/{$product->id}"), $fields + ['name' => $product->name, 'price' => '40', 'sku' => $product->sku, 'stock_qty' => 5, 'category_id' => $product->category_id, 'status' => 'active']);
    }

    /** A real file: a fake one reports the type of its name, not of its content. */
    private function file(string $name = 'clip.mp4', string $content = self::MP4): UploadedFile
    {
        file_put_contents($path = tempnam(sys_get_temp_dir(), 'video'), $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    /** @return array{0: ?string, 1: ?string} */
    private function saved(): array
    {
        return array_values($this->product->fresh()->only('video_url', 'video_path'));
    }

    private function assertStored(bool $isThere, string $path): void
    {
        $this->assertSame($isThere, Storage::disk('public')->exists(substr($path, strlen('/storage/'))), $path);
    }

    public function test_it_is_a_link_or_a_file_and_never_both(): void
    {
        $this->asOwner()->get($this->url("admin/products/{$this->product->id}/edit"))->assertOk()->assertSee('name="video_file"', false)->assertSee('enctype="multipart/form-data"', false);

        $this->save(['video_source' => 'link', 'video_url' => self::LINK])->assertSessionHasNoErrors();
        $this->assertSame([self::LINK, null], $this->saved());

        // A file takes the place of the link, even when the form still sends that.
        $this->save(['video_source' => 'file', 'video_url' => self::LINK, 'video_file' => $this->file()])->assertSessionHasNoErrors();
        [$url, $first] = $this->saved();
        $this->assertNull($url);
        $this->assertMatchesRegularExpression("#^/storage/uploads/{$this->tenant->id}/videos/\\w+\\.mp4$#", $first);
        $this->assertStored(true, $first);

        // Saved again without choosing a file, or by a form without a video field: it stays.
        $this->save(['video_source' => 'file'])->assertSessionHasNoErrors();
        $this->save([])->assertSessionHasNoErrors();
        $this->assertSame([null, $first], $this->saved());

        // Another file, and then a link: the old file is gone.
        $this->save(['video_source' => 'file', 'video_file' => $this->file()])->assertSessionHasNoErrors();
        $second = $this->saved()[1];
        $this->assertStored(false, $first);
        $this->save(['video_source' => 'link', 'video_url' => self::LINK, 'video_file' => $this->file()])->assertSessionHasNoErrors();
        $this->assertSame([self::LINK, null], $this->saved());
        $this->assertStored(false, $second);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->save(['video_source' => ''])->assertSessionHasNoErrors();
        $this->assertSame([null, null], $this->saved());
    }

    public function test_what_is_no_video_is_refused(): void
    {
        $this->save(['video_source' => 'link', 'video_url' => ''])->assertSessionHasErrors('video_url');
        $this->save(['video_source' => 'link', 'video_url' => 'https://youtube.com.evil.example/watch?v=dQw4w9WgXcQ'])->assertSessionHasErrors('video_url');
        $this->save(['video_source' => 'file'])->assertSessionHasErrors('video_file');
        $this->save(['video_source' => 'both'])->assertSessionHasErrors('video_source');
        foreach (['clip.mp4' => '<html><script>alert(1)</script></html>', 'clip.php' => '<?php echo 1;', 'clip.mov' => "\x00\x00\x00\x14ftypqt  \x00\x00\x00\x00qt  \x00\x00\x00\x08mdat"] as $name => $content) {
            $this->save(['video_source' => 'file', 'video_file' => $this->file($name, $content)])->assertSessionHasErrors(['video_file' => ProductVideo::messages()['video_file.mimes']]);
        }
        $this->save(['video_source' => 'file', 'video_file' => UploadedFile::fake()->create('long.mp4', ProductVideo::maxMb() * 1024 + 1, 'video/mp4')])
            ->assertSessionHasErrors(['video_file' => ProductVideo::messages()['video_file.max']]);
        $this->assertLessThanOrEqual(30, ProductVideo::maxMb());
        $this->assertSame([null, null], $this->saved());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_copy_shares_the_file_until_both_are_gone(): void
    {
        $this->save(['video_source' => 'file', 'video_file' => $this->file()])->assertSessionHasNoErrors();
        $path = $this->saved()[1];
        $this->post($this->url("admin/products/{$this->product->id}/duplicate"));
        $copy = Product::latest('id')->first();
        $this->assertSame($path, $copy->video_path);

        $this->delete($this->url("admin/products/{$this->product->id}"))->assertSessionHas('success');
        $this->assertStored(true, $path);
        $this->post($this->url('admin/products/bulk'), ['action' => 'delete', 'ids' => [$copy->id]])->assertSessionHas('success');
        $this->assertStored(false, $path);
    }

    public function test_the_store_writes_once_about_shipping_and_returns(): void
    {
        $url = $this->url('admin/settings/shipping-info');
        $this->asOwner()->get($this->url('admin/settings/shipping'))->assertOk()->assertSee('<trix-editor input="shipping_info"', false);
        $this->put($url, ['shipping_info' => '<div onclick="x()">Within <em>3 days</em></div>'])->assertSessionHasNoErrors();
        $this->assertSame('<div>Within <em>3 days</em></div>', $this->tenant->fresh()->shipping_info);
        $this->put($url, ['shipping_info' => str_repeat('x', 20001)])->assertSessionHasErrors('shipping_info', null, 'shipping_info');
        $this->put($url, ['shipping_info' => '<div><br></div>'])->assertSessionHasNoErrors();
        $this->assertNull($this->tenant->fresh()->shipping_info);
    }

    public function test_the_days_to_return_are_empty_until_the_store_says_so(): void
    {
        $this->assertNull($this->tenant->fresh()->return_days);
        $url = $this->url('admin/settings/returns');
        $this->asOwner()->get($this->url('admin/settings/shipping'))->assertOk()->assertSee('name="return_days"', false);
        $this->put($url, ['return_days' => '7'])->assertSessionHasNoErrors();
        $this->assertSame(7, (int) $this->tenant->fresh()->return_days);
        foreach (['0', '366', '-1', '1.5', 'soon'] as $days) {
            $this->put($url, ['return_days' => $days])->assertSessionHasErrors('return_days', null, 'returns');
        }
        $this->put($url, ['return_days' => ''])->assertSessionHasNoErrors();
        $this->assertNull($this->tenant->fresh()->return_days);
    }
}
