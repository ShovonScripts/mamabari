<?php

declare(strict_types=1);

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\BlogPost;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\TaxClass;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Warehouse;
use App\Services\BackupService;
use App\Services\InventoryService;
use App\Services\PurchaseOrderService;
use App\Services\ReportService;
use App\Services\SeoManagerService;
use App\Services\SettingsService;
use App\Services\Shipping\RoyalMailCarrier;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->vendor = Vendor::query()->firstOrCreate(
        ['slug' => 'mamabari-test'],
        ['name' => 'Mamabari UK', 'is_platform' => true, 'status' => 'active'],
    );
    $this->taxClass = TaxClass::query()->firstOrCreate(
        ['slug' => 'zero'],
        ['name' => 'Zero Rated (0%)'],
    );
    $this->category = Category::query()->firstOrCreate(
        ['slug' => 'rice-and-grains'],
        ['name' => 'Rice & Grains', 'is_active' => true, 'sort_order' => 1],
    );
});

function makeFoodProduct(array $overrides = []): Product
{
    $vendor = Vendor::query()->firstOrFail();
    $taxClass = TaxClass::query()->firstOrFail();
    $category = Category::query()->firstOrFail();

    return Product::query()->create(array_merge([
        'vendor_id' => $vendor->id,
        'category_id' => $category->id,
        'tax_class_id' => $taxClass->id,
        'name' => 'Chinigura Aromatic Rice 1kg',
        'slug' => 'chinigura-aromatic-rice-'.uniqid(),
        'type' => ProductType::Simple,
        'status' => ProductStatus::Active,
        'base_price_pence' => 450,
        'cost_price_pence' => 250,
        'track_inventory' => true,
        'stock_quantity' => 10,
        'low_stock_threshold' => 3,
        'is_food_product' => true,
        'published_at' => now(),
    ], $overrides));
}

it('returns 503 during maintenance mode for guests but allows staff', function (): void {
    $settings = app(SettingsService::class);
    $settings->set('store_maintenance_mode', true, 'storefront');
    $settings->set('store_maintenance_message', 'Back soon for maintenance.', 'storefront');

    $this->get('/')->assertStatus(503)->assertSee('Back soon for maintenance.');

    $admin = User::factory()->create();
    $admin->assignRole('super_admin');

    $this->actingAs($admin)->get('/')->assertOk();

    $settings->set('store_maintenance_mode', false, 'storefront');
});

it('allocates nearest-expiry batch first (FEFO) when reserving an order', function (): void {
    $product = makeFoodProduct(['stock_quantity' => 15]);

    $laterBatch = ProductBatch::query()->create([
        'product_id' => $product->id,
        'batch_number' => 'BATCH-LATER',
        'best_before_date' => now()->addMonths(6),
        'quantity' => 10,
        'status' => 'active',
    ]);

    $earlierBatch = ProductBatch::query()->create([
        'product_id' => $product->id,
        'batch_number' => 'BATCH-SOON',
        'best_before_date' => now()->addDays(20),
        'quantity' => 5,
        'status' => 'active',
    ]);

    $order = Order::query()->create([
        'number' => 'MB-FEFO-'.uniqid(),
        'email' => 'customer@example.com',
        'status' => 'pending',
        'payment_status' => 'pending',
        'subtotal_pence' => 2700,
        'shipping_pence' => 0,
        'discount_pence' => 0,
        'tax_pence' => 0,
        'total_pence' => 2700,
        'placed_at' => now(),
    ]);

    OrderItem::query()->create([
        'order_id' => $order->id,
        'vendor_id' => $this->vendor->id,
        'product_id' => $product->id,
        'name' => $product->name,
        'sku' => 'TEST-FEFO',
        'quantity' => 6,
        'unit_price_pence' => 450,
        'tax_rate_bps' => 0,
        'tax_pence' => 0,
        'total_pence' => 2700,
    ]);

    app(InventoryService::class)->reserveForOrder($order->load('items'));

    expect($earlierBatch->fresh()->quantity)->toBe(0)
        ->and($laterBatch->fresh()->quantity)->toBe(9)
        ->and($product->fresh()->stock_quantity)->toBe(9);
});

it('supports brand browsing and legacy brand compatibility', function (): void {
    $brand = Brand::query()->create([
        'name' => 'Pran Foods',
        'slug' => 'pran-foods',
        'is_active' => true,
        'is_featured' => true,
    ]);

    $linked = makeFoodProduct(['brand_id' => $brand->id, 'name' => 'Pran Chinigura Rice']);
    makeFoodProduct(['brand' => 'Pran Foods', 'name' => 'Pran Legacy Mango Juice']);

    expect($linked->brandRecord->name)->toBe('Pran Foods');

    $this->get('/brand/pran-foods')->assertOk();
});

it('enforces purchase order workflow, partial receiving, batch creation, and prevents over-receiving', function (): void {
    $supplier = Supplier::query()->create([
        'name' => 'Dhaka Imports Ltd',
        'is_active' => true,
    ]);
    $warehouse = Warehouse::query()->create([
        'name' => 'East London Depot',
        'code' => 'ELD-'.uniqid(),
        'is_default' => true,
        'is_active' => true,
    ]);
    $product = makeFoodProduct(['stock_quantity' => 0]);

    $po = PurchaseOrder::query()->create([
        'number' => 'PO-TEST-'.uniqid(),
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'draft',
    ]);

    $item = $po->items()->create([
        'product_id' => $product->id,
        'ordered_quantity' => 10,
        'unit_cost_pence' => 200,
    ]);

    // Stock must NOT increase on PO creation
    expect($product->fresh()->stock_quantity)->toBe(0);

    $service = app(PurchaseOrderService::class);
    $service->submit($po);
    expect($po->fresh()->status)->toBe('submitted');
    expect($product->fresh()->stock_quantity)->toBe(0);

    // Partial receive: 4 units
    $service->receiveItems($po->fresh(), [
        $item->id => [
            'quantity' => 4,
            'batch_number' => 'PO-BATCH-1',
            'best_before_date' => now()->addMonths(8)->format('Y-m-d'),
        ],
    ]);

    expect($po->fresh()->status)->toBe('partially_received')
        ->and($product->fresh()->stock_quantity)->toBe(4)
        ->and(ProductBatch::query()->where('batch_number', 'PO-BATCH-1')->value('quantity'))->toBe(4);

    // Over-receiving must throw
    expect(fn () => $service->receiveItems($po->fresh(), [
        $item->id => ['quantity' => 7],
    ]))->toThrow(RuntimeException::class);

    // Complete remaining 6 units
    $service->receiveItems($po->fresh(), [
        $item->id => [
            'quantity' => 6,
            'batch_number' => 'PO-BATCH-1',
            'best_before_date' => now()->addMonths(8)->format('Y-m-d'),
        ],
    ]);

    expect($po->fresh()->status)->toBe('received')
        ->and($product->fresh()->stock_quantity)->toBe(10)
        ->and(ProductBatch::query()->where('batch_number', 'PO-BATCH-1')->value('quantity'))->toBe(10);

    // Duplicate receiving on completed PO must throw
    expect(fn () => $service->receiveItems($po->fresh(), [
        $item->id => ['quantity' => 1],
    ]))->toThrow(RuntimeException::class);
});

it('serves published blog posts, hides drafts, and includes them in sitemap', function (): void {
    $published = BlogPost::query()->create([
        'title' => 'How to Store Chinigura Rice',
        'slug' => 'how-to-store-chinigura-rice',
        'category' => 'Grocery Guides',
        'excerpt' => 'Simple tips for keeping aromatic rice fresh in the UK.',
        'content' => '<p>Store in an airtight container.</p>',
        'status' => 'published',
        'published_at' => now()->subDay(),
    ]);

    $draft = BlogPost::query()->create([
        'title' => 'Internal Draft Recipe',
        'slug' => 'internal-draft-recipe',
        'category' => 'Recipes',
        'content' => '<p>Not ready yet.</p>',
        'status' => 'draft',
    ]);

    $this->get('/blog')->assertOk()->assertSee($published->title)->assertDontSee($draft->title);
    $this->get('/blog/'.$published->slug)->assertOk()->assertSee($published->title);
    $this->get('/blog/'.$draft->slug)->assertNotFound();

    $sitemap = app(SeoManagerService::class)->buildSitemapXml();
    expect($sitemap)->toContain('/blog/'.$published->slug)
        ->and($sitemap)->not->toContain('/blog/'.$draft->slug);
});

it('reports RoyalMailCarrier as unconfigured without credentials', function (): void {
    config(['services.royal_mail.api_key' => null]);
    $carrier = new RoyalMailCarrier;

    expect($carrier->isConfigured())->toBeFalse()
        ->and($carrier->code())->toBe('royal_mail');
});

it('creates private database backups outside the public web root and skips sensitive tables', function (): void {
    Storage::fake('local');

    $result = app(BackupService::class)->createDatabaseBackup();

    expect($result['file'])->toStartWith('mamabari_db_')
        ->and($result['size_bytes'])->toBeGreaterThan(0);

    $contents = Storage::disk('local')->get('backups/'.$result['file']);
    expect($contents)->not->toBeNull();
    $decoded = json_decode((string) $contents, true);
    expect($decoded['tables'])->not->toHaveKey('sessions')
        ->and($decoded['tables'])->not->toHaveKey('password_reset_tokens');
});

it('restricts Phase 3 admin resources and backup page by role', function (): void {
    $superAdmin = User::factory()->create(['is_active' => true])->refresh();
    $superAdmin->assignRole('super_admin');

    $support = User::factory()->create(['is_active' => true])->refresh();
    $support->assignRole('support');

    $this->actingAs($superAdmin)->get('/admin/brands')->assertOk();
    $this->actingAs($superAdmin)->get('/admin/suppliers')->assertOk();
    $this->actingAs($superAdmin)->get('/admin/warehouses')->assertOk();
    $this->actingAs($superAdmin)->get('/admin/purchase-orders')->assertOk();
    $this->actingAs($superAdmin)->get('/admin/blog-posts')->assertOk();
    $this->actingAs($superAdmin)->get('/admin/backup-maintenance')->assertOk();

    $this->actingAs($support)->get('/admin/backup-maintenance')->assertForbidden();
    $this->actingAs($support)->get('/admin/purchase-orders')->assertForbidden();
    $this->actingAs($support)->get('/admin/suppliers')->assertForbidden();
});

it('computes Phase 3 estimated gross profit and expiring stock summaries accurately', function (): void {
    $product = makeFoodProduct(['base_price_pence' => 1000, 'cost_price_pence' => 600]);

    ProductBatch::query()->create([
        'product_id' => $product->id,
        'batch_number' => 'EXP-SOON',
        'best_before_date' => now()->addDays(10),
        'quantity' => 5,
        'status' => 'active',
    ]);

    $order = Order::query()->create([
        'number' => 'MB-PROF-'.uniqid(),
        'email' => 'buyer@example.com',
        'status' => 'delivered',
        'payment_status' => 'succeeded',
        'subtotal_pence' => 2000,
        'shipping_pence' => 0,
        'discount_pence' => 0,
        'tax_pence' => 0,
        'total_pence' => 2000,
        'placed_at' => now(),
    ]);

    OrderItem::query()->create([
        'order_id' => $order->id,
        'vendor_id' => $this->vendor->id,
        'product_id' => $product->id,
        'name' => $product->name,
        'sku' => 'PROF-1',
        'quantity' => 2,
        'unit_price_pence' => 1000,
        'tax_rate_bps' => 0,
        'tax_pence' => 0,
        'total_pence' => 2000,
    ]);

    $reports = app(ReportService::class);
    $profit = $reports->estimatedGrossProfit(now()->subDay(), now()->addDay());
    $expiring = $reports->expiringStockSummary(30);

    expect($profit['estimated_gross_profit_pence'])->toBe(800)
        ->and($profit['estimated_cogs_pence'])->toBe(1200)
        ->and($expiring['expiring_units'])->toBeGreaterThanOrEqual(5);
});
