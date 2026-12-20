<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\HomepageSection;
use App\Models\Page;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            [
                'slug' => 'about',
                'title' => 'Our Story',
                'content' => '<p>Mamabari brings the craft, literature, and everyday warmth of Bangladesh to homes across the United Kingdom. Every piece in our catalogue — from Narayanganj Jamdani sarees to Bengali editions and Sylheti teas — is held in UK stock for prompt, reliable delivery.</p>',
                'meta_title' => 'About Mamabari – Bangladeshi Heritage in the UK',
            ],
            [
                'slug' => 'delivery-information',
                'title' => 'UK Delivery Information',
                'content' => '<p><em>Template — please review delivery cut-off times and carrier details before launch.</em></p><ul><li><strong>Standard UK Delivery (Royal Mail Tracked 48):</strong> 3–5 working days, £3.99 (free over £60).</li><li><strong>Express UK Delivery (Royal Mail Tracked 24):</strong> 1–2 working days, £6.99.</li><li><strong>Next Working Day (DPD):</strong> £9.99.</li></ul><p>Separate rates apply to Northern Ireland and the Scottish Highlands &amp; Islands.</p>',
                'meta_title' => 'UK Delivery Information – Mamabari',
            ],
            [
                'slug' => 'returns-policy',
                'title' => 'Returns & Refunds',
                'content' => '<p><em>Template — please review with a UK solicitor before launch.</em></p><p>Under the UK Consumer Contracts Regulations 2013, you have <strong>14 days</strong> from receiving your order to cancel, and a further <strong>14 days</strong> to return eligible items in their original, unused condition.</p><p>You can request a return directly from your account order page. Refunds are processed within 14 days of receiving the returned goods.</p>',
                'meta_title' => 'Returns & Refunds Policy – Mamabari',
            ],
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy',
                'content' => '<p><em>Template — please review for UK GDPR compliance before launch.</em></p><p>Mamabari Ltd respects your privacy and handles personal data in accordance with UK GDPR and the Data Protection Act 2018. We collect only the information needed to fulfil orders, provide customer support, and send marketing emails when you explicitly opt in.</p><p>Card payments are processed securely by Stripe; we never store card details on our servers.</p>',
                'meta_title' => 'Privacy Policy – Mamabari',
            ],
            [
                'slug' => 'terms-and-conditions',
                'title' => 'Terms & Conditions',
                'content' => '<p><em>Template — please review with a UK solicitor before launch.</em></p><p>These terms govern orders placed with Mamabari Ltd (14 Brick Lane, London, E1 6RF, United Kingdom). All prices are shown in GBP (£) and include UK VAT where applicable.</p>',
                'meta_title' => 'Terms & Conditions – Mamabari',
            ],
            [
                'slug' => 'cookie-policy',
                'title' => 'Cookie Policy',
                'content' => '<p><em>Template — please review before launch.</em></p><p>We use strictly necessary cookies to operate your basket, session, and secure checkout. Optional analytics or marketing cookies are only enabled with your explicit consent.</p>',
                'meta_title' => 'Cookie Policy – Mamabari',
            ],
            [
                'slug' => 'faq',
                'title' => 'Frequently Asked Questions',
                'content' => '<h3>Where do you dispatch from?</h3><p>All orders are stocked and dispatched from our London warehouse in the UK.</p><h3>Are books charged VAT?</h3><p>No — printed books are zero-rated (0% VAT) in the United Kingdom.</p>',
                'meta_title' => 'FAQ – Mamabari',
            ],
        ];

        foreach ($pages as $data) {
            Page::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title' => $data['title'],
                    'content' => $data['content'],
                    'is_published' => true,
                    'meta_title' => $data['meta_title'],
                ],
            );
        }

        Banner::query()->updateOrCreate(
            ['title' => 'Bangladeshi heritage, curated for modern UK homes.'],
            [
                'subtitle' => 'Discover handwoven Jamdani sarees, breathable cotton Panjabis, Bengali and English literature, terracotta crafts, and Sylheti teas — all held in UK stock.',
                'cta_label' => 'Explore the catalogue',
                'cta_url' => '/shop',
                'placement' => 'hero',
                'sort_order' => 1,
                'is_active' => true,
            ],
        );

        HomepageSection::query()->updateOrCreate(
            ['type' => 'featured_categories'],
            ['title' => 'Shop by category', 'sort_order' => 1, 'is_active' => true],
        );

        HomepageSection::query()->updateOrCreate(
            ['type' => 'featured_products'],
            ['title' => 'Featured pieces', 'sort_order' => 2, 'is_active' => true],
        );
    }
}
