import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head, router, usePage } from "@inertiajs/react"
import { ReactNode, useMemo, useState } from "react"

import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { AttachmentPanel } from "@/Components/maintenance/attachment-panel"
import { PageHeader } from "@/Components/layout/page-header"
import { StatusBadge } from "@/Components/maintenance/status-badge"
import { Alert, AlertDescription, AlertTitle } from "@/Components/ui/alert"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { Checkbox } from "@/Components/ui/checkbox"
import { Input } from "@/Components/ui/input"
import { Label } from "@/Components/ui/label"
import { Textarea } from "@/Components/ui/textarea"
import { controlClassName } from "@/lib/form-styles"
import { formatCurrency, formatDateTime } from "@/lib/formatters"
import { translateMaintenanceType, translatePriority } from "@/lib/presentation"
import { PageProps } from "@/types"
import { MaintenanceOrder, Part } from "@/types/domain"

type ChecklistState = {
  id?: number
  item: string
  input_type?: string
  is_required: boolean
  is_checked: boolean
  notes?: string | null
}

type Props = PageProps<{
  order: MaintenanceOrder
  parts: Part[]
  users: Array<{ id: number; name: string }>
  conflicts: MaintenanceOrder[]
  canManageOrder: boolean
  canUploadAttachment: boolean
  sla: {
    response_breached: boolean
    resolution_breached: boolean
  }
}>

const copy = {
  noEquipment: "Sem equipamento",
  checklistTitle: "Checklist de execução",
  checklistEmptyTitle: "Checklist vazio",
  checklistEmptyDescription: "Adicione itens na edição da ordem para exigir confirmação na conclusão.",
  required: "Obrigatório",
  photoRequired: "Foto obrigatória",
  summaryTitle: "Resumo da ordem",
  status: "Status",
  priority: "Prioridade",
  type: "Tipo",
  totalCost: "Custo total",
  notes: "Observa00e700f5es da execução",
  pendingChecklist: "Existem itens obrigatórios pendentes.",
  pendingPhoto: "Envie ao menos uma imagem para cada item obrigatório que exige foto antes de concluir a ordem.",
  startExecution: "Iniciar execução",
  completeOrder: "Concluir ordem",
  waitPart: "Aguardar peça",
  reopenOrder: "Reabrir ordem",
  partsTitle: "Peças utilizadas",
  noParts: "Nenhuma peça registrada.",
  addPart: "Adicionar peça à ordem",
  selectPart: "Selecione uma peça",
  registerPart: "Registrar peça",
  attachmentsTitle: "Anexos e evidências",
  noAttachments: "Nenhum anexo registrado nesta ordem.",
  historyTitle: "Linha do tempo",
  noHistory: "Nenhum evento registrado ainda.",
  scheduledAt: "Programada para",
  assignedTo: "Respons00e1vel",
  plan: "Plano",
  costCenter: "Centro de custo",
  slaTitle: "SLA operacional",
  responseDeadline: "Prazo de resposta",
  resolutionDeadline: "Prazo de resolução",
  firstResponse: "Primeira resposta",
  responseBreached: "Resposta estourada",
  resolutionBreached: "Resolução estourada",
  withinSla: "Dentro do SLA",
  rescheduleTitle: "Reagendar ordem",
  rescheduleReason: "Motivo do reagendamento",
  rescheduleButton: "Salvar novo agendamento",
  estimatedDuration: "Duração estimada (min)",
  conflictsTitle: "Conflitos de agenda",
  conflictsDescription: "Há sobreposição com outras ordens atribuídas ao mesmo técnico.",
  noConflicts: "Nenhum conflito detectado para o horário atual.",
  consultationMode: "Esta ordem está em modo de consulta para o seu perfil.",
  editOrder: "Editar ordem",
} as const

export default function MaintenanceOrderShow({ order, parts, users, conflicts, canManageOrder, canUploadAttachment, sla }: Props) {
  const { errors } = usePage<PageProps>().props
  const [processing, setProcessing] = useState(false)
  const [notes, setNotes] = useState(order.observations ?? "")
  const [selectedPartId, setSelectedPartId] = useState("")
  const [partQuantity, setPartQuantity] = useState("1")
  const [rescheduleAt, setRescheduleAt] = useState(toLocalInputValue(order.scheduled_at))
  const [rescheduleAssignedUserId, setRescheduleAssignedUserId] = useState(order.assigned_user_id ? String(order.assigned_user_id) : "")
  const [rescheduleDuration, setRescheduleDuration] = useState(order.estimated_duration_minutes ? String(order.estimated_duration_minutes) : "60")
  const [rescheduleReason, setRescheduleReason] = useState("")
  const [checklist, setChecklist] = useState<ChecklistState[]>(
    (order.checklist_items ?? []).map((item) => ({
      id: item.id,
      item: item.item ?? item.title ?? "",
      input_type: item.input_type ?? "checkbox",
      is_required: item.is_required,
      is_checked: item.is_checked ?? false,
      notes: item.notes ?? null,
    })),
  )

  const pendingRequired = checklist.some((item) => item.is_required && !item.is_checked)
  const requiredPhotoCount = checklist.filter((item) => item.is_required && item.input_type === "photo_required").length
  const attachedImageCount = (order.attachments ?? []).filter((attachment) => attachment.type === "image").length
  const missingRequiredPhotos = requiredPhotoCount > 0 && attachedImageCount < requiredPhotoCount

  const headerDescription = useMemo(() => {
    const equipmentName = order.equipment?.name ?? copy.noEquipment
    return `${equipmentName} • ${copy.scheduledAt.toLowerCase()} ${formatDateTime(order.scheduled_at)}`
  }, [order.equipment?.name, order.scheduled_at])

  const updateStatus = (status: "in_progress" | "completed" | "reopened" | "waiting_part") => {
    router.patch(
      route("maintenance-orders.update-status", order.id),
      { status, observations: notes || null, checklist_items: checklist },
      {
        onStart: () => setProcessing(true),
        onFinish: () => setProcessing(false),
      },
    )
  }

  const registerPart = () => {
    if (!selectedPartId) return

    router.post(
      route("maintenance-orders.parts.store", order.id),
      { part_id: Number(selectedPartId), quantity: Number(partQuantity) },
      { onStart: () => setProcessing(true), onFinish: () => setProcessing(false) },
    )
  }

  const rescheduleOrder = () => {
    router.patch(
      route("maintenance-orders.reschedule", order.id),
      {
        assigned_user_id: rescheduleAssignedUserId ? Number(rescheduleAssignedUserId) : null,
        scheduled_at: rescheduleAt,
        estimated_duration_minutes: Number(rescheduleDuration || 60),
        reason: rescheduleReason || null,
      },
      {
        onStart: () => setProcessing(true),
        onFinish: () => setProcessing(false),
      },
    )
  }

  return (
    <AuthenticatedLayout>
      <Head title={order.order_number ?? `Ordem #${order.id}`} />

      <PageHeader
        title={order.order_number ?? `Ordem #${order.id}`}
        description={headerDescription}
        action={canManageOrder ? <ActionLink href={route("maintenance-orders.edit", order.id)}>{copy.editOrder}</ActionLink> : undefined}
      />

      <div className="grid gap-6 xl:grid-cols-[1.25fr,0.95fr]">
        <div className="space-y-6">
          <Card className="rounded-3xl border-border/80 shadow-sm">
            <CardHeader>
              <CardTitle>{copy.checklistTitle}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
              {checklist.length === 0 ? (
                <Alert>
                  <AlertTitle>{copy.checklistEmptyTitle}</AlertTitle>
                  <AlertDescription>{copy.checklistEmptyDescription}</AlertDescription>
                </Alert>
              ) : (
                checklist.map((item, index) => (
                  <div key={item.id ?? `${item.item}-${index}`} className="rounded-2xl border border-border p-4">
                    <div className="flex items-start gap-3">
                      <Checkbox
                        checked={item.is_checked}
                        disabled={!canManageOrder}
                        onCheckedChange={(checked) =>
                          setChecklist((previous) =>
                            previous.map((entry, entryIndex) =>
                              entryIndex === index ? { ...entry, is_checked: Boolean(checked) } : entry,
                            ),
                          )
                        }
                      />
                      <div className="flex-1">
                        <p className="text-sm font-semibold text-foreground">{item.item}</p>
                        <div className="mt-2 flex flex-wrap gap-2">
                          {item.is_required ? <MetaBadge tone="warning">{copy.required}</MetaBadge> : null}
                          {item.input_type === "photo_required" ? <MetaBadge tone="info">{copy.photoRequired}</MetaBadge> : null}
                        </div>
                      </div>
                    </div>
                  </div>
                ))
              )}
            </CardContent>
          </Card>

          <AttachmentPanel
            title={copy.attachmentsTitle}
            uploadUrl={route("maintenance-orders.attachments.store", order.id)}
            attachments={order.attachments}
            emptyMessage={copy.noAttachments}
            hint="Anexe fotos, laudos e evidências da execução. Itens com foto obrigatória exigem uma imagem para cada evidência obrigatória."
            canUpload={canUploadAttachment}
          />

          <Card className="rounded-3xl border-border/80 shadow-sm">
            <CardHeader>
              <CardTitle>{copy.historyTitle}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
              {(order.histories ?? []).length === 0 ? (
                <p className="text-sm text-muted-foreground">{copy.noHistory}</p>
              ) : (
                order.histories?.map((history) => (
                  <div key={history.id} className="rounded-2xl border border-border p-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                      <p className="font-semibold text-foreground">{history.description}</p>
                      <span className="text-xs text-muted-foreground">{formatDateTime(history.created_at)}</span>
                    </div>
                    {history.user?.name ? <p className="mt-1 text-sm text-muted-foreground">{history.user.name}</p> : null}
                  </div>
                ))
              )}
            </CardContent>
          </Card>
        </div>

        <div className="space-y-6">
          <Card className="rounded-3xl border-border/80 shadow-sm">
            <CardHeader>
              <CardTitle>{copy.summaryTitle}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
              <SummaryRow label={copy.status} value={<StatusBadge status={order.status} />} />
              <SummaryRow label={copy.priority} value={order.priority ? <MetaBadge tone={priorityTone(order.priority)}>{translatePriority(order.priority)}</MetaBadge> : "-"} />
              <SummaryRow label={copy.type} value={order.maintenance_type ? translateMaintenanceType(order.maintenance_type) : "-"} />
              <SummaryRow label={copy.assignedTo} value={order.assigned_user?.name ?? "-"} />
              <SummaryRow label={copy.plan} value={order.plan?.name ?? "-"} />
              <SummaryRow label={copy.costCenter} value={order.cost_center ?? "-"} />
              <SummaryRow label={copy.totalCost} value={formatCurrency(order.total_cost ?? 0)} />

              {canManageOrder ? (
                <>
                  <div className="space-y-2">
                    <Label>{copy.notes}</Label>
                    <Textarea value={notes} onChange={(event) => setNotes(event.target.value)} className="min-h-[120px] rounded-2xl" />
                  </div>

                  {pendingRequired ? <p className="text-xs text-rose-600">{copy.pendingChecklist}</p> : null}
                  {missingRequiredPhotos ? <p className="text-xs text-amber-600">{copy.pendingPhoto}</p> : null}
                  {typeof errors.checklist === "string" ? <p className="text-xs text-rose-600">{errors.checklist}</p> : null}
                  {typeof errors.attachments === "string" ? <p className="text-xs text-rose-600">{errors.attachments}</p> : null}

                  <div className="grid gap-2 sm:grid-cols-2">
                    <Button type="button" variant="outline" disabled={processing} onClick={() => updateStatus("in_progress")}>
                      {copy.startExecution}
                    </Button>
                    <Button type="button" disabled={processing || pendingRequired || missingRequiredPhotos} onClick={() => updateStatus("completed")}>
                      {copy.completeOrder}
                    </Button>
                    <Button type="button" variant="outline" disabled={processing} onClick={() => updateStatus("waiting_part")}>
                      {copy.waitPart}
                    </Button>
                    <Button type="button" variant="outline" disabled={processing} onClick={() => updateStatus("reopened")}>
                      {copy.reopenOrder}
                    </Button>
                  </div>
                </>
              ) : (
                <p className="text-sm text-muted-foreground">{copy.consultationMode}</p>
              )}
            </CardContent>
          </Card>

          <Card className="rounded-3xl border-border/80 shadow-sm">
            <CardHeader>
              <CardTitle>{copy.slaTitle}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
              <SummaryRow label={copy.responseDeadline} value={formatDateTime(order.sla_response_deadline_at)} />
              <SummaryRow label={copy.resolutionDeadline} value={formatDateTime(order.sla_resolution_deadline_at)} />
              <SummaryRow label={copy.firstResponse} value={formatDateTime(order.first_response_at)} />

              <div className="flex flex-wrap gap-2">
                {sla.response_breached ? <MetaBadge tone="danger">{copy.responseBreached}</MetaBadge> : null}
                {sla.resolution_breached ? <MetaBadge tone="danger">{copy.resolutionBreached}</MetaBadge> : null}
                {!sla.response_breached && !sla.resolution_breached ? <MetaBadge tone="success">{copy.withinSla}</MetaBadge> : null}
              </div>
            </CardContent>
          </Card>

          <Card className="rounded-3xl border-border/80 shadow-sm">
            <CardHeader>
              <CardTitle>{copy.rescheduleTitle}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
              {canManageOrder ? (
                <>
                  <div className="space-y-2">
                    <Label htmlFor="assigned_user_id">{copy.assignedTo}</Label>
                    <select id="assigned_user_id" value={rescheduleAssignedUserId} onChange={(event) => setRescheduleAssignedUserId(event.target.value)} className={controlClassName}>
                      <option value="">Não atribuído</option>
                      {users.map((user) => (
                        <option key={user.id} value={user.id}>{user.name}</option>
                      ))}
                    </select>
                    {typeof errors.assigned_user_id === "string" ? <p className="text-xs text-rose-600">{errors.assigned_user_id}</p> : null}
                  </div>

                  <div className="space-y-2">
                    <Label htmlFor="scheduled_at">{copy.scheduledAt}</Label>
                    <Input id="scheduled_at" type="datetime-local" value={rescheduleAt} onChange={(event) => setRescheduleAt(event.target.value)} />
                    {typeof errors.scheduled_at === "string" ? <p className="text-xs text-rose-600">{errors.scheduled_at}</p> : null}
                  </div>

                  <div className="space-y-2">
                    <Label htmlFor="estimated_duration_minutes">{copy.estimatedDuration}</Label>
                    <Input id="estimated_duration_minutes" type="number" min={1} value={rescheduleDuration} onChange={(event) => setRescheduleDuration(event.target.value)} />
                    {typeof errors.estimated_duration_minutes === "string" ? <p className="text-xs text-rose-600">{errors.estimated_duration_minutes}</p> : null}
                  </div>

                  <div className="space-y-2">
                    <Label htmlFor="reason">{copy.rescheduleReason}</Label>
                    <Textarea id="reason" rows={3} value={rescheduleReason} onChange={(event) => setRescheduleReason(event.target.value)} className="rounded-2xl" />
                    {typeof errors.reason === "string" ? <p className="text-xs text-rose-600">{errors.reason}</p> : null}
                  </div>

                  <Button type="button" disabled={processing} onClick={rescheduleOrder} className="w-full">
                    {copy.rescheduleButton}
                  </Button>
                </>
              ) : (
                <p className="text-sm text-muted-foreground">{copy.consultationMode}</p>
              )}
            </CardContent>
          </Card>

          <Card className="rounded-3xl border-border/80 shadow-sm">
            <CardHeader>
              <CardTitle>{copy.conflictsTitle}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
              {conflicts.length === 0 ? (
                <p className="text-sm text-muted-foreground">{copy.noConflicts}</p>
              ) : (
                <>
                  <p className="text-sm text-muted-foreground">{copy.conflictsDescription}</p>
                  {conflicts.map((conflict) => (
                    <ActionLink key={conflict.id} href={route("maintenance-orders.show", conflict.id)} variant="ghost" className="block h-auto rounded-2xl border border-border p-4 text-left">
                      <p className="font-semibold text-foreground">{conflict.order_number ?? `#${conflict.id}`}</p>
                      <p className="text-sm text-muted-foreground">{conflict.equipment?.name ?? copy.noEquipment}</p>
                      <p className="mt-1 text-xs text-muted-foreground">{formatDateTime(conflict.scheduled_at)}</p>
                    </ActionLink>
                  ))}
                </>
              )}
            </CardContent>
          </Card>

          <Card className="rounded-3xl border-border/80 shadow-sm">
            <CardHeader>
              <CardTitle>{copy.partsTitle}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
              {(order.parts ?? []).length === 0 ? (
                <p className="text-sm text-muted-foreground">{copy.noParts}</p>
              ) : (
                <div className="space-y-2">
                  {order.parts?.map((partLine) => (
                    <div key={partLine.id} className="rounded-2xl border border-border p-4 text-sm">
                      <p className="font-semibold text-foreground">{partLine.part?.name ?? "Peça"}</p>
                      <p className="text-muted-foreground">
                        {partLine.quantity} x {formatCurrency(partLine.unit_cost)} = {formatCurrency(partLine.total_cost)}
                      </p>
                    </div>
                  ))}
                </div>
              )}

              {canManageOrder ? (
                <div className="space-y-3 rounded-2xl border border-border p-4">
                  <Label>{copy.addPart}</Label>
                  <select value={selectedPartId} onChange={(event) => setSelectedPartId(event.target.value)} className={controlClassName}>
                    <option value="">{copy.selectPart}</option>
                    {parts.map((part) => (
                      <option key={part.id} value={part.id}>{part.name} • estoque {part.current_stock}</option>
                    ))}
                  </select>
                  <Input type="number" min={1} step="0.01" value={partQuantity} onChange={(event) => setPartQuantity(event.target.value)} />
                  <Button type="button" disabled={processing} onClick={registerPart} className="w-full">
                    {copy.registerPart}
                  </Button>
                </div>
              ) : null}
            </CardContent>
          </Card>
        </div>
      </div>
    </AuthenticatedLayout>
  )
}

function SummaryRow({ label, value }: { label: string; value: ReactNode }) {
  return (
    <div className="flex items-start justify-between gap-4 text-sm">
      <span className="text-muted-foreground">{label}</span>
      <div className="text-right font-medium text-foreground">{value}</div>
    </div>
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

function toLocalInputValue(value: string) {
  const date = new Date(value)
  const offset = date.getTimezoneOffset()
  const local = new Date(date.getTime() - offset * 60_000)

  return local.toISOString().slice(0, 16)
}
