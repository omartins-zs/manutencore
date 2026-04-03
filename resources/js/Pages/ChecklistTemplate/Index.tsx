import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head, Link } from "@inertiajs/react"

import { PageHeader } from "@/Components/layout/page-header"
import { Card, CardContent } from "@/Components/ui/card"
import { PageProps } from "@/types"
import { ChecklistTemplate, Paginated } from "@/types/domain"

type Props = PageProps<{ templates: Paginated<ChecklistTemplate> }>

export default function ChecklistTemplateIndex({ templates }: Props) {
  return (
    <AuthenticatedLayout>
      <Head title="Templates de checklist" />
      <PageHeader title="Templates de checklist" description="Padronize a execução operacional por tipo de manutenção." actionHref={route("checklist-templates.create")} actionLabel="Novo template" />
      <div className="grid gap-4">
        {templates.data.map((template) => (
          <Card key={template.id}>
            <CardContent className="flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between">
              <div><p className="font-medium">{template.name}</p><p className="text-sm text-muted-foreground">{template.description ?? template.maintenance_type}</p></div>
              <div className="flex items-center gap-3 text-sm"><span className="rounded-full border border-border px-3 py-1 text-muted-foreground">{template.items_count ?? 0} itens</span><span className="rounded-full border border-border px-3 py-1 text-muted-foreground">{template.is_active ? "Ativo" : "Inativo"}</span><Link href={route("checklist-templates.edit", template.id)} className="font-medium text-primary hover:underline">Editar</Link></div>
            </CardContent>
          </Card>
        ))}
      </div>
    </AuthenticatedLayout>
  )
}
