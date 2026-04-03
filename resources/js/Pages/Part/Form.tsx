import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import InputError from "@/Components/InputError"
import { ActionLink } from "@/Components/app/action-link"
import { PageHeader } from "@/Components/layout/page-header"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { Checkbox } from "@/Components/ui/checkbox"
import { Input } from "@/Components/ui/input"
import { Label } from "@/Components/ui/label"
import { Head, useForm } from "@inertiajs/react"
import { FormEvent, ReactNode } from "react"

import { PageProps } from "@/types"
import { Part } from "@/types/domain"

type Props = PageProps<{ part: Part | null }>

export default function PartForm({ part }: Props) {
  const form = useForm<any>({
    name: part?.name ?? "",
    sku: part?.sku ?? "",
    unit: part?.unit ?? "un",
    current_stock: String(part?.current_stock ?? 0),
    minimum_stock: String(part?.minimum_stock ?? 0),
    average_cost: part?.average_cost != null ? String(part.average_cost) : "",
    location: part?.location ?? "",
    is_active: part?.is_active ?? true,
  })

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()

    const payload = {
      ...form.data,
      current_stock: Number(form.data.current_stock),
      minimum_stock: Number(form.data.minimum_stock),
      average_cost: form.data.average_cost ? Number(form.data.average_cost) : null,
      sku: form.data.sku || null,
      location: form.data.location || null,
    }

    form.transform(() => payload)

    if (part) {
      form.put(route("parts.update", part.id))
      return
    }

    form.post(route("parts.store"))
  }

  return (
    <AuthenticatedLayout>
      <Head title={part ? "Editar peça" : "Nova peça"} />

      <PageHeader title={part ? "Editar peça" : "Nova peça"} description="Cadastre insumos e materiais usados nas manutenções." />

      <Card className="max-w-5xl rounded-3xl border-border/80 shadow-sm">
        <CardHeader>
          <CardTitle>Dados da peça</CardTitle>
        </CardHeader>

        <CardContent>
          <form onSubmit={submit} className="grid gap-4 md:grid-cols-2">
            <Field label="Nome" error={form.errors.name}>
              <Input id="name" value={form.data.name} onChange={(event) => form.setData("name", event.target.value)} />
            </Field>

            <Field label="SKU" error={form.errors.sku}>
              <Input id="sku" value={form.data.sku} onChange={(event) => form.setData("sku", event.target.value)} />
            </Field>

            <Field label="Unidade" error={form.errors.unit}>
              <Input id="unit" value={form.data.unit} onChange={(event) => form.setData("unit", event.target.value)} />
            </Field>

            <Field label="Local" error={form.errors.location}>
              <Input id="location" value={form.data.location} onChange={(event) => form.setData("location", event.target.value)} />
            </Field>

            <Field label="Estoque atual" error={form.errors.current_stock}>
              <Input id="current_stock" type="number" step="0.01" value={form.data.current_stock} onChange={(event) => form.setData("current_stock", event.target.value)} />
            </Field>

            <Field label="Estoque mínimo" error={form.errors.minimum_stock}>
              <Input id="minimum_stock" type="number" step="0.01" value={form.data.minimum_stock} onChange={(event) => form.setData("minimum_stock", event.target.value)} />
            </Field>

            <Field label="Custo médio" error={form.errors.average_cost} className="md:col-span-2">
              <Input id="average_cost" type="number" step="0.01" value={form.data.average_cost} onChange={(event) => form.setData("average_cost", event.target.value)} />
            </Field>

            <div className="md:col-span-2 flex items-center gap-3 rounded-2xl border border-border bg-muted/30 p-4">
              <Checkbox checked={form.data.is_active} onCheckedChange={(checked) => form.setData("is_active", Boolean(checked))} />
              <span className="text-sm font-medium text-foreground">Peça ativa</span>
            </div>

            <div className="md:col-span-2 flex flex-col gap-2 sm:flex-row">
              <Button type="submit" disabled={form.processing}>
                {form.processing ? "Salvando..." : part ? "Salvar alterações" : "Criar peça"}
              </Button>
              <ActionLink href={route("parts.index")} variant="outline">Cancelar</ActionLink>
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
