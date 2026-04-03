import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head, router } from "@inertiajs/react"
import { FormEvent, useState } from "react"

import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { PageHeader } from "@/Components/layout/page-header"
import { Button } from "@/Components/ui/button"
import { Card, CardContent } from "@/Components/ui/card"
import { Input } from "@/Components/ui/input"
import { controlClassName } from "@/lib/form-styles"
import { formatDateTime } from "@/lib/formatters"
import { translateAlertType } from "@/lib/presentation"
import { PageProps } from "@/types"
import { Alert, Paginated } from "@/types/domain"

type Props = PageProps<{
  alerts: Paginated<Alert>
  filters: { type?: string; level?: string; read?: string }
}>

const copy = {
  title: "Central de alertas",
  description: "Acompanhe atrasos, vencimentos e sinais críticos da operação com mais contexto.",
  markAllRead: "Marcar tudo como lido",
  typePlaceholder: "Tipo do alerta",
  levelPlaceholder: "Nível",
  reading: "Leitura",
  unread: "Não lidos",
  read: "Lidos",
  filter: "Filtrar",
  open: "Abrir",
  markRead: "Marcar como lido",
  new: "Novo",
} as const

export default function AlertIndex({ alerts, filters }: Props) {
  const [type, setType] = useState(filters.type ?? "")
  const [level, setLevel] = useState(filters.level ?? "")
  const [read, setRead] = useState(filters.read ?? "")

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    router.get(
      route("alerts.index"),
      {
        type: type || undefined,
        level: level || undefined,
        read: read || undefined,
      },
      { preserveState: true, replace: true },
    )
  }

  return (
    <AuthenticatedLayout>
      <Head title="Alertas" />

      <PageHeader
        title={copy.title}
        description={copy.description}
        action={
          <Button type="button" variant="outline" onClick={() => router.post(route("alerts.mark-all-read"))}>
            {copy.markAllRead}
          </Button>
        }
      />

      <form onSubmit={submit} className="mb-6 flex flex-col gap-3 xl:flex-row xl:flex-wrap">
        <Input value={type} onChange={(event) => setType(event.target.value)} placeholder={copy.typePlaceholder} className="xl:max-w-xs" />
        <Input value={level} onChange={(event) => setLevel(event.target.value)} placeholder={copy.levelPlaceholder} className="xl:max-w-xs" />
        <select value={read} onChange={(event) => setRead(event.target.value)} className={`${controlClassName} xl:min-w-[180px] xl:w-auto`}>
          <option value="">{copy.reading}</option>
          <option value="false">{copy.unread}</option>
          <option value="true">{copy.read}</option>
        </select>
        <Button type="submit" variant="outline" className="xl:min-w-[140px]">
          {copy.filter}
        </Button>
      </form>

      <div className="grid gap-4 2xl:grid-cols-2">
        {alerts.data.map((alert) => (
          <Card key={alert.id} className="rounded-3xl border-border/80 shadow-sm">
            <CardContent className="flex flex-col gap-5 p-5 xl:flex-row xl:items-center xl:justify-between">
              <div className="space-y-2">
                <div className="flex flex-wrap items-center gap-2">
                  <h2 className="text-base font-semibold text-foreground">{alert.title}</h2>
                  <MetaBadge tone={levelTone(alert.level)}>{translateAlertType(alert.type)}</MetaBadge>
                  <MetaBadge tone={alert.is_read ? "neutral" : "info"}>{alert.is_read ? copy.read : copy.new}</MetaBadge>
                </div>
                <p className="text-sm text-muted-foreground">{alert.message}</p>
                <p className="text-sm text-muted-foreground">{formatDateTime(alert.created_at)}</p>
              </div>

              <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                <ActionLink href={route("alerts.show", alert.id)} size="sm">
                  {copy.open}
                </ActionLink>
                {!alert.is_read ? (
                  <Button type="button" variant="outline" size="sm" onClick={() => router.put(route("alerts.update", alert.id), { is_read: true })}>
                    {copy.markRead}
                  </Button>
                ) : null}
              </div>
            </CardContent>
          </Card>
        ))}
      </div>
    </AuthenticatedLayout>
  )
}

function levelTone(level: Alert["level"]) {
  switch (level) {
    case "danger":
      return "danger"
    case "warning":
      return "warning"
    case "success":
      return "success"
    default:
      return "info"
  }
}
