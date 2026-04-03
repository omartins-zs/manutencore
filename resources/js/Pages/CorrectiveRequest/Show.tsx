import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head, router } from "@inertiajs/react"

import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { PageHeader } from "@/Components/layout/page-header"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { formatDateTime } from "@/lib/formatters"
import { translateCorrectiveStatus, translateImpact } from "@/lib/presentation"
import { PageProps } from "@/types"
import { CorrectiveRequest } from "@/types/domain"
import { ReactNode } from "react"

type Props = PageProps<{ correctiveRequest: CorrectiveRequest }>

const copy = {
  contextTitle: "Contexto operacional",
  routingTitle: "Encaminhamento",
  equipment: "Equipamento",
  impact: "Impacto",
  status: "Status",
  occurrence: "Ocorrência",
  requester: "Solicitante",
  phone: "Telefone",
  unlinked: "Não vinculado",
  edit: "Editar",
  convert: "Converter em ordem",
  alreadyConverted: "Este chamado já foi convertido em ordem corretiva.",
  convertHint: "Use a conversão para transformar este incidente em fluxo operacional rastreável.",
  openOrder: "Abrir ordem",
} as const

export default function CorrectiveRequestShow({ correctiveRequest }: Props) {
  return (
    <AuthenticatedLayout>
      <Head title={`Chamado #${correctiveRequest.id}`} />

      <PageHeader
        title={`Chamado #${correctiveRequest.id}`}
        description={correctiveRequest.issue_description}
        action={
          <div className="flex flex-wrap gap-2">
            <ActionLink href={route("corrective-requests.edit", correctiveRequest.id)} variant="outline">
              {copy.edit}
            </ActionLink>
            {!correctiveRequest.maintenance_order_id ? (
              <Button type="button" onClick={() => router.post(route("corrective-requests.convert", correctiveRequest.id))}>
                {copy.convert}
              </Button>
            ) : null}
          </div>
        }
      />

      <div className="grid gap-6 xl:grid-cols-2">
        <Card className="rounded-3xl border-border/80 shadow-sm">
          <CardHeader>
            <CardTitle>{copy.contextTitle}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-4 text-sm">
            <Info label={copy.equipment} value={correctiveRequest.equipment?.name ?? copy.unlinked} />
            <Info label={copy.impact} value={<MetaBadge tone={impactTone(correctiveRequest.impact_level)}>{translateImpact(correctiveRequest.impact_level)}</MetaBadge>} />
            <Info label={copy.status} value={<MetaBadge tone={statusTone(correctiveRequest.status)}>{translateCorrectiveStatus(correctiveRequest.status)}</MetaBadge>} />
            <Info label={copy.occurrence} value={correctiveRequest.occurrence_at ? formatDateTime(correctiveRequest.occurrence_at) : "-"} />
            <Info label={copy.requester} value={correctiveRequest.requester_name ?? "-"} />
            <Info label={copy.phone} value={correctiveRequest.requester_phone ?? "-"} />
          </CardContent>
        </Card>

        <Card className="rounded-3xl border-border/80 shadow-sm">
          <CardHeader>
            <CardTitle>{copy.routingTitle}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3 text-sm">
            {correctiveRequest.maintenance_order ? (
              <>
                <p className="text-muted-foreground">{copy.alreadyConverted}</p>
                <ActionLink href={route("maintenance-orders.show", correctiveRequest.maintenance_order.id)}>
                  {copy.openOrder} {correctiveRequest.maintenance_order.order_number ?? correctiveRequest.maintenance_order.id}
                </ActionLink>
              </>
            ) : (
              <p className="text-muted-foreground">{copy.convertHint}</p>
            )}
          </CardContent>
        </Card>
      </div>
    </AuthenticatedLayout>
  )
}

function Info({ label, value }: { label: string; value: ReactNode }) {
  return (
    <div className="flex items-start justify-between gap-4 border-b border-border pb-3 last:border-b-0 last:pb-0">
      <span className="text-muted-foreground">{label}</span>
      <div className="text-right font-medium text-foreground">{value}</div>
    </div>
  )
}

function impactTone(value: CorrectiveRequest["impact_level"]) {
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

function statusTone(value: CorrectiveRequest["status"]) {
  switch (value) {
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
