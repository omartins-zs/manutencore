import {
  AlertCircle,
  CheckCircle2,
  Clock3,
  LoaderCircle,
  PauseCircle,
  RotateCcw,
  Wrench,
  XCircle,
} from "lucide-react"

import { Badge } from "@/Components/ui/badge"
import { cn } from "@/lib/utils"

type StatusType =
  | "open"
  | "scheduled"
  | "pending"
  | "in_progress"
  | "waiting_part"
  | "paused"
  | "completed"
  | "canceled"
  | "overdue"
  | "reopened"
  | "active"
  | "under_maintenance"
  | "inactive"
  | "stopped"
  | "discarded"

const map: Record<StatusType, { label: string; className: string; icon: typeof Clock3 }> = {
  open: {
    label: "Aberta",
    className: "border-slate-300/80 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200",
    icon: Clock3,
  },
  scheduled: {
    label: "Agendada",
    className: "border-sky-300/80 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200",
    icon: Clock3,
  },
  pending: {
    label: "Pendente",
    className: "border-amber-300/80 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200",
    icon: Clock3,
  },
  in_progress: {
    label: "Em execução",
    className: "border-sky-300/80 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200",
    icon: LoaderCircle,
  },
  waiting_part: {
    label: "Aguardando peça",
    className: "border-orange-300/80 bg-orange-50 text-orange-700 dark:border-orange-900 dark:bg-orange-950/40 dark:text-orange-200",
    icon: PauseCircle,
  },
  paused: {
    label: "Pausada",
    className: "border-violet-300/80 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-200",
    icon: PauseCircle,
  },
  completed: {
    label: "Concluída",
    className: "border-emerald-300/80 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200",
    icon: CheckCircle2,
  },
  canceled: {
    label: "Cancelada",
    className: "border-slate-300/80 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200",
    icon: XCircle,
  },
  overdue: {
    label: "Atrasada",
    className: "border-rose-300/80 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200",
    icon: AlertCircle,
  },
  reopened: {
    label: "Reaberta",
    className: "border-violet-300/80 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-200",
    icon: RotateCcw,
  },
  active: {
    label: "Ativo",
    className: "border-emerald-300/80 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200",
    icon: CheckCircle2,
  },
  under_maintenance: {
    label: "Em manutenção",
    className: "border-sky-300/80 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200",
    icon: Wrench,
  },
  inactive: {
    label: "Inativo",
    className: "border-slate-300/80 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200",
    icon: Clock3,
  },
  stopped: {
    label: "Parado",
    className: "border-rose-300/80 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200",
    icon: AlertCircle,
  },
  discarded: {
    label: "Descartado",
    className: "border-slate-300/80 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200",
    icon: XCircle,
  },
}

export function StatusBadge({ status }: { status: StatusType }) {
  const config = map[status]
  const Icon = config.icon

  return (
    <Badge
      variant="outline"
      className={cn("inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-semibold", config.className)}
    >
      <Icon className="size-3.5" />
      {config.label}
    </Badge>
  )
}
