import { InputHTMLAttributes } from "react"

import { cn } from "@/lib/utils"

export default function Checkbox({
  className = "",
  ...props
}: InputHTMLAttributes<HTMLInputElement>) {
  return (
    <input
      {...props}
      type="checkbox"
      className={cn(
        "size-4 rounded border-border bg-background text-primary shadow-sm focus:ring-2 focus:ring-ring/30",
        className,
      )}
    />
  )
}
