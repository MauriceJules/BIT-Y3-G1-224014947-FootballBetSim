# Online Football Betting Simulation

**Student:** UWIZEYIMANA Jules Maurice — **Reg. No:** 224014947  
**Course:** BIT Year 3 · Group 1 · **Repo:** `BIT-Y3-G1-224014947-FootballBetSim`

Users **predict match results** (home win / draw / away win). An **admin records the outcomes**;
the system awards **3 points** per correct prediction and ranks everyone on a **leaderboard**.
No real money is involved — points only.

Built with **vanilla PHP 8 (MVC), MySQL + PDO, HTML5/CSS3, JavaScript (Fetch/JSON)**. No frameworks, no Bootstrap.

---

## 1. Setup

### Requirements
PHP 8.0+ (with `pdo_mysql`), MySQL 5.7+/MariaDB 10.3+ — e.g. **XAMPP / WAMP**.

### Steps
1. **Create the database** (phpMyAdmin → *Import*, or terminal):
   ```bash
   mysql -u root -p < database/schema.sql
   mysql -u root -p < database/seed.sql
   ```
2. **Database credentials** — default (XAMPP): host `127.0.0.1`, port `3306`, database `football_sim`,
   user `root`, password *(empty)*. To change them, edit `app/config/config.php` **or** set environment variables
   `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`.
3. **Run the app** – choose one:
   - **PHP built-in server (simplest):**
     ```bash
     php -S localhost:8000 -t public
     ```
     then open <http://localhost:8000>
   - **XAMPP/WAMP (Apache):** copy the project folder into `htdocs/` and open
     `http://localhost/BIT-Y3-G1-224014947-FootballBetSim/public/` (`mod_rewrite` must be on; `public/.htaccess` is included).

### Demo accounts (from `seed.sql`)
| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `Admin@123` |
| Player | `alice`, `bob`, `carol` | `Password1` |

---

## 2. Features
- Register / login / logout with `password_hash()` / `password_verify()`, session regeneration, login throttling.
- Browse fixtures, **live search** (Fetch → JSON), submit / change / withdraw predictions (before kick-off).
- Admin: manage matches, record or correct results → **points + leaderboard update automatically (in a DB transaction)**.
- Public leaderboard that **refreshes itself every 15 s** from the JSON API.
- Profile page (edit details/password, delete account), admin user management.
- Responsive layout (mobile menu, stacked cards, scrollable tables).

### CRUD coverage (all 4 entities)
| Entity | Create | Read | Update | Delete |
|---|---|---|---|---|
| **users** | Register | Profile, admin Users list | Edit profile / password, admin role change | Delete own account, admin delete |
| **matches** | Admin add | Fixtures, API, admin table | Admin edit, record/correct result | Admin delete |
| **predictions** | Submit (form or JSON API) | My predictions, admin list | Change pick before kick-off | Withdraw own, admin delete |
| **leaderboard** | Row on registration / recalculate | Public ranking, admin rows | Auto on every result, *Recalculate* | Admin remove row |

---

## 3. Database design (3NF)

```
users(user_id PK, username UQ, email UQ, password_hash, role, created_at)
matches(match_id PK, home_team, away_team, match_date, home_score, away_score, status)
predictions(prediction_id PK, match_id FK→matches, user_id FK→users, predicted_outcome, points, submitted_at,
            UNIQUE(user_id, match_id))
leaderboard(board_id PK, user_id FK→users UQ, total_points, updated_at)
```
```mermaid
erDiagram
  users ||--o{ predictions : makes
  matches ||--o{ predictions : receives
  users ||--o| leaderboard : has
```
- Every non-key column depends only on its table's key (no repeating groups, no transitive dependencies).
- Foreign keys use `ON DELETE CASCADE`; `UNIQUE(user_id, match_id)` guarantees one pick per match.
- `leaderboard.total_points` is a **deliberately cached aggregate** of `predictions.points` (the assignment
  requires a `leaderboard` entity). It is rewritten from the source data inside the same transaction whenever a
  result changes, and the admin can *Recalculate* at any time, so it can never drift.

---

## 4. Project structure (MVC)
```
public/            index.php (front controller), .htaccess, assets/css, assets/js
app/config/        config.php
app/core/          Router, Controller, Database (PDO), Auth, Csrf, Validator, helpers
app/models/        User, FootballMatch, Prediction, Leaderboard   (all SQL lives here)
app/controllers/   Home, Auth, Prediction, Leaderboard, Profile, Admin, Api, Error
app/views/         layout + pages (every output escaped with e())
database/          schema.sql, seed.sql
tests/             run_tests.sh, TEST_PLAN.md, test_results.txt, DEMO_SCRIPT.md
```

---

## 5. Routes
| Method | URL | Purpose | Access |
|---|---|---|---|
| GET | `/` | Fixtures + search + predict | public |
| GET/POST | `/register`, `/login` | Auth forms | guest |
| POST | `/logout` | Log out | user |
| POST | `/predict/{matchId}` | Save prediction (non-JS fallback) | player |
| GET | `/my-predictions` | My predictions | user |
| POST | `/my-predictions/{id}/delete` | Withdraw prediction | owner |
| GET | `/leaderboard` | Ranking | public |
| GET/POST | `/profile`, POST `/profile/delete` | Edit / delete account | user |
| GET | `/admin` | Match dashboard | admin |
| GET/POST | `/admin/matches/create`, `/admin/matches` | Add match | admin |
| GET/POST | `/admin/matches/{id}/edit`, `/admin/matches/{id}` | Edit match / result | admin |
| POST | `/admin/matches/{id}/result`, `/admin/matches/{id}/delete` | Quick result / delete | admin |
| GET | `/admin/users` · POST `/admin/users/{id}/role`, `/delete` | Manage users | admin |
| GET | `/admin/predictions` · POST `/admin/predictions/{id}/delete` | Manage predictions | admin |
| GET | `/admin/leaderboard` · POST `/admin/leaderboard/recalculate`, `/{id}/delete` | Manage board | admin |

### JSON API
| Endpoint | Description |
|---|---|
| `GET /api/matches?q=rayon&status=scheduled` | **Live search** — matches filtered by team name / status, includes the caller's own pick |
| `GET /api/leaderboard` | Ranking (used for the 15 s auto-refresh) |
| `POST /api/predict` | Body `{"match_id":4,"outcome":"draw"}` + header `X-CSRF-Token`. Codes: 200 ok · 401 not logged in · 403 admin · 404 · 409 closed · 419 CSRF · 422 invalid |

---

## 6. Security measures
- **SQL injection:** PDO with real prepared statements (`ATTR_EMULATE_PREPARES=false`) everywhere; `LIKE` wildcards escaped.
- **XSS:** every printed value goes through `e()` = `htmlspecialchars(ENT_QUOTES)`; JS builds DOM with `textContent`; CSP header `script-src 'self'` (no inline JS).
- **CSRF:** per-session token required on **every POST** (form field or `X-CSRF-Token` header), checked in the router.
- **Passwords:** `password_hash()` / `password_verify()`, rehash on login if needed, generic login error, 5-failure lockout.
- **Sessions:** HttpOnly + SameSite=Lax cookie, `session_regenerate_id()` on login, session destroyed on logout.
- **Server-side validation** for every input (JS validation is only a convenience). Role checks on every admin route.

---

## 7. Testing evidence
- `tests/TEST_PLAN.md` — **48 automated cases** (happy / failure / security) + 8 manual UI checks.
- `tests/test_results.txt` — latest run: **48 passed, 0 failed**.
- Run it yourself: `RESET_CMD="mysql -uroot" DB_USER=root DB_PASS= ./tests/run_tests.sh`
- The suite was also run with deliberate bugs injected (CSRF check disabled, escaping removed) and the matching
  tests failed as expected, proving they actually detect problems.

## 8. Submission checklist
1. `git init && git add . && git commit -m "Football betting simulation"`
2. Create GitHub repo **`BIT-Y3-G1-224014947-FootballBetSim`**, push.
3. Settings → Collaborators → add **`bemmy2005`**.
4. Submit repo URL + summary on the LMS; record the 2–3 min demo (`tests/DEMO_SCRIPT.md`).
