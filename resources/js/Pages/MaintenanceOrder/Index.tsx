import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head } from "@inertiajs/react"

import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { PageHeader } from "@/Components/layout/page-header"
import { StatusBadge } from "@/Components/maintenance/status-badge"
import { Card, CardContent } from "@/Components/ui/card"
import { formatDateTime } from "@/lib/formatters"
import { translateMaintenanceType, translatePriority } from "@/lib/presentation"
import { PageProps } from "@/types"
import { MaintenanceOrder, Paginated } from "@/types/domain"

type Props = PageProps<{ orders: Paginated<MaintenanceOrder> }>

const copy = {
  title: "Ordens de manutenção",
  description: "Acompanhe pendências, atrasos e execução dos técnicos com uma visualização mais clara.",
  newOrder: "Nova ordem",
  noEquipment: "Sem equipamento",
  view: "Ver",
  edit: "Editar",
} as const

export default function MaintenanceOrderIndex({ orders }: Props) {
  return (
    <AuthenticatedLayout>
      <Head title={copy.title} />

      <PageHeader title={copy.title} description={copy.description} actionHref={route("maintenance-orders.create")} actionLabel={copy.newOrder} />

      <div className="grid gap-4 2xl:grid-cols-2">
        {orders.data.map((order) => (
          <Card key={order.id} className="overflow-hidden rounded-3xl border-border/80 shadow-sm">
            <CardContent className="flex flex-col gap-5 p-5 xl:flex-row xl:items-center xl:justify-between">
              <div className="space-y-2">
                <div className="flex flex-wrap items-center gap-2">
                  <p className="text-base font-semibold text-foreground">{order.order_number ?? `#${order.id}`}</p>
                  {order.priority ? <MetaBadge tone={priorityTone(order.priority)}>{translatePriority(order.priority)}</MetaBadge> : null}
                  {order.maintenance_type ? <MetaBadge tone="info">{translateMaintenanceType(order.maintenance_type)}</MetaBadge> : null}
                </div>
                <p className="text-sm text-muted-foreground">{order.equipment?.name ?? copy.noEquipment}</p>
                <p className="text-sm text-muted-foreground">{formatDateTime(order.scheduled_at)}</p>
              </div>

              <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap xl:items-center xl:justify-end">
                <StatusBadge status={order.status} />
                <ActionLink href={route("maintenance-orders.show", order.id)} size="sm">
                  {copy.view}
                </ActionLink>
                <ActionLink href={route("maintenance-orders.edit", order.id)} variant="outline" size="sm">
                  {copy.edit}
                </ActionLink>
              </div>
            </CardContent>
          </Card>
        ))}
      </div>
    </AuthenticatedLayout>
  )
}

function priorityTone(priority: MaintenanceOrder["priority"]) {
  switch (priority) {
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
