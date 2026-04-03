import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head, router } from "@inertiajs/react"

import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { PageHeader } from "@/Components/layout/page-header"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { formatDateTime } from "@/lib/formatters"
import { translateAlertType } from "@/lib/presentation"
import { PageProps } from "@/types"
import { Alert } from "@/types/domain"
import { ReactNode } from "react"

type Props = PageProps<{
  alert: Alert & {
    order?: { id: number; equipment?: { name?: string | null; code?: string | null } | null } | null
  }
}>

export default function AlertShow({ alert }: Props) {
  return (
    <AuthenticatedLayout>
      <Head title={alert.title} />

      <PageHeader
        title={alert.title}
        description={alert.message}
        action={
          <div className="flex flex-wrap gap-2">
            {!alert.is_read ? (
              <Button type="button" variant="outline" onClick={() => router.put(route("alerts.update", alert.id), { is_read: true })}>
                Marcar como lido
              </Button>
            ) : null}
            <ActionLink href={route("alerts.index")} variant="outline">
              Voltar
            </ActionLink>
          </div>
        }
      />

      <div className="grid gap-6 xl:grid-cols-2">
        <Card className="rounded-3xl border-border/80 shadow-sm">
          <CardHeader>
            <CardTitle>Detalhes do alerta</CardTitle>
          </CardHeader>
          <CardContent className="space-y-4 text-sm">
            <Info label="Tipo" value={<MetaBadge tone={levelTone(alert.level)}>{translateAlertType(alert.type)}</MetaBadge>} />
            <Info label="Nível" value={capitalize(alert.level)} />
            <Info label="Situação" value={alert.is_read ? "Lido" : "Novo"} />
            <Info label="Criado em" value={formatDateTime(alert.created_at)} />
          </CardContent>
        </Card>

        <Card className="rounded-3xl border-border/80 shadow-sm">
          <CardHeader>
            <CardTitle>Contexto operacional</CardTitle>
          </CardHeader>
          <CardContent className="space-y-4 text-sm">
            <Info label="Ordem vinculada" value={alert.maintenance_order_id ? `#${alert.maintenance_order_id}` : "Sem ordem vinculada"} />
            <Info label="Equipamento" value={alert.order?.equipment?.name ?? "Sem equipamento associado"} />
            {alert.maintenance_order_id ? (
              <ActionLink href={route("maintenance-orders.show", alert.maintenance_order_id)}>
                Abrir ordem vinculada
              </ActionLink>
            ) : null}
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

function levelTone(level: Alert["level"]) {
  switch (level) {
    case "danger":
      return "danger"
    case "warning":
      return "warning"
    case "success":
      return "success"
    default:
      return "info"
  }
}

function capitalize(value: string) {
  return value.charAt(0).toUpperCase() + value.slice(1)
}
