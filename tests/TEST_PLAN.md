# Test Plan — Football Betting Simulation

**Student:** UWIZEYIMANA Jules Maurice (224014947)  
**How to run:** `RESET_CMD="mysql -uroot" DB_USER=root DB_PASS= ./tests/run_tests.sh`  
(the script re-imports `schema.sql` + `seed.sql`, then drives the real app over HTTP with `curl` and checks the database directly).

Latest recorded run: see [`test_results.txt`](test_results.txt) — **48 / 48 passed**.

## A. Automated test cases (48)

| ID | Type | Test case & expected result | Result |
|---|---|---|---|
| TC-01 | Happy path | Register valid user -> 302 and row stored with role=user | PASS |
| TC-02 | Happy path | Registration also creates a leaderboard row (0 pts) | PASS |
| TC-03 | Happy path | Password stored as bcrypt hash (password_hash), not plain text | PASS |
| TC-04 | Failure path | duplicate username rejected (422) | PASS |
| TC-05 | Failure path | weak password rejected, nothing inserted | PASS |
| TC-06 | Failure path | invalid email rejected | PASS |
| TC-07 | Happy path | Login with correct credentials -> 302 redirect | PASS |
| TC-08 | Failure path | wrong password -> 401, generic message | PASS |
| TC-09 | Security | Security: SQL-injection login attempt rejected (prepared statements) | PASS |
| TC-10 | Security | Security: 5 failed logins lock the session, even correct password gets 429 | PASS |
| TC-11 | Security | Security: POST without CSRF token rejected (419) | PASS |
| TC-12 | Security | Security: API call with wrong CSRF header rejected (419) | PASS |
| TC-13 | Security | Access control: normal user cannot open /admin (403) | PASS |
| TC-14 | Security | Access control: guest redirected to /login | PASS |
| TC-15 | Happy path | CREATE prediction via JSON API (Fetch) -> 200, stored | PASS |
| TC-16 | Happy path | UPDATE prediction: changed to draw, still exactly one row | PASS |
| TC-17 | Failure path | predicting a finished match -> 409 | PASS |
| TC-18 | Failure path | invalid outcome value -> 422 | PASS |
| TC-19 | Failure path | guest calling /api/predict -> 401 | PASS |
| TC-20 | Happy path | READ: My predictions page lists the new pick | PASS |
| TC-21 | Happy path | Admin login redirects to /admin | PASS |
| TC-22 | Happy path | CREATE match (admin) -> row inserted | PASS |
| TC-23 | Failure path | same team on both sides rejected | PASS |
| TC-24 | Failure path | invalid date rejected | PASS |
| TC-25 | Happy path | UPDATE match details | PASS |
| TC-26 | Happy path | Record result 1-1: alice (draw) +3, match finished | PASS |
| TC-27 | Happy path | Leaderboard updated: alice 6->9, carol 9->12 (carol's draw pick on m5) | PASS |
| TC-28 | Happy path | Correct result to 2-0: points re-scored, leaderboard back to alice 6 / carol 9 | PASS |
| TC-29 | Failure path | non-numeric score rejected, score unchanged | PASS |
| TC-30 | Happy path | DELETE match | PASS |
| TC-31 | Security | XSS: stored team name is HTML-escaped on output (htmlspecialchars) | PASS |
| TC-32 | Security | SQL injection in live-search param returns 0 rows, no error | PASS |
| TC-33 | Happy path | Live search JSON API: q=rayon -> 2 matches | PASS |
| TC-34 | Happy path | Live search status filter: finished -> 4 matches | PASS |
| TC-35 | Failure path | profile update with wrong current password rejected | PASS |
| TC-36 | Happy path | UPDATE profile (username + password) with correct current password | PASS |
| TC-37 | Happy path | New password works for login | PASS |
| TC-38 | Security | Security: user cannot withdraw someone else's prediction | PASS |
| TC-39 | Happy path | DELETE own prediction (before kickoff) | PASS |
| TC-40 | Happy path | DELETE account: user, predictions and leaderboard row all removed | PASS |
| TC-41 | Happy path | Admin cannot delete own account | PASS |
| TC-42 | Happy path | UPDATE user role (promote bob to admin) | PASS |
| TC-43 | Happy path | DELETE prediction (admin) refreshes leaderboard: carol 9 -> 6 | PASS |
| TC-44 | Happy path | DELETE leaderboard row (admin) | PASS |
| TC-45 | Happy path | UPDATE/CREATE: recalculate restores the row with correct total | PASS |
| TC-46 | Happy path | READ: admin users / predictions / leaderboard pages load | PASS |
| TC-47 | Happy path | Logout destroys session: /admin now redirects to login | PASS |
| TC-48 | Happy path | Unknown URL -> 404 page | PASS |

Counts: Happy path = 28, Failure path = 11, Security = 9

## B. Manual UI checks (tick during the demo)

These need a browser (JavaScript/CSS behaviour), so they are checked by hand:

| ID | Steps | Expected | Done |
|---|---|---|---|
| M-01 | Open Register, type `ab` as username and leave the field | Red inline message appears **before** submitting (JS validation) | ☐ |
| M-02 | Register with mismatching passwords | Inline “Passwords do not match.” and form is not sent | ☐ |
| M-03 | On Matches page type `rayon` in the search box | Cards filter live without page reload (Network tab shows `GET /api/matches?q=rayon`) | ☐ |
| M-04 | Log in as alice, pick *Draw* on an upcoming match, press Submit | Message “Saved: Draw” appears under the card with no reload (`POST /api/predict`) | ☐ |
| M-05 | Open Leaderboard as one user; as admin record a result in another window | Ranking refreshes itself within 15 s | ☐ |
| M-06 | Resize browser to ~375 px wide | Menu collapses to ☰ button; cards stack; tables scroll sideways | ☐ |
| M-07 | As admin click *Delete* on a match | Browser asks for confirmation before deleting | ☐ |
| M-08 | Disable JavaScript and submit a prediction | Normal form POST still works (progressive enhancement) | ☐ |
