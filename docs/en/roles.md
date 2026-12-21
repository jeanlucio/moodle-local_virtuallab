# 👤 Roles & access

| Who | Scope | Can do |
|-----|-------|--------|
| **Administrator** (system `local/virtuallab:manage`) | All batches | Create batches, assign responsible teachers, manage every batch and lab, change global settings. |
| **Responsible teacher** (delegated role on the batch subcategory) | Their own batch only | Create / reset / delete labs, edit the batch, edit course content, grades and enrolments, open the lab courses without enrolling. |
| **Student** | The student panel | Browse the batch labs and join one as editor or visitor. |

The delegated role mirrors the *editingteacher* capabilities (plus "view course without participation"), scoped to the batch subcategory — so a teacher has full control over their labs without seeing or managing the rest of the site.
