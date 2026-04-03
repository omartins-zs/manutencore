import { Link } from "@inertiajs/react"
import { Building2, ShieldCheck } from "lucide-react"
import { PropsWithChildren } from "react"

import { ThemeToggle } from "@/Components/theme-toggle"
import { Card, CardContent } from "@/Components/ui/card"

const guestCopy = {
  brand: "Manutencore",
  tagline: "Gest\u00e3o preventiva inteligente",
  badge: "SaaS multiempresa com hist\u00f3rico, alertas e checklist",
  headline: "Evite falhas antes que elas parem sua opera\u00e7\u00e3o.",
  description:
    "Centralize equipamentos, planos de manuten\u00e7\u00e3o e ordens em um painel pensado para equipes t\u00e9cnicas e gestores.",
  accessTitle: "Acesso inicial",
  accessEmail: "owner@manutencore.test",
  accessPassword: "senha: password",
  operationsTitle: "Vis\u00e3o operacional",
  operationsHeadline: "Ordens, alertas e hist\u00f3rico",
  operationsText: "ambiente inicial pronto ap\u00f3s o seed",
} as const

export default function GuestLayout({ children }: PropsWithChildren) {
  return (
    <div className="relative min-h-screen overflow-hidden bg-background text-foreground">
      <div className="absolute inset-0 bg-[radial-gradient(circle_at_top_left,_rgba(14,165,233,0.18),_transparent_34%),radial-gradient(circle_at_bottom_right,_rgba(34,197,94,0.12),_transparent_28%)]" />

      <div className="relative mx-auto flex min-h-screen max-w-7xl flex-col px-4 py-6 sm:px-6 lg:px-8">
        <header className="flex items-center justify-between">
          <Link href="/" className="inline-flex items-center gap-3">
            <div className="flex size-11 items-center justify-center rounded-2xl bg-primary/15 text-primary ring-1 ring-primary/20">
              <Building2 className="size-5" />
            </div>
            <div>
              <p className="text-xs uppercase tracking-[0.3em] text-muted-foreground">{guestCopy.brand}</p>
              <p className="text-sm font-medium">{guestCopy.tagline}</p>
            </div>
          </Link>
          <ThemeToggle />
        </header>

        <div className="flex flex-1 items-center justify-center py-10">
          <div className="grid w-full max-w-6xl gap-8 lg:grid-cols-[1.15fr_0.85fr]">
            <section className="hidden rounded-[2rem] border border-border/60 bg-card/70 p-10 shadow-sm backdrop-blur lg:block">
              <div className="max-w-lg space-y-6">
                <div className="inline-flex items-center gap-2 rounded-full border border-border bg-background/80 px-3 py-1 text-xs text-muted-foreground">
                  <ShieldCheck className="size-4 text-primary" />
                  {guestCopy.badge}
                </div>
                <div className="space-y-4">
                  <h1 className="font-heading text-4xl font-semibold leading-tight text-foreground">
                    {guestCopy.headline}
                  </h1>
                  <p className="text-base leading-7 text-muted-foreground">
                    {guestCopy.description}
                  </p>
                </div>
                <div className="grid gap-3 text-sm text-muted-foreground sm:grid-cols-2">
                  <div className="rounded-2xl border border-border bg-background/70 p-4">
                    <p className="text-xs uppercase tracking-[0.25em] text-muted-foreground">{guestCopy.accessTitle}</p>
                    <p className="mt-2 font-medium text-foreground">{guestCopy.accessEmail}</p>
                    <p className="mt-1">{guestCopy.accessPassword}</p>
                  </div>
                  <div className="rounded-2xl border border-border bg-background/70 p-4">
                    <p className="text-xs uppercase tracking-[0.25em] text-muted-foreground">{guestCopy.operationsTitle}</p>
                    <p className="mt-2 font-medium text-foreground">{guestCopy.operationsHeadline}</p>
                    <p className="mt-1">{guestCopy.operationsText}</p>
                  </div>
                </div>
              </div>
            </section>

            <Card className="border border-border/70 bg-card/95 py-0 shadow-xl shadow-sky-950/5">
              <CardContent className="p-6 sm:p-8">{children}</CardContent>
            </Card>
          </div>
        </div>
      </div>
    </div>
  )
}
