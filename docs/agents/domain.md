# Domain Docs

How engineering skills consume this repo's domain documentation when exploring
the codebase.

## Before exploring, read these

- **`GLOSSARY.md`** at the repo root: defines the DPR injection molding,
  machine monitoring, quality analytics, and offline sync vocabulary.
- **`docs/adr/`**: read ADRs that touch the area you are about to work in
  (`0001` through `0003` at initial Laravel 13 port).

## File structure

Single-context repo:

```
/
├── GLOSSARY.md
├── MIGRATION.md
└── docs/
    ├── adr/
    └── agents/
```

New glossary terms go into `GLOSSARY.md` (keeping its `**Term**:` + `_Avoid_:`
format, strictly free of implementation details); new architectural decisions
go into `docs/adr/NNNN-<slug>.md`.

## Use the glossary's vocabulary

Name domain concepts in code, tests, tickets, and reviews using the canonical
terms from `GLOSSARY.md`. Avoid synonyms listed under `_Avoid_`.

## Flag ADR conflicts

If a proposed change contradicts an existing ADR, surface it explicitly rather
than overriding silently.
