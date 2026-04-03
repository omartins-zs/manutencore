import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { PageHeader } from "@/Components/layout/page-header"
import { StatusBadge } from "@/Components/maintenance/status-badge"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { formatCurrency, formatDateTime } from "@/lib/formatters"
import { translateRole, translateUserStatus } from "@/lib/presentation"
import { Head, router } from "@inertiajs/react"

import { PageProps } from "@/types"
import { AuthUser, MaintenanceOrder } from "@/types/domain"

type Props = PageProps<{
  userRecord: AuthUser
  stats: {
    assigned_orders: number
    completed_orders: number
    overdue_orders: number
    opened_orders: number
    corrective_requests: number
  }
  recentAssignedOrders: MaintenanceOrder[]
  recentOpenedOrders: MaintenanceOrder[]
}>

export default function UsersShow({ auth, userRecord, stats, recentAssignedOrders, recentOpenedOrders }: Props) {
  const isSelf = auth.user?.id === userRecord.id
  const isActive = userRecord.status === "active"

  return (
    <AuthenticatedLayout>
      <Head title={userRecord.name} />

      <PageHeader
        title={userRecord.name}
        description="Acompanhe o histórico operacional, o volume de ordens e os atalhos administrativos desse usuário."
        action={
          <>
            <ActionLink href={route("users.edit", userRecord.id)} variant="outline">
              Editar usuário
            </ActionLink>
            <Button
              type="button"
              variant="secondary"
              onClick={() => router.post(route("users.send-reset-link", userRecord.id))}
            >
              Enviar reset de senha
            </Button>
            {isActive ? (
              <Button
                type="button"
                variant="destructive"
                disabled={isSelf}
                onClick={() => router.patch(route("users.deactivate", userRecord.id))}
              >
                Inativar
              </Button>
            ) : (
              <Button
                type="button"
                variant="default"
                onClick={() => router.patch(route("users.activate", userRecord.id))}
              >
                Reativar
              </Button>
            )}
          </>
        }
      >
        <div className="flex flex-wrap gap-2">
          <MetaBadge tone="info">{translateRole(userRecord.role)}</MetaBadge>
          <MetaBadge tone={isActive ? "success" : "neutral"}>{translateUserStatus(userRecord.status)}</MetaBadge>
          <MetaBadge tone="neutral">{userRecord.email}</MetaBadge>
          {userRecord.phone ? <MetaBadge tone="neutral">{userRecord.phone}</MetaBadge> : null}
        </div>
      </PageHeader>

      <div className="mb-6 grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        <Metric title="Ordens atribuídas" value={stats.assigned_orders} tone="info" />
        <Metric title="Ordens concluídas" value={stats.completed_orders} tone="success" />
        <Metric title="Ordens atrasadas" value={stats.overdue_orders} tone="danger" />
        <Metric title="Ordens abertas por ele" value={stats.opened_orders} tone="warning" />
        <Metric title="Chamados registrados" value={stats.corrective_requests} tone="violet" />
      </div>

      <div className="grid gap-4 2xl:grid-cols-2">
        <OrdersPanel
          title="Ordens atribuídas recentemente"
          description="Últimas ordens em que esse usuário aparece como responsável direto."
          orders={recentAssignedOrders}
          emptyMessage="Nenhuma ordem atribuída recentemente."
        />
        <OrdersPanel
          title="Ordens abertas recentemente"
          description="Ordens criadas ou registradas por esse usuário."
          orders={recentOpenedOrders}
          emptyMessage="Nenhuma ordem aberta recentemente."
        />
      </div>
    </AuthenticatedLayout>
  )
}

function OrdersPanel({
  title,
  description,
  orders,
  emptyMessage,
}: {
  title: string
  description: string
  orders: MaintenanceOrder[]
  emptyMessage: string
}) {
  return (
    <Card className="rounded-3xl border-border/80 shadow-sm">
      <CardHeader className="space-y-1">
        <CardTitle>{title}</CardTitle>
        <p className="text-sm text-muted-foreground">{description}</p>
      </CardHeader>
      <CardContent className="space-y-3">
        {orders.length === 0 ? (
          <p className="rounded-2xl border border-dashed border-border/80 p-4 text-sm text-muted-foreground">
            {emptyMessage}
          </p>
        ) : (
          orders.map((order) => (
            <div
              key={order.id}
              className="flex flex-col gap-4 rounded-2xl border border-border/70 bg-card/70 p-4 lg:flex-row lg:items-center lg:justify-between"
            >
              <div className="space-y-2">
                <p className="text-sm font-semibold text-foreground">{order.order_number ?? `#${order.id}`}</p>
                <p className="text-sm text-muted-foreground">{order.title ?? order.equipment?.name ?? "Sem título"}</p>
                <p className="text-xs text-muted-foreground">
                  Programada para {formatDateTime(order.scheduled_at)}
                </p>
              </div>

              <div className="flex flex-wrap items-center gap-2">
                <StatusBadge status={order.status} />
                <MetaBadge tone="violet">{formatCurrency(order.total_cost ?? 0)}</MetaBadge>
                <ActionLink href={route("maintenance-orders.show", order.id)} variant="outline" size="sm">
                  Abrir ordem
                </ActionLink>
              </div>
            </div>
          ))
        )}
      </CardContent>
    </Card>
  )
}

function Metric({
  title,
  value,
  tone,
}: {
  title: string
  value: number
  tone: "info" | "success" | "danger" | "warning" | "violet"
}) {
  const toneClass = {
    info: "from-sky-500/10 to-cyan-500/5 text-sky-700 dark:text-sky-200",
    success: "from-emerald-500/10 to-lime-500/5 text-emerald-700 dark:text-emerald-200",
    warning: "from-amber-500/10 to-orange-500/5 text-amber-700 dark:text-amber-200",
    danger: "from-rose-500/10 to-red-500/5 text-rose-700 dark:text-rose-200",
    violet: "from-violet-500/10 to-fuchsia-500/5 text-violet-700 dark:text-violet-200",
  }[tone]

  return (
    <Card className="overflow-hidden rounded-3xl border-border/80 shadow-sm">
      <CardHeader className={`bg-gradient-to-br ${toneClass} pb-3`}>
        <CardTitle className="text-sm font-medium text-current/80">{title}</CardTitle>
      </CardHeader>
      <CardContent className="pt-4">
        <p className="text-3xl font-semibold text-foreground">{value}</p>
      </CardContent>
    </Card>
  )
}
