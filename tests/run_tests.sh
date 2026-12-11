#!/usr/bin/env bash
# Automated end-to-end tests (curl + MySQL checks). Needs the app running and the DB seeded.
#   BASE=http://127.0.0.1:8000 DB_USER=root DB_PASS= ./tests/run_tests.sh
# Optional: RESET_CMD="mysql -uroot" re-imports schema.sql + seed.sql first for a clean run.
BASE="${BASE:-http://127.0.0.1:8000}"
DB_NAME="${DB_NAME:-football_sim}"; DB_USER="${DB_USER:-root}"; DB_PASS="${DB_PASS:-}"
DIR="$(cd "$(dirname "$0")/.." && pwd)"
TMP="$(mktemp -d)"; PASS=0; FAIL=0

if [ -n "$RESET_CMD" ]; then $RESET_CMD < "$DIR/database/schema.sql" && $RESET_CMD < "$DIR/database/seed.sql" || { echo "DB reset failed"; exit 2; }; fi

q()   { mysql -h127.0.0.1 -u"$DB_USER" ${DB_PASS:+-p"$DB_PASS"} "$DB_NAME" -N -e "$1" 2>/dev/null; }
tok() { curl -s -b "$1" -c "$1" "$BASE/" | grep -o 'name="csrf-token" content="[a-f0-9]*"' | sed 's/.*content="//; s/"//'; }
# post JAR PATH [k=v ...]  -> sets CODE, LOC, BODY (CSRF token added automatically)
post() { local jar="$1" path="$2"; shift 2; local t; t=$(tok "$jar"); local args=(); for kv in "$@"; do args+=(--data-urlencode "$kv"); done
  CODE=$(curl -s -o "$TMP/body" -D "$TMP/hdr" -w '%{http_code}' -b "$jar" -c "$jar" "${args[@]}" --data-urlencode "csrf_token=$t" "$BASE$path")
  LOC=$(grep -i '^location:' "$TMP/hdr" | tr -d '\r' | sed 's/[Ll]ocation: //'); BODY=$(cat "$TMP/body"); }
get()  { CODE=$(curl -s -o "$TMP/body" -D "$TMP/hdr" -w '%{http_code}' -b "$1" -c "$1" "$BASE$2"); LOC=$(grep -i '^location:' "$TMP/hdr" | tr -d '\r' | sed 's/[Ll]ocation: //'); BODY=$(cat "$TMP/body"); }
api()  { local jar="$1" t; t=$(tok "$jar"); CODE=$(curl -s -o "$TMP/body" -w '%{http_code}' -b "$jar" -c "$jar" -H 'Content-Type: application/json' -H "X-CSRF-Token: $t" -d "$2" "$BASE/api/predict"); BODY=$(cat "$TMP/body"); }
ok()   { if [ "$2" = "1" ]; then PASS=$((PASS+1)); printf 'PASS  %-6s %s\n' "$1" "$3"; else FAIL=$((FAIL+1)); printf 'FAIL  %-6s %s\n' "$1" "$3"; fi; }
has()  { [[ "$BODY" == *"$1"* ]] && echo 1 || echo 0; }
login(){ post "$1" /login "username=$2" "password=$3"; }

A="$TMP/alice"; AD="$TMP/admin"; N="$TMP/new"; X="$TMP/x"
echo "== Football Betting Simulation — test run $(date '+%Y-%m-%d %H:%M:%S') =="

echo "-- Authentication"
post "$N" /register username=tester1 email=tester1@example.com password=Passw0rdX password_confirm=Passw0rdX
ok TC-01 $([ "$CODE" = 302 ] && [ -n "$(q "SELECT 1 FROM users WHERE username='tester1' AND role='user'")" ] && echo 1 || echo 0) "Register valid user -> 302 and row stored with role=user"
ok TC-02 $([ -n "$(q "SELECT 1 FROM leaderboard l JOIN users u USING(user_id) WHERE u.username='tester1' AND l.total_points=0")" ] && echo 1 || echo 0) "Registration also creates a leaderboard row (0 pts)"
ok TC-03 $([ "$(q "SELECT LEFT(password_hash,4) FROM users WHERE username='tester1'")" = '$2y$' ] && echo 1 || echo 0) "Password stored as bcrypt hash (password_hash), not plain text"
post "$X" /register username=tester1 email=other@example.com password=Passw0rdX password_confirm=Passw0rdX
ok TC-04 $([ "$CODE" = 422 ] && echo $(has 'already taken') | grep -q 1 && echo 1 || echo 0) "FAIL path: duplicate username rejected (422)"
post "$X" /register username=weakpw email=weak@example.com password=short password_confirm=short
ok TC-05 $([ "$CODE" = 422 ] && [ -z "$(q "SELECT 1 FROM users WHERE username='weakpw'")" ] && echo 1 || echo 0) "FAIL path: weak password rejected, nothing inserted"
post "$X" /register username=bademail email=not-an-email password=Passw0rdX password_confirm=Passw0rdX
ok TC-06 $([ "$CODE" = 422 ] && echo $(has 'valid email') | grep -q 1 && echo 1 || echo 0) "FAIL path: invalid email rejected"
login "$A" alice Password1
ok TC-07 $([ "$CODE" = 302 ] && echo 1 || echo 0) "Login with correct credentials -> 302 redirect"
login "$X" alice WrongPass1
ok TC-08 $([ "$CODE" = 401 ] && echo $(has 'Invalid username or password') | grep -q 1 && echo 1 || echo 0) "FAIL path: wrong password -> 401, generic message"
login "$X" "admin' OR '1'='1" anything
ok TC-09 $([ "$CODE" = 401 ] && echo 1 || echo 0) "Security: SQL-injection login attempt rejected (prepared statements)"
B="$TMP/brute"; for i in 1 2 3 4 5; do login "$B" alice nope$i; done; login "$B" alice Password1
ok TC-10 $([ "$CODE" = 429 ] && echo 1 || echo 0) "Security: 5 failed logins lock the session, even correct password gets 429"

echo "-- CSRF / access control"
CODE=$(curl -s -o /dev/null -w '%{http_code}' -b "$A" -d 'outcome=home' "$BASE/predict/4")
ok TC-11 $([ "$CODE" = 419 ] && echo 1 || echo 0) "Security: POST without CSRF token rejected (419)"
CODE=$(curl -s -o /dev/null -w '%{http_code}' -b "$A" -c "$A" -H 'Content-Type: application/json' -H 'X-CSRF-Token: bogus' -d '{"match_id":4,"outcome":"home"}' "$BASE/api/predict")
ok TC-12 $([ "$CODE" = 419 ] && echo 1 || echo 0) "Security: API call with wrong CSRF header rejected (419)"
get "$A" /admin
ok TC-13 $([ "$CODE" = 403 ] && echo 1 || echo 0) "Access control: normal user cannot open /admin (403)"
get "$X" /my-predictions
ok TC-14 $([ "$CODE" = 302 ] && [[ "$LOC" == */login ]] && echo 1 || echo 0) "Access control: guest redirected to /login"

echo "-- Predictions (CRUD + JSON API)"
api "$A" '{"match_id":5,"outcome":"home"}'
ok TC-15 $([ "$CODE" = 200 ] && [ "$(q "SELECT predicted_outcome FROM predictions p JOIN users u USING(user_id) WHERE u.username='alice' AND match_id=5")" = home ] && echo 1 || echo 0) "CREATE prediction via JSON API (Fetch) -> 200, stored"
api "$A" '{"match_id":5,"outcome":"draw"}'
ok TC-16 $([ "$CODE" = 200 ] && [ "$(q "SELECT COUNT(*) FROM predictions p JOIN users u USING(user_id) WHERE u.username='alice' AND match_id=5")" = 1 ] && [ "$(q "SELECT predicted_outcome FROM predictions p JOIN users u USING(user_id) WHERE u.username='alice' AND match_id=5")" = draw ] && echo 1 || echo 0) "UPDATE prediction: changed to draw, still exactly one row"
api "$A" '{"match_id":1,"outcome":"home"}'
ok TC-17 $([ "$CODE" = 409 ] && echo 1 || echo 0) "FAIL path: predicting a finished match -> 409"
api "$A" '{"match_id":5,"outcome":"banana"}'
ok TC-18 $([ "$CODE" = 422 ] && echo 1 || echo 0) "FAIL path: invalid outcome value -> 422"
api "$X" '{"match_id":5,"outcome":"home"}'
ok TC-19 $([ "$CODE" = 401 ] && echo 1 || echo 0) "FAIL path: guest calling /api/predict -> 401"
get "$A" /my-predictions
ok TC-20 $([ "$CODE" = 200 ] && echo $(has 'Bugesera FC') | grep -q 1 && echo 1 || echo 0) "READ: My predictions page lists the new pick"

echo "-- Admin: matches CRUD + scoring"
login "$AD" admin Admin@123
ok TC-21 $([ "$CODE" = 302 ] && [[ "$LOC" == */admin ]] && echo 1 || echo 0) "Admin login redirects to /admin"
post "$AD" /admin/matches home_team="Test Home" away_team="Test Away" match_date="2031-05-01T15:00"
ID=$(q "SELECT match_id FROM matches WHERE home_team='Test Home'")
ok TC-22 $([ "$CODE" = 302 ] && [ -n "$ID" ] && echo 1 || echo 0) "CREATE match (admin) -> row inserted"
post "$AD" /admin/matches home_team="Same FC" away_team="same fc" match_date="2031-05-01T15:00"
ok TC-23 $([ "$CODE" = 422 ] && echo 1 || echo 0) "FAIL path: same team on both sides rejected"
post "$AD" /admin/matches home_team="Bad Date" away_team="Other" match_date="not-a-date"
ok TC-24 $([ "$CODE" = 422 ] && echo 1 || echo 0) "FAIL path: invalid date rejected"
post "$AD" /admin/matches/$ID home_team="Test Home FC" away_team="Test Away" match_date="2031-06-02T18:30"
ok TC-25 $([ "$CODE" = 302 ] && [ "$(q "SELECT home_team FROM matches WHERE match_id=$ID")" = "Test Home FC" ] && echo 1 || echo 0) "UPDATE match details"
post "$AD" /admin/matches/5/result home_score=1 away_score=1
ok TC-26 $([ "$(q "SELECT status FROM matches WHERE match_id=5")" = finished ] && [ "$(q "SELECT points FROM predictions p JOIN users u USING(user_id) WHERE u.username='alice' AND match_id=5")" = 3 ] && echo 1 || echo 0) "Record result 1-1: alice (draw) +3, match finished"
get "$X" /api/leaderboard
ok TC-27 $(echo "$BODY" | grep -q '"username":"alice","total_points":9' && echo "$BODY" | grep -q '"username":"carol","total_points":12' && echo 1 || echo 0) "Leaderboard updated: alice 6->9, carol 9->12 (carol's draw pick on m5)"
post "$AD" /admin/matches/5/result home_score=2 away_score=0
ok TC-28 $(get "$X" /api/leaderboard; echo "$BODY" | grep -q '"username":"alice","total_points":6' && echo "$BODY" | grep -q '"username":"carol","total_points":9' && echo 1 || echo 0) "Correct result to 2-0: points re-scored, leaderboard back to alice 6 / carol 9"
post "$AD" /admin/matches/5/result home_score=abc away_score=1
ok TC-29 $([ "$(q "SELECT home_score FROM matches WHERE match_id=5")" = 2 ] && echo 1 || echo 0) "FAIL path: non-numeric score rejected, score unchanged"
T=$(q "SELECT COUNT(*) FROM leaderboard"); post "$AD" /admin/matches/$ID/delete
ok TC-30 $([ -z "$(q "SELECT 1 FROM matches WHERE match_id=$ID")" ] && echo 1 || echo 0) "DELETE match"

echo "-- Security: XSS / injection"
post "$AD" /admin/matches home_team='<script>alert(1)</script>' away_team="Xss Away" match_date="2031-07-01T15:00"
get "$X" /
ok TC-31 $([[ "$BODY" != *'<script>alert(1)</script>'* ]] && [[ "$BODY" == *'&lt;script&gt;alert(1)&lt;/script&gt;'* ]] && echo 1 || echo 0) "XSS: stored team name is HTML-escaped on output (htmlspecialchars)"
XID=$(q "SELECT match_id FROM matches WHERE away_team='Xss Away'"); post "$AD" /admin/matches/$XID/delete
get "$X" "/api/matches?q=%27%20OR%201%3D1%20--%20"
ok TC-32 $([ "$CODE" = 200 ] && echo "$BODY" | grep -q '"count":0' && echo 1 || echo 0) "SQL injection in live-search param returns 0 rows, no error"
get "$X" "/api/matches?q=rayon"
ok TC-33 $([ "$CODE" = 200 ] && echo "$BODY" | grep -q '"count":2' && echo 1 || echo 0) "Live search JSON API: q=rayon -> 2 matches"
get "$X" "/api/matches?status=finished"
ok TC-34 $(echo "$BODY" | grep -q '"count":4' && echo 1 || echo 0) "Live search status filter: finished -> 4 matches"

echo "-- User/profile CRUD"
post "$N" /profile username=tester1 email=tester1@example.com current_password=WRONG123x
ok TC-35 $([ "$CODE" = 422 ] && echo 1 || echo 0) "FAIL path: profile update with wrong current password rejected"
post "$N" /profile username=tester_one email=tester1@example.com current_password=Passw0rdX new_password=NewPassw0rd9
ok TC-36 $([ "$CODE" = 302 ] && [ -n "$(q "SELECT 1 FROM users WHERE username='tester_one'")" ] && echo 1 || echo 0) "UPDATE profile (username + password) with correct current password"
C="$TMP/c"; login "$C" tester_one NewPassw0rd9
ok TC-37 $([ "$CODE" = 302 ] && echo 1 || echo 0) "New password works for login"
api "$N" '{"match_id":6,"outcome":"away"}'
PID=$(q "SELECT prediction_id FROM predictions p JOIN users u USING(user_id) WHERE u.username='tester_one'")
post "$A" /my-predictions/$PID/delete
ok TC-38 $([ -n "$(q "SELECT 1 FROM predictions WHERE prediction_id=$PID")" ] && echo 1 || echo 0) "Security: user cannot withdraw someone else's prediction"
post "$N" /my-predictions/$PID/delete
ok TC-39 $([ -z "$(q "SELECT 1 FROM predictions WHERE prediction_id=$PID")" ] && echo 1 || echo 0) "DELETE own prediction (before kickoff)"
api "$N" '{"match_id":6,"outcome":"away"}'
TUID=$(q "SELECT user_id FROM users WHERE username='tester_one'")
PRE=$(q "SELECT COUNT(*) FROM predictions WHERE user_id=$TUID")
post "$N" /profile/delete current_password=NewPassw0rd9
ok TC-40 $([ "$PRE" = 1 ] && [ -z "$(q "SELECT 1 FROM users WHERE user_id=$TUID")" ] && [ "$(q "SELECT COUNT(*) FROM predictions WHERE user_id=$TUID")" = 0 ] && [ "$(q "SELECT COUNT(*) FROM leaderboard WHERE user_id=$TUID")" = 0 ] && echo 1 || echo 0) "DELETE account: user, predictions and leaderboard row all removed"

echo "-- Admin: users, predictions, leaderboard"
post "$AD" /admin/users/1/delete
ok TC-41 $([ -n "$(q "SELECT 1 FROM users WHERE user_id=1")" ] && echo 1 || echo 0) "Admin cannot delete own account"
post "$AD" /admin/users/3/role role=admin
ok TC-42 $([ "$(q "SELECT role FROM users WHERE user_id=3")" = admin ] && echo 1 || echo 0) "UPDATE user role (promote bob to admin)"
post "$AD" /admin/users/3/role role=user
post "$AD" /admin/predictions/$(q "SELECT prediction_id FROM predictions WHERE user_id=4 AND match_id=1")/delete
ok TC-43 $(get "$X" /api/leaderboard; echo "$BODY" | grep -q '"username":"carol","total_points":6' && echo 1 || echo 0) "DELETE prediction (admin) refreshes leaderboard: carol 9 -> 6"
BID=$(q "SELECT board_id FROM leaderboard WHERE user_id=4"); post "$AD" /admin/leaderboard/$BID/delete
ok TC-44 $([ -z "$(q "SELECT 1 FROM leaderboard WHERE user_id=4")" ] && echo 1 || echo 0) "DELETE leaderboard row (admin)"
post "$AD" /admin/leaderboard/recalculate
ok TC-45 $([ "$(q "SELECT total_points FROM leaderboard WHERE user_id=4")" = 6 ] && echo 1 || echo 0) "UPDATE/CREATE: recalculate restores the row with correct total"
get "$AD" /admin/users;       U1=$CODE
get "$AD" /admin/predictions; U2=$CODE
get "$AD" /admin/leaderboard; U3=$CODE
ok TC-46 $([ "$U1$U2$U3" = 200200200 ] && echo 1 || echo 0) "READ: admin users / predictions / leaderboard pages load"
post "$AD" /logout; get "$AD" /admin
ok TC-47 $([ "$CODE" = 302 ] && echo 1 || echo 0) "Logout destroys session: /admin now redirects to login"
get "$X" /does-not-exist
ok TC-48 $([ "$CODE" = 404 ] && echo 1 || echo 0) "Unknown URL -> 404 page"

echo; echo "RESULT: $PASS passed, $FAIL failed (total $((PASS+FAIL)))"
rm -rf "$TMP"; [ "$FAIL" -eq 0 ]
