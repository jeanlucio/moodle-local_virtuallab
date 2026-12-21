# 🧪 Automated Tests

Virtual Lab ships with PHPUnit (unit/integration) and Behat (acceptance) test suites. Every CI push runs both against the full matrix (Moodle 4.5 → 5.2, PostgreSQL and MariaDB).

#### Unit & integration tests (PHPUnit)

| Test file | Cases | What is covered |
|-----------|------:|----------------|
| `batch_manager_test.php` | 12 | Batch create/get, auto subcategory, multiple teachers, delegated-role isolation, update batch, set prefix, listing; batch assignment notifications sent only to new teachers; suspended users excluded; re-saving same list sends no message |
| `batch_settings_test.php` | 2 | Effective settings: global default vs per-batch override |
| `category_manager_test.php` | 3 | Safe deletion guard: empty batch subcategory removed; non-child or non-empty category kept |
| `checklist_integration_test.php` | 7 | `is_available()` with block present; `provision_course()` seeds items, is idempotent, adds block, does not duplicate block; `sync_batch()` provisions all labs and handles empty task list gracefully |
| `course_factory_test.php` | 4 | Correct lab count; labs use the manual enrolment instance and no self instance; all IDs returned; excessive count rejected |
| `course_registry_test.php` | 10 | Ownership checks, bulk lookup and enrol-for-batch validation |
| `enrolment_service_test.php` | 4 | Enrolment success; editor cap rejection; one-editor-per-batch guard; error message covers all block reasons |
| `hook_callbacks_test.php` | 5 | Primary navigation node visible to admins and batch teachers; invisible to regular users, guests and logged-out requests |
| `lifecycle_test.php` | 4 | Deadline summarisation (shared/divergent/disabled); scheduled notice label; component and action label rendering |
| `maintenance_service_test.php` | 7 | Reset/delete behaviour and wrong-batch guards; reset restores original course name; shortname preserved when already taken; batch deletion |
| `maintenance_task_test.php` | 13 | Disabled cases, reset/delete overdue labs, per-batch override, reference-date logic; global and per-batch epoch protects labs after policy tightening; no re-warning on consecutive runs |
| `notification_service_test.php` | 9 | Warning/summary to teachers and editors; admin copy gated by setting; course link; deadline collapsed when shared; per-lab dates shown when divergent |
| `panel_status_test.php` | 8 | Available/in-use/full flags; enrolment and one-editor-per-batch rules; block reason distinction (full vs elsewhere); per-batch maxteachers override |
| `privacy_provider_test.php` | 8 | Metadata declares `local_virtuallab_batch_teachers`; context discovery and user discovery scoped to the batch category context; export writes the batch name; full-context and per-user/per-users deletion; non-category contexts are safely ignored |
| `report_repository_test.php` | 3 | Component label from module pluginname; core component and fallback; action label known and fallback |
| `task_manager_test.php` | 8 | `set_tasks_from_text()` parsing (LF, CRLF, blank lines, trim); `set_tasks()` replace semantics; `get_tasks()` sortorder; `get_tasks_text()` round-trip; empty list edge cases |
| **Total** | **107** | |

```bash
vendor/bin/phpunit --testsuite local_virtuallab_testsuite
```

#### Acceptance tests (Behat)

End-to-end browser tests covering the admin, teacher and student flows.

| Feature | Scenarios | What is covered |
|---------|----------:|----------------|
| `manage_batches.feature` | 3 | Admin creates a batch; a manager edits a batch; admin deletes a batch |
| `manage_labs.feature` | 2 | Creating labs and seeing the student panel URL; resetting a single lab |
| `student_panel.feature` | 5 | Panel header and labs list; enrolling as editor (with confirmation) and landing in the course; the one-editor-per-batch block; leaving a lab to free the slot; guests sent to login |
| **Total** | **10** | |

```bash
vendor/bin/behat --tags @local_virtuallab
```
