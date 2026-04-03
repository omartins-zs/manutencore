import Checkbox from "@/Components/Checkbox"
import InputError from "@/Components/InputError"
import InputLabel from "@/Components/InputLabel"
import PrimaryButton from "@/Components/PrimaryButton"
import TextInput from "@/Components/TextInput"
import GuestLayout from "@/Layouts/GuestLayout"
import { PageProps } from "@/types"
import { LabeledValue } from "@/types/domain"
import { Head, Link, useForm } from "@inertiajs/react"
import { FormEventHandler } from "react"

const copy = {
  eyebrow: "Onboarding",
  title: "Criar ambiente inicial",
  description:
    "Cadastre a empresa, defina políticas iniciais e comece a operar com o tenant já preparado para manutenção preventiva.",
  companyName: "Nome da empresa",
  companyPhone: "Telefone da empresa",
  companyEmail: "E-mail da empresa",
  companySegment: "Segmento",
  companyTimezone: "Timezone",
  companyAddress: "Endereço",
  initialTechnicians: "Quantidade inicial de técnicos",
  equipmentTypes: "Principais tipos de equipamento",
  maintenancePolicy: "Política inicial de manutenção",
  autoGenerateOrders: "Gerar ordens preventivas automaticamente",
  checklistRequired: "Exigir checklist completo na conclusão",
  defaultPriority: "Prioridade operacional padrão",
  ownerName: "Nome do responsável",
  accessEmail: "E-mail de acesso",
  password: "Senha",
  confirmPassword: "Confirmar senha",
  alreadyHaveAccess: "Já tenho acesso",
  createCompany: "Criar empresa",
  creating: "Criando...",
} as const

type Props = PageProps<{
  segments: LabeledValue[]
  timezones: LabeledValue[]
  equipmentTypes: LabeledValue[]
}>

export default function Register({ segments, timezones, equipmentTypes }: Props) {
  const { data, setData, post, processing, errors, reset, transform } = useForm({
    company_name: "",
    company_phone: "",
    company_email: "",
    company_segment: "",
    company_timezone: "America/Sao_Paulo",
    company_address: "",
    initial_technicians: "1",
    equipment_types: [] as string[],
    maintenance_policy: {
      auto_generate_orders: true,
      require_checklist_completion: true,
      default_priority: "medium",
    },
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
  })

  const submit: FormEventHandler = (event) => {
    event.preventDefault()

    transform((form) => ({
      ...form,
      initial_technicians: Number(form.initial_technicians || 0),
    }))

    post(route("register"), {
      onFinish: () => reset("password", "password_confirmation"),
    })
  }

  const toggleEquipmentType = (value: string) => {
    const nextTypes = data.equipment_types.includes(value)
      ? data.equipment_types.filter((item) => item !== value)
      : [...data.equipment_types, value]

    setData("equipment_types", nextTypes)
  }

  return (
    <GuestLayout>
      <Head title="Criar empresa" />

      <div className="space-y-6">
        <div className="space-y-2">
          <p className="text-xs uppercase tracking-[0.3em] text-muted-foreground">{copy.eyebrow}</p>
          <h1 className="text-2xl font-semibold text-foreground">{copy.title}</h1>
          <p className="text-sm leading-6 text-muted-foreground">{copy.description}</p>
        </div>

        <form onSubmit={submit} className="grid gap-4 md:grid-cols-2">
          <div className="space-y-2 md:col-span-2">
            <InputLabel htmlFor="company_name" value={copy.companyName} />
            <TextInput id="company_name" value={data.company_name} onChange={(event) => setData("company_name", event.target.value)} />
            <InputError message={errors.company_name} />
          </div>

          <div className="space-y-2">
            <InputLabel htmlFor="company_phone" value={copy.companyPhone} />
            <TextInput id="company_phone" value={data.company_phone} onChange={(event) => setData("company_phone", event.target.value)} />
            <InputError message={errors.company_phone} />
          </div>

          <div className="space-y-2">
            <InputLabel htmlFor="company_email" value={copy.companyEmail} />
            <TextInput id="company_email" type="email" value={data.company_email} onChange={(event) => setData("company_email", event.target.value)} />
            <InputError message={errors.company_email} />
          </div>

          <div className="space-y-2">
            <InputLabel htmlFor="company_segment" value={copy.companySegment} />
            <select
              id="company_segment"
              value={data.company_segment}
              onChange={(event) => setData("company_segment", event.target.value)}
              className="block h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
            >
              <option value="">Selecione</option>
              {segments.map((segment) => (
                <option key={segment.value} value={segment.label}>
                  {segment.label}
                </option>
              ))}
            </select>
            <InputError message={errors.company_segment} />
          </div>

          <div className="space-y-2">
            <InputLabel htmlFor="company_timezone" value={copy.companyTimezone} />
            <select
              id="company_timezone"
              value={data.company_timezone}
              onChange={(event) => setData("company_timezone", event.target.value)}
              className="block h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
            >
              {timezones.map((timezone) => (
                <option key={timezone.value} value={timezone.value}>
                  {timezone.label}
                </option>
              ))}
            </select>
            <InputError message={errors.company_timezone} />
          </div>

          <div className="space-y-2 md:col-span-2">
            <InputLabel htmlFor="company_address" value={copy.companyAddress} />
            <textarea
              id="company_address"
              rows={3}
              value={data.company_address}
              onChange={(event) => setData("company_address", event.target.value)}
              className="block w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
            />
            <InputError message={errors.company_address} />
          </div>

          <div className="space-y-2">
            <InputLabel htmlFor="initial_technicians" value={copy.initialTechnicians} />
            <TextInput
              id="initial_technicians"
              type="number"
              min="0"
              value={data.initial_technicians}
              onChange={(event) => setData("initial_technicians", event.target.value)}
            />
            <InputError message={errors.initial_technicians} />
          </div>

          <div className="space-y-2 md:col-span-2">
            <InputLabel value={copy.equipmentTypes} />
            <div className="grid gap-2 rounded-xl border border-border p-4 sm:grid-cols-2">
              {equipmentTypes.map((option) => (
                <label key={option.value} className="flex items-center gap-3 text-sm text-muted-foreground">
                  <Checkbox checked={data.equipment_types.includes(option.value)} onChange={() => toggleEquipmentType(option.value)} />
                  {option.label}
                </label>
              ))}
            </div>
            <InputError message={errors.equipment_types} />
          </div>

          <div className="space-y-3 rounded-xl border border-border p-4 md:col-span-2">
            <p className="text-sm font-medium text-foreground">{copy.maintenancePolicy}</p>
            <label className="flex items-center gap-3 text-sm text-muted-foreground">
              <Checkbox
                checked={data.maintenance_policy.auto_generate_orders}
                onChange={(event) =>
                  setData("maintenance_policy", {
                    ...data.maintenance_policy,
                    auto_generate_orders: event.target.checked,
                  })
                }
              />
              {copy.autoGenerateOrders}
            </label>
            <label className="flex items-center gap-3 text-sm text-muted-foreground">
              <Checkbox
                checked={data.maintenance_policy.require_checklist_completion}
                onChange={(event) =>
                  setData("maintenance_policy", {
                    ...data.maintenance_policy,
                    require_checklist_completion: event.target.checked,
                  })
                }
              />
              {copy.checklistRequired}
            </label>
            <div className="space-y-2">
              <InputLabel htmlFor="default_priority" value={copy.defaultPriority} />
              <select
                id="default_priority"
                value={data.maintenance_policy.default_priority}
                onChange={(event) =>
                  setData("maintenance_policy", {
                    ...data.maintenance_policy,
                    default_priority: event.target.value,
                  })
                }
                className="block h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
              >
                <option value="low">Baixa</option>
                <option value="medium">Média</option>
                <option value="high">Alta</option>
                <option value="critical">Crítica</option>
              </select>
            </div>
          </div>

          <div className="space-y-2">
            <InputLabel htmlFor="name" value={copy.ownerName} />
            <TextInput id="name" value={data.name} onChange={(event) => setData("name", event.target.value)} />
            <InputError message={errors.name} />
          </div>

          <div className="space-y-2">
            <InputLabel htmlFor="email" value={copy.accessEmail} />
            <TextInput id="email" type="email" value={data.email} onChange={(event) => setData("email", event.target.value)} />
            <InputError message={errors.email} />
          </div>

          <div className="space-y-2">
            <InputLabel htmlFor="password" value={copy.password} />
            <TextInput id="password" type="password" value={data.password} onChange={(event) => setData("password", event.target.value)} />
            <InputError message={errors.password} />
          </div>

          <div className="space-y-2">
            <InputLabel htmlFor="password_confirmation" value={copy.confirmPassword} />
            <TextInput
              id="password_confirmation"
              type="password"
              value={data.password_confirmation}
              onChange={(event) => setData("password_confirmation", event.target.value)}
            />
            <InputError message={errors.password_confirmation} />
          </div>

          <div className="flex flex-col gap-3 border-t border-border pt-4 md:col-span-2 sm:flex-row sm:items-center sm:justify-between">
            <Link href={route("login")} className="text-sm text-primary underline-offset-4 hover:underline">
              {copy.alreadyHaveAccess}
            </Link>
            <PrimaryButton disabled={processing}>{processing ? copy.creating : copy.createCompany}</PrimaryButton>
          </div>
        </form>
      </div>
    </GuestLayout>
  )
}
