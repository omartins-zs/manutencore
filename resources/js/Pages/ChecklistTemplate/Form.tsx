import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout"
import InputError from "@/Components/InputError"
import { PageHeader } from "@/Components/layout/page-header"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { Checkbox } from "@/Components/ui/checkbox"
import { Input } from "@/Components/ui/input"
import { Label } from "@/Components/ui/label"
import { Textarea } from "@/Components/ui/textarea"
import { Head, Link, useForm } from "@inertiajs/react"
import { Plus, Trash2 } from "lucide-react"

import { PageProps } from "@/types"
import { ChecklistTemplate, LabeledValue } from "@/types/domain"

type Props = PageProps<{
  template: ChecklistTemplate | null
  maintenanceTypes: LabeledValue[]
  inputTypes: LabeledValue[]
}>

type TemplateItemForm = {
  id?: number
  title: string
  description: string
  is_required: boolean
  input_type: string
}

export default function ChecklistTemplateForm({
  template,
  maintenanceTypes,
  inputTypes,
}: Props) {
  const form = useForm<any>({
    name: template?.name ?? "",
    description: template?.description ?? "",
    maintenance_type: template?.maintenance_type ?? "preventive",
    is_active: template?.is_active ?? true,
    items: template?.items?.length
      ? template.items.map((item) => ({
          id: item.id,
          title: item.title ?? item.item ?? "",
          description: item.description ?? "",
          is_required: item.is_required,
          input_type: item.input_type ?? "checkbox",
        }))
      : [{ title: "", description: "", is_required: true, input_type: "checkbox" }],
  })

  const setItem = (index: number, key: keyof TemplateItemForm, value: unknown) => {
    form.setData(
      "items",
      form.data.items.map((item: TemplateItemForm, itemIndex: number) =>
        itemIndex === index ? { ...item, [key]: value } : item,
      ),
    )
  }

  const addItem = () => {
    form.setData("items", [
      ...form.data.items,
      { title: "", description: "", is_required: true, input_type: "checkbox" },
    ])
  }

  const removeItem = (index: number) => {
    form.setData(
      "items",
      form.data.items.filter((_: TemplateItemForm, itemIndex: number) => itemIndex !== index),
    )
  }

  const submit = (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()

    if (template) {
      form.put(route("checklist-templates.update", template.id))
      return
    }

    form.post(route("checklist-templates.store"))
  }

  return (
    <AuthenticatedLayout>
      <Head title={template ? "Editar template" : "Novo template"} />

      <PageHeader
        title={template ? "Editar template de checklist" : "Novo template de checklist"}
        description="Defina os itens, a obrigatoriedade e o formato de resposta."
      />

      <Card className="max-w-5xl">
        <CardHeader>
          <CardTitle>Estrutura do checklist</CardTitle>
        </CardHeader>

        <CardContent>
          <form onSubmit={submit} className="grid gap-4 md:grid-cols-2">
            <div className="space-y-2">
              <Label htmlFor="name">Nome</Label>
              <Input
                id="name"
                value={form.data.name}
                onChange={(event) => form.setData("name", event.target.value)}
              />
              <InputError message={form.errors.name} />
            </div>

            <div className="space-y-2">
              <Label htmlFor="maintenance_type">Tipo de manutenção</Label>
              <select
                id="maintenance_type"
                value={form.data.maintenance_type}
                onChange={(event) => form.setData("maintenance_type", event.target.value)}
                className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm"
              >
                {maintenanceTypes.map((item) => (
                  <option key={item.value} value={item.value}>
                    {item.label}
                  </option>
                ))}
              </select>
              <InputError message={form.errors.maintenance_type} />
            </div>

            <div className="space-y-2 md:col-span-2">
              <Label htmlFor="description">Descrição</Label>
              <Textarea
                id="description"
                value={form.data.description}
                onChange={(event) => form.setData("description", event.target.value)}
                rows={3}
              />
              <InputError message={form.errors.description} />
            </div>

            <div className="md:col-span-2 flex items-center gap-2 rounded-xl border border-border p-4">
              <Checkbox
                checked={form.data.is_active}
                onCheckedChange={(checked) => form.setData("is_active", Boolean(checked))}
              />
              <span className="text-sm">Template ativo</span>
            </div>

            <div className="space-y-3 md:col-span-2 rounded-xl border border-border p-4">
              <div className="flex items-center justify-between">
                <Label>Itens do checklist</Label>
                <Button type="button" variant="outline" onClick={addItem}>
                  <Plus className="mr-1 size-4" />
                  Adicionar item
                </Button>
              </div>

              {form.data.items.map((item: TemplateItemForm, index: number) => (
                <div
                  key={item.id ?? index}
                  className="grid gap-3 rounded-xl border border-border p-3 md:grid-cols-12"
                >
                  <div className="space-y-2 md:col-span-4">
                    <Input
                      value={item.title}
                      placeholder="Título"
                      onChange={(event) => setItem(index, "title", event.target.value)}
                    />
                  </div>

                  <div className="space-y-2 md:col-span-4">
                    <Input
                      value={item.description ?? ""}
                      placeholder="Descrição"
                      onChange={(event) => setItem(index, "description", event.target.value)}
                    />
                  </div>

                  <div className="space-y-2 md:col-span-2">
                    <select
                      value={item.input_type}
                      onChange={(event) => setItem(index, "input_type", event.target.value)}
                      className="h-10 w-full rounded-xl border border-input bg-background px-3 text-sm"
                    >
                      {inputTypes.map((inputType) => (
                        <option key={inputType.value} value={inputType.value}>
                          {inputType.label}
                        </option>
                      ))}
                    </select>
                  </div>

                  <div className="flex items-center gap-2 md:col-span-1">
                    <Checkbox
                      checked={item.is_required}
                      onCheckedChange={(checked) => setItem(index, "is_required", Boolean(checked))}
                    />
                  </div>

                  <div className="flex justify-end md:col-span-1">
                    <Button
                      type="button"
                      variant="destructive"
                      size="icon-sm"
                      onClick={() => removeItem(index)}
                    >
                      <Trash2 className="size-4" />
                    </Button>
                  </div>
                </div>
              ))}

              <InputError
                message={typeof form.errors.items === "string" ? form.errors.items : undefined}
              />
            </div>

            <div className="md:col-span-2 flex gap-2">
              <Button type="submit" disabled={form.processing}>
                {form.processing
                  ? "Salvando..."
                  : template
                    ? "Salvar alterações"
                    : "Criar template"}
              </Button>

              <Link
                href={route("checklist-templates.index")}
                className="inline-flex h-10 items-center rounded-xl border border-border px-4 text-sm font-medium"
              >
                Cancelar
              </Link>
            </div>
          </form>
        </CardContent>
      </Card>
    </AuthenticatedLayout>
  )
}
