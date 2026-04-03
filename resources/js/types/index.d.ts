import { AuthUser, Company } from "./domain"

export interface User extends AuthUser {
  email_verified_at?: string | null
}

export type PageProps<
  T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
  auth: {
    user: User
    company?: Company | null
  }
  flash: {
    success?: string | null
    error?: string | null
  }
  errors: Record<string, string>
}
