<?php

use App\Support\RichText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** What there is was plain text: its line breaks and signs become HTML, so that it looks the same. */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('short_description')->nullable()->change();
            $table->longText('description')->nullable()->change();
        });
        $this->rewrite(RichText::fromText(...));
    }

    /** The formatting is lost. Short descriptions fit: they have at most 300 visible characters. */
    public function down(): void
    {
        $this->rewrite(RichText::toLines(...));
        Schema::table('products', function (Blueprint $table) {
            $table->string('short_description', 300)->nullable()->change();
            $table->text('description')->nullable()->change();
        });
    }

    private function rewrite(callable $change): void
    {
        DB::table('products')->select('id', 'short_description', 'description')
            ->where(fn ($q) => $q->whereNotNull('short_description')->orWhereNotNull('description'))
            ->chunkById(200, function ($products) use ($change) {
                foreach ($products as $product) {
                    $new = array_map(fn ($text) => $text === null ? null : ($change($text) ?: null), ['short_description' => $product->short_description, 'description' => $product->description]);
                    DB::table('products')->where('id', $product->id)->update($new);
                }
            });
    }
};
