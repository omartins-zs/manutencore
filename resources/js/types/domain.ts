export type Id = number

export interface Paginated<T> {
  data: T[]
  links: Array<{ url: string | null; label: string; active: boolean }>
  meta: {
    current_page: number
    from: number | null
    last_page: number
    path: string
    per_page: number
    to: number | null
    total: number
  }
}

export interface Option {
  id: number
  name: string
  code?: string | null
}

export interface Company {
  id: Id
  name: string
  slug?: string | null
  segment?: string | null
  email?: string
  phone?: string | null
  address?: string | null
  plan_tier: "basic" | "professional" | "enterprise"
  timezone: string
  is_active?: boolean
  settings?: Record<string, unknown> | null
}

export interface AuthUser {
  id: Id
  company_id: Id
  name: string
  email: string
  phone?: string | null
  role: "owner" | "admin" | "technician" | "viewer"
  status: "active" | "inactive"
  last_login_at?: string | null
  assigned_orders_count?: number
  completed_orders_count?: number
  corrective_requests_count?: number
}

export interface EquipmentCategory {
  id: Id
  name: string
  description: string | null
  color?: string | null
  icon?: string | null
  equipments_count?: number
}

export interface Equipment {
  id: Id
  name: string
  code: string
  serial_number?: string | null
  brand?: string | null
  model?: string | null
  location: string | null
  sector?: string | null
  status:
    | "active"
    | "under_maintenance"
    | "inactive"
    | "stopped"
    | "discarded"
  acquisition_date: string | null
  warranty_end_date?: string | null
  criticality_level?: "low" | "medium" | "high" | "critical"
  cost_center?: string | null
  qr_code?: string | null
  total_usage_hours: number
  notes: string | null
  equipment_category_id: Id | null
  responsible_user_id: Id | null
  category?: EquipmentCategory | null
  responsible?: Option | null
  maintenance_orders?: MaintenanceOrder[]
  maintenance_plans?: MaintenancePlan[]
  maintenance_attachments?: MaintenanceAttachment[]
}

export interface ChecklistTemplateItem {
  id?: Id
  title?: string
  item?: string
  description?: string | null
  input_type?: "checkbox" | "text" | "number" | "yes_no" | "photo_required"
  is_required: boolean
  is_checked?: boolean
  response_value?: string | null
  notes?: string | null
  position?: number
}

export interface ChecklistTemplate {
  id: Id
  name: string
  description: string | null
  maintenance_type:
    | "preventive"
    | "corrective"
    | "inspection"
    | "calibration"
    | "cleaning"
    | "review"
    | "checklist"
    | "emergency"
    | "scheduled_replacement"
  is_active: boolean
  items?: ChecklistTemplateItem[]
  items_count?: number
}

export interface MaintenancePlan {
  id: Id
  equipment_id: Id
  responsible_user_id: Id | null
  checklist_template_id?: Id | null
  name: string
  description?: string | null
  maintenance_type?:
    | "preventive"
    | "corrective"
    | "inspection"
    | "calibration"
    | "cleaning"
    | "review"
    | "checklist"
    | "emergency"
    | "scheduled_replacement"
  periodicity:
    | "daily"
    | "weekly"
    | "biweekly"
    | "monthly"
    | "bimonthly"
    | "quarterly"
    | "semiannual"
    | "annual"
    | "usage_hours"
  frequency_interval?: number
  checklist_template: ChecklistTemplateItem[]
  next_due_at: string | null
  last_run_at?: string | null
  starts_at: string | null
  estimated_duration_minutes?: number | null
  priority?: "low" | "medium" | "high" | "critical"
  auto_generate_orders?: boolean
  is_active: boolean
  equipment?: Pick<Equipment, "id" | "name" | "code">
  responsible?: Option | null
  checklist_template_model?: ChecklistTemplate | null
  attachments?: MaintenanceAttachment[]
}

export interface MaintenanceOrder {
  id: Id
  equipment_id: Id
  maintenance_plan_id: Id | null
  corrective_request_id?: Id | null
  assigned_user_id: Id | null
  opened_by_user_id?: Id | null
  closed_by_user_id: Id | null
  order_number?: string | null
  title?: string | null
  description?: string | null
  maintenance_type?:
    | "preventive"
    | "corrective"
    | "inspection"
    | "calibration"
    | "cleaning"
    | "review"
    | "checklist"
    | "emergency"
    | "scheduled_replacement"
  priority?: "low" | "medium" | "high" | "critical"
  status:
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
  scheduled_at: string
  due_at?: string | null
  started_at: string | null
  completed_at: string | null
  estimated_duration_minutes?: number | null
  actual_duration_minutes?: number | null
  downtime_minutes?: number | null
  labor_cost?: number | null
  parts_cost?: number | null
  external_service_cost?: number | null
  total_cost?: number | null
  cost_center?: string | null
  reopened_at: string | null
  observations: string | null
  resolution_summary?: string | null
  sla_response_deadline_at?: string | null
  sla_resolution_deadline_at?: string | null
  first_response_at?: string | null
  equipment?: Pick<Equipment, "id" | "name" | "code" | "location" | "criticality_level">
  plan?: Pick<MaintenancePlan, "id" | "name" | "periodicity"> | null
  assigned_user?: Option | null
  checklist_items?: ChecklistTemplateItem[]
  histories?: MaintenanceHistory[]
  attachments?: MaintenanceAttachment[]
  parts?: MaintenanceOrderPart[]
}

export interface MaintenanceAttachment {
  id: Id
  file_name: string
  original_name?: string | null
  file_path: string
  type: "image" | "document" | "video" | "other"
  mime_type?: string | null
  size_bytes?: number | null
  created_at: string
}

export interface MaintenanceHistory {
  id: Id
  action: string
  description: string
  created_at: string
  user?: Option | null
}

export interface Alert {
  id: Id
  type:
    | "upcoming_maintenance"
    | "overdue_maintenance"
    | "equipment_stopped"
    | "low_stock"
    | "warranty_expiring"
    | "critical_no_recent_maintenance"
    | "system"
  level: "info" | "warning" | "danger" | "success"
  title: string
  message: string
  is_read: boolean
  created_at: string
  maintenance_order_id: Id | null
  equipment_id: Id | null
}

export interface Part {
  id: Id
  name: string
  sku?: string | null
  unit: string
  current_stock: number
  minimum_stock: number
  average_cost?: number | null
  location?: string | null
  is_active: boolean
  movements_count?: number
  movements?: PartStockMovement[]
  order_parts?: MaintenanceOrderPart[]
}

export interface PartStockMovement {
  id: Id
  movement_type: "entry" | "exit" | "adjustment" | "reservation"
  quantity: number
  unit_cost?: number | null
  reason?: string | null
  created_at: string
  performed_by?: Option | null
  order?: Pick<MaintenanceOrder, "id" | "order_number" | "title"> | null
}

export interface MaintenanceOrderPart {
  id: Id
  quantity: number
  unit_cost: number
  total_cost: number
  part?: Part
  order?: Pick<MaintenanceOrder, "id" | "order_number" | "title" | "status">
}

export interface CorrectiveRequest {
  id: Id
  equipment_id?: Id | null
  requester_name?: string | null
  requester_phone?: string | null
  issue_description: string
  impact_level: "low" | "medium" | "high" | "critical"
  status: "new" | "triaged" | "converted" | "canceled"
  maintenance_order_id?: Id | null
  occurrence_at?: string | null
  equipment?: Pick<Equipment, "id" | "name" | "code" | "status"> | null
  maintenance_order?: Pick<MaintenanceOrder, "id" | "order_number" | "title" | "status"> | null
}

export interface LabeledValue {
  value: string
  label: string
}

export interface ExecutiveCostRow {
  label: string
  orders_count: number
  total_cost: number
}

export interface ExecutiveTechnicianRow {
  user_id: Id | null
  name: string
  completed_orders: number
  average_cost: number
}
