# Change fragments

Parallel lanes never edit the shared ledgers (`CHANGELOG.md`, the Recorded core edits table in `.agents/context/guides/rebrand-boundary.md`) directly. Each lane adds its own file under `changes/`, and `make changes` folds the fragments into the ledgers at release.

## Files

| File | Holds |
| ---- | ----- |
| `changes/<bead>.md` | One or more CHANGELOG bullets, one per line, in the existing shape (`* [fixed] ...`, `* [feature] ...`, `* [enhancement] ...`, `* [security] ...`, or an existing repo tag such as `* [docs] ...`), complete sentences ending in a period. |
| `changes/<bead>.core.md` | One or more table rows for the Recorded core edits table in `.agents/context/guides/rebrand-boundary.md`: `\| File \| Change \| Why it could not be an override \|`. |

`<bead>` is the task id (`crm-7722.1`): lowercase, with a hyphen. `README.md` is not a fragment.

## Fold and check

```bash
php scripts/assemble-changes.php            # or: make changes — folds bullets under the topmost Upcoming heading, appends core rows to the table, removes consumed fragments
php scripts/assemble-changes.php --check    # or: make changes-check — validates every fragment and writes nothing (CI)
```

Fragments are read sorted by filename. Assembly is idempotent; a malformed fragment or a missing heading exits non-zero and writes nothing.
