import { PropsWithChildren, ReactNode } from "react"

import { AppShell } from "@/Components/layout/app-shell"

export default function AuthenticatedLayout({
  children,
  header,
}: PropsWithChildren<{ header?: ReactNode }>) {
  return (
    <AppShell>
      {header ? <div className="mb-6">{header}</div> : null}
      {children}
    </AppShell>
  )
}
