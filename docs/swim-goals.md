# Standalone swim goals

The standalone Goals screen operates on the installed plugin's owner-scoped goal
table and uses its `Swim_Goals` service for the current v1.6 goal contract. WordPress
remains the sole identity, database and migration authority. The app adds no goal
schema and never runs migrations. Every goal read, write, progress calculation,
calendar marker and delete is restricted to the signed-in cookie owner and that
owner's existing workout-management capability, including for users who can manage
all swimmers elsewhere in WordPress.

## Supported goals

- **One-time performance:** retains the standalone's optional distance/pace
  compatibility behavior; evaluated performances remain course-specific.
- **Date-range distance:** cumulative pool and open-water distance in the inclusive
  range, or one-workout distance when Single Workout is selected. Progress stops at
  the first qualifying swim and is capped at the target.
- **Monthly distance:** each calendar month is evaluated separately; achieved months
  retain the plugin's first completing swim date and immutable milestone.
- **Weekly frequency:** counts distinct pool/open-water records in complete
  Monday–Sunday weeks; reconciled duplicate copies do not count twice.
- **Personal-best improvement:** compares the exact distance, meter/yard course and
  stroke with the baseline recorded at goal creation.
- **Duration and count:** date-range duration, longest single-workout duration and
  pool/open-water workout count use the plugin's owner-scoped calculations.
- **Single-workout PB:** uses the plugin's canonical workout-distance and time
  comparison.

New goal types are offered only when the installed plugin exposes their constants
and validation service. The adapter passes submitted fields through
`Swim_Goals::normalize_input()` and creates records with `Swim_Goals::create()`.
If a goal type is unavailable, it is omitted from the selector; unavailable text
import shows an update notice. Plugin validation errors are returned as controlled
form errors. Existing one-time compatibility is retained because the standalone
supports distance-only and pace-only targets not accepted by the current native
one-time form contract.

## Progress, duplicate records and history

For plugin-native goals, `Swim_Goals::list_for_user()` supplies progress and
achievement snapshots. A linked duplicate contributes only its preferred workout
to the totals covered by the plugin contract. Both recordings remain in individual
history. Pool and open-water workouts count where defined; land sports are not
included. Distance targets are stored in canonical meters and displayed in the
selected meter or yard unit. One-time performances retain separate meter/yard
courses and stroke evidence.

Monthly and weekly goals show every plugin-returned period with its status and
completion date. The service persists achievement rows; standalone display does
not recompute or rewrite them. Other achieved goal types show the service's
immutable completion date and the progress values it returns. Corrections to
source workouts cannot rewrite the plugin's saved milestone.

## Text preview and import

Text is parsed only by the plugin's `Goal_Text_Importer::parse()` using the owner's
swim-course preference. Preview has no write side effects. Import reparses the
submitted text, validates every definition with `Swim_Goals::normalize_input()`,
then creates each goal with `Swim_Goals::create()` inside one WordPress database
transaction. If any validation or create operation fails, the batch rolls back.
Only the signed-in owner may preview or import; no owner selector, public endpoint,
or second storage path is added.

## Calendar

Private calendar markers delegate to `Swim_Goals::calendar_markers()` for current
plugin-native goal types. The standalone retains its prior marker path for its
one-time optional-target compatibility goals. Markers remain owner/capability
checked and are not exposed through public workout sharing.
