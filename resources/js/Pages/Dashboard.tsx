import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head } from "@inertiajs/react"

import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { PageHeader } from "@/Components/layout/page-header"
import { StatusBadge } from "@/Components/maintenance/status-badge"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { formatDateTime } from "@/lib/formatters"
import { translateAlertType } from "@/lib/presentation"
import { PageProps } from "@/types"
import { Alert, MaintenanceOrder } from "@/types/domain"

type DashboardProps = PageProps<{
  kpis: {
    equipments_total: number
    maintenance_pending: number
    maintenance_overdue: number
    maintenance_completed_month: number
    waiting_part_total: number
    sla_breached_total: number
    sla_compliance_rate: number
  }
  recent_alerts: Alert[]
  upcoming_orders: MaintenanceOrder[]
  sla_watchlist: MaintenanceOrder[]
}>

const copy = {
  title: "Painel operacional",
  description: "Monitore equipamentos, ordens, alertas e cumprimento de SLA em tempo real.",
  equipmentsTotal: "Equipamentos ativos",
  pendingMaintenance: "Pendentes",
  overdueMaintenance: "Atrasadas",
  completedMonth: "Concluídas no mês",
  waitingPart: "Aguardando peça",
  slaBreached: "SLA estourado",
  slaCompliance: "Cumprimento de SLA",
  operationalQueue: "Fila operacional",
  seeOperations: "Ver operação",
  noOrders: "Nenhuma ordem crítica no momento.",
  noEquipment: "Sem equipamento",
  recentAlerts: "Alertas recentes",
  alertCenter: "Central de alertas",
  noAlerts: "Sem alertas recentes.",
  new: "Novo",
  read: "Lido",
  slaWatchlist: "Ordens estourando SLA",
  noSlaRisk: "Nenhuma ordem fora do SLA no momento.",
  responseDeadline: "Resposta até",
  resolutionDeadline: "Resolução até",
} as const

export default function Dashboard({ kpis, recent_alerts, upcoming_orders, sla_watchlist }: DashboardProps) {
  return (
    <AuthenticatedLayout>
      <Head title="Dashboard" />

      <PageHeader title={copy.title} description={copy.description} />

      <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
        <MetricCard title={copy.equipmentsTotal} value={kpis.equipments_total} tone="info" />
        <MetricCard title={copy.pendingMaintenance} value={kpis.maintenance_pending} tone="warning" />
        <MetricCard title={copy.overdueMaintenance} value={kpis.maintenance_overdue} tone="danger" />
        <MetricCard title={copy.completedMonth} value={kpis.maintenance_completed_month} tone="success" />
        <MetricCard title={copy.waitingPart} value={kpis.waiting_part_total} tone="warning" />
        <MetricCard title={copy.slaBreached} value={kpis.sla_breached_total} tone="danger" />
      </section>

      <section className="mt-6 grid gap-6 xl:grid-cols-[1.1fr,0.9fr]">
        <Card className="rounded-3xl border-border/80 shadow-sm">
          <CardHeader className="flex flex-row items-center justify-between gap-3">
            <CardTitle>{copy.operationalQueue}</CardTitle>
            <ActionLink href={route("maintenance-orders.index")} variant="ghost" size="sm">
              {copy.seeOperations}
            </ActionLink>
          </CardHeader>
          <CardContent className="space-y-3">
            {upcoming_orders.length === 0 ? (
              <p className="text-sm text-muted-foreground">{copy.noOrders}</p>
            ) : (
              upcoming_orders.map((order) => (
                <article key={order.id} className="rounded-2xl border border-border p-4">
                  <div className="mb-2 flex items-start justify-between gap-3">
                    <div>
                      <p className="font-semibold text-foreground">{order.order_number ?? `#${order.id}`}</p>
                      <p className="text-sm text-muted-foreground">{order.equipment?.name ?? copy.noEquipment}</p>
                    </div>
                    <StatusBadge status={order.status} />
                  </div>
                  <p className="text-sm text-muted-foreground">Programada para {formatDateTime(order.scheduled_at)}</p>
                </article>
              ))
            )}
          </CardContent>
        </Card>

        <Card className="rounded-3xl border-border/80 shadow-sm">
          <CardHeader>
            <CardTitle>{copy.slaCompliance}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-4">
            <div className="rounded-3xl border border-border bg-gradient-to-br from-sky-500/10 via-cyan-500/5 to-transparent p-5">
              <p className="text-sm text-muted-foreground">Cumprimento no mês</p>
              <p className="mt-2 text-4xl font-semibold text-foreground">{kpis.sla_compliance_rate.toFixed(1)}%</p>
              <p className="mt-2 text-sm text-muted-foreground">
                {kpis.sla_breached_total} ordens ativas estão fora da janela de SLA neste momento.
              </p>
            </div>

            {sla_watchlist.length === 0 ? (
              <p className="text-sm text-muted-foreground">{copy.noSlaRisk}</p>
            ) : (
              <div className="space-y-3">
                {sla_watchlist.map((order) => (
                  <ActionLink key={order.id} href={route("maintenance-orders.show", order.id)} variant="ghost" className="block h-auto rounded-2xl border border-border p-4 text-left">
                    <div className="mb-2 flex items-center justify-between gap-3">
                      <div>
                        <p className="font-semibold text-foreground">{order.order_number ?? `#${order.id}`}</p>
                        <p className="text-sm text-muted-foreground">{order.equipment?.name ?? copy.noEquipment}</p>
                      </div>
                      <MetaBadge tone="danger">SLA</MetaBadge>
                    </div>
                    <div className="space-y-1 text-sm text-muted-foreground">
                      <p>{copy.responseDeadline}: {formatDateTime(order.sla_response_deadline_at)}</p>
                      <p>{copy.resolutionDeadline}: {formatDateTime(order.sla_resolution_deadline_at)}</p>
                    </div>
                  </ActionLink>
                ))}
              </div>
            )}
          </CardContent>
        </Card>
      </section>

      <section className="mt-6 grid gap-6 xl:grid-cols-2">
        <Card className="rounded-3xl border-border/80 shadow-sm">
          <CardHeader className="flex flex-row items-center justify-between gap-3">
            <CardTitle>{copy.recentAlerts}</CardTitle>
            <ActionLink href={route("alerts.index")} variant="ghost" size="sm">
              {copy.alertCenter}
            </ActionLink>
          </CardHeader>
          <CardContent className="space-y-3">
            {recent_alerts.length === 0 ? (
              <p className="text-sm text-muted-foreground">{copy.noAlerts}</p>
            ) : (
              recent_alerts.map((alert) => (
                <article key={alert.id} className="rounded-2xl border border-border p-4">
                  <div className="mb-2 flex flex-wrap items-center justify-between gap-3">
                    <div className="flex flex-wrap items-center gap-2">
                      <p className="font-semibold text-foreground">{alert.title}</p>
                      <MetaBadge tone={alertTone(alert.type)}>{translateAlertType(alert.type)}</MetaBadge>
                    </div>
                    <MetaBadge tone={alert.is_read ? "neutral" : "info"}>{alert.is_read ? copy.read : copy.new}</MetaBadge>
                  </div>
                  <p className="text-sm text-muted-foreground">{alert.message}</p>
                </article>
              ))
            )}
          </CardContent>
        </Card>

        <Card className="rounded-3xl border-border/80 shadow-sm">
          <CardHeader>
            <CardTitle>{copy.slaWatchlist}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3">
            {sla_watchlist.length === 0 ? (
              <p className="text-sm text-muted-foreground">{copy.noSlaRisk}</p>
            ) : (
              sla_watchlist.map((order) => (
                <article key={`watch-${order.id}`} className="rounded-2xl border border-border p-4">
                  <div className="mb-2 flex items-center justify-between gap-3">
                    <div>
                      <p className="font-semibold text-foreground">{order.order_number ?? `#${order.id}`}</p>
                      <p className="text-sm text-muted-foreground">{order.equipment?.name ?? copy.noEquipment}</p>
                    </div>
                    <StatusBadge status={order.status} />
                  </div>
                  <p className="text-sm text-muted-foreground">{copy.responseDeadline}: {formatDateTime(order.sla_response_deadline_at)}</p>
                  <p className="text-sm text-muted-foreground">{copy.resolutionDeadline}: {formatDateTime(order.sla_resolution_deadline_at)}</p>
                </article>
              ))
            )}
          </CardContent>
        </Card>
      </section>
    </AuthenticatedLayout>
  )
}

function MetricCard({ title, value, tone = "info" }: { title: string; value: string | number; tone?: "info" | "danger" | "success" | "warning" }) {
  const toneClasses = {
    info: "from-sky-500/10 via-cyan-500/5 to-transparent text-sky-700 dark:text-sky-200",
    danger: "from-rose-500/10 via-red-500/5 to-transparent text-rose-700 dark:text-rose-200",
    success: "from-emerald-500/10 via-lime-500/5 to-transparent text-emerald-700 dark:text-emerald-200",
    warning: "from-amber-500/10 via-orange-500/5 to-transparent text-amber-700 dark:text-amber-200",
  }[tone]

  return (
    <Card className="overflow-hidden rounded-3xl border-border/80 shadow-sm">
      <CardHeader className={`bg-gradient-to-br ${toneClasses} pb-3`}>
        <CardTitle className="text-sm font-medium text-current/80">{title}</CardTitle>
      </CardHeader>
      <CardContent className="pt-4">
        <p className="text-3xl font-semibold text-foreground">{value}</p>
      </CardContent>
    </Card>
  )
}

function alertTone(type: Alert["type"]) {
  switch (type) {
    case "overdue_maintenance":
    case "critical_no_recent_maintenance":
      return "danger"
    case "low_stock":
    case "warranty_expiring":
      return "warning"
    default:
      return "info"
  }
}
