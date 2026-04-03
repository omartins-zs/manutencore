import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head, router } from "@inertiajs/react"
import { FormEvent, useState } from "react"

import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { PageHeader } from "@/Components/layout/page-header"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { Input } from "@/Components/ui/input"
import { controlClassName } from "@/lib/form-styles"
import { formatDateTime } from "@/lib/formatters"
import { translateRole, translateUserStatus } from "@/lib/presentation"
import { PageProps } from "@/types"
import { AuthUser, LabeledValue, Paginated } from "@/types/domain"

type Props = PageProps<{
  users: Paginated<AuthUser>
  filters: { search?: string; role?: string; status?: string }
  summary: {
    total: number
    active: number
    inactive: number
    managers: number
    technicians: number
  }
  roles: LabeledValue[]
  statuses: LabeledValue[]
}>

export default function UsersIndex({ users, filters, roles, statuses, summary, auth }: Props) {
  const [search, setSearch] = useState(filters.search ?? "")
  const [role, setRole] = useState(filters.role ?? "")
  const [status, setStatus] = useState(filters.status ?? "")

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()

    router.get(
      route("users.index"),
      {
        search: search || undefined,
        role: role || undefined,
        status: status || undefined,
      },
      { preserveState: true, replace: true },
    )
  }

  return (
    <AuthenticatedLayout>
      <Head title="Usuários" />

      <PageHeader
        title="Usuários da empresa"
        description="Gerencie acessos, acompanhe a atividade do time e execute ações administrativas sem sair da operação."
        actionHref={route("users.create")}
        actionLabel="Novo usuário"
      />

      <div className="mb-6 grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        <Metric title="Total de usuários" value={summary.total} tone="info" />
        <Metric title="Ativos" value={summary.active} tone="success" />
        <Metric title="Inativos" value={summary.inactive} tone="danger" />
        <Metric title="Gestores" value={summary.managers} tone="violet" />
        <Metric title="Técnicos" value={summary.technicians} tone="warning" />
      </div>

      <form onSubmit={submit} className="mb-6 grid gap-3 xl:grid-cols-[minmax(0,2fr)_220px_220px_160px]">
        <Input
          value={search}
          onChange={(event) => setSearch(event.target.value)}
          placeholder="Buscar por nome ou e-mail..."
        />

        <select value={role} onChange={(event) => setRole(event.target.value)} className={cnSelect()}>
          <option value="">Todos os perfis</option>
          {roles.map((item) => (
            <option key={item.value} value={item.value}>
              {item.label}
            </option>
          ))}
        </select>

        <select value={status} onChange={(event) => setStatus(event.target.value)} className={cnSelect()}>
          <option value="">Todos os status</option>
          {statuses.map((item) => (
            <option key={item.value} value={item.value}>
              {item.label}
            </option>
          ))}
        </select>

        <Button type="submit" variant="outline" className="w-full">
          Filtrar
        </Button>
      </form>

      <div className="grid gap-4 2xl:grid-cols-2">
        {users.data.map((user) => {
          const isActive = user.status === "active"
          const isSelf = auth.user?.id === user.id

          return (
            <Card key={user.id} className="overflow-hidden rounded-3xl border-border/80 shadow-sm">
              <CardContent className="flex flex-col gap-5 p-5 xl:flex-row xl:items-center xl:justify-between">
                <div className="space-y-3">
                  <div>
                    <p className="text-base font-semibold text-foreground">{user.name}</p>
                    <p className="text-sm text-muted-foreground">{user.email}</p>
                  </div>

                  <div className="flex flex-wrap gap-2">
                    <MetaBadge tone="info">{translateRole(user.role)}</MetaBadge>
                    <MetaBadge tone={isActive ? "success" : "neutral"}>{translateUserStatus(user.status)}</MetaBadge>
                    <MetaBadge tone="neutral">
                      {user.last_login_at ? `Último acesso: ${formatDateTime(user.last_login_at)}` : "Sem login recente"}
                    </MetaBadge>
                  </div>

                  <div className="flex flex-wrap gap-2 text-sm text-muted-foreground">
                    <span>Ordens atribuídas: {user.assigned_orders_count ?? 0}</span>
                    <span>Concluídas: {user.completed_orders_count ?? 0}</span>
                    <span>Chamados: {user.corrective_requests_count ?? 0}</span>
                  </div>
                </div>

                <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap xl:justify-end">
                  <ActionLink href={route("users.show", user.id)} variant="secondary" size="sm">
                    Ver detalhes
                  </ActionLink>
                  <ActionLink href={route("users.edit", user.id)} variant="outline" size="sm">
                    Editar
                  </ActionLink>
                  <Button
                    type="button"
                    variant="secondary"
                    size="sm"
                    onClick={() => router.post(route("users.send-reset-link", user.id))}
                  >
                    Reset de senha
                  </Button>
                  {isActive ? (
                    <Button
                      type="button"
                      variant="destructive"
                      size="sm"
                      disabled={isSelf}
                      onClick={() => router.patch(route("users.deactivate", user.id))}
                    >
                      Inativar
                    </Button>
                  ) : (
                    <Button
                      type="button"
                      variant="default"
                      size="sm"
                      onClick={() => router.patch(route("users.activate", user.id))}
                    >
                      Reativar
                    </Button>
                  )}
                </div>
              </CardContent>
            </Card>
          )
        })}
      </div>
    </AuthenticatedLayout>
  )
}

function Metric({
  title,
  value,
  tone,
}: {
  title: string
  value: number
  tone: "info" | "success" | "danger" | "warning" | "violet"
}) {
  const toneClass = {
    info: "from-sky-500/10 to-cyan-500/5 text-sky-700 dark:text-sky-200",
    success: "from-emerald-500/10 to-lime-500/5 text-emerald-700 dark:text-emerald-200",
    warning: "from-amber-500/10 to-orange-500/5 text-amber-700 dark:text-amber-200",
    danger: "from-rose-500/10 to-red-500/5 text-rose-700 dark:text-rose-200",
    violet: "from-violet-500/10 to-fuchsia-500/5 text-violet-700 dark:text-violet-200",
  }[tone]

  return (
    <Card className="overflow-hidden rounded-3xl border-border/80 shadow-sm">
      <CardHeader className={`bg-gradient-to-br ${toneClass} pb-3`}>
        <CardTitle className="text-sm font-medium text-current/80">{title}</CardTitle>
      </CardHeader>
      <CardContent className="pt-4">
        <p className="text-3xl font-semibold text-foreground">{value}</p>
      </CardContent>
    </Card>
  )
}

function cnSelect() {
  return `${controlClassName} w-full`
}
