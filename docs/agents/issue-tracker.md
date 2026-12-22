# Issue tracker: Plane

Issues and specs for this repo live in **Plane** (`http://192.168.1.252:8080`),
workspace `padma`, project **PSI** (project UUID `42c85b5c-2b34-4db3-b9f5-f442d180b69f`,
identifiers `PSI-xxx`, e.g. `PSI-343`). GitHub is code hosting only; do not
file GitHub Issues for this repo.

## Conventions

- One issue per work item, identifier `PSI-xxx`, prefixed with `[dpr]` in the
  title when disambiguating across apps in the shared `PSI` project. Reference
  the identifier in commits and deployment notes.
- Access Plane through the **Plane MCP** integration when mounted, or Plane's
  REST API (`/api/v1/workspaces/padma/projects/42c85b5c-2b34-4db3-b9f5-f442d180b69f/...`)
  with `description_html` for rich bodies.
- **No PQL filters:** This self-hosted Plane edition does not support PQL
  queries (`pql` parameter). Fetch known issues with `retrieve` /
  `retrieve_by_identifier`, or call `list` without `pql` and filter
  client-side.
- Triage state is carried by Plane labels (see `triage-labels.md`).
- Blocking edges between tickets use Plane's issue relation
  (`blocked_by` / `blocking`) when supported; otherwise record
  `Blocked by: PSI-xxx, PSI-xxx` as the first line of the issue body.

## When a skill says "publish to the issue tracker"

Create or update a `PSI-xxx` work item in Plane project `PSI` with the title,
HTML-rendered body, and required triage label(s).

## When a skill says "fetch the relevant ticket"

Fetch the `PSI-xxx` work item (by sequence ID or UUID) from Plane project `PSI`.

## Repo-specific rules

- Never touch production databases or servers from local development or tests.
- Staging deploys (`/dpr_staging`) and production cutover (`/dpr` and
  `dpr.padma.co.id`) are owner-gated and recorded on `PSI-343`.
