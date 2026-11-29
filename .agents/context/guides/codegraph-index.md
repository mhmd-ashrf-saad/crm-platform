<!-- Context: guides/codegraph-index.md | Priority: high | Version: 1.0 | Updated: 2026-11-29 -->

# Codegraph Index

This checkout is codegraph-indexed: a code question is answered from the graph
before any file is read. Global agent rules require it; this file records the
local facts that make it work here.

## The index

- `.codegraph/codegraph.db` — one SQLite file, ~32 MB, alongside `-shm`, `-wal`
  and `writer.pid`. About 1,185 files indexed.
- Excluded through **`.git/info/exclude:13`**, not `.gitignore`. The entry is
  local to this clone, so it does not travel: a fresh clone has no index and no
  exclusion, and `git status` stays clean only while that line still exists.

## Refresh before querying

```bash
npx -y @colbymchenry/codegraph@1.6.2 sync .
```

Run it from the repo root before exploring and again after a batch of edits — the
index is a snapshot, not live. It prints `Already up to date` when nothing has
changed since the last run. Pin the version: there is no lockfile behind it.

## Query

```
mcp({tool:"codegraph_explore",
     args:{query:"…", projectPath:"/mnt/Projects/Freelance/crm-platform", maxFiles:3}})
```

`projectPath` is required. Treat the result as already read: verbatim line-numbered
source, blast radius with caller counts, and relationship edges. Do not re-verify it
with grep, and do not re-read a file it printed. Two or three focused calls usually
cover one flow.

A child doing code work needs `mcp,codemode` in its `tools:` allowlist; role
allowlists otherwise exclude the MCP gateway and the child silently greps instead.

## Where it does not help

Verified 2026-11-29 on `make db-reset CONFIRM …`. The index holds code symbols, not
Make or shell text: two queries returned a PHP `guardDestructiveTarget` and an
unrelated `make()` method, while the real guard — inline bash in `Makefile:318`,
`refuse()` at 333 — never appeared.

Fall back to `grep`/`read` for `Makefile` targets and the guards written inside them,
`scripts/*.sh`, config, `deploy/` and docs.

## Related

- Agent workflow rules → [agent-workflow-rules.md](agent-workflow-rules.md)
- The command surface → [../operations/environment-and-deployment.md](../operations/environment-and-deployment.md)
