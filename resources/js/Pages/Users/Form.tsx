import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import InputError from "@/Components/InputError"
import { ActionLink } from "@/Components/app/action-link"
import { PageHeader } from "@/Components/layout/page-header"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { Input } from "@/Components/ui/input"
import { Label } from "@/Components/ui/label"
import { controlClassName } from "@/lib/form-styles"
import { Head, useForm } from "@inertiajs/react"
import { FormEvent, ReactNode } from "react"

import { PageProps } from "@/types"
import { AuthUser, LabeledValue } from "@/types/domain"

type Props = PageProps<{
  userRecord: AuthUser | null
  roles: LabeledValue[]
  statuses: LabeledValue[]
}>

export default function UsersForm({ userRecord, roles, statuses }: Props) {
  const phone = (userRecord as (AuthUser & { phone?: string | null }) | null)?.phone ?? ""

  const form = useForm<any>({
    name: userRecord?.name ?? "",
    email: userRecord?.email ?? "",
    phone,
    role: userRecord?.role ?? "technician",
    status: userRecord?.status ?? "active",
    password: "",
    password_confirmation: "",
  })

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()

    if (userRecord) {
      form.put(route("users.update", userRecord.id))
      return
    }

    form.post(route("users.store"))
  }

  return (
    <AuthenticatedLayout>
      <Head title={userRecord ? "Editar usuário" : "Novo usuário"} />

      <PageHeader title={userRecord ? "Editar usuário" : "Novo usuário"} description="Defina perfil, status e credenciais de acesso." />

      <Card className="max-w-5xl rounded-3xl border-border/80 shadow-sm">
        <CardHeader>
          <CardTitle>Dados do usuário</CardTitle>
        </CardHeader>

        <CardContent>
          <form onSubmit={submit} className="grid gap-4 md:grid-cols-2">
            <Field label="Nome" error={form.errors.name}>
              <Input id="name" value={form.data.name} onChange={(event) => form.setData("name", event.target.value)} />
            </Field>

            <Field label="E-mail" error={form.errors.email}>
              <Input id="email" type="email" value={form.data.email} onChange={(event) => form.setData("email", event.target.value)} />
            </Field>

            <Field label="Telefone" error={form.errors.phone}>
              <Input id="phone" value={form.data.phone} onChange={(event) => form.setData("phone", event.target.value)} />
            </Field>

            <Field label="Perfil" error={form.errors.role}>
              <select id="role" value={form.data.role} onChange={(event) => form.setData("role", event.target.value)} className={controlClassName}>
                {roles.map((item) => (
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

            <Field label={userRecord ? "Nova senha" : "Senha"} error={form.errors.password}>
              <Input id="password" type="password" value={form.data.password} onChange={(event) => form.setData("password", event.target.value)} />
            </Field>

            <Field label="Confirmar senha" error={form.errors.password_confirmation} className="md:col-span-2">
              <Input id="password_confirmation" type="password" value={form.data.password_confirmation} onChange={(event) => form.setData("password_confirmation", event.target.value)} />
            </Field>

            <div className="md:col-span-2 flex flex-col gap-2 sm:flex-row">
              <Button type="submit" disabled={form.processing}>
                {form.processing ? "Salvando..." : userRecord ? "Salvar alterações" : "Criar usuário"}
              </Button>
              <ActionLink href={route("users.index")} variant="outline">Cancelar</ActionLink>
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
