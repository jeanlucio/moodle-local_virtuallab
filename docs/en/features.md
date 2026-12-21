# ✨ Features

* 🗂 **Batch creation:** Create N lab courses in one step, each with a unique short name, inside the batch's own subcategory.
* 🔓 **Key-free enrolment:** Students join straight from the panel — one click picks the role (editor or visitor) and enrols them through the course manual enrolment instance. There are no enrolment keys to share or manage.
* 👥 **Multiple responsible teachers:** A batch can have several responsible teachers; all of them manage the batch and receive its notifications.
* 🎓 **Delegated management:** Responsible teachers get a scoped role on their batch subcategory, giving them full control of *their own* lab courses (edit content, grades and enrolments, enter without enrolling) — but no access to the rest of the platform.
* 🖥 **Self-service student panel:** Authenticated students see every lab in the batch, its current status, and join with a single click; joining as editor asks for confirmation, and a student can leave a lab they already joined to free the slot and switch.
* 🚦 **Lab status logic:** Labs are automatically classified as *Available*, *In use*, or *Full* based on the number of enrolled editors.
* 🔒 **One-editor-anywhere rule:** A student who is already an editor in one lab cannot take the editor slot in another lab in the same batch — they can still join as visitor.
* ✏️ **Edit batch:** Rename a batch, add or remove co-responsible teachers, change the lab name prefix, and override lifecycle settings per batch. Who cannot search the site users (a delegated teacher) adds a co-responsible by their exact email address.
* ⚙️ **Per-batch settings:** Each batch can override the global defaults for editors-per-lab and the lifecycle policy (months, action, warning days); leaving a field empty inherits the site default.
* 📋 **Shared checklist task list (optional):** When the [Teacher Checklist](https://github.com/jeanlucio/moodle-block_teacher_checklist) block is installed, a task list field appears in the batch edit form; tasks entered there are automatically provisioned into the Teacher Checklist block of every new lab and the block is added to each lab automatically. An **Apply to existing labs** button retroactively syncs the task list to labs already created. The feature degrades silently when the block is absent.
* 🔗 **Shareable panel URL:** Managers can copy and share a direct link to each batch's student panel.
* ♻️ **Reset / 🗑 delete / ☑️ bulk:** Reset clears user data and enrolments, restores the course name to its original value, and keeps the course shell; delete removes the course and registry row; bulk actions reset or delete several labs at once.
* 🏭 **Delete batch:** Removes a whole batch, its labs and its subcategory.
* ⏰ **Automatic lifecycle maintenance:** A nightly scheduled task resets or deletes overdue labs, applying each batch's own settings, with advance warning emails.
* 📅 **Visible lifecycle deadline:** A single "Scheduled: reset/delete on DATE" notice sits above the manage list and the student panel; it expands to per-lab dates only when individual resets cause deadlines to diverge.
* 🛡 **Safe recount on policy change:** Enabling or tightening the lifecycle (globally or per batch) restarts the countdown from that moment for all existing labs, and with warning emails on, no lab is ever processed before the full warning period has passed since its warning.
* 📧 **Lifecycle notifications:** Warning and summary emails are sent to the responsible teachers and to each affected course's editors; the administrator copy is optional.
* 🙋 **Helpful access notice:** A logged-in visitor who reaches a lab course without access sees a notice naming the responsible teacher(s) to contact.
* 🔔 **Batch assignment notification:** When a teacher is added to a batch they receive a Moodle notification (bell) and an email containing the management link. The `batch_assigned` message provider can be configured per-user under **Preferences → Message**.
* 🔗 **Teacher navigation shortcut:** Responsible teachers see a **Manage Virtual Lab** link directly in the Moodle top bar (and mobile menu) without needing an admin-supplied URL.
* 🔐 **Ownership guard & audit events:** Every write operation validates that the lab belongs to the expected batch; events are emitted on course reset, course deletion and batch deletion.
* 📊 **Usage report:** Paginated batch overview plus a per-student event breakdown for each lab, with CSV and Excel export at both levels.
