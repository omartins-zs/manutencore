import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import InputError from "@/Components/InputError"
import { ActionLink } from "@/Components/app/action-link"
import { PageHeader } from "@/Components/layout/page-header"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { Input } from "@/Components/ui/input"
import { Label } from "@/Components/ui/label"
import { Textarea } from "@/Components/ui/textarea"
import { controlClassName } from "@/lib/form-styles"
import { Head, useForm } from "@inertiajs/react"
import { FormEvent, ReactNode } from "react"

import { PageProps } from "@/types"
import { CorrectiveRequest, LabeledValue, Option } from "@/types/domain"

type Props = PageProps<{
  correctiveRequest: CorrectiveRequest | null
  equipments: Option[]
  impactLevels: LabeledValue[]
  statuses: LabeledValue[]
}>

export default function CorrectiveRequestForm({ correctiveRequest, equipments, impactLevels, statuses }: Props) {
  const form = useForm<any>({
    equipment_id: correctiveRequest?.equipment_id ? String(correctiveRequest.equipment_id) : "",
    requester_name: correctiveRequest?.requester_name ?? "",
    requester_phone: correctiveRequest?.requester_phone ?? "",
    issue_description: correctiveRequest?.issue_description ?? "",
    impact_level: correctiveRequest?.impact_level ?? "medium",
    status: correctiveRequest?.status ?? "new",
    occurrence_at: correctiveRequest?.occurrence_at ? correctiveRequest.occurrence_at.slice(0, 16) : "",
  })

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()

    const payload = {
      ...form.data,
      equipment_id: form.data.equipment_id ? Number(form.data.equipment_id) : null,
      requester_name: form.data.requester_name || null,
      requester_phone: form.data.requester_phone || null,
      occurrence_at: form.data.occurrence_at || null,
    }

    form.transform(() => payload)

    if (correctiveRequest) {
      form.put(route("corrective-requests.update", correctiveRequest.id))
      return
    }

    form.post(route("corrective-requests.store"))
  }

  return (
    <AuthenticatedLayout>
      <Head title={correctiveRequest ? "Editar chamado" : "Novo chamado"} />

      <PageHeader title={correctiveRequest ? "Editar chamado corretivo" : "Novo chamado corretivo"} description="Registre incidentes e converta em ordem quando necessário." />

      <Card className="max-w-5xl rounded-3xl border-border/80 shadow-sm">
        <CardHeader>
          <CardTitle>Dados do chamado</CardTitle>
        </CardHeader>

        <CardContent>
          <form onSubmit={submit} className="grid gap-4 md:grid-cols-2">
            <Field label="Descrição do problema" error={form.errors.issue_description} className="md:col-span-2">
              <Textarea id="issue_description" rows={4} value={form.data.issue_description} onChange={(event) => form.setData("issue_description", event.target.value)} className="rounded-2xl" />
            </Field>

            <Field label="Equipamento" error={form.errors.equipment_id}>
              <select id="equipment_id" value={form.data.equipment_id} onChange={(event) => form.setData("equipment_id", event.target.value)} className={controlClassName}>
                <option value="">Sem vínculo</option>
                {equipments.map((equipment) => (
                  <option key={equipment.id} value={equipment.id}>{equipment.name}</option>
                ))}
              </select>
            </Field>

            <Field label="Impacto" error={form.errors.impact_level}>
              <select id="impact_level" value={form.data.impact_level} onChange={(event) => form.setData("impact_level", event.target.value)} className={controlClassName}>
                {impactLevels.map((item) => (
                  <option key={item.value} value={item.value}>{item.label}</option>
                ))}
              </select>
            </Field>

            <Field label="Status" error={form.errors.status}>
              <select id="status" value={form.data.status} onChange={(event) => form.setData("status", event.target.value)} className={controlClassName}>
                {statuses.map((item) => (
                  <option key={item.value} value={item.value}>{item.label}</option>
                ))}
              </select>
            </Field>

            <Field label="Ocorrência" error={form.errors.occurrence_at}>
              <Input id="occurrence_at" type="datetime-local" value={form.data.occurrence_at} onChange={(event) => form.setData("occurrence_at", event.target.value)} />
            </Field>

            <Field label="Solicitante" error={form.errors.requester_name}>
              <Input id="requester_name" value={form.data.requester_name} onChange={(event) => form.setData("requester_name", event.target.value)} />
            </Field>

            <Field label="Telefone" error={form.errors.requester_phone}>
              <Input id="requester_phone" value={form.data.requester_phone} onChange={(event) => form.setData("requester_phone", event.target.value)} />
            </Field>

            <div className="md:col-span-2 flex flex-col gap-2 sm:flex-row">
              <Button type="submit" disabled={form.processing}>
                {form.processing ? "Salvando..." : correctiveRequest ? "Salvar alterações" : "Criar chamado"}
              </Button>
              <ActionLink href={route("corrective-requests.index")} variant="outline">Cancelar</ActionLink>
            </div>
          </form>
        </CardContent>
      </Card>
    </AuthenticatedLayout>
  )
}

function Field({ label, error, children, className }: { label: string; error?: string; children: ReactNode; className?: string }) {
  return (
    <div className={`space-y-2 ${className ?? ""}`}>
      <Label>{label}</Label>
      {children}
      <InputError message={error} />
    </div>
  )
}
