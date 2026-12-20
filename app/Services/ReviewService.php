<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\ReviewStatus;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReviewService
{
    public function submit(Product $product, User $user, int $rating, ?string $title, string $body): Review
    {
        if (Review::query()->where('product_id', $product->id)->where('user_id', $user->id)->exists()) {
            throw new RuntimeException('You have already reviewed this product.');
        }

        // Link verified purchase if the customer bought this product in a paid order
        $orderItemId = OrderItem::query()
            ->where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->id)->where('payment_status', PaymentStatus::Succeeded->value))
            ->value('id');

        return Review::query()->create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'order_item_id' => $orderItemId !== null ? (int) $orderItemId : null,
            'rating' => max(1, min(5, $rating)),
            'title' => $title,
            'body' => $body,
            'status' => ReviewStatus::Pending,
        ]);
    }

    public function moderate(Review $review, ReviewStatus $status): void
    {
        DB::transaction(function () use ($review, $status): void {
            $review->update(['status' => $status]);
            $this->recalculateProductRating($review->product_id);
        });
    }

    public function recalculateProductRating(int $productId): void
    {
        $stats = Review::query()
            ->where('product_id', $productId)
            ->where('status', ReviewStatus::Approved->value)
            ->selectRaw('COUNT(*) as cnt, COALESCE(AVG(rating), 0) as avg_rating')
            ->first();

        $count = (int) ($stats->cnt ?? 0);
        $avg = round((float) ($stats->avg_rating ?? 0), 2);

        Product::query()->whereKey($productId)->update([
            'rating_count' => $count,
            'rating_average' => $avg,
        ]);
    }
}
