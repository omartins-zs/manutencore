import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head, router } from "@inertiajs/react"

import { ActionLink } from "@/Components/app/action-link"
import { PageHeader } from "@/Components/layout/page-header"
import { StatusBadge } from "@/Components/maintenance/status-badge"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { formatDateTime } from "@/lib/formatters"
import { PageProps } from "@/types"
import { MaintenanceOrder } from "@/types/domain"

type Props = PageProps<{ orders: MaintenanceOrder[]; stats: { assigned: number; in_progress: number; waiting_part: number; overdue: number } }>

export default function TechnicianPortalIndex({ orders, stats }: Props) {
  return (
    <AuthenticatedLayout>
      <Head title="Centro do técnico" />

      <PageHeader
        title="Centro operacional do técnico"
        description="Acompanhe a fila do dia, avance status e execute ordens com poucos cliques."
      />

      <div className="mb-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <Metric title="Ordens atribuídas" value={stats.assigned} tone="info" />
        <Metric title="Em execução" value={stats.in_progress} tone="info" />
        <Metric title="Aguardando peça" value={stats.waiting_part} tone="warning" />
        <Metric title="Atrasadas" value={stats.overdue} tone="danger" />
      </div>

      <div className="grid gap-4">
        {orders.length === 0 ? (
          <Card>
            <CardContent className="py-12 text-center text-sm text-muted-foreground">
              Nenhuma ordem atribuída no momento.
            </CardContent>
          </Card>
        ) : (
          orders.map((order) => (
            <Card key={order.id} className="rounded-3xl border-border/80 shadow-sm">
              <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                  <CardTitle className="text-base">
                    {order.order_number ?? `#${order.id}`} • {order.equipment?.name}
                  </CardTitle>
                  <p className="mt-1 text-sm text-muted-foreground">
                    {order.equipment?.location ?? "Sem localização"} • {formatDateTime(order.scheduled_at)}
                  </p>
                </div>
                <StatusBadge status={order.status} />
              </CardHeader>

              <CardContent className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                <ActionLink href={route("maintenance-orders.show", order.id)} size="sm">
                  Abrir ordem
                </ActionLink>
                <Button type="button" variant="outline" size="sm" onClick={() => updateStatus(order.id, "in_progress")}>
                  Iniciar
                </Button>
                <Button type="button" variant="outline" size="sm" onClick={() => updateStatus(order.id, "waiting_part")}>
                  Aguardar peça
                </Button>
                <Button type="button" size="sm" onClick={() => updateStatus(order.id, "completed")}>
                  Concluir
                </Button>
              </CardContent>
            </Card>
          ))
        )}
      </div>
    </AuthenticatedLayout>
  )
}

function updateStatus(orderId: number, status: "in_progress" | "waiting_part" | "completed") {
  router.patch(route("maintenance-orders.update-status", orderId), { status })
}

function Metric({ title, value, tone = "default" }: { title: string; value: number; tone?: "default" | "info" | "warning" | "danger" }) {
  const toneClass = {
    default: "text-foreground",
    info: "text-sky-600 dark:text-sky-300",
    warning: "text-amber-600 dark:text-amber-300",
    danger: "text-rose-600 dark:text-rose-300",
  }[tone]

  return (
    <Card className="rounded-3xl border-border/80 shadow-sm">
      <CardHeader className="pb-2">
        <CardTitle className="text-sm font-medium text-muted-foreground">{title}</CardTitle>
      </CardHeader>
      <CardContent>
        <p className={`text-3xl font-semibold ${toneClass}`}>{value}</p>
      </CardContent>
    </Card>
  )
}
