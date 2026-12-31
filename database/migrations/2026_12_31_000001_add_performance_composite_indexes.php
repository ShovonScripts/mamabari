<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndexIfMissing('products', ['status', 'is_featured', 'published_at'], 'products_status_featured_published_idx');
        $this->addIndexIfMissing('products', ['status', 'category_id', 'base_price_pence'], 'products_status_category_price_idx');
        $this->addIndexIfMissing('products', ['status', 'base_price_pence'], 'products_status_price_idx');
        $this->addIndexIfMissing('products', ['status', 'rating_average', 'rating_count'], 'products_status_rating_idx');

        $this->addIndexIfMissing('product_variants', ['product_id', 'is_active', 'sort_order'], 'product_variants_product_active_sort_idx');

        $this->addIndexIfMissing('orders', ['payment_status', 'placed_at'], 'orders_payment_status_placed_at_idx');
        $this->addIndexIfMissing('orders', ['user_id', 'placed_at'], 'orders_user_placed_at_idx');

        $this->addIndexIfMissing('banners', ['placement', 'is_active', 'sort_order'], 'banners_placement_active_sort_idx');

        $this->addIndexIfMissing('blog_posts', ['status', 'published_at'], 'blog_posts_status_published_at_idx');
        $this->addIndexIfMissing('blog_posts', ['status', 'category', 'published_at'], 'blog_posts_status_category_published_idx');

        $this->addIndexIfMissing('carts', ['expires_at'], 'carts_expires_at_idx');
    }

    public function down(): void
    {
        $this->dropIndexIfExists('products', 'products_status_featured_published_idx');
        $this->dropIndexIfExists('products', 'products_status_category_price_idx');
        $this->dropIndexIfExists('products', 'products_status_price_idx');
        $this->dropIndexIfExists('products', 'products_status_rating_idx');

        // Ensure FK backing index exists on product_id before dropping composite index
        $this->addIndexIfMissing('product_variants', ['product_id'], 'product_variants_product_id_foreign');
        $this->dropIndexIfExists('product_variants', 'product_variants_product_active_sort_idx');

        $this->addIndexIfMissing('orders', ['user_id'], 'orders_user_id_foreign');
        $this->dropIndexIfExists('orders', 'orders_payment_status_placed_at_idx');
        $this->dropIndexIfExists('orders', 'orders_user_placed_at_idx');

        $this->dropIndexIfExists('banners', 'banners_placement_active_sort_idx');

        $this->dropIndexIfExists('blog_posts', 'blog_posts_status_published_at_idx');
        $this->dropIndexIfExists('blog_posts', 'blog_posts_status_category_published_idx');

        $this->dropIndexIfExists('carts', 'carts_expires_at_idx');
    }

    /**
     * @param  list<string>  $columns
     */
    private function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        if ($this->hasIndex($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName): void {
            $blueprint->index($columns, $indexName);
        });
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (! $this->hasIndex($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexName): void {
            $blueprint->dropIndex($indexName);
        });
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        return DB::table('information_schema.STATISTICS')
            ->whereRaw('TABLE_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', $table)
            ->where('INDEX_NAME', $indexName)
            ->exists();
    }
};
