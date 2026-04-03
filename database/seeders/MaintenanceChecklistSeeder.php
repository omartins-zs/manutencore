<?php

namespace Database\Seeders;

use App\Models\MaintenanceChecklistItem;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class MaintenanceChecklistSeeder extends Seeder
{
    public function run(): void
    {
        $orders = SeedCatalog::orderModels();
        $users = SeedCatalog::userModels();
        $checklists = SeedCatalog::checklistDefinitions();

        foreach ($checklists as $orderKey => $items) {
            $positions = [];

            foreach ($items as $index => $item) {
                $position = $index + 1;
                $positions[] = $position;

                $checkedBy = match ($orderKey) {
                    'overdue', 'completed' => $users['technician'],
                    'in_progress' => $users['owner'],
                    default => null,
                };

                $isChecked = (bool) ($item['is_checked'] ?? false);

                MaintenanceChecklistItem::updateOrCreate(
                    [
                        'company_id' => $orders[$orderKey]->company_id,
                        'maintenance_order_id' => $orders[$orderKey]->id,
                        'position' => $position,
                    ],
                    [
                        'checked_by_user_id' => $isChecked ? $checkedBy?->id : null,
                        'item' => $item['item'],
                        'input_type' => $item['input_type'] ?? 'checkbox',
                        'is_required' => (bool) ($item['is_required'] ?? true),
                        'is_checked' => $isChecked,
                        'notes' => $item['notes'] ?? null,
                        'response_value' => $item['response_value'] ?? null,
                        'checked_at' => $isChecked ? now()->subMinutes(15) : null,
                    ],
                );
            }

            MaintenanceChecklistItem::query()
                ->where('maintenance_order_id', $orders[$orderKey]->id)
                ->whereNotIn('position', $positions)
                ->delete();
        }
    }
}
