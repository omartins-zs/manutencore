<div align="center">

<h1>
  <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/laravel/laravel-original.svg" width="32" alt="Laravel" />
  <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/react/react-original.svg" width="32" alt="React" />
  <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/typescript/typescript-original.svg" width="32" alt="TypeScript" />
  <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/postgresql/postgresql-original.svg" width="32" alt="PostgreSQL" />
  <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/redis/redis-original.svg" width="32" alt="Redis" />
  <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/docker/docker-original.svg" width="32" alt="Docker" />
  Manutencore
</h1>

<p>
  <img alt="PHP 8.4+" src="https://img.shields.io/badge/PHP-8.4%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" />
  <img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" />
  <img alt="React 18" src="https://img.shields.io/badge/React-18-149ECA?style=for-the-badge&logo=react&logoColor=white" />
  <img alt="TypeScript 5" src="https://img.shields.io/badge/TypeScript-5-3178C6?style=for-the-badge&logo=typescript&logoColor=white" />
  <img alt="PostgreSQL" src="https://img.shields.io/badge/PostgreSQL-16-336791?style=for-the-badge&logo=postgresql&logoColor=white" />
  <img alt="Redis" src="https://img.shields.io/badge/Redis-7-DC382D?style=for-the-badge&logo=redis&logoColor=white" />
  <img alt="Docker" src="https://img.shields.io/badge/Docker-Compose-2496ED?style=for-the-badge&logo=docker&logoColor=white" />
</p>

<p>
  SaaS fullstack para gestão de manutenção preventiva, corretiva e operacional de equipamentos, com agenda, alertas, histórico técnico, peças, checklist e operação multiempresa.
</p>

<cite>Descrição resumida do objetivo do sistema: centralizar equipamentos, ordens, planos, alertas e execução técnica em um produto SaaS pronto para demo e evolução comercial.</cite>

</div>

<h4 align="center">✅ Manutencore 🚀 Em desenvolvimento avançado ⚙️</h4>

---

## 🏗️ Arquitetura do Projeto

- **Tipo:** 🧱 Monólito
- **Classificação:** aplicação fullstack com backend Laravel e frontend React/Inertia no mesmo repositório
- **Como está organizado:** regras de negócio no backend (`app/Actions`, `app/Services`, `app/Policies`, `app/Jobs`) e interface administrativa/técnica em `resources/js`

---

## 📝 Descrição

O **Manutencore** é um sistema SaaS para empresas que precisam controlar manutenção preventiva e operacional de equipamentos, reduzir falhas inesperadas e manter rastreabilidade técnica da operação.

O projeto já entrega uma base comercial forte com:
- multiempresa por `company_id`
- gestão de equipamentos, categorias, planos e ordens
- calendário operacional semanal e mensal
- alertas automáticos
- checklist com evidência por foto
- peças e estoque
- relatórios operacionais e executivos
- portal do técnico

---

## 🚦 Status do Projeto

- Produto funcional para demo e evolução comercial
- Núcleo operacional implementado
- Documentação e qualidade de código ativas
- Roadmap de evolução mantido em [docs/PRODUCT_TODO.md](./docs/PRODUCT_TODO.md)

---

## 🔥 Pré-requisitos

### Ambiente local
- PHP **8.4+**
- Composer **2+**
- Node.js **22+** recomendado
- npm **10+** recomendado
- PostgreSQL **16+** recomendado
- Redis **7+** recomendado

### Ambiente com Docker
- Docker Desktop atualizado
- Docker Compose

---

## 🚀 Tecnologias Utilizadas

### Backend
- **PHP 8.4+**
- **Laravel 13**
- **Inertia.js (server-side adapter)**
- **Laravel Policies**
- **Laravel Notifications**
- **Laravel Scheduler**
- **Laravel Queue**
- **Pest**
- **Larastan / PHPStan**
- **Laravel Pint**

### Frontend
- **React 18**
- **TypeScript 5**
- **Vite 8**
- **Tailwind CSS**
- **shadcn/ui**
- **TanStack Table**
- **React Hook Form**
- **Zod**
- **Sonner**
- **Lucide React**

### Infraestrutura
- **PostgreSQL**
- **Redis**
- **Docker + Docker Compose**
- **Nginx**
- **PHP-FPM**

### Padrões e organização
- MVC + ações e serviços por domínio
- isolamento multiempresa por tenant lógico
- soft delete em entidades operacionais
- auditoria e histórico operacional
- testes automatizados de feature e regras de negócio

---

## 🔨 Funcionalidades

- Autenticação com cadastro inicial de empresa e usuário owner
- Login com acesso seedado para demonstração
- Multiempresa com isolamento por `company_id`
- Dashboard com KPIs operacionais
- Gestão de equipamentos e categorias
- Planos de manutenção preventiva com periodicidade
- Geração automática de ordens por comando/scheduler
- Ordens preventivas e corretivas
- Reagendamento com conflito de agenda
- Calendário operacional com visão semanal e mensal
- Drag-and-drop de reagendamento no calendário
- Checklist operacional com item de foto obrigatória
- Upload real de anexos para equipamento, plano e ordem
- Alertas de manutenção atrasada
- Alertas de estoque mínimo
- Alertas de garantia próxima do vencimento
- Alertas de equipamento crítico sem manutenção recente
- Gestão de peças, consumo e movimentação de estoque
- Chamados corretivos com conversão em ordem
- Portal simplificado do técnico
- Relatórios executivos com MTTR, backlog e custos
- Gestão administrativa de usuários
- Auditoria e histórico operacional
- Tema claro/escuro

---

## 🎯 Sobre o Projeto

Sistema desenvolvido demonstrando boas práticas de desenvolvimento, arquitetura limpa e organização de código, com foco em escalabilidade e manutenção.

---

## 📸 Preview do Projeto

🚧 Preview não disponível no projeto.

---

## 📁 Documentação do Projeto

Arquivos relevantes encontrados no repositório:
- [docs/PRODUCT_TODO.md](./docs/PRODUCT_TODO.md) — roadmap funcional do produto
- [Performance_Otimizacao_Docker.md](./Performance_Otimizacao_Docker.md) — guia/prompt de otimização de ambiente Docker

---

## 💻 Comandos

### Subir tudo do zero com Docker

```bash
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan migrate:fresh --seed --force
docker compose exec app php artisan optimize:clear
```

### Limpeza e rebuild de caches do Laravel

```bash
php artisan optimize:clear
php artisan clear-compiled
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan route:cache
php artisan view:clear
php artisan view:cache
php artisan icons:clear
php artisan icons:cache
php artisan config:clear
```

### Ambiente Docker completo

```bash
docker compose down -v --remove-orphans
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate:fresh --seed --force
docker compose exec app php artisan storage:link
docker compose exec app php artisan optimize:clear
```

### Desenvolvimento local sem Docker

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --force
npm install
npm run dev
php artisan serve
```

### Desenvolvimento com script do Composer

```bash
composer run dev
```

### Frontend

```bash
npm install
npm run dev
npm run build
```

### Qualidade e testes

```bash
composer lint
composer analyse
composer test
composer test:coverage
```

### Scheduler e automações

```bash
php artisan maintenance:generate-orders --with-alerts
php artisan alerts:generate-operational
php artisan queue:work
```

### Teste de notificação

```bash
php artisan maintenance:test-notification --email=test@example.com
php artisan maintenance:test-notification --email=test@example.com --queue
```

> ⚠️ Estes são comandos básicos. Verifique no projeto arquivos como: README.md, COMO_EXECUTAR.md ou docs/ para instruções completas.

---

## 🐳 Serviços do Docker

Após subir o ambiente:
- **Aplicação/Nginx:** [http://localhost:8080](http://localhost:8080)
- **Vite:** [http://localhost:5173](http://localhost:5173)
- **PostgreSQL:** `localhost:5433`
- **Redis:** `localhost:6379`

---

## 🔑 Acessos Iniciais

Depois do seed:
- `owner@manutencore.test` / `password`
- `admin@manutencore.test` / `password`
- `tecnico@manutencore.test` / `password`
- `viewer@manutencore.test` / `password`

---

## 🧱 Estrutura do Projeto

```bash
app/
  Actions/
  Console/
  Enums/
  Http/
  Jobs/
  Models/
  Notifications/
  Policies/
  Services/
  Support/
database/
  factories/
  migrations/
  seeders/
docker/
  nginx/
  php/
  scripts/
docs/
resources/
  css/
  js/
routes/
tests/
```

---

## 🧪 Qualidade do Projeto

Validações já integradas ao fluxo:
- Laravel Pint
- Larastan / PHPStan
- Pest
- Hooks de Git em `.githooks/`

Comandos relevantes do projeto:
- `composer lint`
- `composer analyse`
- `composer test`
- `composer test:coverage`
- `composer hooks:install`

---

## 📝 Melhorias Futuras

- [ ] Resize visual da duração da ordem no calendário
- [ ] Drag-and-drop para troca direta de técnico na agenda
- [ ] QR Code com fluxo real por equipamento
- [ ] Múltiplas unidades por empresa
- [ ] Integração com WhatsApp
- [ ] Billing / white-label
- [ ] Aprovações e workflow
- [ ] Cobertura de testes em 100%
- [ ] Preview visual do produto no repositório

---

## 🖋️ Dicas

- O projeto usa `scheduler` e `queue`, então para simular o fluxo completo vale manter Redis e worker ativos.
- Em ambiente Docker no Windows, o primeiro acesso pode ser mais lento logo após subir os containers; depois do aquecimento a navegação tende a ficar melhor.
- O calendário operacional já suporta visão semanal e mensal com reagendamento via drag-and-drop.

---

<div align="center">

Feito com ❤️ por Gabriel Martins 🚀

</div>
