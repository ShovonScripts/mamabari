<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string $full_name
 * @property string $line_1
 * @property ?string $line_2
 * @property string $city
 * @property ?string $county
 * @property string $postcode
 * @property string $country_code
 * @property ?string $phone
 * @property bool $is_default_shipping
 * @property bool $is_default_billing
 */
class Address extends Model
{
    /** @use HasFactory<AddressFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'full_name',
        'line_1',
        'line_2',
        'city',
        'county',
        'postcode',
        'country_code',
        'phone',
        'is_default_shipping',
        'is_default_billing',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default_shipping' => 'boolean',
            'is_default_billing' => 'boolean',
        ];
    }
}
