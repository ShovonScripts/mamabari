<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\SizeGuide;
use App\Models\TaxClass;
use App\Models\TaxRate;
use App\Models\Vendor;
use App\Services\VariantGeneratorService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Platform Vendor (multi-vendor ready)
        $vendor = Vendor::query()->updateOrCreate(
            ['slug' => 'mamabari'],
            [
                'name' => 'Mamabari',
                'status' => 'active',
                'is_platform' => true,
            ],
        );

        // 2. UK Tax Classes & Rates
        $standardTax = TaxClass::query()->updateOrCreate(['slug' => 'standard-20'], ['name' => 'Standard 20%']);
        TaxRate::query()->updateOrCreate(
            ['tax_class_id' => $standardTax->id, 'country_code' => 'GB'],
            ['rate_bps' => 2000, 'is_active' => true],
        );

        $zeroTax = TaxClass::query()->updateOrCreate(['slug' => 'zero-rated'], ['name' => 'Zero rated (0%)']);
        TaxRate::query()->updateOrCreate(
            ['tax_class_id' => $zeroTax->id, 'country_code' => 'GB'],
            ['rate_bps' => 0, 'is_active' => true],
        );

        $reducedTax = TaxClass::query()->updateOrCreate(['slug' => 'reduced-5'], ['name' => 'Reduced 5%']);
        TaxRate::query()->updateOrCreate(
            ['tax_class_id' => $reducedTax->id, 'country_code' => 'GB'],
            ['rate_bps' => 500, 'is_active' => true],
        );

        // 3. Categories
        $clothing = Category::query()->updateOrCreate(['slug' => 'clothing'], ['name' => 'Clothing', 'description' => 'Handwoven Jamdani sarees, cotton Panjabis, and festive attire.', 'sort_order' => 1, 'is_active' => true]);
        $sarees = Category::query()->updateOrCreate(['slug' => 'sarees'], ['parent_id' => $clothing->id, 'name' => 'Sarees', 'description' => 'Dhakai Jamdani, Tangail, and Muslin sarees.', 'sort_order' => 1, 'is_active' => true]);
        $panjabis = Category::query()->updateOrCreate(['slug' => 'panjabis'], ['parent_id' => $clothing->id, 'name' => 'Panjabis', 'description' => 'Tailored cotton and silk Panjabis for Eid and weddings.', 'sort_order' => 2, 'is_active' => true]);

        $books = Category::query()->updateOrCreate(['slug' => 'books'], ['name' => 'Books', 'description' => 'Bengali classics, contemporary fiction, and Bangladeshi history in English & Bangla.', 'sort_order' => 2, 'is_active' => true]);
        $bengaliBooks = Category::query()->updateOrCreate(['slug' => 'bengali-literature'], ['parent_id' => $books->id, 'name' => 'Bengali Literature', 'sort_order' => 1, 'is_active' => true]);
        $englishBooks = Category::query()->updateOrCreate(['slug' => 'english-history'], ['parent_id' => $books->id, 'name' => 'English & History', 'sort_order' => 2, 'is_active' => true]);

        $handicrafts = Category::query()->updateOrCreate(['slug' => 'handicrafts'], ['name' => 'Handicrafts', 'description' => 'Nakshi kantha throws, Dhamrai brassware, and terracotta decor.', 'sort_order' => 3, 'is_active' => true]);
        $pantry = Category::query()->updateOrCreate(['slug' => 'pantry'], ['name' => 'Pantry & Tea', 'description' => 'Single-estate Sylheti teas, mustard oil, and traditional flavours.', 'sort_order' => 4, 'is_active' => true]);

        // 4. Attributes & Values
        $sizeAttr = Attribute::query()->updateOrCreate(['slug' => 'size'], ['name' => 'Size', 'type' => 'select', 'is_filterable' => true, 'is_variant_defining' => true, 'sort_order' => 1]);
        $sizeS = AttributeValue::query()->updateOrCreate(['attribute_id' => $sizeAttr->id, 'slug' => 's'], ['value' => 'S', 'sort_order' => 1]);
        $sizeM = AttributeValue::query()->updateOrCreate(['attribute_id' => $sizeAttr->id, 'slug' => 'm'], ['value' => 'M', 'sort_order' => 2]);
        $sizeL = AttributeValue::query()->updateOrCreate(['attribute_id' => $sizeAttr->id, 'slug' => 'l'], ['value' => 'L', 'sort_order' => 3]);
        $sizeXL = AttributeValue::query()->updateOrCreate(['attribute_id' => $sizeAttr->id, 'slug' => 'xl'], ['value' => 'XL', 'sort_order' => 4]);

        $colourAttr = Attribute::query()->updateOrCreate(['slug' => 'colour'], ['name' => 'Colour', 'type' => 'select', 'is_filterable' => true, 'is_variant_defining' => true, 'sort_order' => 2]);
        $ivory = AttributeValue::query()->updateOrCreate(['attribute_id' => $colourAttr->id, 'slug' => 'ivory'], ['value' => 'Ivory', 'colour_hex' => '#F7F3EC', 'sort_order' => 1]);
        $emerald = AttributeValue::query()->updateOrCreate(['attribute_id' => $colourAttr->id, 'slug' => 'emerald'], ['value' => 'Emerald', 'colour_hex' => '#0B5D3B', 'sort_order' => 2]);
        $vermilion = AttributeValue::query()->updateOrCreate(['attribute_id' => $colourAttr->id, 'slug' => 'vermilion'], ['value' => 'Vermilion', 'colour_hex' => '#C8362B', 'sort_order' => 3]);
        $indigo = AttributeValue::query()->updateOrCreate(['attribute_id' => $colourAttr->id, 'slug' => 'indigo'], ['value' => 'Indigo', 'colour_hex' => '#1F3A5F', 'sort_order' => 4]);

        $fabricAttr = Attribute::query()->updateOrCreate(['slug' => 'fabric'], ['name' => 'Fabric', 'type' => 'select', 'is_filterable' => true, 'is_variant_defining' => false, 'sort_order' => 3]);
        $cotton = AttributeValue::query()->updateOrCreate(['attribute_id' => $fabricAttr->id, 'slug' => 'dhakai-cotton'], ['value' => 'Dhakai Cotton', 'sort_order' => 1]);
        $muslin = AttributeValue::query()->updateOrCreate(['attribute_id' => $fabricAttr->id, 'slug' => 'half-silk-muslin'], ['value' => 'Half-Silk Muslin', 'sort_order' => 2]);

        $languageAttr = Attribute::query()->updateOrCreate(['slug' => 'language'], ['name' => 'Language', 'type' => 'select', 'is_filterable' => true, 'is_variant_defining' => false, 'sort_order' => 4]);
        $langBengali = AttributeValue::query()->updateOrCreate(['attribute_id' => $languageAttr->id, 'slug' => 'bengali'], ['value' => 'Bengali', 'sort_order' => 1]);
        $langEnglish = AttributeValue::query()->updateOrCreate(['attribute_id' => $languageAttr->id, 'slug' => 'english'], ['value' => 'English', 'sort_order' => 2]);

        // 5. Size Guide
        $sizeGuide = SizeGuide::query()->updateOrCreate(
            ['slug' => 'uk-panjabi-kurta-size-guide'],
            [
                'name' => 'UK Panjabi & Kurta Size Guide',
                'content' => '<p>All measurements are in inches. For a relaxed festive fit, choose your usual UK chest size.</p><ul><li><strong>S:</strong> Chest 38" · Length 40"</li><li><strong>M:</strong> Chest 40" · Length 41"</li><li><strong>L:</strong> Chest 42" · Length 42"</li><li><strong>XL:</strong> Chest 44" · Length 43"</li></ul>',
            ],
        );

        // 6. Seed realistic products with local generated images
        $products = [
            [
                'slug' => 'jamdani-saree-emerald',
                'name' => 'Jamdani Saree – Emerald',
                'category_id' => $sarees->id,
                'tax_class_id' => $standardTax->id,
                'type' => ProductType::Simple,
                'base_price_pence' => 14500,
                'compare_at_price_pence' => 16500,
                'sku' => 'MB-SAR-001',
                'stock_quantity' => 8,
                'weight_grams' => 650,
                'brand' => 'Narayanganj Loom',
                'is_featured' => true,
                'short_description' => 'Handwoven 84-count Dhakai Jamdani saree in deep emerald with gold zari motifs.',
                'description' => '<p>Woven over three weeks by master artisans in Rupganj, Narayanganj. Lightweight, breathable cotton-silk blend ideal for UK weddings and Eid celebrations. Includes unstitched blouse piece.</p>',
                'attributes' => [
                    ['attribute' => $colourAttr, 'value' => $emerald],
                    ['attribute' => $fabricAttr, 'value' => $muslin],
                ],
                'image_colour' => [11, 93, 59],
            ],
            [
                'slug' => 'tangail-handloom-saree-vermilion',
                'name' => 'Tangail Handloom Saree – Vermilion',
                'category_id' => $sarees->id,
                'tax_class_id' => $standardTax->id,
                'type' => ProductType::Simple,
                'base_price_pence' => 7800,
                'compare_at_price_pence' => null,
                'sku' => 'MB-SAR-002',
                'stock_quantity' => 3, // Low stock
                'weight_grams' => 580,
                'brand' => 'Tangail Taant',
                'is_featured' => true,
                'short_description' => 'Crisp pure cotton Tangail saree with traditional Pohela Boishakh border.',
                'description' => '<p>Handloomed pure cotton Tangail saree featuring classic geometric temple borders in vermilion and ivory.</p>',
                'attributes' => [
                    ['attribute' => $colourAttr, 'value' => $vermilion],
                    ['attribute' => $fabricAttr, 'value' => $cotton],
                ],
                'image_colour' => [200, 54, 43],
            ],
            [
                'slug' => 'panjabi-cotton-ivory',
                'name' => 'Panjabi – Cotton Ivory',
                'category_id' => $panjabis->id,
                'tax_class_id' => $standardTax->id,
                'size_guide_id' => $sizeGuide->id,
                'type' => ProductType::Variable,
                'base_price_pence' => 4800,
                'compare_at_price_pence' => 5500,
                'sku' => 'MB-PAN-001',
                'stock_quantity' => 0,
                'weight_grams' => 420,
                'brand' => 'Mamabari Atelier',
                'is_featured' => true,
                'short_description' => 'Tailored breathable cotton Panjabi with subtle tonal collar embroidery.',
                'description' => '<p>Crafted from fine Comilla cotton with mandarin collar, mother-of-pearl buttons, and side pockets.</p>',
                'variants' => [[$sizeS->id, $sizeM->id, $sizeL->id, $sizeXL->id], [$ivory->id, $indigo->id]],
                'image_colour' => [235, 228, 214],
            ],
            [
                'slug' => 'humayun-ahmed-himu-omnibus',
                'name' => 'হিমু সমগ্র (Himu Omnibus Vol. 1) – Humayun Ahmed',
                'category_id' => $bengaliBooks->id,
                'tax_class_id' => $zeroTax->id, // Books are 0% VAT in UK
                'type' => ProductType::Simple,
                'base_price_pence' => 1899,
                'compare_at_price_pence' => null,
                'sku' => 'MB-BOK-001',
                'stock_quantity' => 22,
                'weight_grams' => 780,
                'brand' => 'Ananya Prokashoni',
                'is_featured' => true,
                'short_description' => 'Hardcover collection of Humayun Ahmed’s beloved Himu novels in Bengali.',
                'description' => '<p>A collector’s hardcover edition bringing together the early Himu stories by Humayun Ahmed. Printed in Dhaka, stocked in London.</p>',
                'attributes' => [
                    ['attribute' => $languageAttr, 'value' => $langBengali],
                ],
                'image_colour' => [184, 137, 59],
            ],
            [
                'slug' => 'gitanjali-bilingual-hardcover',
                'name' => 'Gitanjali (Bilingual Bengali–English Edition)',
                'category_id' => $bengaliBooks->id,
                'tax_class_id' => $zeroTax->id,
                'type' => ProductType::Simple,
                'base_price_pence' => 1650,
                'compare_at_price_pence' => 1950,
                'sku' => 'MB-BOK-002',
                'stock_quantity' => 15,
                'weight_grams' => 450,
                'brand' => 'Bengal Heritage Press',
                'is_featured' => false,
                'short_description' => 'Rabindranath Tagore’s Nobel Prize-winning poetry with original Bengali script and English translation.',
                'description' => '<p>Facing-page Bengali and English text with historical introduction and ribbon bookmark.</p>',
                'attributes' => [
                    ['attribute' => $languageAttr, 'value' => $langBengali],
                ],
                'image_colour' => [31, 58, 95],
            ],
            [
                'slug' => 'history-of-bangladesh-1971-english',
                'name' => '1971: A People’s History of Liberation',
                'category_id' => $englishBooks->id,
                'tax_class_id' => $zeroTax->id,
                'type' => ProductType::Simple,
                'base_price_pence' => 2200,
                'compare_at_price_pence' => null,
                'sku' => 'MB-BOK-003',
                'stock_quantity' => 0, // Out of stock demo
                'weight_grams' => 610,
                'brand' => 'UPL Dhaka',
                'is_featured' => false,
                'short_description' => 'Comprehensive English-language chronicle of Bangladesh’s 1971 Liberation War.',
                'description' => '<p>Drawing on archival dispatches, oral histories, and photographs from across East Bengal and London.</p>',
                'attributes' => [
                    ['attribute' => $languageAttr, 'value' => $langEnglish],
                ],
                'image_colour' => [94, 90, 85],
            ],
            [
                'slug' => 'nakshi-kantha-throw-jamalpur',
                'name' => 'Nakshi Kantha Embroidered Throw – Jamalpur',
                'category_id' => $handicrafts->id,
                'tax_class_id' => $standardTax->id,
                'type' => ProductType::Simple,
                'base_price_pence' => 8500,
                'compare_at_price_pence' => null,
                'sku' => 'MB-CRF-001',
                'stock_quantity' => 6,
                'weight_grams' => 950,
                'brand' => 'Jamalpur Artisans',
                'is_featured' => true,
                'short_description' => 'Hand-stitched multi-layer cotton throw featuring traditional lotus and fish motifs.',
                'description' => '<p>Each Nakshi Kantha takes a rural women’s collective in Jamalpur over four weeks to embroider by hand.</p>',
                'attributes' => [
                    ['attribute' => $colourAttr, 'value' => $vermilion],
                    ['attribute' => $fabricAttr, 'value' => $cotton],
                ],
                'image_colour' => [160, 64, 48],
            ],
            [
                'slug' => 'dhamrai-brass-diya-pair',
                'name' => 'Dhamrai Lost-Wax Brass Lamp Pair',
                'category_id' => $handicrafts->id,
                'tax_class_id' => $standardTax->id,
                'type' => ProductType::Simple,
                'base_price_pence' => 3600,
                'compare_at_price_pence' => null,
                'sku' => 'MB-CRF-002',
                'stock_quantity' => 11,
                'weight_grams' => 540,
                'brand' => 'Dhamrai Metalcraft',
                'is_featured' => false,
                'short_description' => 'Hand-cast solid brass oil lamps crafted using the centuries-old Dhamrai lost-wax technique.',
                'description' => '<p>Warm antique patina finish. Suitable for tealights or traditional mustard oil wicks.</p>',
                'image_colour' => [184, 137, 59],
            ],
            [
                'slug' => 'sylhet-single-estate-black-tea',
                'name' => 'Sylhet Single-Estate Orthodox Black Tea (250g)',
                'category_id' => $pantry->id,
                'tax_class_id' => $zeroTax->id, // Most UK tea/food staples are zero-rated
                'type' => ProductType::Simple,
                'base_price_pence' => 950,
                'compare_at_price_pence' => null,
                'sku' => 'MB-PAN-TEA1',
                'stock_quantity' => 35,
                'weight_grams' => 280,
                'brand' => 'Srimangal Gardens',
                'is_featured' => true,
                'short_description' => 'Malty, aromatic loose-leaf black tea harvested in Srimangal, Sylhet.',
                'description' => '<p>Packed fresh in airtight tins for bright morning brews—superb with or without milk and cardamom.</p>',
                'image_colour' => [11, 93, 59],
            ],
            [
                'slug' => 'bogra-pure-mustard-oil-500ml',
                'name' => 'Cold-Pressed Black Mustard Oil (500ml)',
                'category_id' => $pantry->id,
                'tax_class_id' => $zeroTax->id,
                'type' => ProductType::Simple,
                'base_price_pence' => 795,
                'compare_at_price_pence' => 895,
                'sku' => 'MB-PAN-OIL1',
                'stock_quantity' => 28,
                'weight_grams' => 560,
                'brand' => 'Mamabari Pantry',
                'is_featured' => false,
                'short_description' => 'Pungent ghani-pressed mustard oil for authentic bhorta and fish curries.',
                'description' => '<p>100% pure cold-pressed mustard seed oil bottled in dark glass to preserve aroma.</p>',
                'image_colour' => [202, 152, 42],
            ],
        ];

        $variantGenerator = app(VariantGeneratorService::class);
        $tempDir = storage_path('app/seed-images');
        File::ensureDirectoryExists($tempDir);

        foreach ($products as $data) {
            /** @var Product $product */
            $product = Product::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'vendor_id' => $vendor->id,
                    'category_id' => $data['category_id'],
                    'tax_class_id' => $data['tax_class_id'],
                    'size_guide_id' => $data['size_guide_id'] ?? null,
                    'name' => $data['name'],
                    'type' => $data['type'],
                    'short_description' => $data['short_description'],
                    'description' => $data['description'],
                    'brand' => $data['brand'],
                    'base_price_pence' => $data['base_price_pence'],
                    'compare_at_price_pence' => $data['compare_at_price_pence'],
                    'sku' => $data['sku'],
                    'track_inventory' => true,
                    'stock_quantity' => $data['stock_quantity'],
                    'low_stock_threshold' => 5,
                    'weight_grams' => $data['weight_grams'],
                    'status' => ProductStatus::Active,
                    'is_featured' => $data['is_featured'],
                    'published_at' => now(),
                ],
            );

            if (! empty($data['attributes'])) {
                $syncData = [];
                foreach ($data['attributes'] as $attr) {
                    $syncData[$attr['attribute']->id] = [
                        'attribute_value_id' => $attr['value']->id,
                    ];
                }
                $product->attributes()->sync($syncData);
            }

            if (! empty($data['variants'])) {
                $variantGenerator->generate($product, $data['variants'], 10);
            }

            if ($product->getMedia('gallery')->isEmpty()) {
                $imagePath = $this->createPlaceholderImage(
                    $tempDir.DIRECTORY_SEPARATOR.Str::slug($data['slug']).'.png',
                    $data['image_colour'],
                    $data['name'],
                );

                if ($imagePath !== null) {
                    $product->addMedia($imagePath)
                        ->preservingOriginal()
                        ->toMediaCollection('gallery');
                }
            }
        }
    }

    /**
     * Generate a clean local PNG placeholder image via GD (never hot-linked).
     *
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    private function createPlaceholderImage(string $path, array $rgb, string $label): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $img = imagecreatetruecolor(800, 1000);
        if ($img === false) {
            return null;
        }

        $bg = imagecolorallocate($img, $rgb[0], $rgb[1], $rgb[2]);
        $border = imagecolorallocate($img, 231, 225, 215);
        $text = imagecolorallocate($img, 255, 255, 255);

        if ($bg !== false) {
            imagefilledrectangle($img, 0, 0, 800, 1000, $bg);
        }

        if ($border !== false) {
            imagerectangle($img, 24, 24, 775, 975, $border);
        }

        if ($text !== false) {
            $short = Str::limit(preg_replace('/[^\x20-\x7E]/', '', $label) ?: 'Mamabari', 34);
            imagestring($img, 5, 60, 480, $short, $text);
        }

        imagepng($img, $path);
        imagedestroy($img);

        return $path;
    }
}
