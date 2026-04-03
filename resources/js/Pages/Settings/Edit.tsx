import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import InputError from "@/Components/InputError"
import { PageHeader } from "@/Components/layout/page-header"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { Checkbox } from "@/Components/ui/checkbox"
import { Input } from "@/Components/ui/input"
import { Label } from "@/Components/ui/label"
import { Textarea } from "@/Components/ui/textarea"
import { Head, useForm } from "@inertiajs/react"
import type { FormEvent } from "react"

import { PageProps } from "@/types"
import { Company, LabeledValue } from "@/types/domain"

type Props = PageProps<{
  company: Company
  segments: LabeledValue[]
  timezones: LabeledValue[]
  equipmentTypes: LabeledValue[]
  priorities: LabeledValue[]
}>

type SettingsForm = {
  name: string
  slug: string
  email: string
  phone: string
  segment: string
  address: string
  timezone: string
  is_active: boolean
  settings: {
    alert_days_ahead: string
    warranty_alert_days: string
    critical_maintenance_gap_days: string
    require_checklist_completion: boolean
    default_cost_hour: string
    brand_primary: string
    initial_technicians: string
    equipment_types: string[]
    maintenance_policy: {
      auto_generate_orders: boolean
      require_checklist_completion: boolean
      default_priority: string
    }
    schedule: {
      conflict_buffer_minutes: string
    }
    sla: Record<string, { response_hours: string; resolution_hours: string }>
  }
}

const prioritiesOrder = ["low", "medium", "high", "critical"] as const

export default function SettingsEdit({ company, segments, timezones, equipmentTypes, priorities }: Props) {
  const settings = (company.settings ?? {}) as Record<string, any>

  const form = useForm<SettingsForm>({
    name: company.name,
    slug: company.slug ?? "",
    email: company.email ?? "",
    phone: company.phone ?? "",
    segment: company.segment ?? "",
    address: company.address ?? "",
    timezone: company.timezone,
    is_active: company.is_active ?? true,
    settings: {
      alert_days_ahead: String(settings.alert_days_ahead ?? 7),
      warranty_alert_days: String(settings.warranty_alert_days ?? 30),
      critical_maintenance_gap_days: String(settings.critical_maintenance_gap_days ?? 45),
      require_checklist_completion: Boolean(settings.require_checklist_completion ?? true),
      default_cost_hour: String(settings.default_cost_hour ?? 120),
      brand_primary: String(settings.brand_primary ?? "#0EA5E9"),
      initial_technicians: String(settings.initial_technicians ?? 1),
      equipment_types: Array.isArray(settings.equipment_types) ? settings.equipment_types : [],
      maintenance_policy: {
        auto_generate_orders: Boolean(settings.maintenance_policy?.auto_generate_orders ?? true),
        require_checklist_completion: Boolean(settings.maintenance_policy?.require_checklist_completion ?? true),
        default_priority: String(settings.maintenance_policy?.default_priority ?? "medium"),
      },
      schedule: {
        conflict_buffer_minutes: String(settings.schedule?.conflict_buffer_minutes ?? 0),
      },
      sla: {
        low: {
          response_hours: String(settings.sla?.low?.response_hours ?? 72),
          resolution_hours: String(settings.sla?.low?.resolution_hours ?? 120),
        },
        medium: {
          response_hours: String(settings.sla?.medium?.response_hours ?? 24),
          resolution_hours: String(settings.sla?.medium?.resolution_hours ?? 48),
        },
        high: {
          response_hours: String(settings.sla?.high?.response_hours ?? 8),
          resolution_hours: String(settings.sla?.high?.resolution_hours ?? 24),
        },
        critical: {
          response_hours: String(settings.sla?.critical?.response_hours ?? 2),
          resolution_hours: String(settings.sla?.critical?.resolution_hours ?? 8),
        },
      },
    },
  })

  const updateSettings = (next: Partial<SettingsForm["settings"]>) => {
    form.setData("settings", {
      ...form.data.settings,
      ...next,
    })
  }

  const toggleEquipmentType = (value: string) => {
    const next = form.data.settings.equipment_types.includes(value)
      ? form.data.settings.equipment_types.filter((item) => item !== value)
      : [...form.data.settings.equipment_types, value]

    updateSettings({ equipment_types: next })
  }

  const setSlaField = (
    priority: (typeof prioritiesOrder)[number],
    key: "response_hours" | "resolution_hours",
    value: string,
  ) => {
    updateSettings({
      sla: {
        ...form.data.settings.sla,
        [priority]: {
          ...form.data.settings.sla[priority],
          [key]: value,
        },
      },
    })
  }

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()

    form.transform((data) => ({
      ...data,
      settings: {
        ...data.settings,
        alert_days_ahead: Number(data.settings.alert_days_ahead),
        warranty_alert_days: Number(data.settings.warranty_alert_days),
        critical_maintenance_gap_days: Number(data.settings.critical_maintenance_gap_days),
        default_cost_hour: Number(data.settings.default_cost_hour),
        initial_technicians: Number(data.settings.initial_technicians),
        schedule: {
          ...data.settings.schedule,
          conflict_buffer_minutes: Number(data.settings.schedule.conflict_buffer_minutes),
        },
        sla: Object.fromEntries(
          prioritiesOrder.map((priority) => [
            priority,
            {
              response_hours: Number(data.settings.sla[priority].response_hours),
              resolution_hours: Number(data.settings.sla[priority].resolution_hours),
            },
          ]),
        ),
      },
    }))

    form.patch(route("settings.update", company.id))
  }

  return (
    <AuthenticatedLayout>
      <Head title="Configurações" />

      <PageHeader
        title="Configurações da empresa"
        description="Ajuste a identidade do tenant, políticas operacionais, alertas e regras de SLA do seu ambiente."
      />

      <form onSubmit={submit} className="space-y-6">
        <Card>
          <CardHeader>
            <CardTitle>Dados da operação</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-4 md:grid-cols-2">
            <div className="space-y-2 md:col-span-2">
              <Label htmlFor="name">Nome da empresa</Label>
              <Input id="name" value={form.data.name} onChange={(event) => form.setData("name", event.target.value)} />
              <InputError message={form.errors.name} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="slug">Slug</Label>
              <Input id="slug" value={form.data.slug} onChange={(event) => form.setData("slug", event.target.value)} />
              <InputError message={form.errors.slug} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="segment">Segmento</Label>
              <select
                id="segment"
                value={form.data.segment}
                onChange={(event) => form.setData("segment", event.target.value)}
                className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm"
              >
                <option value="">Selecione</option>
                {segments.map((segment) => (
                  <option key={segment.value} value={segment.label}>
                    {segment.label}
                  </option>
                ))}
              </select>
              <InputError message={form.errors.segment} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="email">E-mail operacional</Label>
              <Input id="email" type="email" value={form.data.email} onChange={(event) => form.setData("email", event.target.value)} />
              <InputError message={form.errors.email} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="phone">Telefone</Label>
              <Input id="phone" value={form.data.phone} onChange={(event) => form.setData("phone", event.target.value)} />
              <InputError message={form.errors.phone} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="timezone">Timezone</Label>
              <select
                id="timezone"
                value={form.data.timezone}
                onChange={(event) => form.setData("timezone", event.target.value)}
                className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm"
              >
                {timezones.map((timezone) => (
                  <option key={timezone.value} value={timezone.value}>
                    {timezone.label}
                  </option>
                ))}
              </select>
              <InputError message={form.errors.timezone} />
            </div>

            <div className="space-y-2 md:col-span-2">
              <Label htmlFor="address">Endereço</Label>
              <Textarea id="address" rows={3} value={form.data.address} onChange={(event) => form.setData("address", event.target.value)} />
              <InputError message={form.errors.address} />
            </div>

            <label className="md:col-span-2 flex items-center gap-3 rounded-xl border border-border p-4 text-sm">
              <Checkbox checked={form.data.is_active} onCheckedChange={(checked) => form.setData("is_active", Boolean(checked))} />
              Empresa ativa para acesso e operação
            </label>
          </CardContent>
        </Card>

        <div className="grid gap-6 xl:grid-cols-[1.1fr,0.9fr]">
          <Card>
            <CardHeader>
              <CardTitle>Alertas e regras operacionais</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-4 md:grid-cols-2">
              <div className="space-y-2">
                <Label htmlFor="alert_days_ahead">Antecedência de manutenção (dias)</Label>
                <Input
                  id="alert_days_ahead"
                  type="number"
                  min={1}
                  value={form.data.settings.alert_days_ahead}
                  onChange={(event) => updateSettings({ alert_days_ahead: event.target.value })}
                />
                <InputError message={form.errors["settings.alert_days_ahead"]} />
              </div>

              <div className="space-y-2">
                <Label htmlFor="warranty_alert_days">Antecedência de garantia (dias)</Label>
                <Input
                  id="warranty_alert_days"
                  type="number"
                  min={1}
                  value={form.data.settings.warranty_alert_days}
                  onChange={(event) => updateSettings({ warranty_alert_days: event.target.value })}
                />
                <InputError message={form.errors["settings.warranty_alert_days"]} />
              </div>

              <div className="space-y-2">
                <Label htmlFor="critical_maintenance_gap_days">Gap máximo sem manutenção crítica (dias)</Label>
                <Input
                  id="critical_maintenance_gap_days"
                  type="number"
                  min={1}
                  value={form.data.settings.critical_maintenance_gap_days}
                  onChange={(event) => updateSettings({ critical_maintenance_gap_days: event.target.value })}
                />
                <InputError message={form.errors["settings.critical_maintenance_gap_days"]} />
              </div>

              <div className="space-y-2">
                <Label htmlFor="conflict_buffer_minutes">Buffer para conflito de agenda (min)</Label>
                <Input
                  id="conflict_buffer_minutes"
                  type="number"
                  min={0}
                  value={form.data.settings.schedule.conflict_buffer_minutes}
                  onChange={(event) =>
                    updateSettings({
                      schedule: {
                        ...form.data.settings.schedule,
                        conflict_buffer_minutes: event.target.value,
                      },
                    })
                  }
                />
                <InputError message={form.errors["settings.schedule.conflict_buffer_minutes"]} />
              </div>

              <div className="space-y-2">
                <Label htmlFor="default_cost_hour">Custo/hora padrão</Label>
                <Input
                  id="default_cost_hour"
                  type="number"
                  min={0}
                  step="0.01"
                  value={form.data.settings.default_cost_hour}
                  onChange={(event) => updateSettings({ default_cost_hour: event.target.value })}
                />
                <InputError message={form.errors["settings.default_cost_hour"]} />
              </div>

              <div className="space-y-2">
                <Label htmlFor="brand_primary">Cor primária</Label>
                <Input
                  id="brand_primary"
                  value={form.data.settings.brand_primary}
                  onChange={(event) => updateSettings({ brand_primary: event.target.value })}
                />
                <InputError message={form.errors["settings.brand_primary"]} />
              </div>

              <label className="md:col-span-2 flex items-center gap-3 rounded-xl border border-border p-4 text-sm">
                <Checkbox
                  checked={form.data.settings.maintenance_policy.auto_generate_orders}
                  onCheckedChange={(checked) =>
                    updateSettings({
                      maintenance_policy: {
                        ...form.data.settings.maintenance_policy,
                        auto_generate_orders: Boolean(checked),
                      },
                    })
                  }
                />
                Gerar ordens preventivas automaticamente
              </label>

              <label className="md:col-span-2 flex items-center gap-3 rounded-xl border border-border p-4 text-sm">
                <Checkbox
                  checked={form.data.settings.maintenance_policy.require_checklist_completion}
                  onCheckedChange={(checked) =>
                    updateSettings({
                      maintenance_policy: {
                        ...form.data.settings.maintenance_policy,
                        require_checklist_completion: Boolean(checked),
                      },
                    })
                  }
                />
                Exigir checklist completo para conclusão
              </label>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Onboarding contínuo</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
              <div className="space-y-2">
                <Label htmlFor="initial_technicians">Meta inicial de técnicos</Label>
                <Input
                  id="initial_technicians"
                  type="number"
                  min={0}
                  value={form.data.settings.initial_technicians}
                  onChange={(event) => updateSettings({ initial_technicians: event.target.value })}
                />
                <InputError message={form.errors["settings.initial_technicians"]} />
              </div>

              <div className="space-y-2">
                <Label htmlFor="default_priority">Prioridade operacional padrão</Label>
                <select
                  id="default_priority"
                  value={form.data.settings.maintenance_policy.default_priority}
                  onChange={(event) =>
                    updateSettings({
                      maintenance_policy: {
                        ...form.data.settings.maintenance_policy,
                        default_priority: event.target.value,
                      },
                    })
                  }
                  className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm"
                >
                  {priorities.map((priority) => (
                    <option key={priority.value} value={priority.value}>
                      {priority.label}
                    </option>
                  ))}
                </select>
                <InputError message={form.errors["settings.maintenance_policy.default_priority"]} />
              </div>

              <div className="space-y-2">
                <Label>Principais tipos de equipamento</Label>
                <div className="grid gap-3 rounded-xl border border-border p-4 sm:grid-cols-2">
                  {equipmentTypes.map((equipmentType) => (
                    <label key={equipmentType.value} className="flex items-center gap-3 text-sm text-muted-foreground">
                      <Checkbox
                        checked={form.data.settings.equipment_types.includes(equipmentType.value)}
                        onCheckedChange={() => toggleEquipmentType(equipmentType.value)}
                      />
                      {equipmentType.label}
                    </label>
                  ))}
                </div>
                <InputError message={form.errors["settings.equipment_types"]} />
              </div>
            </CardContent>
          </Card>
        </div>

        <Card>
          <CardHeader>
            <CardTitle>SLA por prioridade</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-4 lg:grid-cols-2 2xl:grid-cols-4">
            {prioritiesOrder.map((priority) => {
              const label = priorities.find((item) => item.value === priority)?.label ?? priority

              return (
                <div key={priority} className="rounded-2xl border border-border p-4">
                  <p className="mb-4 text-sm font-medium text-foreground">{label}</p>
                  <div className="space-y-4">
                    <div className="space-y-2">
                      <Label htmlFor={`${priority}-response`}>Resposta (horas)</Label>
                      <Input
                        id={`${priority}-response`}
                        type="number"
                        min={1}
                        value={form.data.settings.sla[priority].response_hours}
                        onChange={(event) => setSlaField(priority, "response_hours", event.target.value)}
                      />
                      <InputError message={form.errors[`settings.sla.${priority}.response_hours`]} />
                    </div>

                    <div className="space-y-2">
                      <Label htmlFor={`${priority}-resolution`}>Resolução (horas)</Label>
                      <Input
                        id={`${priority}-resolution`}
                        type="number"
                        min={1}
                        value={form.data.settings.sla[priority].resolution_hours}
                        onChange={(event) => setSlaField(priority, "resolution_hours", event.target.value)}
                      />
                      <InputError message={form.errors[`settings.sla.${priority}.resolution_hours`]} />
                    </div>
                  </div>
                </div>
              )
            })}
          </CardContent>
        </Card>

        <div className="flex justify-end">
          <Button type="submit" disabled={form.processing} className="min-w-48">
            {form.processing ? "Salvando..." : "Salvar configurações"}
          </Button>
        </div>
      </form>
    </AuthenticatedLayout>
  )
}
