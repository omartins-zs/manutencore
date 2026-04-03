import { Link } from "@inertiajs/react"
import { ComponentProps } from "react"

import { buttonVariants } from "@/Components/ui/button"
import { cn } from "@/lib/utils"

type Props = Omit<ComponentProps<typeof Link>, "size" | "className"> & {
  className?: string
  variant?: "default" | "outline" | "secondary" | "ghost" | "destructive" | "link"
  size?: "default" | "xs" | "sm" | "lg" | "icon" | "icon-xs" | "icon-sm" | "icon-lg"
}

export function ActionLink({
  className,
  variant = "outline",
  size = "default",
  prefetch = true,
  ...props
}: Props) {
  return (
    <Link
      prefetch={prefetch}
      className={cn(buttonVariants({ variant, size }), className)}
      {...props}
    />
  )
}
