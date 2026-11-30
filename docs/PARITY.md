# Plugin and standalone capability inventory

## Baseline

This comparison uses standalone `develop` at `cd52ac011994ebca385521eb979ffd820b0c2829`
and plugin `develop` at `e525e042f0855b665dfd50479147a5c17ea5ced6`, checked on
2026-11-30. The plugin commit is a synthetic test-fixture correction over the
previously pinned `96cd68d` commit; the diff contains no runtime-code changes.
The standalone workflow now pins the current plugin head.

The plugin checkout available locally has uncommitted changes and is behind its
remote branch. It was used read-only; this inventory is based on fetched
`origin/develop`, not those local modifications.

## User workflows

| Capability | Plugin `develop` | Standalone `develop` | Assessment |
| --- | --- | --- | --- |
| WordPress identity, session, owner checks and persistence | Canonical plugin and WordPress services | Reuses the same WordPress session, capabilities and plugin services | Aligned by design |
| Swim workouts, manual entry/import, plans, structured workouts, events and goals | Existing owner-scoped services and plugin screens | Standalone handlers and screens call those services | Existing parity; retain the current integration tests |
| Goals | One-time performance, date-range cumulative distance and single-workout distance | Implements those three types, including first completion date and capped progress | Aligned at the current plugin head |
| Evaluations | Personal bests, progression, comparisons, pool analytics, training trends, readiness and plan evaluation | Corresponding standalone evaluation screens and adapters are present | Existing parity; keep each service's evidence and privacy limits |
| Garmin workouts, measurements and history | Plugin-owned import and synchronization services | Garmin setup, imports, measurements, history and synchronization screens | Existing parity through plugin services |
| iHealth connection and measurements | Plugin OAuth and private weight and blood-pressure/pulse import workflows (`admin/class-admin-ihealth.php`, `includes/class-ihealth-*`) | No iHealth screen, route or adapter is present under `app/` or `public/` | **Gap:** expose owner connection state and permitted import actions through the standalone, reusing plugin services |
| Health Connect connection lifecycle | Plugin authorization, one-time token management and owner-scoped import receiver (`includes/class-health-connect-*`) | No Health Connect connection, authorization or revocation screen/route is present under `app/` or `public/` | **Gap:** provide a standalone entry point for the existing plugin authorization lifecycle; do not create another token store or import database |
| Plugin administration, blocks and shortcodes | Site-wide and WordPress-specific controls and presentation | WordPress remains reachable from the configured Main Site link | Keep these WordPress-native; they are not standalone application screens |

## Implementation boundary

The two confirmed gaps concern access to existing integration workflows. Any
standalone work must call the plugin's owner-scoped authorization, import and
storage services. Credentials, tokens, imported records, migrations and
calculations remain WordPress/plugin-owned. No new app database or copied
integration logic is part of the parity work.

The audit did not use the live site and does not establish which plugin version
is deployed there. It also did not modify the plugin checkout.
