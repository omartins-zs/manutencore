import "../css/app.css"
import "./bootstrap"

import { createInertiaApp } from "@inertiajs/react"
import { resolvePageComponent } from "laravel-vite-plugin/inertia-helpers"
import { createRoot } from "react-dom/client"

import { ThemeProvider } from "@/Components/theme-provider"
import { Toaster } from "@/Components/ui/sonner"

const appName = import.meta.env.VITE_APP_NAME || "Manutencore"

createInertiaApp({
  title: (title) => `${title} - ${appName}`,
  resolve: (name) =>
    resolvePageComponent(`./Pages/${name}.tsx`, import.meta.glob("./Pages/**/*.tsx")),
  setup({ el, App, props }) {
    const root = createRoot(el)

    root.render(
      <ThemeProvider>
        <App {...props} />
        <Toaster />
      </ThemeProvider>,
    )
  },
  progress: {
    color: "#0EA5E9",
  },
})

