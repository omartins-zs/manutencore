import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head } from "@inertiajs/react"

import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { PageHeader } from "@/Components/layout/page-header"
import { Card, CardContent } from "@/Components/ui/card"
import { translateCorrectiveStatus, translateImpact } from "@/lib/presentation"
import { PageProps } from "@/types"
import { CorrectiveRequest, Paginated } from "@/types/domain"

type Props = PageProps<{ requests: Paginated<CorrectiveRequest> }>

export default function CorrectiveRequestIndex({ requests }: Props) {
  return (
    <AuthenticatedLayout>
      <Head title="Chamados corretivos" />

      <PageHeader
        title="Chamados corretivos"
        description="Abra, acompanhe e converta incidentes em ordens operacionais."
        actionHref={route("corrective-requests.create")}
        actionLabel="Novo chamado"
      />

      <div className="grid gap-4 2xl:grid-cols-2">
        {requests.data.map((request) => (
          <Card key={request.id} className="rounded-3xl border-border/80 shadow-sm">
            <CardContent className="flex flex-col gap-5 p-5 xl:flex-row xl:items-center xl:justify-between">
              <div className="space-y-2">
                <p className="text-base font-semibold text-foreground">{request.issue_description}</p>
                <p className="text-sm text-muted-foreground">{request.equipment?.name ?? "Sem equipamento vinculado"}</p>
                <div className="flex flex-wrap gap-2">
                  <MetaBadge tone={impactTone(request.impact_level)}>{translateImpact(request.impact_level)}</MetaBadge>
                  <MetaBadge tone={statusTone(request.status)}>{translateCorrectiveStatus(request.status)}</MetaBadge>
                </div>
              </div>

              <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                <ActionLink href={route("corrective-requests.show", request.id)} size="sm">
                  Abrir
                </ActionLink>
                <ActionLink href={route("corrective-requests.edit", request.id)} variant="outline" size="sm">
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

function impactTone(impact: CorrectiveRequest["impact_level"]) {
  switch (impact) {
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

function statusTone(status: CorrectiveRequest["status"]) {
  switch (status) {
    case "converted":
      return "success"
    case "triaged":
      return "info"
    case "canceled":
      return "neutral"
    default:
      return "warning"
  }
}
