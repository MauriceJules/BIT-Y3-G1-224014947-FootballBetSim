# 2–3 minute demo script

1. **(0:00)** Show the folder structure (MVC: `app/core`, `models`, `controllers`, `views`) and `database/schema.sql` — 4 tables with PK/FK.
2. **(0:20)** Register a new user → show inline JS validation, then success. Mention `password_hash()` (show hash in phpMyAdmin).
3. **(0:50)** Matches page: type in the search box → live JSON search (open DevTools → Network → `/api/matches`).
4. **(1:10)** Pick an outcome and submit → saved without reload (`POST /api/predict`, CSRF header). Change it → still one row.
5. **(1:30)** Log in as `admin` (other browser). Add a match, then record a result → show points awarded message.
6. **(1:55)** Back on Leaderboard → ranking updates by itself. Show `/admin/predictions`, `/admin/users`, `/admin/leaderboard` (CRUD for all 4 entities).
7. **(2:20)** Security: show `htmlspecialchars` helper `e()`, CSRF hidden field, prepared statements in a model, and run `tests/run_tests.sh` → 48 passed.
