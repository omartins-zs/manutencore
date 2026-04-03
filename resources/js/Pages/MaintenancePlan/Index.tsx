import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head } from "@inertiajs/react"

import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { PageHeader } from "@/Components/layout/page-header"
import { Card, CardContent } from "@/Components/ui/card"
import { formatDateTime } from "@/lib/formatters"
import { translatePeriodicity } from "@/lib/presentation"
import { PageProps } from "@/types"
import { MaintenancePlan, Paginated } from "@/types/domain"

type Props = PageProps<{ plans: Paginated<MaintenancePlan> }>

export default function MaintenancePlanIndex({ plans }: Props) {
  return (
    <AuthenticatedLayout>
      <Head title="Planos de manutenção" />

      <PageHeader
        title="Planos de manutenção"
        description="Defina periodicidade, prioridade e checklist padrão por equipamento."
        actionHref={route("maintenance-plans.create")}
        actionLabel="Novo plano"
      />

      <div className="grid gap-4 2xl:grid-cols-2">
        {plans.data.map((plan) => (
          <Card key={plan.id} className="rounded-3xl border-border/80 shadow-sm">
            <CardContent className="flex flex-col gap-5 p-5 xl:flex-row xl:items-center xl:justify-between">
              <div className="space-y-2">
                <p className="text-base font-semibold text-foreground">{plan.name}</p>
                <p className="text-sm text-muted-foreground">{plan.equipment?.name ?? "Sem equipamento"}</p>
                <div className="flex flex-wrap gap-2">
                  <MetaBadge tone="info">{translatePeriodicity(plan.periodicity)}</MetaBadge>
                  <MetaBadge tone={plan.is_active ? "success" : "neutral"}>{plan.is_active ? "Ativo" : "Pausado"}</MetaBadge>
                  <MetaBadge tone="neutral">{plan.next_due_at ? formatDateTime(plan.next_due_at) : "Sem próxima data"}</MetaBadge>
                </div>
              </div>

              <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                <ActionLink href={route("maintenance-plans.edit", plan.id)} variant="outline" size="sm">
                  Editar
                </ActionLink>
              </div>
            </CardContent>
          </Card>
        ))}
      </div>
    </AuthenticatedLayout>
  )
}
