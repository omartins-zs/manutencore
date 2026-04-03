import { Link } from "@inertiajs/react"
import { PropsWithChildren, ReactNode } from "react"

import { buttonVariants } from "@/Components/ui/button"
import { cn } from "@/lib/utils"

type Props = PropsWithChildren<{
  title: string
  description?: string
  action?: ReactNode
  actionHref?: string
  actionLabel?: string
}>

export function PageHeader({ title, description, action, actionHref, actionLabel, children }: Props) {
  const resolvedAction = action ?? (actionHref && actionLabel ? (
    <Link href={actionHref} prefetch className={cn(buttonVariants({ variant: "default", size: "lg" }))}>
      {actionLabel}
    </Link>
  ) : null)

  return (
    <section className="mb-8 flex flex-col gap-5 border-b border-border/80 pb-6 lg:flex-row lg:items-end lg:justify-between">
      <div className="space-y-2">
        <p className="text-xs font-semibold uppercase tracking-[0.3em] text-muted-foreground">Manutencore</p>
        <div>
          <h1 className="text-3xl font-semibold tracking-tight text-foreground sm:text-[2rem]">{title}</h1>
          {description ? <p className="mt-2 max-w-4xl text-sm leading-6 text-muted-foreground">{description}</p> : null}
        </div>
        {children}
      </div>
      {resolvedAction ? <div className="flex shrink-0 flex-wrap items-center gap-2">{resolvedAction}</div> : null}
    </section>
  )
}
