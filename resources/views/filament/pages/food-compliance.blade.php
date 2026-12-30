<x-filament-panels::page>
    <p style="font-size:13px;color:#575049;margin-bottom:16px;">
        Internal compliance checklist for UK food &amp; grocery products (ingredients, 14 regulated allergens, origin, and batch expiry tracking). This tool supports review and does not certify legal compliance automatically.
    </p>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:20px;">
        <div style="background:#FFFDF8;border:1px solid #E3D5BE;border-radius:10px;padding:16px;">
            <div style="font-size:12px;color:#575049;">Food Products</div>
            <div style="font-size:26px;font-weight:700;color:#1C1917;">{{ $report['food_products_count'] }}</div>
        </div>
        <div style="background:#FFFDF8;border:1px solid #E3D5BE;border-radius:10px;padding:16px;">
            <div style="font-size:12px;color:#575049;">Missing Ingredients</div>
            <div style="font-size:26px;font-weight:700;color:{{ count($report['missing_ingredients']) > 0 ? '#B92B27' : '#0B5D3B' }};">{{ count($report['missing_ingredients']) }}</div>
        </div>
        <div style="background:#FFFDF8;border:1px solid #E3D5BE;border-radius:10px;padding:16px;">
            <div style="font-size:12px;color:#575049;">Missing Allergens</div>
            <div style="font-size:26px;font-weight:700;color:{{ count($report['missing_allergens']) > 0 ? '#B92B27' : '#0B5D3B' }};">{{ count($report['missing_allergens']) }}</div>
        </div>
        <div style="background:#FFFDF8;border:1px solid #E3D5BE;border-radius:10px;padding:16px;">
            <div style="font-size:12px;color:#575049;">Missing Origin</div>
            <div style="font-size:26px;font-weight:700;color:{{ count($report['missing_origin']) > 0 ? '#C9932B' : '#0B5D3B' }};">{{ count($report['missing_origin']) }}</div>
        </div>
        <div style="background:#FFFDF8;border:1px solid #E3D5BE;border-radius:10px;padding:16px;">
            <div style="font-size:12px;color:#575049;">Near Expiry (≤30d)</div>
            <div style="font-size:26px;font-weight:700;color:{{ count($report['near_expiry_batches']) > 0 ? '#C9932B' : '#0B5D3B' }};">{{ count($report['near_expiry_batches']) }}</div>
        </div>
        <div style="background:#FFFDF8;border:1px solid #E3D5BE;border-radius:10px;padding:16px;">
            <div style="font-size:12px;color:#575049;">Expired Batches</div>
            <div style="font-size:26px;font-weight:700;color:{{ count($report['expired_batches']) > 0 ? '#B92B27' : '#0B5D3B' }};">{{ count($report['expired_batches']) }}</div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;">
        <div style="background:#FFFDF8;border:1px solid #E3D5BE;border-radius:12px;padding:20px;">
            <h3 style="font-weight:700;font-size:15px;margin-bottom:10px;color:#B92B27;">Expired Stock Batches</h3>
            @forelse ($report['expired_batches'] as $batch)
                <div style="padding:6px 0;border-bottom:1px solid #EFE1C8;font-size:13px;">
                    <strong>{{ $batch->product->name ?? 'Product' }}</strong> · Batch {{ $batch->batch_number }} ({{ $batch->quantity }} units)
                    <div style="font-size:11px;color:#B92B27;">Expiry: {{ $batch->effectiveExpiryDate()?->format('d/m/Y') }}</div>
                </div>
            @empty
                <p style="font-size:13px;color:#0B5D3B;">No expired stock batches.</p>
            @endforelse
        </div>

        <div style="background:#FFFDF8;border:1px solid #E3D5BE;border-radius:12px;padding:20px;">
            <h3 style="font-weight:700;font-size:15px;margin-bottom:10px;color:#C9932B;">Near Expiry Batches (≤30 days)</h3>
            @forelse ($report['near_expiry_batches'] as $batch)
                <div style="padding:6px 0;border-bottom:1px solid #EFE1C8;font-size:13px;">
                    <strong>{{ $batch->product->name ?? 'Product' }}</strong> · Batch {{ $batch->batch_number }} ({{ $batch->quantity }} units)
                    <div style="font-size:11px;color:#575049;">Expiry: {{ $batch->effectiveExpiryDate()?->format('d/m/Y') }}</div>
                </div>
            @empty
                <p style="font-size:13px;color:#0B5D3B;">No batches expiring within 30 days.</p>
            @endforelse
        </div>

        <div style="background:#FFFDF8;border:1px solid #E3D5BE;border-radius:12px;padding:20px;">
            <h3 style="font-weight:700;font-size:15px;margin-bottom:10px;">Missing Ingredients</h3>
            @forelse ($report['missing_ingredients'] as $p)
                <div style="padding:6px 0;border-bottom:1px solid #EFE1C8;font-size:13px;">
                    <a href="/admin/products/{{ $p->id }}/edit" style="color:#0B5D3B;font-weight:600;">{{ $p->name }}</a>
                </div>
            @empty
                <p style="font-size:13px;color:#0B5D3B;">All food products have ingredients recorded.</p>
            @endforelse
        </div>

        <div style="background:#FFFDF8;border:1px solid #E3D5BE;border-radius:12px;padding:20px;">
            <h3 style="font-weight:700;font-size:15px;margin-bottom:10px;">Missing Allergen Declaration</h3>
            @forelse ($report['missing_allergens'] as $p)
                <div style="padding:6px 0;border-bottom:1px solid #EFE1C8;font-size:13px;">
                    <a href="/admin/products/{{ $p->id }}/edit" style="color:#0B5D3B;font-weight:600;">{{ $p->name }}</a>
                </div>
            @empty
                <p style="font-size:13px;color:#0B5D3B;">All food products have allergen declarations.</p>
            @endforelse
        </div>
    </div>
</x-filament-panels::page>
