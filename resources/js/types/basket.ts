export interface BasketItem {
    id: number;
    product_id: number;
    variant_id: number | null;
    name: string;
    slug: string;
    variant_label: string | null;
    sku: string | null;
    image_url: string | null;
    unit_price_pence: number;
    quantity: number;
    line_total_pence: number;
    max_quantity: number;
}

export interface BasketSummary {
    items: BasketItem[];
    item_count: number;
    subtotal_pence: number;
    discount_pence: number;
    total_before_shipping_pence: number;
    coupon: {
        code: string;
        type: 'percentage' | 'fixed' | 'free_shipping';
        discount_pence: number;
    } | null;
    free_shipping_threshold_pence: number;
    remaining_for_free_shipping_pence: number;
    qualifies_for_free_shipping: boolean;
}
