import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import InputError from "@/Components/InputError"
import { PageHeader } from "@/Components/layout/page-header"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { Checkbox } from "@/Components/ui/checkbox"
import { Input } from "@/Components/ui/input"
import { Label } from "@/Components/ui/label"
import { Textarea } from "@/Components/ui/textarea"
import { Head, Link, useForm } from "@inertiajs/react"
import { Plus, Trash2 } from "lucide-react"

import { PageProps } from "@/types"
import { LabeledValue, MaintenanceOrder, MaintenancePlan, Option } from "@/types/domain"

type Props = PageProps<{
  order: MaintenanceOrder | null
  equipments: Option[]
  plans: MaintenancePlan[]
  users: Option[]
  statuses: LabeledValue[]
  priorities: LabeledValue[]
  maintenanceTypes: LabeledValue[]
}>

type OrderChecklistItemForm = {
  item: string
  input_type: string
  is_required: boolean
  is_checked: boolean
}

const inputTypes: LabeledValue[] = [
  { value: "checkbox", label: "Checkbox" },
  { value: "text", label: "Texto" },
  { value: "number", label: "Número" },
  { value: "yes_no", label: "Sim / Não" },
  { value: "photo_required", label: "Foto obrigatória" },
]

export default function MaintenanceOrderForm({ order, equipments, plans, users, statuses, priorities, maintenanceTypes }: Props) {
  const form = useForm<any>({
    equipment_id: order?.equipment_id ? String(order.equipment_id) : "",
    maintenance_plan_id: order?.maintenance_plan_id ? String(order.maintenance_plan_id) : "",
    assigned_user_id: order?.assigned_user_id ? String(order.assigned_user_id) : "",
    title: order?.title ?? "",
    description: order?.description ?? "",
    maintenance_type: order?.maintenance_type ?? "preventive",
    priority: order?.priority ?? "medium",
    status: order?.status ?? "open",
    scheduled_at: order?.scheduled_at ? order.scheduled_at.slice(0, 16) : "",
    due_at: order?.due_at ? order.due_at.slice(0, 16) : "",
    estimated_duration_minutes: order?.estimated_duration_minutes ? String(order.estimated_duration_minutes) : "",
    cost_center: order?.cost_center ?? "",
    observations: order?.observations ?? "",
    checklist_items: order?.checklist_items?.length
      ? order.checklist_items.map((item) => ({
          item: item.item ?? item.title ?? "",
          input_type: item.input_type ?? "checkbox",
          is_required: item.is_required,
          is_checked: item.is_checked ?? false,
        }))
      : [{ item: "", input_type: "checkbox", is_required: true, is_checked: false }],
  })

  const setChecklistItem = (index: number, key: keyof OrderChecklistItemForm, value: unknown) => {
    form.setData(
      "checklist_items",
      form.data.checklist_items.map((item: OrderChecklistItemForm, itemIndex: number) =>
        itemIndex === index ? { ...item, [key]: value } : item,
      ),
    )
  }

  const addChecklistItem = () => {
    form.setData("checklist_items", [...form.data.checklist_items, { item: "", input_type: "checkbox", is_required: true, is_checked: false }])
  }

  const removeChecklistItem = (index: number) => {
    form.setData(
      "checklist_items",
      form.data.checklist_items.filter((_: OrderChecklistItemForm, itemIndex: number) => itemIndex !== index),
    )
  }

  const loadPlanChecklist = (planId: string) => {
    const selectedPlan = plans.find((plan) => String(plan.id) === planId)

    if (!selectedPlan?.checklist_template?.length) return

    form.setData(
      "checklist_items",
      selectedPlan.checklist_template.map((item) => ({
        item: item.item ?? item.title ?? "",
        input_type: item.input_type ?? "checkbox",
        is_required: item.is_required,
        is_checked: false,
      })),
    )
  }

  const submit = (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()

    const payload = {
      ...form.data,
      equipment_id: Number(form.data.equipment_id),
      maintenance_plan_id: form.data.maintenance_plan_id ? Number(form.data.maintenance_plan_id) : null,
      assigned_user_id: form.data.assigned_user_id ? Number(form.data.assigned_user_id) : null,
      scheduled_at: form.data.scheduled_at || null,
      due_at: form.data.due_at || null,
      estimated_duration_minutes: form.data.estimated_duration_minutes ? Number(form.data.estimated_duration_minutes) : null,
      cost_center: form.data.cost_center || null,
      description: form.data.description || null,
      observations: form.data.observations || null,
    }

    form.transform(() => payload)

    if (order) {
      form.put(route("maintenance-orders.update", order.id))
      return
    }

    form.post(route("maintenance-orders.store"))
  }

  return (
    <AuthenticatedLayout>
      <Head title={order ? "Editar ordem" : "Nova ordem"} />

      <PageHeader
        title={order ? "Editar ordem de manutenção" : "Nova ordem de manutenção"}
        description="Planeje a execução, o responsável, o checklist e a janela operacional."
      />

      <Card className="max-w-6xl">
        <CardHeader>
          <CardTitle>Dados da ordem</CardTitle>
        </CardHeader>

        <CardContent>
          <form onSubmit={submit} className="grid gap-4 md:grid-cols-2">
            <div className="space-y-2">
              <Label htmlFor="equipment_id">Equipamento</Label>
              <select id="equipment_id" value={form.data.equipment_id} onChange={(event) => form.setData("equipment_id", event.target.value)} className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm">
                <option value="">Selecione</option>
                {equipments.map((equipment) => (
                  <option key={equipment.id} value={equipment.id}>{equipment.name}</option>
                ))}
              </select>
              <InputError message={form.errors.equipment_id} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="maintenance_plan_id">Plano vinculado</Label>
              <select
                id="maintenance_plan_id"
                value={form.data.maintenance_plan_id}
                onChange={(event) => {
                  form.setData("maintenance_plan_id", event.target.value)
                  loadPlanChecklist(event.target.value)
                }}
                className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm"
              >
                <option value="">Sem plano</option>
                {plans.map((plan) => (
                  <option key={plan.id} value={plan.id}>{plan.name}</option>
                ))}
              </select>
              <InputError message={form.errors.maintenance_plan_id} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="title">Título</Label>
              <Input id="title" value={form.data.title} onChange={(event) => form.setData("title", event.target.value)} />
              <InputError message={form.errors.title} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="assigned_user_id">Respons00e1vel</Label>
              <select id="assigned_user_id" value={form.data.assigned_user_id} onChange={(event) => form.setData("assigned_user_id", event.target.value)} className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm">
                <option value="">Sem responsável</option>
                {users.map((user) => (
                  <option key={user.id} value={user.id}>{user.name}</option>
                ))}
              </select>
              <InputError message={form.errors.assigned_user_id} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="maintenance_type">Tipo</Label>
              <select id="maintenance_type" value={form.data.maintenance_type} onChange={(event) => form.setData("maintenance_type", event.target.value)} className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm">
                {maintenanceTypes.map((item) => (
                  <option key={item.value} value={item.value}>{item.label}</option>
                ))}
              </select>
              <InputError message={form.errors.maintenance_type} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="priority">Prioridade</Label>
              <select id="priority" value={form.data.priority} onChange={(event) => form.setData("priority", event.target.value)} className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm">
                {priorities.map((item) => (
                  <option key={item.value} value={item.value}>{item.label}</option>
                ))}
              </select>
              <InputError message={form.errors.priority} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="status">Status</Label>
              <select id="status" value={form.data.status} onChange={(event) => form.setData("status", event.target.value)} className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm">
                {statuses.map((item) => (
                  <option key={item.value} value={item.value}>{item.label}</option>
                ))}
              </select>
              <InputError message={form.errors.status} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="cost_center">Centro de custo</Label>
              <Input id="cost_center" value={form.data.cost_center} onChange={(event) => form.setData("cost_center", event.target.value)} />
              <InputError message={form.errors.cost_center} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="scheduled_at">Programação</Label>
              <Input id="scheduled_at" type="datetime-local" value={form.data.scheduled_at} onChange={(event) => form.setData("scheduled_at", event.target.value)} />
              <InputError message={form.errors.scheduled_at} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="due_at">Prazo SLA</Label>
              <Input id="due_at" type="datetime-local" value={form.data.due_at} onChange={(event) => form.setData("due_at", event.target.value)} />
              <InputError message={form.errors.due_at} />
            </div>

            <div className="space-y-2 md:col-span-2">
              <Label htmlFor="estimated_duration_minutes">Duração estimada (min)</Label>
              <Input id="estimated_duration_minutes" type="number" value={form.data.estimated_duration_minutes} onChange={(event) => form.setData("estimated_duration_minutes", event.target.value)} />
              <InputError message={form.errors.estimated_duration_minutes} />
            </div>

            <div className="space-y-2 md:col-span-2">
              <Label htmlFor="description">Descrição</Label>
              <Textarea id="description" rows={4} value={form.data.description} onChange={(event) => form.setData("description", event.target.value)} />
              <InputError message={form.errors.description} />
            </div>

            <div className="space-y-2 md:col-span-2">
              <Label htmlFor="observations">Observa00e700f5es</Label>
              <Textarea id="observations" rows={4} value={form.data.observations} onChange={(event) => form.setData("observations", event.target.value)} />
              <InputError message={form.errors.observations} />
            </div>

            <div className="space-y-3 md:col-span-2 rounded-xl border border-border p-4">
              <div className="flex items-center justify-between">
                <Label>Checklist</Label>
                <Button type="button" variant="outline" onClick={addChecklistItem}>
                  <Plus className="mr-1 size-4" />
                  Item
                </Button>
              </div>

              {form.data.checklist_items.map((item: OrderChecklistItemForm, index: number) => (
                <div key={`${item.item}-${index}`} className="grid gap-3 rounded-xl border border-border p-3 md:grid-cols-12">
                  <div className="space-y-2 md:col-span-5">
                    <Input value={item.item} placeholder="Descrição do item" onChange={(event) => setChecklistItem(index, "item", event.target.value)} />
                  </div>

                  <div className="space-y-2 md:col-span-4">
                    <select value={item.input_type} onChange={(event) => setChecklistItem(index, "input_type", event.target.value)} className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm">
                      {inputTypes.map((inputType) => (
                        <option key={inputType.value} value={inputType.value}>{inputType.label}</option>
                      ))}
                    </select>
                  </div>

                  <div className="md:col-span-2 flex items-center gap-2">
                    <Checkbox checked={item.is_required} onCheckedChange={(checked) => setChecklistItem(index, "is_required", Boolean(checked))} />
                    <span className="text-sm">Obrigatório</span>
                  </div>

                  <div className="md:col-span-1 flex justify-end">
                    <Button type="button" variant="destructive" size="icon-sm" onClick={() => removeChecklistItem(index)}>
                      <Trash2 className="size-4" />
                    </Button>
                  </div>
                </div>
              ))}
            </div>

            <div className="md:col-span-2 flex gap-2">
              <Button type="submit" disabled={form.processing}>
                {form.processing ? "Salvando..." : order ? "Salvar alterações" : "Criar ordem"}
              </Button>

              <Link href={route("maintenance-orders.index")} className="inline-flex h-10 items-center rounded-xl border border-border px-4 text-sm font-medium">
                Cancelar
              </Link>
            </div>
          </form>
        </CardContent>
      </Card>
    </AuthenticatedLayout>
  )
}
