import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import InputError from "@/Components/InputError"
import { PageHeader } from "@/Components/layout/page-header"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { Input } from "@/Components/ui/input"
import { Label } from "@/Components/ui/label"
import { Textarea } from "@/Components/ui/textarea"
import { Head, Link, useForm } from "@inertiajs/react"

import { PageProps } from "@/types"
import { EquipmentCategory } from "@/types/domain"

type Props = PageProps<{ category: EquipmentCategory | null }>

export default function EquipmentCategoryForm({ category }: Props) {
  const form = useForm({ name: category?.name ?? "", description: category?.description ?? "", color: category?.color ?? "", icon: category?.icon ?? "" })
  const submit = (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (category) form.put(route("equipment-categories.update", category.id))
    else form.post(route("equipment-categories.store"))
  }
  return <AuthenticatedLayout><Head title={category ? "Editar categoria" : "Nova categoria"} /><PageHeader title={category ? "Editar categoria" : "Nova categoria"} description="Organize equipamentos por famílias operacionais." /><Card className="max-w-4xl"><CardHeader><CardTitle>Dados da categoria</CardTitle></CardHeader><CardContent><form onSubmit={submit} className="grid gap-4 md:grid-cols-2"><div className="space-y-2"><Label htmlFor="name">Nome</Label><Input id="name" value={form.data.name} onChange={(event) => form.setData("name", event.target.value)} /><InputError message={form.errors.name} /></div><div className="space-y-2"><Label htmlFor="color">Cor</Label><Input id="color" value={form.data.color} onChange={(event) => form.setData("color", event.target.value)} placeholder="#0EA5E9" /><InputError message={form.errors.color} /></div><div className="space-y-2 md:col-span-2"><Label htmlFor="icon">Ícone</Label><Input id="icon" value={form.data.icon} onChange={(event) => form.setData("icon", event.target.value)} placeholder="wind, truck, server..." /><InputError message={form.errors.icon} /></div><div className="space-y-2 md:col-span-2"><Label htmlFor="description">Descrição</Label><Textarea id="description" rows={4} value={form.data.description} onChange={(event) => form.setData("description", event.target.value)} /><InputError message={form.errors.description} /></div><div className="md:col-span-2 flex gap-2"><Button type="submit" disabled={form.processing}>{form.processing ? "Salvando..." : category ? "Salvar alterações" : "Criar categoria"}</Button><Link href={route("equipment-categories.index")} className="inline-flex h-10 items-center rounded-xl border border-border px-4 text-sm font-medium">Cancelar</Link></div></form></CardContent></Card></AuthenticatedLayout>
}
