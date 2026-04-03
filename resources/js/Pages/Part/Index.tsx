import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head } from "@inertiajs/react"

import { ActionLink } from "@/Components/app/action-link"
import { MetaBadge } from "@/Components/app/meta-badge"
import { PageHeader } from "@/Components/layout/page-header"
import { Card, CardContent } from "@/Components/ui/card"
import { formatCurrency } from "@/lib/formatters"
import { PageProps } from "@/types"
import { Paginated, Part } from "@/types/domain"

type Props = PageProps<{ parts: Paginated<Part> }>

export default function PartIndex({ parts }: Props) {
  return (
    <AuthenticatedLayout>
      <Head title="Peças e estoque" />

      <PageHeader
        title="Peças e estoque"
        description="Controle insumos, estoque mínimo e custo aplicado nas ordens."
        actionHref={route("parts.create")}
        actionLabel="Nova peça"
      />

      <div className="grid gap-4 2xl:grid-cols-2">
        {parts.data.map((part) => (
          <Card key={part.id} className="rounded-3xl border-border/80 shadow-sm">
            <CardContent className="flex flex-col gap-5 p-5 xl:flex-row xl:items-center xl:justify-between">
              <div className="space-y-2">
                <p className="text-base font-semibold text-foreground">{part.name}</p>
                <p className="text-sm text-muted-foreground">{part.sku ?? "Sem SKU"}</p>
                <div className="flex flex-wrap gap-2">
                  <MetaBadge tone="info">{part.current_stock} {part.unit}</MetaBadge>
                  <MetaBadge tone="violet">{formatCurrency(part.average_cost ?? 0)}</MetaBadge>
                  {Number(part.current_stock) <= Number(part.minimum_stock) ? <MetaBadge tone="warning">Estoque mínimo</MetaBadge> : null}
                </div>
              </div>

              <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                <ActionLink href={route("parts.show", part.id)} size="sm">
                  Abrir
                </ActionLink>
                <ActionLink href={route("parts.edit", part.id)} variant="outline" size="sm">
                  Editar
                </ActionLink>
              </div>
            </CardContent>
          </Card>
        ))}
      </div>
    </AuthenticatedLayout>
  )
}
