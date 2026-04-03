import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head, router } from "@inertiajs/react"
import { FormEvent, useState } from "react"

import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { PageHeader } from "@/Components/layout/page-header"
import { StatusBadge } from "@/Components/maintenance/status-badge"
import { Button } from "@/Components/ui/button"
import { Card, CardContent } from "@/Components/ui/card"
import { Input } from "@/Components/ui/input"
import { controlClassName } from "@/lib/form-styles"
import { translateCriticality } from "@/lib/presentation"
import { PageProps } from "@/types"
import { Equipment, LabeledValue, Option, Paginated } from "@/types/domain"

type Props = PageProps<{
  filters: { search?: string; status?: string; category?: string; criticality?: string }
  categories: Option[]
  statuses: LabeledValue[]
  criticalities: LabeledValue[]
  equipments: Paginated<Equipment>
}>

export default function EquipmentIndex({ filters, categories, statuses, criticalities, equipments }: Props) {
  const [search, setSearch] = useState(filters.search ?? "")
  const [category, setCategory] = useState(filters.category ?? "")
  const [status, setStatus] = useState(filters.status ?? "")
  const [criticality, setCriticality] = useState(filters.criticality ?? "")

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    router.get(
      route("equipments.index"),
      {
        search: search || undefined,
        status: status || undefined,
        category: category || undefined,
        criticality: criticality || undefined,
      },
      { preserveState: true, replace: true },
    )
  }

  return (
    <AuthenticatedLayout>
      <Head title="Equipamentos" />

      <PageHeader
        title="Equipamentos"
        description="Cadastre e acompanhe todo o parque de máquinas, TI e frota."
        actionHref={route("equipments.create")}
        actionLabel="Novo equipamento"
      />

      <form onSubmit={submit} className="mb-6 flex flex-col gap-3 xl:flex-row xl:flex-wrap">
        <Input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Buscar por nome, código ou serial..." className="xl:max-w-sm" />
        <select value={category} onChange={(event) => setCategory(event.target.value)} className={selectClassName()}>
          <option value="">Todas as categorias</option>
          {categories.map((item) => (
            <option key={item.id} value={item.id}>{item.name}</option>
          ))}
        </select>
        <select value={status} onChange={(event) => setStatus(event.target.value)} className={selectClassName()}>
          <option value="">Todos os status</option>
          {statuses.map((item) => (
            <option key={item.value} value={item.value}>{item.label}</option>
          ))}
        </select>
        <select value={criticality} onChange={(event) => setCriticality(event.target.value)} className={selectClassName()}>
          <option value="">Todas as criticidades</option>
          {criticalities.map((item) => (
            <option key={item.value} value={item.value}>{item.label}</option>
          ))}
        </select>
        <Button type="submit" variant="outline" className="xl:min-w-[140px]">Filtrar</Button>
      </form>

      <div className="grid gap-4 2xl:grid-cols-2">
        {equipments.data.map((equipment) => (
          <Card key={equipment.id} className="rounded-3xl border-border/80 shadow-sm">
            <CardContent className="flex flex-col gap-5 p-5 xl:flex-row xl:items-center xl:justify-between">
              <div className="space-y-2">
                <p className="text-base font-semibold text-foreground">{equipment.name}</p>
                <p className="text-sm text-muted-foreground">
                  Código: {equipment.code}{equipment.serial_number ? ` • Série ${equipment.serial_number}` : ""}
                </p>
                <p className="text-sm text-muted-foreground">
                  {equipment.category?.name ?? "Sem categoria"} • {equipment.location ?? "Sem localização"}
                </p>
              </div>

              <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap xl:items-center xl:justify-end">
                <MetaBadge tone={criticalityTone(equipment.criticality_level)}>
                  {translateCriticality(equipment.criticality_level ?? "medium")}
                </MetaBadge>
                <StatusBadge status={equipment.status} />
                <ActionLink href={route("equipments.show", equipment.id)} size="sm">Abrir</ActionLink>
                <ActionLink href={route("equipments.edit", equipment.id)} variant="outline" size="sm">Editar</ActionLink>
              </div>
            </CardContent>
          </Card>
        ))}
      </div>
    </AuthenticatedLayout>
  )
}

function selectClassName() {
  return `${controlClassName} xl:min-w-[190px] xl:w-auto`
}

function criticalityTone(value?: Equipment["criticality_level"]) {
  switch (value) {
    case "critical":
      return "danger"
    case "high":
      return "warning"
    case "medium":
      return "info"
    default:
      return "neutral"
  }
}
