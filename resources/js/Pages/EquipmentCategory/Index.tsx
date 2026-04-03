import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import { Head, Link, router } from "@inertiajs/react"
import { FormEvent, useState } from "react"

import { PageHeader } from "@/Components/layout/page-header"
import { Button } from "@/Components/ui/button"
import { Card, CardContent } from "@/Components/ui/card"
import { Input } from "@/Components/ui/input"
import { PageProps } from "@/types"
import { EquipmentCategory, Paginated } from "@/types/domain"

type Props = PageProps<{ filters: { search?: string }; categories: Paginated<EquipmentCategory> }>

export default function EquipmentCategoryIndex({ filters, categories }: Props) {
  const [search, setSearch] = useState(filters.search ?? "")
  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    router.get(route("equipment-categories.index"), { search: search || undefined }, { preserveState: true, replace: true })
  }

  return <AuthenticatedLayout><Head title="Categorias" /><PageHeader title="Categorias" description="Padronize os tipos de equipamento da operação." actionHref={route("equipment-categories.create")} actionLabel="Nova categoria" /><form onSubmit={submit} className="mb-6 flex gap-3"><Input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Buscar categoria..." className="max-w-sm" /><Button type="submit" variant="outline">Filtrar</Button></form><div className="grid gap-4">{categories.data.map((category) => <Card key={category.id}><CardContent className="flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between"><div><p className="font-medium">{category.name}</p><p className="text-sm text-muted-foreground">{category.description ?? "Sem descrição"}</p></div><div className="flex items-center gap-3 text-sm"><span className="rounded-full border border-border px-3 py-1 text-muted-foreground">{category.equipments_count ?? 0} equipamentos</span><Link href={route("equipment-categories.edit", category.id)} className="font-medium text-primary hover:underline">Editar</Link></div></CardContent></Card>)}</div></AuthenticatedLayout>
}
