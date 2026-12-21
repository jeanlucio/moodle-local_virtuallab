# ⚙️ Settings

Navigate to **Site administration → Plugins → Local plugins → Virtual Lab**. These are **global defaults**; the first four can be overridden per batch from the *Edit batch* form.

| Setting | Description | Default |
|---------|-------------|---------|
| **Maximum editors per lab** | Number of `editingteacher` enrolments allowed before a lab is marked *Full*. | `3` |
| **Lifecycle (months)** | Labs older than this threshold (since last reset or creation) are processed by the nightly task. Set to `0` to disable. | `0` |
| **Automatic action** | What the nightly task does to overdue labs: *None*, *Reset*, or *Delete*. | `None` |
| **Warning days before action** | Days before the action when a warning email is sent. Set to `0` to disable warnings. | `7` |
| **Send a copy to the administrator** | When enabled, the admin also receives a consolidated copy of the lifecycle warning and summary emails. | Off |

The **Manage Virtual Lab** button in the settings page links directly to the management panel.
