# 🔐 Security & Compliance

* Two capabilities: `local/virtuallab:manage` (assignable at system for admins and at a course category for delegated teachers) and `local/virtuallab:view`.
* The management page is scoped by category context — admins manage every batch, a delegated teacher only their own; creating a batch is restricted to admins.
* Every write action checks the capability in the correct context and verifies `require_sesskey()`.
* All DB queries use named parameters — no SQL injection surface.
* Cross-batch ownership check on every reset and delete: a lab can only be modified via the batch it was created in. Batch subcategory deletion is guarded so only an empty, plugin-owned subcategory is ever removed.
* The only personal data stored is the responsible-teacher assignment per batch (`local_virtuallab_batch_teachers.userid`). The Privacy Provider declares it, scoped to the batch's category context, and supports export/deletion (single user, a set of users, or the whole context).
