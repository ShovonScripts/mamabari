<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $number
 * @property int $supplier_id
 * @property ?int $warehouse_id
 * @property ?int $created_by
 * @property string $status
 * @property int $total_cost_pence
 * @property ?Carbon $expected_delivery_date
 * @property ?string $supplier_invoice_ref
 * @property ?string $invoice_path
 * @property ?string $notes
 * @property ?Carbon $submitted_at
 * @property ?Carbon $received_at
 * @property ?Carbon $cancelled_at
 */
class PurchaseOrder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'number',
        'supplier_id',
        'warehouse_id',
        'created_by',
        'status',
        'total_cost_pence',
        'expected_delivery_date',
        'supplier_invoice_ref',
        'invoice_path',
        'notes',
        'submitted_at',
        'received_at',
        'cancelled_at',
    ];

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<Warehouse, $this>
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<PurchaseOrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function recalculateTotal(): void
    {
        $total = (int) $this->items()->sum('line_total_pence');
        $this->update(['total_cost_pence' => $total]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_cost_pence' => 'integer',
            'expected_delivery_date' => 'date',
            'submitted_at' => 'datetime',
            'received_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
