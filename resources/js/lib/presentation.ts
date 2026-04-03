const roleLabels: Record<string, string> = {
  owner: "Proprietário",
  admin: "Administrador",
  technician: "Técnico",
  viewer: "Visualizador",
}

const periodicityLabels: Record<string, string> = {
  daily: "Diária",
  weekly: "Semanal",
  biweekly: "Quinzenal",
  monthly: "Mensal",
  bimonthly: "Bimestral",
  quarterly: "Trimestral",
  semiannual: "Semestral",
  annual: "Anual",
  usage_hours: "Por horas de uso",
}

const priorityLabels: Record<string, string> = {
  low: "Baixa",
  medium: "Média",
  high: "Alta",
  critical: "Crítica",
}

const criticalityLabels: Record<string, string> = {
  low: "Baixa",
  medium: "Média",
  high: "Alta",
  critical: "Crítica",
}

const alertTypeLabels: Record<string, string> = {
  upcoming_maintenance: "Manutenção próxima",
  overdue_maintenance: "Manutenção atrasada",
  equipment_stopped: "Equipamento parado",
  low_stock: "Estoque baixo",
  warranty_expiring: "Garantia próxima do vencimento",
  critical_no_recent_maintenance: "Equipamento crítico sem manutenção recente",
  system: "Sistema",
}

const correctiveStatusLabels: Record<string, string> = {
  new: "Novo",
  triaged: "Triado",
  converted: "Convertido",
  canceled: "Cancelado",
}

const impactLabels: Record<string, string> = {
  low: "Baixo",
  medium: "Médio",
  high: "Alto",
  critical: "Crítico",
}

const movementTypeLabels: Record<string, string> = {
  entry: "Entrada",
  exit: "Saída",
  adjustment: "Ajuste",
  reservation: "Reserva",
}

const maintenanceTypeLabels: Record<string, string> = {
  preventive: "Preventiva",
  corrective: "Corretiva",
  inspection: "Inspeção",
  calibration: "Calibração",
  cleaning: "Limpeza",
  review: "Revisão",
  checklist: "Checklist",
  emergency: "Emergência",
  scheduled_replacement: "Troca programada",
}

const userStatusLabels: Record<string, string> = {
  active: "Ativo",
  inactive: "Inativo",
}

export function translateRole(value?: string | null) {
  return roleLabels[value ?? ""] ?? value ?? "-"
}

export function translatePeriodicity(value?: string | null) {
  return periodicityLabels[value ?? ""] ?? value ?? "-"
}

export function translatePriority(value?: string | null) {
  return priorityLabels[value ?? ""] ?? value ?? "-"
}

export function translateCriticality(value?: string | null) {
  return criticalityLabels[value ?? ""] ?? value ?? "-"
}

export function translateAlertType(value?: string | null) {
  return alertTypeLabels[value ?? ""] ?? value ?? "-"
}

export function translateCorrectiveStatus(value?: string | null) {
  return correctiveStatusLabels[value ?? ""] ?? value ?? "-"
}

export function translateImpact(value?: string | null) {
  return impactLabels[value ?? ""] ?? value ?? "-"
}

export function translateMovementType(value?: string | null) {
  return movementTypeLabels[value ?? ""] ?? value ?? "-"
}

export function translateMaintenanceType(value?: string | null) {
  return maintenanceTypeLabels[value ?? ""] ?? value ?? "-"
}

export function translateUserStatus(value?: string | null) {
  return userStatusLabels[value ?? ""] ?? value ?? "-"
}
