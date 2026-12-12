# AI Usage Log — Adiyat Shaik (24141060)

> **Important:** Every file listed below was built with AI assistance, and **I (Adiyat Shaik, not the AI) must be able to open and explain every line of every file listed**.

## F5 Instant Alerts & Feature Tag Cleanup
- **What was generated:** Removed `FEATURE:` tag comments across 69 of my own files; added `saved_search_alerts` migration and `SavedSearchAlert` model; `ProjectPosted` event and synchronous `SendInstantSavedSearchAlerts` listener (with `try/catch` + `Log::error`); `SavedSearchService::alertForProject()` and updated `sendAlerts()` to cooperate without duplicates; event dispatch in `ProjectController@store`; 7 new feature tests in `tests/Feature/SavedSearchTest.php`.
- **What I must explain:** Why `saved_search_alerts` uses a unique `(saved_search_id, project_id)` index and inserts the row before calling `NotificationService::send()`, how `ProjectPosted` fires synchronously after `syncSkills()`, why the listener catches `Throwable` so project creation never fails, and how the scheduled command skips already-alerted projects.

## F2 Project Recommendation Engine (Sprint 4)
- **What was generated:** `ScoringHelper` (shared plain helper for skill-overlap and experience-fit ratios used by both `MatchingService` and `RecommendationService`), `recommendation_weights` in `config/skillbridge.php`, `RecommendationRequest`, `RecommendationService`, `RecommendationController`, `GET /recommendations` route and `"Recommended"` nav link, `recommendations/index.blade.php` (with 3 empty states, `৳` amounts, reasons, and factor breakdown bars), predictable demo proposals in `FreelancerSeeder` (after reordering `ProjectSeeder` before `FreelancerSeeder` in `DatabaseSeeder`), and `tests/Feature/RecommendationTest.php`.
- **What I must explain:** Why `ScoringHelper` is a plain class in `app/Services`, why all projects with any proposal status (including withdrawn/rejected) are excluded, how each of the 5 factors (`skills: 45, category: 15, experience: 15, deadline: 10, interactions: 15`) is computed without N+1 queries, and how the 3 empty states work.
