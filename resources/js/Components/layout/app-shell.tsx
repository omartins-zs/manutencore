import { Link, usePage } from "@inertiajs/react"
import {
  Bell,
  CalendarDays,
  ClipboardList,
  LayoutDashboard,
  Menu,
  Package2,
  Settings,
  ShieldUser,
  Siren,
  Wrench,
} from "lucide-react"
import { PropsWithChildren, useEffect, useMemo } from "react"
import { toast } from "sonner"

import { ThemeToggle } from "@/Components/theme-toggle"
import { buttonVariants } from "@/Components/ui/button"
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle, SheetTrigger } from "@/Components/ui/sheet"
import { cn } from "@/lib/utils"
import { translateRole } from "@/lib/presentation"
import { PageProps } from "@/types"

type NavigationItem = {
  label: string
  href: string
  current: boolean
  icon: typeof LayoutDashboard
}

const planLabels = {
  basic: "B00e1sico",
  professional: "Profissional",
  enterprise: "Enterprise",
} as const

export function AppShell({ children }: PropsWithChildren) {
  const { auth, flash } = usePage<PageProps>().props
  const companyName = auth.company?.name ?? "Manutencore"
  const planLabel = planLabels[auth.company?.plan_tier ?? "basic"]
  const roleLabel = translateRole(auth.user.role)

  useEffect(() => {
    if (flash?.success) toast.success(flash.success)
    if (flash?.error) toast.error(flash.error)
  }, [flash?.error, flash?.success])

  const navigation = useMemo<NavigationItem[]>(() => {
    const items: NavigationItem[] = [
      { label: "Dashboard", href: route("dashboard"), current: route().current("dashboard"), icon: LayoutDashboard },
      { label: "Equipamentos", href: route("equipments.index"), current: route().current("equipments.*"), icon: Wrench },
      { label: "Categorias", href: route("equipment-categories.index"), current: route().current("equipment-categories.*"), icon: ClipboardList },
      { label: "Planos", href: route("maintenance-plans.index"), current: route().current("maintenance-plans.*"), icon: ClipboardList },
      { label: "Ordens", href: route("maintenance-orders.index"), current: route().current("maintenance-orders.*"), icon: Wrench },
      { label: "Templates", href: route("checklist-templates.index"), current: route().current("checklist-templates.*"), icon: ClipboardList },
      { label: "Chamados", href: route("corrective-requests.index"), current: route().current("corrective-requests.*"), icon: Siren },
      { label: "Peças", href: route("parts.index"), current: route().current("parts.*"), icon: Package2 },
      { label: "Calend00e1rio", href: route("calendar.index"), current: route().current("calendar.*"), icon: CalendarDays },
      { label: "Relat00f3rios", href: route("reports.index"), current: route().current("reports.*"), icon: LayoutDashboard },
      { label: "Alertas", href: route("alerts.index"), current: route().current("alerts.*"), icon: Bell },
      { label: "Centro técnico", href: route("technician-center.index"), current: route().current("technician-center.*"), icon: Wrench },
    ]

    if (auth.user.role === "owner" || auth.user.role === "admin") {
      items.push(
        { label: "Usu00e1rios", href: route("users.index"), current: route().current("users.*"), icon: ShieldUser },
        { label: "Configura00e700f5es", href: route("settings.edit", auth.company?.id), current: route().current("settings.*"), icon: Settings },
      )
    }

    return items
  }, [auth.company?.id, auth.user.role])

  const navLinkClass = (active: boolean) =>
    cn(
      "flex items-center gap-3 rounded-2xl px-3.5 py-3 text-sm font-medium transition-all",
      active
        ? "bg-primary text-primary-foreground shadow-sm"
        : "text-muted-foreground hover:bg-muted hover:text-foreground",
    )

  const navigationContent = (
    <nav className="space-y-1.5">
      {navigation.map((item) => {
        const Icon = item.icon
        return (
          <Link key={item.label} href={item.href} prefetch className={navLinkClass(item.current)}>
            <Icon className="size-4" />
            <span>{item.label}</span>
          </Link>
        )
      })}
    </nav>
  )

  return (
    <div className="h-dvh overflow-hidden bg-background text-foreground">
      <div className="flex h-full w-full overflow-hidden">
        <aside className="hidden h-full w-[288px] shrink-0 border-r border-border bg-card/70 lg:block">
          <div className="flex h-full flex-col overflow-hidden p-5">
            <div className="rounded-[1.4rem] border border-border bg-background/80 p-4 shadow-sm">
              <p className="text-[10px] font-semibold uppercase tracking-[0.28em] text-sky-500">Manutencore</p>
              <h1 className="mt-2 truncate text-lg font-semibold tracking-tight text-foreground">{companyName}</h1>
              <div className="mt-3 flex flex-wrap gap-2">
                <span className="rounded-full border border-border bg-muted/70 px-2.5 py-1 text-[10px] font-semibold text-muted-foreground">
                  Plano {planLabel}
                </span>
                <span className="rounded-full border border-sky-200 bg-sky-50 px-2.5 py-1 text-[10px] font-semibold text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200">
                  {roleLabel}
                </span>
              </div>
            </div>

            <div className="mt-5 min-h-0 flex-1 overflow-y-auto pr-1">{navigationContent}</div>

            <div className="mt-5 rounded-3xl border border-border bg-background/80 p-4 shadow-sm">
              <p className="font-medium text-foreground">{auth.user.name}</p>
              <p className="mt-1 text-sm text-muted-foreground">{auth.user.email}</p>
              <div className="mt-4 grid grid-cols-2 gap-2">
                <Link
                  href={route("profile.edit")}
                  prefetch
                  className={cn(buttonVariants({ variant: "outline", size: "sm" }), "w-full")}
                >
                  Perfil
                </Link>
                <Link
                  href={route("logout")}
                  method="post"
                  as="button"
                  className={cn(buttonVariants({ variant: "destructive", size: "sm" }), "w-full")}
                >
                  Sair
                </Link>
              </div>
            </div>
          </div>
        </aside>

        <div className="flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden">
          <div className="flex min-h-0 flex-1 flex-col overflow-y-auto">
            <header className="sticky top-0 z-30 border-b border-border bg-background/88 backdrop-blur">
              <div className="flex w-full items-center justify-between gap-4 px-4 py-4 sm:px-6 xl:px-8 2xl:px-10">
                <div className="flex items-center gap-3 lg:hidden">
                  <Sheet>
                    <SheetTrigger className={cn(buttonVariants({ variant: "outline", size: "icon-sm" }))}>
                      <Menu className="size-4" />
                    </SheetTrigger>
                    <SheetContent side="left" className="flex h-full w-[88vw] max-w-[320px] flex-col border-r border-border p-0">
                      <SheetHeader className="border-b border-border bg-card/70 p-4">
                        <SheetTitle className="truncate text-base">{companyName}</SheetTitle>
                        <SheetDescription>
                          Plano {planLabel} • {roleLabel}
                        </SheetDescription>
                      </SheetHeader>
                      <div className="min-h-0 flex-1 overflow-y-auto p-4">{navigationContent}</div>
                      <div className="border-t border-border p-4">
                        <div className="space-y-1 pb-4">
                          <p className="font-medium text-foreground">{auth.user.name}</p>
                          <p className="text-sm text-muted-foreground">{auth.user.email}</p>
                        </div>
                        <div className="grid grid-cols-2 gap-2">
                          <Link
                            href={route("profile.edit")}
                            prefetch
                            className={cn(buttonVariants({ variant: "outline", size: "sm" }), "w-full")}
                          >
                            Perfil
                          </Link>
                          <Link
                            href={route("logout")}
                            method="post"
                            as="button"
                            className={cn(buttonVariants({ variant: "destructive", size: "sm" }), "w-full")}
                          >
                            Sair
                          </Link>
                        </div>
                      </div>
                    </SheetContent>
                  </Sheet>
                  <ThemeToggle />
                </div>

                <div className="min-w-0 flex-1">
                  <p className="text-[11px] font-semibold uppercase tracking-[0.3em] text-muted-foreground">Empresa ativa</p>
                  <div className="mt-1 flex flex-wrap items-center gap-2">
                    <p className="truncate text-lg font-semibold tracking-tight text-foreground">{companyName}</p>
                    <span className="hidden rounded-full border border-border bg-muted/60 px-3 py-1 text-[11px] font-semibold text-muted-foreground sm:inline-flex">
                      Plano {planLabel}
                    </span>
                  </div>
                </div>

                <div className="hidden items-center gap-2 lg:flex">
                  <span className="rounded-full border border-border bg-muted/60 px-3 py-1 text-[11px] font-semibold text-muted-foreground">
                    {roleLabel}
                  </span>
                  <ThemeToggle />
                </div>
              </div>
            </header>

            <main className="flex-1 px-4 py-6 sm:px-6 xl:px-8 2xl:px-10">{children}</main>
          </div>
        </div>
      </div>
    </div>
  )
}
