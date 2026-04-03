<?php

namespace App\Actions\Maintenance;

use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateItem;
use Illuminate\Support\Arr;

class SyncChecklistTemplateItemsAction
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function handle(ChecklistTemplate $template, array $items): void
    {
        $existingIds = [];

        foreach (array_values($items) as $index => $item) {
            $current = null;
            $id = Arr::get($item, 'id');

            if ($id) {
                $current = ChecklistTemplateItem::query()
                    ->where('checklist_template_id', $template->id)
                    ->find($id);
            }

            if (! $current instanceof ChecklistTemplateItem) {
                $current = new ChecklistTemplateItem([
                    'checklist_template_id' => $template->id,
                ]);
            }

            $current->fill([
                'title' => trim((string) Arr::get($item, 'title', '')),
                'description' => Arr::get($item, 'description'),
                'sort_order' => $index + 1,
                'is_required' => (bool) Arr::get($item, 'is_required', true),
                'input_type' => Arr::get($item, 'input_type', 'checkbox'),
            ]);

            $current->save();
            $existingIds[] = $current->id;
        }

        ChecklistTemplateItem::query()
            ->where('checklist_template_id', $template->id)
            ->when($existingIds !== [], fn ($query) => $query->whereNotIn('id', $existingIds))
            ->delete();
    }
}
