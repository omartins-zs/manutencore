import { PropsWithChildren } from "react"

export default function InputError({
  message,
  children,
  className = "",
}: PropsWithChildren<{ message?: string | null; className?: string }>) {
  if (!message && !children) {
    return null
  }

  return <p className={`text-sm text-rose-600 ${className}`.trim()}>{message ?? children}</p>
}
