# Plugin and standalone capability inventory

## Baseline

The source comparison uses plugin `develop` at
`e525e042f0855b665dfd50479147a5c17ea5ced6`, checked on 2026-11-30. This plugin
commit is a synthetic test-fixture correction over `96cd68d`; it changes no
plugin runtime code. The standalone workflow pins the current plugin head. The
integration rows below reflect the Phase 2 standalone changes on top of the
`cd52ac011994ebca385521eb979ffd820b0c2829` audit checkpoint.

The plugin checkout available locally has uncommitted changes and is behind its
remote branch. It was used read-only; this inventory is based on fetched
`origin/develop`, not those local modifications.

## User workflows

| Capability | Plugin `develop` | Standalone `develop` | Assessment |
| --- | --- | --- | --- |
| WordPress identity, session, owner checks and persistence | Canonical plugin and WordPress services | Reuses the same WordPress session, capabilities and plugin services | Aligned by design |
| Swim workouts, manual entry/import, plans, structured workouts, events and goals | Existing owner-scoped services and plugin screens | Standalone handlers and screens call those services | Existing parity; retain the current integration tests |
| Goals | One-time performance, date-range distance, monthly distance, weekly frequency, PB improvement, duration/count goals, single-workout PB, text parsing and achievement history | Standalone calls owner-scoped goal validation/create/list/calendar/delete services; plugin parser previews/imports text in an all-or-none transaction; recurring periods show persisted achievements | Implemented against plugin v1.6-goals-milestones contract; standalone one-time optional targets remain compatible |
| Workout detail | Sport-specific cadence labels, recorded swim interval presentation and measured five-zone HR analysis | Standalone uses plugin detail-presentation interval grouping and owner-scoped `Heart_Rate_Zones`; no averages-based inference or raw sample projection | Implemented against pinned plugin detail/HR services; synthetic samples verify coverage for all seven supported workout types, with missing thresholds/data states preserved |
| Duplicate review and totals | `Workout_Reconciliation` supplies owner-only pairwise candidates, revision-checked link/dismiss/clear actions and preferred-row filtering; history records remain intact | Standalone review screen delegates every decision to the plugin and applies the plugin filter to Workout Log totals; calendar, analytics, goals and public totals remain governed by plugin services | Implemented in Phase 1; synthetic checks cover owner/manage-all isolation, source matching, stale actions, pairwise limits, private/public totals, and retained history |
| Evaluations | Personal bests, progression, comparisons, pool analytics, training trends, readiness and plan evaluation | Corresponding standalone evaluation screens and adapters are present | Existing parity; keep each service's evidence and privacy limits |
| Garmin workouts, measurements and history | Plugin-owned import and synchronization services | Garmin setup, imports, measurements, history and synchronization screens | Existing parity through plugin services |
| Private land activities | Running, walking, cycling, hiking and indoor rowing; owner/capability scoped and formatted using swimmer unit preferences | Calendar, Workout Log, totals, details and Garmin sync selection now expose all five through plugin services | Implemented in Phase 3; remain excluded from swimming analytics and goals |
| Public workout sharing | Canonical `Workout_Visibility` service allows pool, open-water, running, walking, cycling, hiking and indoor rowing; owner opt-in, global consent, route consent and whitelist DTO | Standalone sharing adapter delegates authorization and public query/read to that service; public page labels all seven types | Implemented in Phase 4; synthetic service/HTTP tests cover private-by-default, owner sharing, revocation and safe rendering for cycling, hiking and indoor rowing |
| Import provenance and synchronization health | `Workout_Import_Diagnostics::for_owner()` and `Sync_Health::for_owner()` provide owner-only safe projections | Workout details and Settings → Synchronization Health adapt those services through strict display allowlists | Implemented in Phase 5; synthetic checks cover missing data, owner isolation, status privacy and omission of credentials, raw errors, identifiers, filenames, payloads, notes, routes and samples, including deliberately hostile service projections |
| iHealth connection and measurements | Plugin OAuth and private weight and blood-pressure/pulse import workflows (`admin/class-admin-ihealth.php`, `includes/class-ihealth-*`) | Standalone screen calls the same OAuth, encrypted settings and bounded import services. Restricted to WordPress administrators, matching plugin permissions. | Implemented in Phase 2; imports remain private and expose counts only |
| Health Connect connection lifecycle | Plugin authorization, one-time token management and owner-scoped import receiver (`includes/class-health-connect-*`) | Standalone screen issues/revokes the existing owner token; plaintext appears once in a private no-store response. Android remains the importer. | Implemented in Phase 2; no new token store or import database |
| Plugin administration, blocks and shortcodes | Site-wide and WordPress-specific controls and presentation | WordPress remains reachable from the configured Main Site link | Keep these WordPress-native; they are not standalone application screens |

## Implementation boundary

Integration screens call the plugin's existing authorization, import and storage
services. iHealth remains administrator-only because the plugin enforces that
policy. Health Connect requires the swimmer's own workout-management capability.
Credentials, tokens, imported records, migrations and calculations remain
WordPress/plugin-owned. No new app database or copied integration logic was added.

The audit did not use the live site and does not establish which plugin version
is deployed there. It also did not modify the plugin checkout.
