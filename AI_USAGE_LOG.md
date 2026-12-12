# AI Usage Log — Adiyat Shaik (24141060)

> **Important:** Every file listed below was built with AI assistance, and **I (Adiyat Shaik, not the AI) must be able to open and explain every line of every file listed**.

## F5 Instant Alerts & Feature Tag Cleanup
- **What was generated:** Removed `FEATURE:` tag comments across 69 of my own files; added `saved_search_alerts` migration and `SavedSearchAlert` model; `ProjectPosted` event and synchronous `SendInstantSavedSearchAlerts` listener (with `try/catch` + `Log::error`); `SavedSearchService::alertForProject()` and updated `sendAlerts()` to cooperate without duplicates; event dispatch in `ProjectController@store`; 7 new feature tests in `tests/Feature/SavedSearchTest.php`.
- **What I must explain:** Why `saved_search_alerts` uses a unique `(saved_search_id, project_id)` index and inserts the row before calling `NotificationService::send()`, how `ProjectPosted` fires synchronously after `syncSkills()`, why the listener catches `Throwable` so project creation never fails, and how the scheduled command skips already-alerted projects.
