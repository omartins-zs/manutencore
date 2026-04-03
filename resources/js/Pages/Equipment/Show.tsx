import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head } from "@inertiajs/react"
import { ReactNode } from "react"

import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { AttachmentPanel } from "@/Components/maintenance/attachment-panel"
import { PageHeader } from "@/Components/layout/page-header"
import { StatusBadge } from "@/Components/maintenance/status-badge"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { formatCurrency, formatDate, formatDateTime } from "@/lib/formatters"
import { translateCriticality, translatePeriodicity } from "@/lib/presentation"
import { PageProps } from "@/types"
import { Equipment } from "@/types/domain"

type EquipmentPlan = {
  id: number
  name: string
  periodicity: string
  next_due_at: string | null
  is_active: boolean
}

type EquipmentOrder = {
  id: number
  order_number?: string | null
  title?: string | null
  status: "open" | "scheduled" | "pending" | "in_progress" | "waiting_part" | "paused" | "completed" | "canceled" | "overdue" | "reopened"
  scheduled_at: string
  completed_at: string | null
  total_cost?: number | null
}

type Props = PageProps<{
  equipment: Equipment & {
    maintenance_plans?: EquipmentPlan[]
    maintenance_orders?: EquipmentOrder[]
  }
  canManageEquipment: boolean
  canUploadAttachment: boolean
}>

const copy = {
  edit: "Editar",
  summary: "Resumo",
  activePlans: "Planos vinculados",
  latestOrders: "Últimas ordens",
  attachments: "Anexos do equipamento",
  noPlans: "Nenhum plano vinculado.",
  noOrders: "Nenhuma ordem registrada para este equipamento.",
  noNextDate: "Sem próxima data",
  active: "Ativo",
  paused: "Pausado",
  status: "Status",
  category: "Categoria",
  criticality: "Criticidade",
  responsible: "Respons00e1vel",
  location: "Local",
  sector: "Setor",
  brandModel: "Marca / modelo",
  serial: "Série",
  warranty: "Garantia",
  costCenter: "Centro de custo",
  usageHours: "Horas de uso",
  noAttachments: "Nenhum anexo vinculado a este equipamento.",
} as const

export default function EquipmentShow({ equipment, canManageEquipment, canUploadAttachment }: Props) {
  return (
    <AuthenticatedLayout>
      <Head title={`Equipamento ${equipment.name}`} />

      <PageHeader
        title={equipment.name}
        description={`Código ${equipment.code}`}
        action={canManageEquipment ? <ActionLink href={route("equipments.edit", equipment.id)}>{copy.edit}</ActionLink> : undefined}
      />

      <div className="grid gap-6 xl:grid-cols-[1.1fr,1.1fr,0.8fr]">
        <Card className="rounded-3xl border-border/80 shadow-sm">
          <CardHeader>
            <CardTitle>{copy.summary}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3 text-sm">
            <Info label={copy.status}><StatusBadge status={equipment.status} /></Info>
            <Info label={copy.category}>{equipment.category?.name ?? "-"}</Info>
            <Info label={copy.criticality}>
              <MetaBadge tone={criticalityTone(equipment.criticality_level)}>{translateCriticality(equipment.criticality_level)}</MetaBadge>
            </Info>
            <Info label={copy.responsible}>{equipment.responsible?.name ?? "-"}</Info>
            <Info label={copy.location}>{equipment.location ?? "-"}</Info>
            <Info label={copy.sector}>{equipment.sector ?? "-"}</Info>
            <Info label={copy.brandModel}>{[equipment.brand, equipment.model].filter(Boolean).join(" / ") || "-"}</Info>
            <Info label={copy.serial}>{equipment.serial_number ?? "-"}</Info>
            <Info label={copy.warranty}>{formatDate(equipment.warranty_end_date)}</Info>
            <Info label={copy.costCenter}>{equipment.cost_center ?? "-"}</Info>
            <Info label={copy.usageHours}>{String(equipment.total_usage_hours)}</Info>
          </CardContent>
        </Card>

        <Card className="rounded-3xl border-border/80 shadow-sm">
          <CardHeader>
            <CardTitle>{copy.activePlans}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3">
            {equipment.maintenance_plans?.length ? (
              equipment.maintenance_plans.map((plan) => (
                <article key={plan.id} className="rounded-2xl border border-border p-4">
                  <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                      <p className="font-semibold text-foreground">{plan.name}</p>
                      <p className="mt-1 text-sm text-muted-foreground">
                        {plan.next_due_at ? formatDateTime(plan.next_due_at) : copy.noNextDate}
                      </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                      <MetaBadge tone="info">{translatePeriodicity(plan.periodicity)}</MetaBadge>
                      <MetaBadge tone={plan.is_active ? "success" : "neutral"}>{plan.is_active ? copy.active : copy.paused}</MetaBadge>
                    </div>
                  </div>
                </article>
              ))
            ) : (
              <p className="text-sm text-muted-foreground">{copy.noPlans}</p>
            )}
          </CardContent>
        </Card>

        <div className="xl:row-span-2">
          <AttachmentPanel
            title={copy.attachments}
            uploadUrl={route("equipments.attachments.store", equipment.id)}
            attachments={equipment.maintenance_attachments}
            emptyMessage={copy.noAttachments}
            canUpload={canUploadAttachment}
          />
        </div>

        <Card className="rounded-3xl border-border/80 shadow-sm xl:col-span-2">
          <CardHeader>
            <CardTitle>{copy.latestOrders}</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-3">
            {equipment.maintenance_orders?.length ? (
              equipment.maintenance_orders.map((order) => (
                <div key={order.id} className="flex flex-col gap-4 rounded-2xl border border-border p-4 xl:flex-row xl:items-center xl:justify-between">
                  <div>
                    <p className="font-semibold text-foreground">{order.order_number ?? `#${order.id}`} • {order.title ?? "Ordem operacional"}</p>
                    <p className="mt-1 text-sm text-muted-foreground">{formatDateTime(order.scheduled_at)}</p>
                  </div>
                  <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap xl:items-center">
                    <StatusBadge status={order.status} />
                    <MetaBadge tone="violet">{formatCurrency(order.total_cost ?? 0)}</MetaBadge>
                    <ActionLink href={route("maintenance-orders.show", order.id)} size="sm">Abrir ordem</ActionLink>
                  </div>
                </div>
              ))
            ) : (
              <p className="text-sm text-muted-foreground">{copy.noOrders}</p>
            )}
          </CardContent>
        </Card>
      </div>
    </AuthenticatedLayout>
  )
}

function Info({ label, children }: { label: string; children: ReactNode }) {
  return (
    <div className="flex items-start justify-between gap-4 border-b border-border pb-3 last:border-b-0 last:pb-0">
      <span className="text-muted-foreground">{label}</span>
      <span className="text-right font-medium text-foreground">{children}</span>
    </div>
  )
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
