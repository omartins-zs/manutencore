import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import InputError from "@/Components/InputError"
import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { PageHeader } from "@/Components/layout/page-header"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { Input } from "@/Components/ui/input"
import { Label } from "@/Components/ui/label"
import { controlClassName } from "@/lib/form-styles"
import { formatCurrency, formatDateTime } from "@/lib/formatters"
import { translateMovementType } from "@/lib/presentation"
import { Head, useForm } from "@inertiajs/react"

import { PageProps } from "@/types"
import { LabeledValue, Part } from "@/types/domain"

type Props = PageProps<{ part: Part; movementTypes: LabeledValue[] }>

const copy = {
  skuFallback: "não informado",
  stockHistory: "Histórico de movimentações",
  noMovements: "Nenhuma movimentação registrada.",
  quantity: "Quantidade",
  unitCost: "Custo unitário",
  recordMovement: "Registrar movimentação",
  type: "Tipo",
  reason: "Motivo",
  register: "Registrar movimentação",
  registering: "Registrando...",
  currentStock: "Estoque atual",
} as const

export default function PartShow({ part, movementTypes }: Props) {
  const form = useForm<any>({
    movement_type: movementTypes[0]?.value ?? "entry",
    quantity: "1",
    unit_cost: part.average_cost != null ? String(part.average_cost) : "",
    reason: "",
  })

  const submit = (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()

    form.transform((data) => ({
      ...data,
      quantity: Number(data.quantity),
      unit_cost: data.unit_cost ? Number(data.unit_cost) : null,
      reason: data.reason || null,
    }))

    form.post(route("parts.movements.store", part.id))
  }

  return (
    <AuthenticatedLayout>
      <Head title={part.name} />

      <PageHeader
        title={part.name}
        description={`SKU ${part.sku ?? copy.skuFallback} • ${copy.currentStock} ${part.current_stock} ${part.unit}`}
        action={<ActionLink href={route("parts.edit", part.id)} variant="outline">Editar peça</ActionLink>}
      />

      <div className="grid gap-6 xl:grid-cols-[1.2fr,0.8fr]">
        <Card className="rounded-3xl border-border/80 shadow-sm">
          <CardHeader>
            <CardTitle>{copy.stockHistory}</CardTitle>
          </CardHeader>

          <CardContent className="space-y-3">
            {(part.movements ?? []).length === 0 ? (
              <p className="text-sm text-muted-foreground">{copy.noMovements}</p>
            ) : (
              part.movements?.map((movement) => (
                <div key={movement.id} className="rounded-2xl border border-border p-4">
                  <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex flex-wrap gap-2">
                      <MetaBadge tone={movementTone(movement.movement_type)}>{translateMovementType(movement.movement_type)}</MetaBadge>
                      <MetaBadge tone="info">{movement.quantity}</MetaBadge>
                    </div>
                    <span className="text-sm text-muted-foreground">{formatDateTime(movement.created_at)}</span>
                  </div>

                  <p className="mt-3 text-sm text-muted-foreground">{copy.unitCost}: {movement.unit_cost != null ? formatCurrency(movement.unit_cost) : "-"}</p>
                  {movement.reason ? <p className="mt-1 text-sm text-muted-foreground">{movement.reason}</p> : null}
                </div>
              ))
            )}
          </CardContent>
        </Card>

        <Card className="rounded-3xl border-border/80 shadow-sm">
          <CardHeader>
            <CardTitle>{copy.recordMovement}</CardTitle>
          </CardHeader>

          <CardContent>
            <form onSubmit={submit} className="space-y-4">
              <div className="space-y-2">
                <Label htmlFor="movement_type">{copy.type}</Label>
                <select
                  id="movement_type"
                  value={form.data.movement_type}
                  onChange={(event) => form.setData("movement_type", event.target.value)}
                  className={controlClassName}
                >
                  {movementTypes.map((item) => (
                    <option key={item.value} value={item.value}>
                      {item.label}
                    </option>
                  ))}
                </select>
                <InputError message={form.errors.movement_type} />
              </div>

              <div className="space-y-2">
                <Label htmlFor="quantity">{copy.quantity}</Label>
                <Input id="quantity" type="number" step="0.01" value={form.data.quantity} onChange={(event) => form.setData("quantity", event.target.value)} />
                <InputError message={form.errors.quantity} />
              </div>

              <div className="space-y-2">
                <Label htmlFor="unit_cost">{copy.unitCost}</Label>
                <Input id="unit_cost" type="number" step="0.01" value={form.data.unit_cost} onChange={(event) => form.setData("unit_cost", event.target.value)} />
                <InputError message={form.errors.unit_cost} />
              </div>

              <div className="space-y-2">
                <Label htmlFor="reason">{copy.reason}</Label>
                <Input id="reason" value={form.data.reason} onChange={(event) => form.setData("reason", event.target.value)} />
                <InputError message={form.errors.reason} />
              </div>

              <Button type="submit" disabled={form.processing} className="w-full">
                {form.processing ? copy.registering : copy.register}
              </Button>
            </form>
          </CardContent>
        </Card>
      </div>
    </AuthenticatedLayout>
  )
}

function movementTone(type: string) {
  switch (type) {
    case "entry":
      return "success"
    case "exit":
      return "danger"
    case "reservation":
      return "warning"
    default:
      return "info"
  }
}
