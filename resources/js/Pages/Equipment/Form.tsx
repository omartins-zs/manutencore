import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import InputError from "@/Components/InputError"
import { PageHeader } from "@/Components/layout/page-header"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { Input } from "@/Components/ui/input"
import { Label } from "@/Components/ui/label"
import { Textarea } from "@/Components/ui/textarea"
import { Head, Link, useForm } from "@inertiajs/react"

import { PageProps } from "@/types"
import { Equipment, LabeledValue, Option } from "@/types/domain"

type Props = PageProps<{
  equipment: Equipment | null
  categories: Option[]
  users: Option[]
  statuses: LabeledValue[]
  criticalities: LabeledValue[]
}>

export default function EquipmentForm({
  equipment,
  categories,
  users,
  statuses,
  criticalities,
}: Props) {
  const form = useForm<any>({
    name: equipment?.name ?? "",
    code: equipment?.code ?? "",
    equipment_category_id: equipment?.equipment_category_id
      ? String(equipment.equipment_category_id)
      : "",
    serial_number: equipment?.serial_number ?? "",
    brand: equipment?.brand ?? "",
    model: equipment?.model ?? "",
    location: equipment?.location ?? "",
    sector: equipment?.sector ?? "",
    status: equipment?.status ?? "active",
    acquisition_date: equipment?.acquisition_date ?? "",
    warranty_end_date: equipment?.warranty_end_date ?? "",
    criticality_level: equipment?.criticality_level ?? "medium",
    cost_center: equipment?.cost_center ?? "",
    responsible_user_id: equipment?.responsible_user_id
      ? String(equipment.responsible_user_id)
      : "",
    total_usage_hours: String(equipment?.total_usage_hours ?? 0),
    notes: equipment?.notes ?? "",
  })

  const submit = (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()

    const payload = {
      ...form.data,
      equipment_category_id: form.data.equipment_category_id
        ? Number(form.data.equipment_category_id)
        : null,
      responsible_user_id: form.data.responsible_user_id
        ? Number(form.data.responsible_user_id)
        : null,
      acquisition_date: form.data.acquisition_date || null,
      warranty_end_date: form.data.warranty_end_date || null,
      total_usage_hours: Number(form.data.total_usage_hours || 0),
      serial_number: form.data.serial_number || null,
      brand: form.data.brand || null,
      model: form.data.model || null,
      location: form.data.location || null,
      sector: form.data.sector || null,
      cost_center: form.data.cost_center || null,
      notes: form.data.notes || null,
    }

    form.transform(() => payload)

    if (equipment) {
      form.put(route("equipments.update", equipment.id))
      return
    }

    form.post(route("equipments.store"))
  }

  return (
    <AuthenticatedLayout>
      <Head title={equipment ? "Editar equipamento" : "Novo equipamento"} />

      <PageHeader
        title={equipment ? "Editar equipamento" : "Novo equipamento"}
        description="Defina identificação, criticidade, garantia e responsável operacional."
      />

      <Card className="max-w-6xl">
        <CardHeader>
          <CardTitle>Dados do equipamento</CardTitle>
        </CardHeader>

        <CardContent>
          <form onSubmit={submit} className="grid gap-4 md:grid-cols-2">
            <div className="space-y-2">
              <Label htmlFor="name">Nome</Label>
              <Input
                id="name"
                value={form.data.name}
                onChange={(event) => form.setData("name", event.target.value)}
              />
              <InputError message={form.errors.name} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="code">Código</Label>
              <Input
                id="code"
                value={form.data.code}
                onChange={(event) => form.setData("code", event.target.value)}
              />
              <InputError message={form.errors.code} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="equipment_category_id">Categoria</Label>
              <select
                id="equipment_category_id"
                value={form.data.equipment_category_id}
                onChange={(event) => form.setData("equipment_category_id", event.target.value)}
                className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm"
              >
                <option value="">Selecione</option>
                {categories.map((category) => (
                  <option key={category.id} value={category.id}>
                    {category.name}
                  </option>
                ))}
              </select>
              <InputError message={form.errors.equipment_category_id} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="status">Status</Label>
              <select
                id="status"
                value={form.data.status}
                onChange={(event) => form.setData("status", event.target.value)}
                className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm"
              >
                {statuses.map((item) => (
                  <option key={item.value} value={item.value}>
                    {item.label}
                  </option>
                ))}
              </select>
              <InputError message={form.errors.status} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="criticality_level">Criticidade</Label>
              <select
                id="criticality_level"
                value={form.data.criticality_level}
                onChange={(event) => form.setData("criticality_level", event.target.value)}
                className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm"
              >
                {criticalities.map((item) => (
                  <option key={item.value} value={item.value}>
                    {item.label}
                  </option>
                ))}
              </select>
              <InputError message={form.errors.criticality_level} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="responsible_user_id">Respons00e1vel</Label>
              <select
                id="responsible_user_id"
                value={form.data.responsible_user_id}
                onChange={(event) => form.setData("responsible_user_id", event.target.value)}
                className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm"
              >
                <option value="">Sem responsável</option>
                {users.map((user) => (
                  <option key={user.id} value={user.id}>
                    {user.name}
                  </option>
                ))}
              </select>
              <InputError message={form.errors.responsible_user_id} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="serial_number">Número de série</Label>
              <Input
                id="serial_number"
                value={form.data.serial_number}
                onChange={(event) => form.setData("serial_number", event.target.value)}
              />
              <InputError message={form.errors.serial_number} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="brand">Marca</Label>
              <Input
                id="brand"
                value={form.data.brand}
                onChange={(event) => form.setData("brand", event.target.value)}
              />
              <InputError message={form.errors.brand} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="model">Modelo</Label>
              <Input
                id="model"
                value={form.data.model}
                onChange={(event) => form.setData("model", event.target.value)}
              />
              <InputError message={form.errors.model} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="location">Localização</Label>
              <Input
                id="location"
                value={form.data.location}
                onChange={(event) => form.setData("location", event.target.value)}
              />
              <InputError message={form.errors.location} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="sector">Setor</Label>
              <Input
                id="sector"
                value={form.data.sector}
                onChange={(event) => form.setData("sector", event.target.value)}
              />
              <InputError message={form.errors.sector} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="cost_center">Centro de custo</Label>
              <Input
                id="cost_center"
                value={form.data.cost_center}
                onChange={(event) => form.setData("cost_center", event.target.value)}
              />
              <InputError message={form.errors.cost_center} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="acquisition_date">Data de aquisição</Label>
              <Input
                id="acquisition_date"
                type="date"
                value={form.data.acquisition_date}
                onChange={(event) => form.setData("acquisition_date", event.target.value)}
              />
              <InputError message={form.errors.acquisition_date} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="warranty_end_date">Fim da garantia</Label>
              <Input
                id="warranty_end_date"
                type="date"
                value={form.data.warranty_end_date}
                onChange={(event) => form.setData("warranty_end_date", event.target.value)}
              />
              <InputError message={form.errors.warranty_end_date} />
            </div>

            <div className="space-y-2 md:col-span-2">
              <Label htmlFor="total_usage_hours">Horas de uso</Label>
              <Input
                id="total_usage_hours"
                type="number"
                min={0}
                value={form.data.total_usage_hours}
                onChange={(event) => form.setData("total_usage_hours", event.target.value)}
              />
              <InputError message={form.errors.total_usage_hours} />
            </div>

            <div className="space-y-2 md:col-span-2">
              <Label htmlFor="notes">Observa00e700f5es</Label>
              <Textarea
                id="notes"
                rows={5}
                value={form.data.notes}
                onChange={(event) => form.setData("notes", event.target.value)}
              />
              <InputError message={form.errors.notes} />
            </div>

            <div className="md:col-span-2 flex gap-2">
              <Button type="submit" disabled={form.processing}>
                {form.processing
                  ? "Salvando..."
                  : equipment
                    ? "Salvar alterações"
                    : "Criar equipamento"}
              </Button>

              <Link
                href={route("equipments.index")}
                className="inline-flex h-10 items-center rounded-xl border border-border px-4 text-sm font-medium"
              >
                Cancelar
              </Link>
            </div>
          </form>
        </CardContent>
      </Card>
    </AuthenticatedLayout>
  )
}
