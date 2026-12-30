<x-filament-panels::page>
    <div style="display: grid; gap: 1.5rem;">
        {{-- Maintenance Mode Card --}}
        <div style="background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 1.5rem;">
            <h2 style="font-size: 1.05rem; font-weight: 600; color: #111827; margin-bottom: 0.35rem;">Storefront Maintenance Mode</h2>
            <p style="font-size: 0.875rem; color: #6b7280; margin-bottom: 1.25rem;">
                When enabled, visitors receive an HTTP 503 maintenance notice. Signed-in administrators and staff retain full storefront and admin access.
            </p>

            <form wire:submit="saveMaintenance" style="display: grid; gap: 1rem; max-width: 640px;">
                <label style="display: flex; align-items: center; gap: 0.65rem; font-size: 0.9rem; font-weight: 500; cursor: pointer;">
                    <input type="checkbox" wire:model="maintenanceMode" style="width: 1rem; height: 1rem; accent-color: #0B5D3B;">
                    <span>Enable Storefront Maintenance Mode</span>
                </label>

                <div>
                    <label for="maintenanceMessage" style="display: block; font-size: 0.85rem; font-weight: 500; color: #374151; margin-bottom: 0.35rem;">
                        Visitor Message
                    </label>
                    <textarea
                        id="maintenanceMessage"
                        wire:model="maintenanceMessage"
                        rows="3"
                        style="width: 100%; border: 1px solid #d1d5db; border-radius: 8px; padding: 0.6rem 0.75rem; font-size: 0.875rem;"
                    ></textarea>
                </div>

                <div>
                    <x-filament::button type="submit" color="primary">
                        Save Maintenance Settings
                    </x-filament::button>
                </div>
            </form>
        </div>

        {{-- Database Backups Table --}}
        <div style="background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 1.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
                <div>
                    <h2 style="font-size: 1.05rem; font-weight: 600; color: #111827;">Private Database Backups</h2>
                    <p style="font-size: 0.85rem; color: #6b7280;">
                        Stored securely in private storage outside the public web root. Automated backups run daily at 02:30 Europe/London (last 14 retained).
                    </p>
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                    <thead>
                        <tr style="border-bottom: 1px solid #e5e7eb; text-align: left; color: #6b7280;">
                            <th style="padding: 0.6rem 0.5rem;">Filename</th>
                            <th style="padding: 0.6rem 0.5rem;">Size</th>
                            <th style="padding: 0.6rem 0.5rem;">Created</th>
                            <th style="padding: 0.6rem 0.5rem; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($backups as $backup)
                            <tr style="border-bottom: 1px solid #f3f4f6;">
                                <td style="padding: 0.7rem 0.5rem; font-family: ui-monospace, monospace; font-size: 0.8rem;">{{ $backup['name'] }}</td>
                                <td style="padding: 0.7rem 0.5rem;">{{ number_format($backup['size_kb'], 1) }} KB</td>
                                <td style="padding: 0.7rem 0.5rem;">{{ $backup['modified_at'] }}</td>
                                <td style="padding: 0.7rem 0.5rem; text-align: right;">
                                    <x-filament::button
                                        size="sm"
                                        color="gray"
                                        wire:click="downloadBackup('{{ addslashes($backup['name']) }}')"
                                    >
                                        Download
                                    </x-filament::button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="padding: 1.5rem 0.5rem; text-align: center; color: #6b7280;">
                                    No backups created yet. Click "Run Database Backup Now" above to create your first backup.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
