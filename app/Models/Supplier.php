<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property ?string $company_name
 * @property ?string $contact_person
 * @property ?string $email
 * @property ?string $phone
 * @property ?string $address
 * @property string $country
 * @property ?string $postcode
 * @property ?string $reference_code
 * @property ?string $payment_terms
 * @property ?string $notes
 * @property bool $is_active
 */
class Supplier extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'company_name',
        'contact_person',
        'email',
        'phone',
        'address',
        'country',
        'postcode',
        'reference_code',
        'payment_terms',
        'notes',
        'is_active',
    ];

    /**
     * @return HasMany<PurchaseOrder, $this>
     */
    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function totalPurchaseValuePence(): int
    {
        return (int) $this->purchaseOrders()
            ->where('status', '!=', 'cancelled')
            ->sum('total_cost_pence');
    }

    public function outstandingPurchaseValuePence(): int
    {
        return (int) $this->purchaseOrders()
            ->whereIn('status', ['submitted', 'partially_received'])
            ->sum('total_cost_pence');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
