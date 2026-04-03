import { Head, Link } from "@inertiajs/react"

export default function Welcome() {
  return (
    <>
      <Head title="Manutencore" />
      <div className="min-h-screen bg-slate-950 text-slate-100">
        <div className="mx-auto flex min-h-screen max-w-6xl flex-col justify-center gap-16 px-6 py-16">
          <div className="grid gap-10 lg:grid-cols-[1.2fr,0.8fr] lg:items-center">
            <div className="space-y-6">
              <p className="text-xs uppercase tracking-[0.35em] text-sky-300">
                Manutencore
              </p>
              <h1 className="max-w-3xl text-4xl font-semibold tracking-tight text-white sm:text-6xl">
                Controle manutenção antes que a operação pare.
              </h1>
              <p className="max-w-2xl text-lg text-slate-300">
                Um SaaS para empresas que precisam organizar ativos, preventivas, chamados corretivos, estoque de peças e rastreabilidade técnica em um só lugar.
              </p>
              <div className="flex flex-wrap gap-3">
                <Link
                  href={route("login")}
                  className="rounded-lg bg-sky-500 px-5 py-3 text-sm font-medium text-slate-950 transition hover:bg-sky-400"
                >
                  Entrar na plataforma
                </Link>
                <Link
                  href={route("register")}
                  className="rounded-lg border border-slate-700 px-5 py-3 text-sm font-medium text-white transition hover:border-slate-500"
                >
                  Criar conta
                </Link>
              </div>
            </div>

            <div className="rounded-3xl border border-slate-800 bg-slate-900/80 p-6 shadow-2xl shadow-sky-950/40">
              <div className="grid gap-4 sm:grid-cols-2">
                <Metric title="Ordens atrasadas" value="07" tone="text-rose-300" />
                <Metric title="Preventivas hoje" value="14" tone="text-sky-300" />
                <Metric title="Peças críticas" value="03" tone="text-amber-300" />
                <Metric title="Downtime evitado" value="126h" tone="text-emerald-300" />
              </div>
              <div className="mt-6 rounded-2xl border border-slate-800 bg-slate-950/70 p-4 text-sm text-slate-300">
                <p className="font-medium text-white">Fila operacional da manhã</p>
                <ul className="mt-3 space-y-2">
                  <li>08:30 · Central VRF Recepção · Preventiva mensal</li>
                  <li>10:00 · Gerador torre B · Checklist de inspeção</li>
                  <li>13:30 · Van 014 · Chamado corretivo convertido em ordem</li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>
    </>
  )
}

function Metric({
  title,
  value,
  tone,
}: {
  title: string
  value: string
  tone: string
}) {
  return (
    <div className="rounded-2xl border border-slate-800 bg-slate-950/80 p-4">
      <p className="text-sm text-slate-400">{title}</p>
      <p className={`mt-2 text-3xl font-semibold ${tone}`}>{value}</p>
    </div>
  )
}
