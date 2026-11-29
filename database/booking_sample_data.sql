-- =====================================================
-- database/booking_sample_data.sql - EXTRA TOUR SLOTS FOR TESTING BOOKINGS
-- Owner: Yayra (booking system)
--
-- Import this AFTER schema.sql and sample_data.sql.
-- It adds:
--   - three more guides (French, Spanish and Twi speakers)
--   - tour slots in English, Twi, French and Spanish for the
--     next 14 days at Cape Coast Castle, Kakum and Mole
-- The dates are worked out from today's date (CURDATE()), so the
-- tours are always in the future, whenever you import this file.
-- Safe to import more than once: it skips anything already there.
-- =====================================================

-- Use the Akwaaba 360 database.
USE akwaaba360;


-- -----------------------------------------------------
-- 1. GUIDE ACCOUNTS
-- These are demonstration accounts for guides. Their passwords
-- are placeholders, the same way as in sample_data.sql.
-- INSERT IGNORE skips a row if that email already exists.
-- -----------------------------------------------------
INSERT IGNORE INTO users (name, email, password_hash, role, country, preferred_language)
VALUES
('Kofi Mensah',     'kofi.guide@example.com',    'DEMO_HASH_KOFI',    'guide', 'Ghana', 'fr'),
('Abena Owusu',     'abena.guide@example.com',   'DEMO_HASH_ABENA',   'guide', 'Ghana', 'es'),
('Fuseini Iddrisu', 'fuseini.guide@example.com', 'DEMO_HASH_FUSEINI', 'guide', 'Ghana', 'en');


-- -----------------------------------------------------
-- 2. GUIDE PROFILES
-- Each guide works at one site:
--   Kofi    -> Cape Coast Castle (site 1)
--   Abena   -> Kakum National Park (site 2)
--   Fuseini -> Mole National Park (site 3)
-- "WHERE NOT EXISTS" skips the guide if they already have a profile.
-- -----------------------------------------------------
INSERT INTO guides (user_id, site_id, bio, years_experience)
SELECT users.id, picks.site_id, picks.bio, picks.years
FROM users
INNER JOIN (
    SELECT 'kofi.guide@example.com' AS email, 1 AS site_id,
           'Cape Coast guide who leads tours in French and English.' AS bio, 6 AS years
    UNION ALL
    SELECT 'abena.guide@example.com', 2,
           'Kakum canopy walk guide, speaks Spanish, English and Twi.', 5
    UNION ALL
    SELECT 'fuseini.guide@example.com', 3,
           'Mole safari guide, born in Larabanga, speaks English and French.', 9
) AS picks ON picks.email = users.email
WHERE NOT EXISTS (SELECT 1 FROM guides WHERE guides.user_id = users.id);


-- -----------------------------------------------------
-- 3. LANGUAGES EACH GUIDE SPEAKS
-- Language ids from sample_data.sql: 1 English, 2 Twi,
-- 3 French, 4 Spanish. INSERT IGNORE skips duplicates.
-- -----------------------------------------------------
INSERT IGNORE INTO guide_languages (guide_id, language_id)
SELECT guides.id, picks.language_id
FROM guides
INNER JOIN users ON users.id = guides.user_id
INNER JOIN (
    SELECT 'kofi.guide@example.com' AS email, 3 AS language_id UNION ALL
    SELECT 'kofi.guide@example.com', 1 UNION ALL
    SELECT 'abena.guide@example.com', 4 UNION ALL
    SELECT 'abena.guide@example.com', 1 UNION ALL
    SELECT 'abena.guide@example.com', 2 UNION ALL
    SELECT 'fuseini.guide@example.com', 1 UNION ALL
    SELECT 'fuseini.guide@example.com', 3
) AS picks ON picks.email = users.email;


-- -----------------------------------------------------
-- 4. TOUR SLOTS FOR THE NEXT 14 DAYS
-- "plan" lists which guide runs which language at which time.
-- "days" is the numbers 1 to 14 (tomorrow to two weeks away).
-- Joining them makes one slot per plan row per day; a few days
-- are skipped (MOD) so the calendar looks realistic.
-- INSERT IGNORE skips a slot if that guide already has one at
-- the same date and time (the table's UNIQUE rule).
-- -----------------------------------------------------
INSERT IGNORE INTO tour_slots (site_id, guide_id, language_id, tour_date, start_time, capacity, booked_count)
SELECT guides.site_id,
       guides.id,
       plan.language_id,
       CURDATE() + INTERVAL days.n DAY,
       plan.start_time,
       15,
       -- a pretend number of places already booked by others (0-10)
       (days.n * 7 + plan.language_id * 3) % 11
FROM (
    -- Cape Coast Castle
    SELECT 'yaa@example.com'          AS email, 1 AS language_id, '09:00:00' AS start_time UNION ALL
    SELECT 'yaa@example.com',                    2,               '13:00:00' UNION ALL
    SELECT 'kofi.guide@example.com',             3,               '10:30:00' UNION ALL
    SELECT 'kofi.guide@example.com',             1,               '15:00:00' UNION ALL
    -- Kakum National Park
    SELECT 'abena.guide@example.com',            4,               '09:30:00' UNION ALL
    SELECT 'abena.guide@example.com',            1,               '12:00:00' UNION ALL
    SELECT 'abena.guide@example.com',            2,               '15:00:00' UNION ALL
    -- Mole National Park
    SELECT 'fuseini.guide@example.com',          1,               '07:00:00' UNION ALL
    SELECT 'fuseini.guide@example.com',          3,               '15:30:00'
) AS plan
INNER JOIN users  ON users.email = plan.email
INNER JOIN guides ON guides.user_id = users.id
CROSS JOIN (
    SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL
    SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL
    SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL
    SELECT 13 UNION ALL SELECT 14
) AS days
-- skip some day/language combinations so not every day has every tour
WHERE (days.n + plan.language_id) % 4 <> 0;


-- -----------------------------------------------------
-- 5. CHECK WHAT WAS ADDED
-- Shows how many upcoming slots each site has in each language.
-- -----------------------------------------------------
SELECT sites.name AS site, languages.name AS language, COUNT(*) AS upcoming_slots
FROM tour_slots
INNER JOIN sites ON sites.id = tour_slots.site_id
INNER JOIN languages ON languages.id = tour_slots.language_id
WHERE tour_slots.tour_date > CURDATE()
GROUP BY sites.name, languages.name
ORDER BY sites.name, languages.name;
