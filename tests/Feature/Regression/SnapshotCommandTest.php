<?php

namespace Tests\Feature\Regression;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Support\StoreTestCase;

/** The tool the "nothing looks different" checks rely on. */
class SnapshotCommandTest extends StoreTestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('framework/testing/snapshot-' . getmypid());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_it_covers_the_shop_and_notices_a_change(): void
    {
        $this->artisan('storefront:html-snapshot', ['path' => $this->dir])->assertSuccessful();
        foreach (['home', 'page-about', 'search', 'category', 'product', 'cart-empty', 'cart', 'checkout', 'login', 'register', 'account', 'wishlist', 'suspended'] as $page) {
            $this->assertFileExists("{$this->dir}/{$this->tenant->id}-{$page}.html");
        }
        $this->artisan('storefront:html-snapshot', ['path' => $this->dir, '--compare' => true])->assertSuccessful();

        $this->tenant->update(['accent_color' => '#123456']);
        $this->artisan('storefront:html-snapshot', ['path' => $this->dir, '--compare' => true])->assertFailed();
        $this->assertFileExists("{$this->dir}/{$this->tenant->id}-cart.html.new");
    }

    public function test_it_writes_nothing_to_the_database(): void
    {
        $count = fn () => collect(DB::select('SHOW TABLES'))->map(fn ($row) => current((array) $row))->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()])->all();
        $before = $count();
        $this->artisan('storefront:html-snapshot', ['path' => $this->dir])->assertSuccessful();
        $this->assertSame($before, $count());
    }
}
