<?php

namespace Tests\Feature\Regression;

use App\Models\MediaAsset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\StoreTestCase;

class MediaTest extends StoreTestCase
{
    /** A real 1x1 PNG (no GD needed). */
    public static function png(string $name = 'dot.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function uploadPng(): MediaAsset
    {
        $this->asOwner()->postJson($this->url('admin/media'), ['files' => [self::png()]])->assertCreated();

        return MediaAsset::latest('id')->first();
    }

    public function test_upload_list_and_search(): void
    {
        Storage::fake('public');
        $asset = $this->uploadPng();
        $this->assertStringStartsWith("/storage/uploads/{$this->tenant->id}/library/", $asset->url);
        Storage::disk('public')->assertExists($asset->path);
        $this->asOwner()->getJson($this->url('admin/media?q=dot'))->assertOk()->assertJsonPath('data.0.url', $asset->url);
        $this->asOwner()->getJson($this->url('admin/media?q=zzz'))->assertJsonCount(0, 'data');
        $this->asOwner()->get($this->url('admin/media'))->assertOk();
    }

    public function test_rejects_files_that_are_not_images(): void
    {
        Storage::fake('public');
        $this->asOwner()->postJson($this->url('admin/media'), ['files' => [UploadedFile::fake()->createWithContent('x.png', '<svg onload=x>')]])->assertStatus(422);
        $this->assertSame(0, MediaAsset::count());
    }

    public function test_an_image_in_use_needs_force_to_delete(): void
    {
        Storage::fake('public');
        $asset = $this->uploadPng();
        $this->section('image_gallery', ['images' => [['image_url' => $asset->url, 'caption' => null]]], ['title' => 'Shots']);
        $this->asOwner()->delete($this->url("admin/media/{$asset->id}"))->assertSessionHas('media_in_use', fn ($m) => $m['uses'] === ['Homepage section “Shots”']);
        $this->assertNotNull($asset->fresh());
        $this->asOwner()->delete($this->url("admin/media/{$asset->id}"), ['force' => 1]);
        $this->assertNull($asset->fresh());
    }

    public function test_other_stores_assets_are_hidden(): void
    {
        Storage::fake('public');
        $asset = $this->uploadPng();
        [, $otherOwner] = $this->makeStore('other');
        $this->actingAs($otherOwner, 'client')->getJson($this->url('admin/media', 'other'))->assertJsonCount(0, 'data');
        $this->actingAs($otherOwner, 'client')->delete($this->url("admin/media/{$asset->id}", 'other'))->assertNotFound();
    }
}
