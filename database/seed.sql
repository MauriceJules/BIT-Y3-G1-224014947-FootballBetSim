-- Demo data. Logins:  admin / Admin@123   |   alice, bob, carol / Password1
USE football_sim;

INSERT INTO users (user_id, username, email, password_hash, role, created_at) VALUES
 (1,'admin','admin@footballsim.test','$2y$10$grgoW57gDBxsxc7d1G5IC.RvWqy/CKPFhhxB91qJ73qdYUukmxyG6','admin',NOW()),
 (2,'alice','alice@footballsim.test','$2y$10$4kqoAxgedPmzvsOyRqaOQuHztUHE00OHcG/EE/s4w/F10LMVORCNC','user',NOW()),
 (3,'bob','bob@footballsim.test','$2y$10$4kqoAxgedPmzvsOyRqaOQuHztUHE00OHcG/EE/s4w/F10LMVORCNC','user',NOW()),
 (4,'carol','carol@footballsim.test','$2y$10$4kqoAxgedPmzvsOyRqaOQuHztUHE00OHcG/EE/s4w/F10LMVORCNC','user',NOW());

-- 3 finished matches + 4 upcoming (dates relative to the day you import)
INSERT INTO matches (match_id, home_team, away_team, match_date, home_score, away_score, status) VALUES
 (1,'Rayon Sports','APR FC',        DATE_SUB(NOW(), INTERVAL 5 DAY), 2, 1, 'finished'),
 (2,'Kiyovu SC','Police FC',         DATE_SUB(NOW(), INTERVAL 4 DAY), 0, 0, 'finished'),
 (3,'AS Kigali','Mukura VS',         DATE_SUB(NOW(), INTERVAL 2 DAY), 1, 3, 'finished'),
 (4,'Musanze FC','Gasogi United',    DATE_ADD(NOW(), INTERVAL 1 DAY), NULL, NULL, 'scheduled'),
 (5,'Bugesera FC','Marines FC',      DATE_ADD(NOW(), INTERVAL 2 DAY), NULL, NULL, 'scheduled'),
 (6,'APR FC','Kiyovu SC',            DATE_ADD(NOW(), INTERVAL 3 DAY), NULL, NULL, 'scheduled'),
 (7,'Rayon Sports','Police FC',      DATE_ADD(NOW(), INTERVAL 5 DAY), NULL, NULL, 'scheduled');

-- Results: m1 home, m2 draw, m3 away. Correct pick = 3 points.
INSERT INTO predictions (match_id, user_id, predicted_outcome, points, submitted_at) VALUES
 (1,2,'home',3,NOW()), (2,2,'away',0,NOW()), (3,2,'away',3,NOW()), (4,2,'home',0,NOW()),
 (1,3,'draw',0,NOW()), (2,3,'draw',3,NOW()), (3,3,'home',0,NOW()), (4,3,'away',0,NOW()),
 (1,4,'home',3,NOW()), (2,4,'draw',3,NOW()), (3,4,'away',3,NOW()), (5,4,'draw',0,NOW());

-- One leaderboard row per user, totals derived from predictions.
INSERT INTO leaderboard (user_id, total_points, updated_at)
SELECT u.user_id, COALESCE(SUM(p.points),0), NOW()
FROM users u LEFT JOIN predictions p ON p.user_id = u.user_id
GROUP BY u.user_id;
