<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons\Schemas;

use App\Enums\CouponType;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Voucher / Coupon Details')
                    ->description('Create percentage, fixed £ amount, or free UK delivery coupons for customers.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->label('Coupon Code')
                            ->placeholder('e.g. WELCOME10')
                            ->helperText('Automatically saved in UPPERCASE.')
                            ->required()
                            ->maxLength(64)
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (?string $state): string => strtoupper(trim($state ?? '')))
                            ->suffixAction(
                                Action::make('generateCode')
                                    ->label('Generate')
                                    ->icon(Heroicon::OutlinedSparkles)
                                    ->tooltip('Generate random coupon code')
                                    ->action(function (Set $set): void {
                                        $set('code', 'MAMA-'.strtoupper(Str::random(6)));
                                    }),
                            ),
                        Select::make('type')
                            ->label('Discount Type')
                            ->options(collect(CouponType::cases())->mapWithKeys(fn (CouponType $t) => [$t->value => $t->label()]))
                            ->default(CouponType::Percentage->value)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                if ($state === CouponType::FreeShipping->value) {
                                    $set('value', 0);
                                } elseif ($state === CouponType::Percentage->value) {
                                    $set('value', 10);
                                } else {
                                    $set('value', 5);
                                }
                            }),
                        TextInput::make('value')
                            ->label(fn (Get $get): string => match ($get('type')) {
                                CouponType::Fixed->value => 'Discount Amount (£)',
                                default => 'Discount Percentage (%)',
                            })
                            ->prefix(fn (Get $get): ?string => $get('type') === CouponType::Fixed->value ? '£' : null)
                            ->suffix(fn (Get $get): ?string => $get('type') === CouponType::Percentage->value ? '%' : null)
                            ->helperText(fn (Get $get): string => match ($get('type')) {
                                CouponType::Fixed->value => 'Example: 10.00 takes £10 off the basket.',
                                default => 'Example: 15 gives 15% off.',
                            })
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(fn (Get $get): int => $get('type') === CouponType::Percentage->value ? 100 : 100000)
                            ->default(10)
                            ->visible(fn (Get $get): bool => $get('type') !== CouponType::FreeShipping->value)
                            ->required(fn (Get $get): bool => $get('type') !== CouponType::FreeShipping->value)
                            ->formatStateUsing(function (mixed $state, Get $get): string {
                                if ($state === null || $state === '') {
                                    return '';
                                }

                                // Stored as integer basis points (%) or pence (£)
                                return number_format(((float) $state) / 100, 2, '.', '');
                            })
                            ->dehydrateStateUsing(function (mixed $state, Get $get): int {
                                if ($get('type') === CouponType::FreeShipping->value) {
                                    return 0;
                                }

                                return (int) round(((float) ($state ?? 0)) * 100);
                            }),
                        TextInput::make('min_subtotal_pence')
                            ->label('Minimum Spend (£)')
                            ->prefix('£')
                            ->placeholder('Optional — leave blank for no minimum')
                            ->numeric()
                            ->minValue(0)
                            ->nullable()
                            ->formatStateUsing(fn (mixed $state): ?string => filled($state) ? number_format(((float) $state) / 100, 2, '.', '') : null)
                            ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) round(((float) $state) * 100) : null),
                        TextInput::make('max_discount_pence')
                            ->label('Maximum Discount Cap (£)')
                            ->prefix('£')
                            ->placeholder('Optional — e.g. 25.00')
                            ->numeric()
                            ->minValue(0)
                            ->nullable()
                            ->visible(fn (Get $get): bool => $get('type') === CouponType::Percentage->value)
                            ->formatStateUsing(fn (mixed $state): ?string => filled($state) ? number_format(((float) $state) / 100, 2, '.', '') : null)
                            ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) round(((float) $state) * 100) : null),
                        Select::make('applies_to')
                            ->label('Applies To')
                            ->options([
                                'all' => 'All products',
                                'categories' => 'Selected categories only',
                                'products' => 'Selected products only',
                            ])
                            ->default('all')
                            ->required()
                            ->live(),
                        Select::make('categories')
                            ->label('Select Categories')
                            ->relationship('categories', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->visible(fn (Get $get): bool => $get('applies_to') === 'categories')
                            ->columnSpanFull(),
                        Select::make('products')
                            ->label('Select Products')
                            ->relationship('products', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->visible(fn (Get $get): bool => $get('applies_to') === 'products')
                            ->columnSpanFull(),
                    ]),
                Section::make('Usage Limits & Schedule')
                    ->columns(2)
                    ->schema([
                        TextInput::make('usage_limit')
                            ->label('Total Usage Limit')
                            ->placeholder('Unlimited')
                            ->numeric()
                            ->minValue(1)
                            ->nullable(),
                        TextInput::make('usage_limit_per_user')
                            ->label('Limit per Customer')
                            ->placeholder('Unlimited')
                            ->numeric()
                            ->minValue(1)
                            ->nullable(),
                        DateTimePicker::make('starts_at')
                            ->label('Starts At (Optional)'),
                        DateTimePicker::make('expires_at')
                            ->label('Expires At (Optional)'),
                        Toggle::make('first_order_only')
                            ->label('First Order Only')
                            ->helperText('Restrict this coupon to new customers placing their first order.')
                            ->default(false),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->helperText('Customers can apply this code at basket/checkout.')
                            ->default(true),
                    ]),
            ]);
    }
}
