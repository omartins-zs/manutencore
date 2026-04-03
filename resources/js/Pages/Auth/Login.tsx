import Checkbox from "@/Components/Checkbox"
import InputError from "@/Components/InputError"
import InputLabel from "@/Components/InputLabel"
import PrimaryButton from "@/Components/PrimaryButton"
import TextInput from "@/Components/TextInput"
import GuestLayout from "@/Layouts/GuestLayout"
import { Head, Link, useForm } from "@inertiajs/react"
import { FormEventHandler } from "react"

type DemoAccess = {
  label: string
  email: string
  password: string
}

type LoginProps = {
  status?: string
  canResetPassword: boolean
  demoAccess?: DemoAccess | null
}

const copy = {
  eyebrow: "Acesso",
  title: "Entrar no Manutencore",
  description:
    "Acompanhe manuten\u00e7\u00f5es, ordens e alertas da sua opera\u00e7\u00e3o em um \u00fanico painel.",
  remember: "Manter sess\u00e3o ativa",
  forgotPassword: "Esqueci minha senha",
  noAccount: "Ainda n\u00e3o tem conta?",
  createCompany: "Criar empresa",
  seedUser: "Usu\u00e1rio inicial",
  passwordLabel: "Senha",
} as const

export default function Login({ status, canResetPassword, demoAccess }: LoginProps) {
  const { data, setData, post, processing, errors, reset } = useForm({
    email: "",
    password: "",
    remember: false,
  })

  const submit: FormEventHandler = (event) => {
    event.preventDefault()

    post(route("login"), {
      onFinish: () => reset("password"),
    })
  }

  return (
    <GuestLayout>
      <Head title="Entrar" />

      <div className="space-y-6">
        <div className="space-y-2">
          <p className="text-xs uppercase tracking-[0.3em] text-muted-foreground">{copy.eyebrow}</p>
          <h1 className="text-2xl font-semibold text-foreground">{copy.title}</h1>
          <p className="text-sm leading-6 text-muted-foreground">{copy.description}</p>
        </div>

        {status ? (
          <div className="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300">
            {status}
          </div>
        ) : null}

        <form onSubmit={submit} className="space-y-5">
          <div className="space-y-2">
            <InputLabel htmlFor="email" value="E-mail" />
            <TextInput
              id="email"
              type="email"
              name="email"
              value={data.email}
              autoComplete="username"
              isFocused
              onChange={(event) => setData("email", event.target.value)}
            />
            <InputError message={errors.email} />
          </div>

          <div className="space-y-2">
            <InputLabel htmlFor="password" value="Senha" />
            <TextInput
              id="password"
              type="password"
              name="password"
              value={data.password}
              autoComplete="current-password"
              onChange={(event) => setData("password", event.target.value)}
            />
            <InputError message={errors.password} />
          </div>

          <label className="flex items-center gap-3 text-sm text-muted-foreground">
            <Checkbox
              name="remember"
              checked={data.remember}
              onChange={(event) => setData("remember", event.target.checked)}
            />
            {copy.remember}
          </label>

          <div className="flex flex-col gap-3 pt-2 sm:flex-row sm:items-center sm:justify-between">
            {canResetPassword ? (
              <Link
                href={route("password.request")}
                className="text-sm text-primary underline-offset-4 transition hover:underline"
              >
                {copy.forgotPassword}
              </Link>
            ) : (
              <span />
            )}

            <PrimaryButton className="w-full sm:w-auto" disabled={processing}>
              {processing ? "Entrando..." : "Entrar"}
            </PrimaryButton>
          </div>

          <div className="border-t border-border pt-4 text-sm text-muted-foreground">
            {copy.noAccount}{" "}
            <Link href={route("register")} className="font-medium text-primary underline-offset-4 hover:underline">
              {copy.createCompany}
            </Link>
          </div>
        </form>

        {demoAccess ? (
          <div className="rounded-xl border border-border bg-muted/40 p-4 text-xs text-muted-foreground">
            <p>
              {copy.seedUser}: <strong className="text-foreground">{demoAccess.email}</strong> | {copy.passwordLabel}:{" "}
              <strong className="text-foreground">{demoAccess.password}</strong>
            </p>
          </div>
        ) : null}
      </div>
    </GuestLayout>
  )
}
