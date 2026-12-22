# ⏰ Lifecycle Maintenance

The plugin ships a nightly scheduled task (`maintenance_task`) that runs at **02:00** by default. It processes **each batch with its own effective settings** (per-batch override, otherwise the global default).

For every lab it uses a reference date — `lastreset` when set, otherwise `timecreated` — and:

| Action | Effect |
|--------|--------|
| `None` | Batch is skipped (safe default). |
| `Reset` | Clears all user data, including what users left inside activities (forum posts, submissions, attempts, comments, groups), and enrolments; updates `lastreset`. The course shell is preserved. |
| `Delete` | Removes the course and its registry row permanently. |

Before acting, the task emails a **warning** the configured number of days in advance; after acting, it emails a **summary**. Both go to the batch's responsible teachers and to the editors of each affected course, plus an optional consolidated copy to the administrator. Setting the batch (or global) `lifecycle months`/`action` to `0` disables processing without unregistering the task.
