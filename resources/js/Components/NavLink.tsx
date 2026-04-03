import { Link } from "@inertiajs/react"
import { ComponentProps } from "react"

import { cn } from "@/lib/utils"

export default function NavLink({
  active = false,
  className = "",
  children,
  ...props
}: ComponentProps<typeof Link> & { active?: boolean }) {
  return (
    <Link
      {...props}
      className={cn(
        "inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium transition",
        active ? "bg-primary text-primary-foreground" : "text-muted-foreground hover:bg-muted hover:text-foreground",
        className,
      )}
    >
      {children}
    </Link>
  )
}
