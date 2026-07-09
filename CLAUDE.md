# CLAUDE.md — Wayfarer (Travel Planning Agent)

You are implementing the MVP (Phase 0) of **Wayfarer**, a travel-planning agent web app, in this repo.

## Stack
- Laravel 11 + Livewire 3 + FluxUI + Alpine.js (bundled with Livewire) + Vite
- SQLite for MVP (zero-config)
- LLM: Anthropic API, used via tool/function calling
- Free data sources: Nominatim (POI search), OpenRouteService (routing), exchangerate.host (FX)

## How to run
- `composer install` && `npm install`
- `cp .env.example .env` && `php artisan key:generate`
- `php artisan migrate`
- Dev server: `php artisan serve` (default :8000)
- Assets: `npm run dev` (watch) / `npm run build`

## Architecture
- Agent engine: `app/Services/TripPlannerAgent.php` — decoupled from HTTP, reusable by controllers/commands/API
- Tools: `app/Agent/Tools/*` — adapter pattern, each implements `name()/schema()/run()`
- Models: `Trip`, `ItineraryDay`, `ItineraryItem`, `UserPreference`
- Reference docs in repo root: `travel-agent-design.md` (full design), `travel-agent-handoff-brief.md` (task brief)

## Scope — Phase 0 ONLY
- Input (natural language + structured form) → Agent generates draft itinerary → FluxUI timeline render → export `.ics`
- Do NOT build yet: drag-and-drop editing, real booking deep-links, calendar OAuth, long-term preference memory, social/sharing

## Hard constraints (do not violate)
- LLM only orchestrates. All factual data (times, coordinates, prices, links) MUST come from real tool responses. No hallucinated values.
- Free APIs must be cached + rate-limited (Nominatim = 1 req/s). Never hardcode keys — use `.env`.
- Mandatory: light / dark / system theme toggle, persisted via localStorage, smooth transition.
- Target: single planning run < 8s; clean, runnable code; brief README with run steps.

## Conventions
- PSR-12. Use Livewire for interactivity; do NOT build a separate SPA.
- Keep agent logic framework-agnostic (no `request()`/`auth()` inside the service).
- Prefer FluxUI components over hand-rolled markup for consistent premium look.
