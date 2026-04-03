import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head, router } from "@inertiajs/react"
import { FormEvent, useState } from "react"

import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { PageHeader } from "@/Components/layout/page-header"
import { StatusBadge } from "@/Components/maintenance/status-badge"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { Input } from "@/Components/ui/input"
import { controlClassName } from "@/lib/form-styles"
import { formatCurrency, formatDateTime } from "@/lib/formatters"
import { translateMaintenanceType } from "@/lib/presentation"
import { PageProps } from "@/types"
import {
  ExecutiveCostRow,
  ExecutiveTechnicianRow,
  LabeledValue,
  MaintenanceOrder,
  Option,
  Paginated,
} from "@/types/domain"

type Props = PageProps<{
  filters: Record<string, string | undefined>
  summary: {
    total_orders: number
    completed_orders: number
    overdue_orders: number
    total_cost: number
    downtime_minutes: number
  }
  executive: {
    overview: {
      mttr_minutes: number
      mttr_hours: number
      completed_count: number
      average_order_cost: number
    }
    backlog: {
      total: number
      overdue: number
      waiting_part: number
      in_progress: number
      reopened: number
      oldest_days: number
    }
    cost_by_category: ExecutiveCostRow[]
    cost_by_equipment: ExecutiveCostRow[]
    top_technicians: ExecutiveTechnicianRow[]
  }
  orders: Paginated<MaintenanceOrder>
  users: Option[]
  equipments: Option[]
  categories: Option[]
  statuses?: LabeledValue[]
}>

export default function ReportIndex({ filters, summary, executive, orders, users, equipments, categories }: Props) {
  const [form, setForm] = useState({
    start_date: filters.start_date ?? "",
    end_date: filters.end_date ?? "",
    status: filters.status ?? "",
    assigned_user_id: filters.assigned_user_id ?? "",
    equipment_id: filters.equipment_id ?? "",
    category_id: filters.category_id ?? "",
    maintenance_type: filters.maintenance_type ?? "",
  })

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()

    router.get(route("reports.index"), sanitizeForm(form))
  }

  return (
    <AuthenticatedLayout>
      <Head title="Relatórios" />

      <PageHeader
        title="Relatórios executivos"
        description="Acompanhe MTTR, backlog, custos por ativo e produtividade do time com um recorte executivo e operacional."
        action={<ActionLink href={route("reports.export", sanitizeForm(form))} variant="outline">Exportar CSV</ActionLink>}
      />

      <form onSubmit={submit} className="mb-6 grid gap-3 xl:grid-cols-7">
        <Input type="date" value={form.start_date} onChange={(event) => setForm((current) => ({ ...current, start_date: event.target.value }))} />
        <Input type="date" value={form.end_date} onChange={(event) => setForm((current) => ({ ...current, end_date: event.target.value }))} />

        <select value={form.assigned_user_id} onChange={(event) => setForm((current) => ({ ...current, assigned_user_id: event.target.value }))} className={controlClassName}>
          <option value="">Todos os responsáveis</option>
          {users.map((item) => (
            <option key={item.id} value={item.id}>
              {item.name}
            </option>
          ))}
        </select>

        <select value={form.equipment_id} onChange={(event) => setForm((current) => ({ ...current, equipment_id: event.target.value }))} className={controlClassName}>
          <option value="">Todos os equipamentos</option>
          {equipments.map((item) => (
            <option key={item.id} value={item.id}>
              {item.name}
            </option>
          ))}
        </select>

        <select value={form.category_id} onChange={(event) => setForm((current) => ({ ...current, category_id: event.target.value }))} className={controlClassName}>
          <option value="">Todas as categorias</option>
          {categories.map((item) => (
            <option key={item.id} value={item.id}>
              {item.name}
            </option>
          ))}
        </select>

        <select value={form.maintenance_type} onChange={(event) => setForm((current) => ({ ...current, maintenance_type: event.target.value }))} className={controlClassName}>
          <option value="">Todos os tipos</option>
          <option value="preventive">Preventiva</option>
          <option value="corrective">Corretiva</option>
          <option value="inspection">Inspeção</option>
          <option value="calibration">Calibração</option>
          <option value="cleaning">Limpeza</option>
          <option value="review">Revisão</option>
          <option value="checklist">Checklist</option>
          <option value="emergency">Emergência</option>
          <option value="scheduled_replacement">Troca programada</option>
        </select>

        <Button type="submit" variant="outline" className="w-full">
          Atualizar visão
        </Button>
      </form>

      <div className="mb-6 grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        <Metric title="Ordens no período" value={summary.total_orders} tone="info" />
        <Metric title="Concluídas" value={summary.completed_orders} tone="success" />
        <Metric title="Atrasadas" value={summary.overdue_orders} tone="danger" />
        <Metric title="Downtime" value={`${summary.downtime_minutes} min`} tone="warning" />
        <Metric title="Custo total" value={formatCurrency(summary.total_cost)} tone="violet" />
      </div>

      <div className="mb-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <Metric title="MTTR" value={`${executive.overview.mttr_hours} h`} tone="info" />
        <Metric title="Custo médio por ordem" value={formatCurrency(executive.overview.average_order_cost)} tone="violet" />
        <Metric title="Backlog operacional" value={executive.backlog.total} tone="warning" />
        <Metric title="Backlog mais antigo" value={`${executive.backlog.oldest_days} dias`} tone="danger" />
      </div>

      <div className="mb-6 grid gap-4 xl:grid-cols-3">
        <Card className="rounded-3xl border-border/80 shadow-sm">
          <CardHeader>
            <CardTitle>Backlog operacional</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-3 sm:grid-cols-2">
            <BacklogBadge label="Atrasadas" value={executive.backlog.overdue} tone="danger" />
            <BacklogBadge label="Em execução" value={executive.backlog.in_progress} tone="info" />
            <BacklogBadge label="Aguardando peça" value={executive.backlog.waiting_part} tone="warning" />
            <BacklogBadge label="Reabertas" value={executive.backlog.reopened} tone="violet" />
          </CardContent>
        </Card>

        <RankingCard
          title="Custo por categoria"
          description="Categorias com maior custo acumulado no período filtrado."
          rows={executive.cost_by_category}
        />

        <RankingCard
          title="Custo por equipamento"
          description="Equipamentos com maior impacto financeiro acumulado."
          rows={executive.cost_by_equipment}
        />
      </div>

      <div className="mb-6 grid gap-4 xl:grid-cols-[1.2fr_1.8fr]">
        <Card className="rounded-3xl border-border/80 shadow-sm">
          <CardHeader>
            <CardTitle>Produtividade do time</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3">
            {executive.top_technicians.length === 0 ? (
              <p className="rounded-2xl border border-dashed border-border/80 p-4 text-sm text-muted-foreground">
                Ainda não há ordens concluídas suficientes para montar o ranking.
              </p>
            ) : (
              executive.top_technicians.map((row, index) => (
                <div key={`${row.user_id ?? row.name}-${index}`} className="flex items-center justify-between rounded-2xl border border-border/70 bg-card/70 p-4">
                  <div>
                    <p className="font-medium text-foreground">{row.name}</p>
                    <p className="text-sm text-muted-foreground">{row.completed_orders} ordens concluídas</p>
                  </div>
                  <MetaBadge tone="success">{formatCurrency(row.average_cost)}</MetaBadge>
                </div>
              ))
            )}
          </CardContent>
        </Card>

        <Card className="rounded-3xl border-border/80 shadow-sm">
          <CardHeader>
            <CardTitle>Ordens detalhadas</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3">
            {orders.data.map((order) => (
              <div key={order.id} className="flex flex-col gap-4 rounded-2xl border border-border/70 bg-card/70 p-4 lg:flex-row lg:items-center lg:justify-between">
                <div className="space-y-2">
                  <p className="font-semibold text-foreground">{order.order_number ?? `#${order.id}`}</p>
                  <p className="text-sm text-muted-foreground">{order.title ?? order.equipment?.name ?? "Sem título"}</p>
                  <div className="flex flex-wrap gap-2">
                    <MetaBadge tone="neutral">{translateMaintenanceType(order.maintenance_type)}</MetaBadge>
                    <MetaBadge tone="neutral">{order.equipment?.name ?? "Sem equipamento"}</MetaBadge>
                    <MetaBadge tone="neutral">{formatDateTime(order.scheduled_at)}</MetaBadge>
                  </div>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                  <StatusBadge status={order.status} />
                  <MetaBadge tone="violet">{formatCurrency(order.total_cost ?? 0)}</MetaBadge>
                  <ActionLink href={route("maintenance-orders.show", order.id)} variant="outline" size="sm">
                    Abrir ordem
                  </ActionLink>
                </div>
              </div>
            ))}
          </CardContent>
        </Card>
      </div>
    </AuthenticatedLayout>
  )
}

function sanitizeForm(form: Record<string, string>) {
  return Object.fromEntries(Object.entries(form).filter(([, value]) => value))
}

function Metric({
  title,
  value,
  tone = "info",
}: {
  title: string
  value: string | number
  tone?: "info" | "success" | "warning" | "danger" | "violet"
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

function BacklogBadge({
  label,
  value,
  tone,
}: {
  label: string
  value: number
  tone: "info" | "warning" | "danger" | "violet"
}) {
  const toneClass = {
    info: "bg-sky-500/10 text-sky-700 dark:text-sky-200",
    warning: "bg-amber-500/10 text-amber-700 dark:text-amber-200",
    danger: "bg-rose-500/10 text-rose-700 dark:text-rose-200",
    violet: "bg-violet-500/10 text-violet-700 dark:text-violet-200",
  }[tone]

  return (
    <div className={`rounded-2xl px-4 py-3 ${toneClass}`}>
      <p className="text-sm font-medium">{label}</p>
      <p className="mt-1 text-2xl font-semibold">{value}</p>
    </div>
  )
}

function RankingCard({
  title,
  description,
  rows,
}: {
  title: string
  description: string
  rows: ExecutiveCostRow[]
}) {
  return (
    <Card className="rounded-3xl border-border/80 shadow-sm">
      <CardHeader className="space-y-1">
        <CardTitle>{title}</CardTitle>
        <p className="text-sm text-muted-foreground">{description}</p>
      </CardHeader>
      <CardContent className="space-y-3">
        {rows.length === 0 ? (
          <p className="rounded-2xl border border-dashed border-border/80 p-4 text-sm text-muted-foreground">
            Nenhum dado disponível com os filtros atuais.
          </p>
        ) : (
          rows.map((row) => (
            <div key={row.label} className="flex items-center justify-between rounded-2xl border border-border/70 bg-card/70 p-4">
              <div>
                <p className="font-medium text-foreground">{row.label}</p>
                <p className="text-sm text-muted-foreground">{row.orders_count} ordens</p>
              </div>
              <MetaBadge tone="violet">{formatCurrency(row.total_cost)}</MetaBadge>
            </div>
          ))
        )}
      </CardContent>
    </Card>
  )
}
