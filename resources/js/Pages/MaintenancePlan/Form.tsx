import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import InputError from "@/Components/InputError"
import { AttachmentPanel } from "@/Components/maintenance/attachment-panel"
import { PageHeader } from "@/Components/layout/page-header"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { Checkbox } from "@/Components/ui/checkbox"
import { Input } from "@/Components/ui/input"
import { Label } from "@/Components/ui/label"
import { Head, Link, useForm } from "@inertiajs/react"
import { Plus, Trash2 } from "lucide-react"

import { PageProps } from "@/types"
import { LabeledValue, MaintenancePlan, Option } from "@/types/domain"

type Props = PageProps<{
  plan: MaintenancePlan | null
  equipments: Option[]
  users: Option[]
  periodicities: LabeledValue[]
}>

type PlanChecklistItemForm = {
  item: string
  is_required: boolean
  input_type: string
}

const inputTypes: LabeledValue[] = [
  { value: "checkbox", label: "Checkbox" },
  { value: "text", label: "Texto" },
  { value: "number", label: "Número" },
  { value: "yes_no", label: "Sim / Não" },
  { value: "photo_required", label: "Foto obrigatória" },
]

export default function MaintenancePlanForm({ plan, equipments, users, periodicities }: Props) {
  const form = useForm<any>({
    equipment_id: plan?.equipment_id ? String(plan.equipment_id) : "",
    name: plan?.name ?? "",
    periodicity: plan?.periodicity ?? "monthly",
    responsible_user_id: plan?.responsible_user_id ? String(plan.responsible_user_id) : "",
    starts_at: plan?.starts_at ? plan.starts_at.slice(0, 16) : "",
    next_due_at: plan?.next_due_at ? plan.next_due_at.slice(0, 16) : "",
    is_active: plan?.is_active ?? true,
    checklist_template: plan?.checklist_template?.length
      ? plan.checklist_template.map((item) => ({
          item: item.item ?? item.title ?? "",
          is_required: item.is_required,
          input_type: item.input_type ?? "checkbox",
        }))
      : [{ item: "", is_required: true, input_type: "checkbox" }],
  })

  const setChecklistItem = (index: number, key: keyof PlanChecklistItemForm, value: unknown) => {
    form.setData(
      "checklist_template",
      form.data.checklist_template.map((item: PlanChecklistItemForm, itemIndex: number) =>
        itemIndex === index ? { ...item, [key]: value } : item,
      ),
    )
  }

  const addChecklistItem = () => {
    form.setData("checklist_template", [...form.data.checklist_template, { item: "", is_required: true, input_type: "checkbox" }])
  }

  const removeChecklistItem = (index: number) => {
    form.setData(
      "checklist_template",
      form.data.checklist_template.filter((_: PlanChecklistItemForm, itemIndex: number) => itemIndex !== index),
    )
  }

  const submit = (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()

    const payload = {
      ...form.data,
      equipment_id: Number(form.data.equipment_id),
      responsible_user_id: form.data.responsible_user_id ? Number(form.data.responsible_user_id) : null,
      starts_at: form.data.starts_at || null,
      next_due_at: form.data.next_due_at || null,
    }

    form.transform(() => payload)

    if (plan) {
      form.put(route("maintenance-plans.update", plan.id))
      return
    }

    form.post(route("maintenance-plans.store"))
  }

  return (
    <AuthenticatedLayout>
      <Head title={plan ? "Editar plano" : "Novo plano"} />

      <PageHeader
        title={plan ? "Editar plano de manutenção" : "Novo plano de manutenção"}
        description="Configure periodicidade, checklist padrão e arquivos de referência do plano."
      />

      <div className="grid gap-6 xl:grid-cols-[1.2fr,0.8fr]">
        <Card>
          <CardHeader>
            <CardTitle>Configurações do plano</CardTitle>
          </CardHeader>

          <CardContent>
            <form onSubmit={submit} className="grid gap-4 md:grid-cols-2">
              <div className="space-y-2">
                <Label htmlFor="equipment_id">Equipamento</Label>
                <select
                  id="equipment_id"
                  value={form.data.equipment_id}
                  onChange={(event) => form.setData("equipment_id", event.target.value)}
                  className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm"
                >
                  <option value="">Selecione</option>
                  {equipments.map((equipment) => (
                    <option key={equipment.id} value={equipment.id}>
                      {equipment.name}
                    </option>
                  ))}
                </select>
                <InputError message={form.errors.equipment_id} />
              </div>

              <div className="space-y-2">
                <Label htmlFor="name">Nome do plano</Label>
                <Input id="name" value={form.data.name} onChange={(event) => form.setData("name", event.target.value)} />
                <InputError message={form.errors.name} />
              </div>

              <div className="space-y-2">
                <Label htmlFor="periodicity">Periodicidade</Label>
                <select
                  id="periodicity"
                  value={form.data.periodicity}
                  onChange={(event) => form.setData("periodicity", event.target.value)}
                  className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm"
                >
                  {periodicities.map((item) => (
                    <option key={item.value} value={item.value}>
                      {item.label}
                    </option>
                  ))}
                </select>
                <InputError message={form.errors.periodicity} />
              </div>

              <div className="space-y-2">
                <Label htmlFor="responsible_user_id">Respons00e1vel</Label>
                <select
                  id="responsible_user_id"
                  value={form.data.responsible_user_id}
                  onChange={(event) => form.setData("responsible_user_id", event.target.value)}
                  className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm"
                >
                  <option value="">Sem responsável fixo</option>
                  {users.map((user) => (
                    <option key={user.id} value={user.id}>
                      {user.name}
                    </option>
                  ))}
                </select>
                <InputError message={form.errors.responsible_user_id} />
              </div>

              <div className="space-y-2">
                <Label htmlFor="starts_at">Início</Label>
                <Input id="starts_at" type="datetime-local" value={form.data.starts_at} onChange={(event) => form.setData("starts_at", event.target.value)} />
                <InputError message={form.errors.starts_at} />
              </div>

              <div className="space-y-2">
                <Label htmlFor="next_due_at">Próximo vencimento</Label>
                <Input id="next_due_at" type="datetime-local" value={form.data.next_due_at} onChange={(event) => form.setData("next_due_at", event.target.value)} />
                <InputError message={form.errors.next_due_at} />
              </div>

              <div className="md:col-span-2 flex items-center gap-2 rounded-xl border border-border p-4">
                <Checkbox checked={form.data.is_active} onCheckedChange={(checked) => form.setData("is_active", Boolean(checked))} />
                <span className="text-sm">Plano ativo</span>
              </div>

              <div className="space-y-3 md:col-span-2 rounded-xl border border-border p-4">
                <div className="flex items-center justify-between">
                  <Label>Checklist padrão</Label>
                  <Button type="button" variant="outline" onClick={addChecklistItem}>
                    <Plus className="mr-1 size-4" />
                    Item
                  </Button>
                </div>

                {form.data.checklist_template.map((item: PlanChecklistItemForm, index: number) => (
                  <div key={`${item.item}-${index}`} className="grid gap-3 rounded-xl border border-border p-3 md:grid-cols-12">
                    <div className="space-y-2 md:col-span-5">
                      <Input value={item.item} placeholder="Ex: Verificar filtro de ar" onChange={(event) => setChecklistItem(index, "item", event.target.value)} />
                    </div>

                    <div className="space-y-2 md:col-span-4">
                      <select
                        value={item.input_type}
                        onChange={(event) => setChecklistItem(index, "input_type", event.target.value)}
                        className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm"
                      >
                        {inputTypes.map((inputType) => (
                          <option key={inputType.value} value={inputType.value}>
                            {inputType.label}
                          </option>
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

                <InputError message={typeof form.errors.checklist_template === "string" ? form.errors.checklist_template : undefined} />
              </div>

              <div className="md:col-span-2 flex gap-2">
                <Button type="submit" disabled={form.processing}>
                  {form.processing ? "Salvando..." : plan ? "Salvar alterações" : "Criar plano"}
                </Button>

                <Link href={route("maintenance-plans.index")} className="inline-flex h-10 items-center rounded-xl border border-border px-4 text-sm font-medium">
                  Cancelar
                </Link>
              </div>
            </form>
          </CardContent>
        </Card>

        {plan ? (
          <AttachmentPanel
            title="Anexos do plano"
            uploadUrl={route("maintenance-plans.attachments.store", plan.id)}
            attachments={plan.attachments}
            emptyMessage="Nenhum anexo vinculado a este plano."
            hint="Envie instruções, manuais, laudos e documentos de referência para o time técnico."
          />
        ) : (
          <Card>
            <CardHeader>
              <CardTitle>Anexos do plano</CardTitle>
            </CardHeader>
            <CardContent>
              <p className="text-sm text-muted-foreground">Salve o plano para começar a anexar manuais, procedimentos e documentos de apoio.</p>
            </CardContent>
          </Card>
        )}
      </div>
    </AuthenticatedLayout>
  )
}
