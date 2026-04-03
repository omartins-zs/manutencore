import InputError from "@/Components/InputError"
import { Button } from "@/Components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card"
import { Label } from "@/Components/ui/label"
import { MaintenanceAttachment } from "@/types/domain"
import { useForm } from "@inertiajs/react"

type Props = {
  title: string
  uploadUrl: string
  attachments?: MaintenanceAttachment[]
  emptyMessage: string
  hint?: string
  canUpload?: boolean
  readOnlyMessage?: string
}

const copy = {
  chooseFile: "Selecionar arquivo",
  send: "Enviar anexo",
  sending: "Enviando...",
  open: "Abrir",
  accepted: "Imagens, PDFs, laudos, notas e outros arquivos de apoio.",
  readOnly: "Você pode consultar os anexos desta tela, mas não tem permissão para enviar novos arquivos.",
} as const

export function AttachmentPanel({
  title,
  uploadUrl,
  attachments = [],
  emptyMessage,
  hint,
  canUpload = true,
  readOnlyMessage,
}: Props) {
  const form = useForm<{ file: File | null }>({
    file: null,
  })

  const submit = (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()

    form.post(uploadUrl, {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => form.reset(),
    })
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle>{title}</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        {canUpload ? (
          <form onSubmit={submit} className="space-y-3 rounded-xl border border-border p-4">
            <div className="space-y-2">
              <Label htmlFor={`attachment-${title}`}>{copy.chooseFile}</Label>
              <input
                id={`attachment-${title}`}
                type="file"
                onChange={(event) => form.setData("file", event.target.files?.[0] ?? null)}
                className="block w-full text-sm text-muted-foreground file:mr-4 file:rounded-lg file:border-0 file:bg-primary file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-foreground"
              />
              <InputError message={form.errors.file} />
              <p className="text-xs text-muted-foreground">{hint ?? copy.accepted}</p>
            </div>

            <Button type="submit" disabled={form.processing || !form.data.file}>
              {form.processing ? copy.sending : copy.send}
            </Button>
          </form>
        ) : (
          <div className="rounded-xl border border-dashed border-border p-4 text-sm text-muted-foreground">
            {readOnlyMessage ?? copy.readOnly}
          </div>
        )}

        {attachments.length === 0 ? (
          <p className="text-sm text-muted-foreground">{emptyMessage}</p>
        ) : (
          <div className="space-y-3">
            {attachments.map((attachment) => (
              <div key={attachment.id} className="flex flex-col gap-2 rounded-xl border border-border p-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                  <p className="font-medium">{attachment.original_name ?? attachment.file_name}</p>
                  <p className="text-xs text-muted-foreground">
                    {attachment.type} · {new Date(attachment.created_at).toLocaleString("pt-BR")}
                  </p>
                </div>
                <a
                  href={route("attachments.download", attachment.id)}
                  className="text-sm font-medium text-primary hover:underline"
                  target="_blank"
                  rel="noreferrer"
                >
                  {copy.open}
                </a>
              </div>
            ))}
          </div>
        )}
      </CardContent>
    </Card>
  )
}
