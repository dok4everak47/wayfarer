# AGENT.md — Wayfarer (Travel Planning Agent)

This repository is the MVP (Phase 0) of **Wayfarer**, a travel-planning agent web application.

## What it is
A web app where a user describes a trip in natural language or a form; an LLM-powered agent
generates a structured day-by-day itinerary draft; the user can export it as an `.ics` calendar file.
This phase runs on FREE data sources only — no paid booking APIs.

## Tech stack
- Laravel 11, Livewire 3, FluxUI, Alpine.js (with Livewire), Vite
- SQLite (MVP)
- LLM: Anthropic API (tool/function calling)
- Free data: Nominatim (POI), OpenRouteService (routing), exchangerate.host (FX)

## Commands
- Install: `composer install` && `npm install`
- Setup: `cp .env.example .env` && `php artisan key:generate` && `php artisan migrate`
- Run: `php artisan serve` (assets: `npm run dev` / `npm run build`)

## Layout
- `app/Services/TripPlannerAgent.php` — agent engine, framework-agnostic
- `app/Agent/Tools/*` — tool adapters (`name()` / `schema()` / `run()`)
- Models: `Trip`, `ItineraryDay`, `ItineraryItem`, `UserPreference`
- Docs: `travel-agent-design.md`, `travel-agent-handoff-brief.md`

## In scope (Phase 0)
Input → draft itinerary → FluxUI timeline → export `.ics`.

## Out of scope (do not implement yet)
Drag editing, real booking links, calendar OAuth, preference memory, social features.

## Non-negotiable rules
- LLM orchestrates only; all times/prices/links must come from real tool data (no fabrication).
- Cache + rate-limit free APIs (Nominatim 1 req/s). Keys live in `.env`, never in code.
- Light/dark/system theme toggle is mandatory and must persist.
- Keep code clean and runnable; planning should finish in < 8s.
