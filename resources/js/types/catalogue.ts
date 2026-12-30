export interface CategorySummary {
    id?: number;
    name: string;
    slug: string;
    description?: string | null;
    image?: string | null;
    parent?: { name: string; slug: string } | null;
    children?: CategorySummary[];
}

export interface ProductCardItem {
    id: number;
    name: string;
    slug: string;
    type: 'simple' | 'variable';
    category: { name: string; slug: string } | null;
    base_price_pence: number;
    compare_at_price_pence: number | null;
    discount_percent: number | null;
    image_url: string | null;
    hover_image_url: string | null;
    rating_average: number;
    rating_count: number;
    in_stock: boolean;
    is_low_stock: boolean;
    is_new: boolean;
}

export interface AttributeValueItem {
    id: number;
    value: string;
    slug: string;
    colour_hex: string | null;
}

export interface FilterableAttribute {
    id: number;
    name: string;
    slug: string;
    values: AttributeValueItem[];
}

export interface ProductImageItem {
    id: number;
    thumb: string;
    card: string;
    large: string;
    alt: string;
}

export interface ProductVariantItem {
    id: number;
    sku: string;
    price_pence: number;
    compare_at_price_pence: number | null;
    stock_quantity: number;
    label: string;
    attribute_value_ids: number[];
}

export interface ProductFoodInfo {
    net_weight: string | null;
    country_of_origin: string | null;
    manufacturer: string | null;
    ingredients: string | null;
    storage_instructions: string | null;
    preparation_instructions: string | null;
    nutritional_info: string | null;
    allergens: {
        contains: string[];
        may_contain: string[];
        free: string[];
    };
}

export interface ProductDetail {
    id: number;
    name: string;
    slug: string;
    type: 'simple' | 'variable';
    brand: string | null;
    sku: string | null;
    short_description: string | null;
    description: string | null;
    base_price_pence: number;
    compare_at_price_pence: number | null;
    track_inventory: boolean;
    stock_quantity: number;
    low_stock_threshold: number;
    in_stock: boolean;
    rating_average: number;
    rating_count: number;
    tax_rate_bps: number;
    meta_title: string;
    meta_description: string | null;
    category: CategorySummary | null;
    size_guide: { name: string; content: string } | null;
    food_info?: ProductFoodInfo | null;
    images: ProductImageItem[];
    variant_attributes: {
        attribute_id: number;
        name: string;
        slug: string;
        values: AttributeValueItem[];
    }[];
    variants: ProductVariantItem[];
    specs: { name: string; value: string }[];
}
