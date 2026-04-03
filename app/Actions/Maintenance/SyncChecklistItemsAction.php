<?php

namespace App\Actions\Maintenance;

use App\Models\MaintenanceChecklistItem;
use App\Models\MaintenanceOrder;
use App\Models\User;
use Illuminate\Support\Arr;

class SyncChecklistItemsAction
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function handle(MaintenanceOrder $order, array $items, ?User $actor = null): void
    {
        $sanitized = collect($items)
            ->values()
            ->map(function (array $item, int $index): array {
                return [
                    'id' => Arr::get($item, 'id'),
                    'item' => trim((string) Arr::get($item, 'item', '')),
                    'input_type' => Arr::get($item, 'input_type', 'checkbox'),
                    'is_required' => (bool) Arr::get($item, 'is_required', true),
                    'is_checked' => (bool) Arr::get($item, 'is_checked', false),
                    'notes' => Arr::get($item, 'notes'),
                    'response_value' => Arr::get($item, 'response_value'),
                    'position' => $index + 1,
                ];
            })
            ->filter(fn (array $item) => $item['item'] !== '')
            ->all();

        $existingIds = [];

        foreach ($sanitized as $item) {
            $checklistItem = null;

            if (! empty($item['id'])) {
                $checklistItem = MaintenanceChecklistItem::query()
                    ->where('maintenance_order_id', $order->id)
                    ->whereKey($item['id'])
                    ->first();
            }

            if (! $checklistItem) {
                $checklistItem = new MaintenanceChecklistItem([
                    'company_id' => $order->company_id,
                    'maintenance_order_id' => $order->id,
                ]);
            }

            $isChecked = (bool) $item['is_checked'];
            $checklistItem->fill([
                'item' => $item['item'],
                'input_type' => $item['input_type'],
                'is_required' => $item['is_required'],
                'is_checked' => $isChecked,
                'notes' => $item['notes'],
                'response_value' => $item['response_value'],
                'position' => $item['position'],
                'checked_at' => $isChecked ? now() : null,
                'checked_by_user_id' => $isChecked ? $actor?->id : null,
            ]);
            $checklistItem->save();

            $existingIds[] = $checklistItem->id;
        }

        MaintenanceChecklistItem::query()
            ->where('maintenance_order_id', $order->id)
            ->when(
                $existingIds !== [],
                fn ($query) => $query->whereNotIn('id', $existingIds),
                fn ($query) => $query,
            )
            ->delete();
    }
}
