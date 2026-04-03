import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { PageHeader } from "@/Components/layout/page-header"
import { StatusBadge } from "@/Components/maintenance/status-badge"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/Components/ui/dialog"
import { Input } from "@/Components/ui/input"
import { Label } from "@/Components/ui/label"
import { Textarea } from "@/Components/ui/textarea"
import { formatDate, formatTime } from "@/lib/formatters"
import { cn } from "@/lib/utils"
import { PageProps } from "@/types"
import { MaintenanceOrder, Option } from "@/types/domain"
import { Head, router } from "@inertiajs/react"
import { AlertCircle, CalendarClock, LayoutGrid, Rows3, MoveHorizontal } from "lucide-react"
import { FormEvent, useMemo, useState } from "react"

type ViewMode = "week" | "month"

type Props = PageProps<{
  range: { start: string; end: string; offset: number; mode: ViewMode }
  orders: MaintenanceOrder[]
  technicians: Option[]
  highlightStatuses: string[]
  conflicts: Array<{ order_id: number; conflict_ids: number[] }>
  canManageOrders: boolean
}>

type PendingMove = {
  order: MaintenanceOrder
  slotDate: string
  slotTime: string
}

const copy = {
  title: "Calendário operacional",
  previousWeek: "Semana anterior",
  nextWeek: "Próxima semana",
  previousMonth: "Mês anterior",
  nextMonth: "Próximo mês",
  weekView: "Visão semanal",
  monthView: "Visão mensal",
  noOrders: "Sem ordens programadas neste período.",
  noEquipment: "Sem equipamento",
  noTechnician: "Sem responsável",
  conflictTitle: "Conflitos de agenda encontrados",
  conflictDescription:
    "Ordens com sobreposição aparecem destacadas. Você pode arrastar o card para outro horário ou outro dia e confirmar o reagendamento sem sair da agenda.",
  openOrder: "Abrir ordem",
  dragHint: "Arraste os cards para reagendar direto no calendário.",
  weekDropHint: "Solte aqui para reagendar",
  monthDropHint: "Solte aqui",
  dialogTitle: "Confirmar reagendamento",
  dialogFallback: "Defina os dados do novo agendamento.",
  technicianLabel: "Respons00e1vel",
  durationLabel: "Duração estimada",
  reasonLabel: "Motivo do reagendamento",
  cancel: "Cancelar",
  save: "Salvar reagendamento",
  saving: "Salvando...",
  keepAssignee: "Manter responsável atual",
  weekGridTitle: "Agenda semanal com drag-and-drop",
  monthGridTitle: "Calendário mensal com drag-and-drop",
  emptyState: "Nenhuma ordem programada para o período selecionado.",
  conflicts: "Conflitos",
  overdue: "Atrasadas",
  inProgress: "Em execução",
  waitingPart: "Aguardando peça",
  ordersInPeriod: "Ordens no período",
} as const

const slotIntervalMinutes = 30
const slotTimes = buildSlotTimes("06:00", "20:00", slotIntervalMinutes)
const weekdayLabels = ["Seg", "Ter", "Qua", "Qui", "Sex", "Sáb", "Dom"]

export default function CalendarIndex({
  range,
  orders,
  technicians,
  highlightStatuses,
  conflicts,
  canManageOrders,
}: Props) {
  const viewMode = range.mode
  const [draggingOrderId, setDraggingOrderId] = useState<number | null>(null)
  const [hoverSlotKey, setHoverSlotKey] = useState<string | null>(null)
  const [pendingMove, setPendingMove] = useState<PendingMove | null>(null)
  const [submitting, setSubmitting] = useState(false)
  const [formState, setFormState] = useState({
    assigned_user_id: "",
    estimated_duration_minutes: "60",
    reason: "Reagendamento pelo calendário operacional.",
  })
  const [formError, setFormError] = useState<string | null>(null)

  const weekDates = useMemo(() => eachDay(range.start, range.end), [range.end, range.start])
  const monthDates = useMemo(() => buildMonthGrid(range.start, range.end), [range.end, range.start])
  const conflictMap = useMemo(() => new Map(conflicts.map((entry) => [entry.order_id, entry.conflict_ids])), [conflicts])
  const conflictOrders = orders.filter((order) => (conflictMap.get(order.id) ?? []).length > 0)

  const description =
    viewMode === "month"
      ? monthDescription(range.start)
      : `Semana de ${formatDate(range.start)} até ${formatDate(range.end)}.`

  const groupedBySlot = useMemo(() => {
    return orders.reduce<Record<string, MaintenanceOrder[]>>((accumulator, order) => {
      const slotKey = toSlotKey(order.scheduled_at, slotIntervalMinutes)
      accumulator[slotKey] = accumulator[slotKey] ? [...accumulator[slotKey], order] : [order]
      return accumulator
    }, {})
  }, [orders])

  const groupedByDate = useMemo(() => {
    return orders.reduce<Record<string, MaintenanceOrder[]>>((accumulator, order) => {
      const dateKey = toDateKey(order.scheduled_at)
      accumulator[dateKey] = accumulator[dateKey] ? [...accumulator[dateKey], order] : [order]
      return accumulator
    }, {})
  }, [orders])

  const openRescheduleDialog = (order: MaintenanceOrder, slotDate: string, slotTime: string) => {
    setPendingMove({ order, slotDate, slotTime })
    setFormState({
      assigned_user_id: order.assigned_user_id ? String(order.assigned_user_id) : "",
      estimated_duration_minutes: String(order.estimated_duration_minutes ?? 60),
      reason: "Reagendamento pelo calendário operacional.",
    })
    setFormError(null)
  }

  const handleDrop = (slotDate: string, slotTime?: string) => {
    if (!canManageOrders || draggingOrderId === null) {
      return
    }

    const order = orders.find((item) => item.id === draggingOrderId)

    setHoverSlotKey(null)
    setDraggingOrderId(null)

    if (!order) {
      return
    }

    openRescheduleDialog(order, slotDate, slotTime ?? extractTime(order.scheduled_at))
  }

  const closeDialog = () => {
    if (submitting) {
      return
    }

    setPendingMove(null)
    setFormError(null)
  }

  const submitMove = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()

    if (!pendingMove) {
      return
    }

    setSubmitting(true)
    setFormError(null)

    router.patch(
      route("maintenance-orders.reschedule", {
        maintenance_order: pendingMove.order.id,
        return_to: "calendar",
        offset: range.offset,
        mode: viewMode,
      }),
      {
        assigned_user_id: formState.assigned_user_id || pendingMove.order.assigned_user_id || undefined,
        scheduled_at: `${pendingMove.slotDate} ${pendingMove.slotTime}:00`,
        estimated_duration_minutes: Number(
          formState.estimated_duration_minutes || pendingMove.order.estimated_duration_minutes || 60,
        ),
        reason: formState.reason || undefined,
      },
      {
        preserveScroll: true,
        onError: (errors) => {
          setFormError(
            errors.scheduled_at ??
              errors.assigned_user_id ??
              errors.estimated_duration_minutes ??
              "Não foi possível reagendar esta ordem.",
          )
        },
        onSuccess: () => {
          setPendingMove(null)
        },
        onFinish: () => {
          setSubmitting(false)
        },
      },
    )
  }

  const changeRange = (offset: number) => {
    router.get(
      route("calendar.index"),
      { mode: viewMode, offset },
      { preserveScroll: true, preserveState: true },
    )
  }

  const changeMode = (mode: ViewMode) => {
    router.get(
      route("calendar.index"),
      { mode, offset: 0 },
      { preserveScroll: true, preserveState: true },
    )
  }

  return (
    <AuthenticatedLayout>
      <Head title={copy.title} />

      <PageHeader
        title={copy.title}
        description={description}
        action={
          <div className="flex flex-wrap items-center gap-2">
            <div className="flex rounded-2xl border border-border/80 bg-card/70 p-1 shadow-sm">
              <Button
                type="button"
                variant={viewMode === "week" ? "default" : "ghost"}
                size="sm"
                onClick={() => changeMode("week")}
                className="rounded-xl"
              >
                <Rows3 className="mr-2 size-4" />
                {copy.weekView}
              </Button>
              <Button
                type="button"
                variant={viewMode === "month" ? "default" : "ghost"}
                size="sm"
                onClick={() => changeMode("month")}
                className="rounded-xl"
              >
                <LayoutGrid className="mr-2 size-4" />
                {copy.monthView}
              </Button>
            </div>

            <Button type="button" variant="outline" onClick={() => changeRange(range.offset - 1)}>
              {viewMode === "month" ? copy.previousMonth : copy.previousWeek}
            </Button>
            <Button type="button" variant="outline" onClick={() => changeRange(range.offset + 1)}>
              {viewMode === "month" ? copy.nextMonth : copy.nextWeek}
            </Button>
          </div>
        }
      >
        {canManageOrders ? (
          <div className="flex items-center gap-2 rounded-2xl border border-border/80 bg-card/70 px-4 py-3 text-sm text-muted-foreground">
            <MoveHorizontal className="size-4 text-primary" />
            <span>{copy.dragHint}</span>
          </div>
        ) : null}
      </PageHeader>

      <div className="mb-6 grid gap-4 md:grid-cols-3 xl:grid-cols-5">
        <Metric title={copy.ordersInPeriod} value={orders.length} tone="info" />
        <Metric title={copy.conflicts} value={conflictOrders.length} tone={conflictOrders.length > 0 ? "danger" : "success"} />
        <Metric title={copy.overdue} value={orders.filter((order) => order.status === "overdue").length} tone="danger" />
        <Metric title={copy.inProgress} value={orders.filter((order) => order.status === "in_progress").length} tone="info" />
        <Metric title={copy.waitingPart} value={orders.filter((order) => order.status === "waiting_part").length} tone="warning" />
      </div>

      {conflictOrders.length > 0 ? (
        <Card className="mb-6 rounded-3xl border-amber-300 bg-amber-50/70 shadow-sm dark:border-amber-900 dark:bg-amber-950/30">
          <CardHeader>
            <CardTitle>{copy.conflictTitle}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3">
            <p className="text-sm text-muted-foreground">{copy.conflictDescription}</p>
            <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
              {conflictOrders.map((order) => (
                <div key={`conflict-${order.id}`} className="rounded-2xl border border-amber-300 bg-background/90 p-4 dark:border-amber-900">
                  <div className="flex items-center justify-between gap-3">
                    <p className="font-semibold text-foreground">{order.order_number ?? `#${order.id}`}</p>
                    <MetaBadge tone="danger">Conflito</MetaBadge>
                  </div>
                  <p className="mt-2 text-sm text-muted-foreground">{order.equipment?.name ?? copy.noEquipment}</p>
                  <p className="mt-1 text-sm text-muted-foreground">
                    {formatDate(order.scheduled_at)} às {formatTime(order.scheduled_at)}
                  </p>
                  <div className="mt-4 flex gap-2">
                    {canManageOrders ? (
                      <Button
                        type="button"
                        size="sm"
                        variant="secondary"
                        onClick={() => openRescheduleDialog(order, toDateKey(order.scheduled_at), extractTime(order.scheduled_at))}
                      >
                        Reagendar
                      </Button>
                    ) : null}
                    <ActionLink href={route("maintenance-orders.show", order.id)} variant="outline" size="sm">
                      {copy.openOrder}
                    </ActionLink>
                  </div>
                </div>
              ))}
            </div>
          </CardContent>
        </Card>
      ) : null}

      <Card className="overflow-hidden rounded-3xl border-border/80 shadow-sm">
        <CardHeader className="border-b border-border/70">
          <CardTitle>{viewMode === "month" ? copy.monthGridTitle : copy.weekGridTitle}</CardTitle>
        </CardHeader>
        <CardContent className="p-0">
          {viewMode === "month" ? (
            <MonthView
              dates={monthDates}
              currentMonth={range.start}
              groupedByDate={groupedByDate}
              conflictMap={conflictMap}
              highlightStatuses={highlightStatuses}
              canManageOrders={canManageOrders}
              draggingOrderId={draggingOrderId}
              hoverSlotKey={hoverSlotKey}
              onDragStart={setDraggingOrderId}
              onDragEnd={() => {
                setDraggingOrderId(null)
                setHoverSlotKey(null)
              }}
              onHoverChange={setHoverSlotKey}
              onDrop={handleDrop}
              onReschedule={openRescheduleDialog}
            />
          ) : orders.length === 0 ? (
            <EmptyState />
          ) : (
            <WeekView
              dates={weekDates}
              slotTimes={slotTimes}
              groupedBySlot={groupedBySlot}
              conflictMap={conflictMap}
              highlightStatuses={highlightStatuses}
              canManageOrders={canManageOrders}
              draggingOrderId={draggingOrderId}
              hoverSlotKey={hoverSlotKey}
              onDragStart={setDraggingOrderId}
              onDragEnd={() => {
                setDraggingOrderId(null)
                setHoverSlotKey(null)
              }}
              onHoverChange={setHoverSlotKey}
              onDrop={handleDrop}
              onReschedule={openRescheduleDialog}
            />
          )}
        </CardContent>
      </Card>

      <Dialog open={pendingMove !== null} onOpenChange={(open) => !open && closeDialog()}>
        <DialogContent className="max-w-2xl rounded-3xl p-0">
          <form onSubmit={submitMove}>
            <DialogHeader className="px-6 pt-6">
              <DialogTitle>{copy.dialogTitle}</DialogTitle>
              <DialogDescription>
                {pendingMove
                  ? `Você está movendo ${pendingMove.order.order_number ?? `#${pendingMove.order.id}`} para ${formatDate(`${pendingMove.slotDate}T00:00:00`)} às ${pendingMove.slotTime}.`
                  : copy.dialogFallback}
              </DialogDescription>
            </DialogHeader>

            <div className="grid gap-4 px-6 py-5 md:grid-cols-2">
              <InfoBlock label="Ordem" value={pendingMove?.order.order_number ?? "-"} />
              <InfoBlock label="Equipamento" value={pendingMove?.order.equipment?.name ?? copy.noEquipment} />
              <InfoBlock label="Novo dia" value={pendingMove ? formatDate(`${pendingMove.slotDate}T00:00:00`) : "-"} />
              <InfoBlock label="Novo horário" value={pendingMove?.slotTime ?? "-"} />

              <div className="space-y-2">
                <Label htmlFor="assigned_user_id">{copy.technicianLabel}</Label>
                <select
                  id="assigned_user_id"
                  value={formState.assigned_user_id}
                  onChange={(event) => setFormState((current) => ({ ...current, assigned_user_id: event.target.value }))}
                  className="h-11 w-full rounded-2xl border border-input bg-background px-3.5 py-2 text-sm shadow-sm outline-none focus-visible:border-ring focus-visible:ring-4 focus-visible:ring-ring/20"
                >
                  <option value="">{copy.keepAssignee}</option>
                  {technicians.map((technician) => (
                    <option key={technician.id} value={technician.id}>
                      {technician.name}
                    </option>
                  ))}
                </select>
              </div>

              <div className="space-y-2">
                <Label htmlFor="estimated_duration_minutes">{copy.durationLabel}</Label>
                <Input
                  id="estimated_duration_minutes"
                  type="number"
                  min={1}
                  max={1440}
                  value={formState.estimated_duration_minutes}
                  onChange={(event) => setFormState((current) => ({ ...current, estimated_duration_minutes: event.target.value }))}
                />
              </div>

              <div className="space-y-2 md:col-span-2">
                <Label htmlFor="reason">{copy.reasonLabel}</Label>
                <Textarea
                  id="reason"
                  value={formState.reason}
                  onChange={(event) => setFormState((current) => ({ ...current, reason: event.target.value }))}
                />
              </div>

              {formError ? (
                <div className="flex items-start gap-2 rounded-2xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-700 md:col-span-2 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200">
                  <AlertCircle className="mt-0.5 size-4 shrink-0" />
                  <span>{formError}</span>
                </div>
              ) : null}
            </div>

            <DialogFooter className="rounded-b-3xl">
              <Button type="button" variant="outline" disabled={submitting} onClick={closeDialog}>
                {copy.cancel}
              </Button>
              <Button type="submit" disabled={submitting}>
                {submitting ? copy.saving : copy.save}
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </AuthenticatedLayout>
  )
}

type SharedViewProps = {
  conflictMap: Map<number, number[]>
  highlightStatuses: string[]
  canManageOrders: boolean
  draggingOrderId: number | null
  hoverSlotKey: string | null
  onDragStart: (orderId: number) => void
  onDragEnd: () => void
  onHoverChange: (slotKey: string | null) => void
  onDrop: (slotDate: string, slotTime?: string) => void
  onReschedule: (order: MaintenanceOrder, slotDate: string, slotTime: string) => void
}

function WeekView({
  dates,
  slotTimes,
  groupedBySlot,
  conflictMap,
  highlightStatuses,
  canManageOrders,
  draggingOrderId,
  hoverSlotKey,
  onDragStart,
  onDragEnd,
  onHoverChange,
  onDrop,
  onReschedule,
}: SharedViewProps & {
  dates: string[]
  slotTimes: string[]
  groupedBySlot: Record<string, MaintenanceOrder[]>
}) {
  return (
    <div className="overflow-x-auto">
      <div className="grid min-w-[1280px] grid-cols-[92px_repeat(7,minmax(170px,1fr))]">
        <div className="sticky left-0 z-20 border-r border-border/70 bg-background" />
        {dates.map((date) => (
          <DayHeader key={date} date={date} />
        ))}

        {slotTimes.map((time) => (
          <div key={time} className="contents">
            <div className="sticky left-0 z-10 flex min-h-[84px] items-start justify-end border-r border-b border-border/70 bg-background px-3 py-3 text-xs font-semibold text-muted-foreground">
              {time}
            </div>

            {dates.map((date) => {
              const slotKey = `${date} ${time}`
              const slotOrders = groupedBySlot[slotKey] ?? []
              const isHovering = hoverSlotKey === slotKey

              return (
                <div
                  key={slotKey}
                  onDragOver={(event) => {
                    if (!canManageOrders) return
                    event.preventDefault()
                    onHoverChange(slotKey)
                  }}
                  onDragLeave={() => onHoverChange(null)}
                  onDrop={(event) => {
                    if (!canManageOrders) return
                    event.preventDefault()
                    onDrop(date, time)
                  }}
                  className={cn(
                    "min-h-[84px] border-b border-r border-border/70 bg-background px-2 py-2 transition-colors",
                    isHovering && "bg-primary/5 ring-1 ring-inset ring-primary/30",
                  )}
                >
                  <div className="space-y-2">
                    {slotOrders.length === 0 ? (
                      canManageOrders && isHovering ? (
                        <div className="flex min-h-[66px] items-center justify-center rounded-2xl border border-dashed border-primary/40 bg-primary/5 text-center text-xs font-medium text-primary">
                          {copy.weekDropHint}
                        </div>
                      ) : null
                    ) : (
                      slotOrders.map((order) => (
                        <OrderCard
                          key={order.id}
                          order={order}
                          hasConflict={(conflictMap.get(order.id) ?? []).length > 0}
                          highlighted={highlightStatuses.includes(order.status)}
                          canManageOrders={canManageOrders}
                          draggingOrderId={draggingOrderId}
                          onDragStart={onDragStart}
                          onDragEnd={onDragEnd}
                          onReschedule={() => onReschedule(order, date, time)}
                        />
                      ))
                    )}
                  </div>
                </div>
              )
            })}
          </div>
        ))}
      </div>
    </div>
  )
}

function MonthView({
  dates,
  currentMonth,
  groupedByDate,
  conflictMap,
  highlightStatuses,
  canManageOrders,
  draggingOrderId,
  hoverSlotKey,
  onDragStart,
  onDragEnd,
  onHoverChange,
  onDrop,
  onReschedule,
}: SharedViewProps & {
  dates: string[]
  currentMonth: string
  groupedByDate: Record<string, MaintenanceOrder[]>
}) {
  const currentMonthDate = new Date(`${currentMonth}T00:00:00`)
  const currentMonthNumber = currentMonthDate.getMonth()
  const currentYear = currentMonthDate.getFullYear()

  return (
    <div className="overflow-x-auto">
      <div className="grid min-w-[1120px] grid-cols-7 border-t border-border/70">
        {weekdayLabels.map((label) => (
          <div key={label} className="border-r border-border/70 bg-muted/30 px-4 py-3 text-xs font-semibold uppercase tracking-[0.24em] text-muted-foreground last:border-r-0">
            {label}
          </div>
        ))}

        {dates.map((date) => {
          const dayOrders = (groupedByDate[date] ?? []).sort((left, right) => left.scheduled_at.localeCompare(right.scheduled_at))
          const isHovering = hoverSlotKey === date
          const dateValue = new Date(`${date}T00:00:00`)
          const inCurrentMonth = dateValue.getMonth() === currentMonthNumber && dateValue.getFullYear() === currentYear

          return (
            <div
              key={date}
              onDragOver={(event) => {
                if (!canManageOrders) return
                event.preventDefault()
                onHoverChange(date)
              }}
              onDragLeave={() => onHoverChange(null)}
              onDrop={(event) => {
                if (!canManageOrders) return
                event.preventDefault()
                onDrop(date)
              }}
              className={cn(
                "min-h-[220px] border-r border-b border-border/70 px-3 py-3 transition-colors last:border-r-0",
                inCurrentMonth ? "bg-background" : "bg-muted/20",
                isHovering && "bg-primary/5 ring-1 ring-inset ring-primary/30",
              )}
            >
              <div className="flex items-center justify-between gap-2">
                <p className={cn("text-sm font-semibold", inCurrentMonth ? "text-foreground" : "text-muted-foreground")}>
                  {new Date(`${date}T00:00:00`).toLocaleDateString("pt-BR", { day: "2-digit", month: "2-digit" })}
                </p>
                {dayOrders.length > 0 ? <MetaBadge tone="neutral">{dayOrders.length}</MetaBadge> : null}
              </div>

              <div className="mt-3 space-y-2">
                {dayOrders.length === 0 ? (
                  canManageOrders && isHovering ? (
                    <div className="flex min-h-[72px] items-center justify-center rounded-2xl border border-dashed border-primary/40 bg-primary/5 text-center text-xs font-medium text-primary">
                      {copy.monthDropHint}
                    </div>
                  ) : null
                ) : (
                  dayOrders.map((order) => (
                    <OrderCard
                      key={order.id}
                      order={order}
                      compact
                      hasConflict={(conflictMap.get(order.id) ?? []).length > 0}
                      highlighted={highlightStatuses.includes(order.status)}
                      canManageOrders={canManageOrders}
                      draggingOrderId={draggingOrderId}
                      onDragStart={onDragStart}
                      onDragEnd={onDragEnd}
                      onReschedule={() => onReschedule(order, date, extractTime(order.scheduled_at))}
                    />
                  ))
                )}
              </div>
            </div>
          )
        })}
      </div>
    </div>
  )
}

function OrderCard({
  order,
  compact = false,
  hasConflict,
  highlighted,
  canManageOrders,
  draggingOrderId,
  onDragStart,
  onDragEnd,
  onReschedule,
}: {
  order: MaintenanceOrder
  compact?: boolean
  hasConflict: boolean
  highlighted: boolean
  canManageOrders: boolean
  draggingOrderId: number | null
  onDragStart: (orderId: number) => void
  onDragEnd: () => void
  onReschedule: () => void
}) {
  return (
    <div
      draggable={canManageOrders}
      onDragStart={() => onDragStart(order.id)}
      onDragEnd={onDragEnd}
      className={cn(
        "rounded-2xl border p-3 text-left transition",
        highlighted
          ? "border-amber-300 bg-amber-50/60 dark:border-amber-900 dark:bg-amber-950/30"
          : "border-border bg-card/80",
        canManageOrders && "cursor-grab hover:border-primary/40 hover:bg-primary/5 active:cursor-grabbing",
        draggingOrderId === order.id && "opacity-60",
      )}
    >
      <div className="flex items-start justify-between gap-3">
        <div>
          <p className="text-sm font-semibold text-foreground">{order.order_number ?? `#${order.id}`}</p>
          <p className="text-xs text-muted-foreground">{order.equipment?.name ?? copy.noEquipment}</p>
        </div>
        {hasConflict ? <MetaBadge tone="danger">Conflito</MetaBadge> : null}
      </div>

      <div className="mt-3 flex flex-wrap gap-2">
        <StatusBadge status={order.status} />
        <MetaBadge tone="info">{formatTime(order.scheduled_at)}</MetaBadge>
        {!compact ? <MetaBadge tone="neutral">{order.estimated_duration_minutes ?? 60} min</MetaBadge> : null}
      </div>

      <p className="mt-3 text-xs text-muted-foreground">{order.assigned_user?.name ?? copy.noTechnician}</p>

      <div className="mt-3 flex flex-wrap gap-2">
        <ActionLink href={route("maintenance-orders.show", order.id)} variant="outline" size="sm">
          {copy.openOrder}
        </ActionLink>
        {canManageOrders ? (
          <Button type="button" size="sm" variant="ghost" onClick={onReschedule}>
            Reagendar
          </Button>
        ) : null}
      </div>
    </div>
  )
}

function EmptyState() {
  return (
    <div className="flex min-h-[260px] flex-col items-center justify-center gap-3 px-6 py-12 text-center">
      <CalendarClock className="size-8 text-muted-foreground" />
      <div>
        <p className="font-semibold text-foreground">{copy.emptyState}</p>
        <p className="mt-1 text-sm text-muted-foreground">{copy.noOrders}</p>
      </div>
    </div>
  )
}

function DayHeader({ date }: { date: string }) {
  const value = new Date(`${date}T00:00:00`)

  return (
    <div className="border-r border-b border-border/70 bg-background px-3 py-4">
      <p className="text-xs font-semibold uppercase tracking-[0.24em] text-muted-foreground">
        {value.toLocaleDateString("pt-BR", { weekday: "short" })}
      </p>
      <p className="mt-1 text-sm font-semibold text-foreground">
        {value.toLocaleDateString("pt-BR", { day: "2-digit", month: "2-digit" })}
      </p>
    </div>
  )
}

function Metric({
  title,
  value,
  tone = "info",
}: {
  title: string
  value: number
  tone?: "info" | "warning" | "danger" | "success"
}) {
  const toneClass = {
    info: "text-sky-600 dark:text-sky-300",
    warning: "text-amber-600 dark:text-amber-300",
    danger: "text-rose-600 dark:text-rose-300",
    success: "text-emerald-600 dark:text-emerald-300",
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

function InfoBlock({ label, value }: { label: string; value: string }) {
  return (
    <div className="rounded-2xl border border-border/80 bg-card/70 px-4 py-3">
      <p className="text-xs font-semibold uppercase tracking-[0.2em] text-muted-foreground">{label}</p>
      <p className="mt-1 text-sm font-medium text-foreground">{value}</p>
    </div>
  )
}

function monthDescription(start: string) {
  return new Date(`${start}T00:00:00`).toLocaleDateString("pt-BR", {
    month: "long",
    year: "numeric",
  })
}

function eachDay(start: string, end: string) {
  const days: string[] = []
  const current = new Date(`${start}T00:00:00`)
  const finish = new Date(`${end}T00:00:00`)

  while (current <= finish) {
    days.push(formatDateKey(current))
    current.setDate(current.getDate() + 1)
  }

  return days
}

function buildMonthGrid(start: string, end: string) {
  const firstDay = new Date(`${start}T00:00:00`)
  const lastDay = new Date(`${end}T00:00:00`)
  const firstWeekday = (firstDay.getDay() + 6) % 7
  const lastWeekday = (lastDay.getDay() + 6) % 7

  const gridStart = new Date(firstDay)
  gridStart.setDate(gridStart.getDate() - firstWeekday)

  const gridEnd = new Date(lastDay)
  gridEnd.setDate(gridEnd.getDate() + (6 - lastWeekday))

  return eachDay(formatDateKey(gridStart), formatDateKey(gridEnd))
}

function buildSlotTimes(start: string, end: string, intervalMinutes: number) {
  const slots: string[] = []
  const [startHour, startMinute] = start.split(":").map(Number)
  const [endHour, endMinute] = end.split(":").map(Number)
  const current = new Date()
  current.setHours(startHour, startMinute, 0, 0)
  const finish = new Date()
  finish.setHours(endHour, endMinute, 0, 0)

  while (current <= finish) {
    slots.push(current.toTimeString().slice(0, 5))
    current.setMinutes(current.getMinutes() + intervalMinutes)
  }

  return slots
}

function toSlotKey(value: string, intervalMinutes: number) {
  const date = new Date(value)
  const roundedMinutes = Math.floor(date.getMinutes() / intervalMinutes) * intervalMinutes
  date.setMinutes(roundedMinutes, 0, 0)

  const hours = String(date.getHours()).padStart(2, "0")
  const minutes = String(date.getMinutes()).padStart(2, "0")

  return `${formatDateKey(date)} ${hours}:${minutes}`
}

function toDateKey(value: string) {
  return formatDateKey(new Date(value))
}

function extractTime(value: string) {
  const date = new Date(value)
  const hours = String(date.getHours()).padStart(2, "0")
  const minutes = String(date.getMinutes()).padStart(2, "0")

  return `${hours}:${minutes}`
}

function formatDateKey(date: Date) {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, "0")
  const day = String(date.getDate()).padStart(2, "0")

  return `${year}-${month}-${day}`
}
