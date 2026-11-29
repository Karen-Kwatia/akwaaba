
-- Select the Akwaaba 360 database.
USE akwaaba360;


-- ============================================
-- SAMPLE DATA 1: USERS
-- Creates sample tourist, guide and admin accounts.
-- These are demonstration accounts, not real users.
-- ============================================

-- Demo password for all four sample accounts below: Password123!
INSERT INTO users
(name, email, password_hash, role, country, preferred_language, preferred_currency) -- Include currency preference for fresh imports
VALUES
('Ama Mensah', 'ama@example.com', '$2y$10$9AwcDHGzJ20n3BDhlUSASOqVXeJvox92yQOvFwqX.LDlCyBhMToH2', 'tourist', 'Ghana', 'en', 'GHS'), -- Sample English tourist account (Password123!)
('Kwame Asante', 'kwame@example.com', '$2y$10$9AwcDHGzJ20n3BDhlUSASOqVXeJvox92yQOvFwqX.LDlCyBhMToH2', 'tourist', 'Ghana', 'tw', 'GHS'), -- Sample Twi tourist account (Password123!)
('Yaa Boateng', 'yaa@example.com', '$2y$10$9AwcDHGzJ20n3BDhlUSASOqVXeJvox92yQOvFwqX.LDlCyBhMToH2', 'guide', 'Ghana', 'en', 'GHS'), -- Sample tour guide account (Password123!)
('Admin User', 'admin@example.com', '$2y$10$9AwcDHGzJ20n3BDhlUSASOqVXeJvox92yQOvFwqX.LDlCyBhMToH2', 'admin', 'Ghana', 'en', 'GHS'); -- Sample administrator account (Password123!)


-- ============================================
-- SAMPLE DATA 2: SITES
-- Adds some popular tourist destinations in Ghana.
-- ============================================

INSERT INTO sites
(name, region, description, opening_hours, latitude, longitude, cover_image, accessibility, tour_embed_url, aerial_video_url, media_credit)
VALUES
(
    'Cape Coast Castle',
    'Central Region',
    'A historic castle associated with the transatlantic slave trade.',
    'Monday - Sunday, 9:00 AM - 5:00 PM',
    5.1053,
    -1.2466,
    'assets/images/cape-coast-castle.jpg',
    'Guided tours available.',
    NULL,
    NULL,
    'Sample project record'
),
(
    'Kakum National Park',
    'Central Region',
    'A national park known for its rainforest canopy walkway.',
    'Monday - Sunday, 8:00 AM - 4:00 PM',
    5.3550,
    -1.3900,
    'assets/images/kakum-national-park.jpg',
    'Canopy walkway access depends on visitor requirements.',
    NULL,
    NULL,
    'Sample project record'
),
(
    'Mole National Park',
    'Savannah Region',
    'A wildlife park known for elephant sightings and safari experiences.',
    'Monday - Sunday, 6:00 AM - 6:00 PM',
    9.2610,
    -1.8500,
    'assets/images/mole-national-park.jpg',
    'Safari activities available.',
    NULL,
    NULL,
    'Sample project record'
);


-- ============================================
-- SAMPLE DATA 3: LANGUAGES
-- Adds languages supported by the platform.
-- ============================================

INSERT INTO languages (code, name)
VALUES
('en', 'English'),
('tw', 'Twi'),
('fr', 'French'),
('es', 'Spanish');



-- ============================================
-- SAMPLE DATA 4: SITE_PRICES
-- Adds demonstration ticket prices for each site.
-- These prices are placeholders, not official fees.
-- ============================================

INSERT INTO site_prices
(site_id, ticket_type, price_ghs)
VALUES
-- Ticket prices for Cape Coast Castle.
(1, 'Ghanaian', 20.00),
(1, 'foreigner', 50.00),
(1, 'student', 10.00),
(1, 'child', 5.00),

-- Ticket prices for Kakum National Park.
(2, 'Ghanaian', 20.00),
(2, 'foreigner', 50.00),
(2, 'student', 10.00),
(2, 'child', 5.00),

-- Ticket prices for Mole National Park.
(3, 'Ghanaian', 20.00),
(3, 'foreigner', 50.00),
(3, 'student', 10.00),
(3, 'child', 5.00);


-- ============================================
-- SAMPLE DATA 5: GUIDES
-- Creates a sample guide profile.
-- The guide must already have a user account.
-- ============================================

INSERT INTO guides
(user_id, site_id, bio, photo, years_experience)
VALUES
(
    3,
    1,
    'An experienced guide who enjoys sharing the history of Cape Coast Castle.',
    'assets/images/yaa-guide.jpg',
    4
);



-- ============================================
-- SAMPLE DATA 6: GUIDE_LANGUAGES
-- Assigns languages spoken by each tour guide.
-- ============================================

INSERT INTO guide_languages
(guide_id, language_id)
VALUES
-- Yaa Boateng speaks English, Twi, French and Spanish.
(1, 1), -- Assign English (language_id 1) to guide 1
(1, 2), -- Assign Twi (language_id 2) to guide 1
(1, 3), -- Assign French (language_id 3) to guide 1
(1, 4); -- Assign Spanish (language_id 4) to guide 1


-- ============================================
-- SAMPLE DATA 7: TOUR_SLOTS
-- Creates sample guided-tour schedules across all sites & languages.
-- ============================================

INSERT INTO tour_slots
(site_id, guide_id, language_id, tour_date, start_time, capacity, booked_count)
VALUES
-- Cape Coast Castle (English, Twi, French, Spanish)
(1, 1, 1, '2026-12-05', '09:00:00', 15, 0), -- Cape Coast Castle English tour (Dec 5, 9:00 AM)
(1, 1, 2, '2026-12-05', '11:00:00', 15, 0), -- Cape Coast Castle Twi tour (Dec 5, 11:00 AM)
(1, 1, 3, '2026-12-05', '13:00:00', 15, 0), -- Cape Coast Castle French tour (Dec 5, 1:00 PM)
(1, 1, 4, '2026-12-05', '15:00:00', 15, 0), -- Cape Coast Castle Spanish tour (Dec 5, 3:00 PM)
(1, 1, 1, '2026-12-12', '09:00:00', 15, 0), -- Cape Coast Castle English tour (Dec 12, 9:00 AM)
(1, 1, 2, '2026-12-12', '11:00:00', 15, 0), -- Cape Coast Castle Twi tour (Dec 12, 11:00 AM)
(1, 1, 3, '2026-12-12', '13:00:00', 15, 0), -- Cape Coast Castle French tour (Dec 12, 1:00 PM)
(1, 1, 4, '2026-12-12', '15:00:00', 15, 0), -- Cape Coast Castle Spanish tour (Dec 12, 3:00 PM)

-- Kakum National Park (English, Twi, French, Spanish)
(2, 1, 1, '2026-12-06', '09:00:00', 15, 0), -- Kakum National Park English tour (Dec 6, 9:00 AM)
(2, 1, 2, '2026-12-06', '11:00:00', 15, 0), -- Kakum National Park Twi tour (Dec 6, 11:00 AM)
(2, 1, 3, '2026-12-06', '13:00:00', 15, 0), -- Kakum National Park French tour (Dec 6, 1:00 PM)
(2, 1, 4, '2026-12-06', '15:00:00', 15, 0), -- Kakum National Park Spanish tour (Dec 6, 3:00 PM)
(2, 1, 1, '2026-12-13', '09:00:00', 15, 0), -- Kakum National Park English tour (Dec 13, 9:00 AM)
(2, 1, 2, '2026-12-13', '11:00:00', 15, 0), -- Kakum National Park Twi tour (Dec 13, 11:00 AM)
(2, 1, 3, '2026-12-13', '13:00:00', 15, 0), -- Kakum National Park French tour (Dec 13, 1:00 PM)
(2, 1, 4, '2026-12-13', '15:00:00', 15, 0), -- Kakum National Park Spanish tour (Dec 13, 3:00 PM)

-- Mole National Park (English, Twi, French, Spanish)
(3, 1, 1, '2026-12-07', '08:00:00', 15, 0), -- Mole National Park English tour (Dec 7, 8:00 AM)
(3, 1, 2, '2026-12-07', '10:00:00', 15, 0), -- Mole National Park Twi tour (Dec 7, 10:00 AM)
(3, 1, 3, '2026-12-07', '14:00:00', 15, 0), -- Mole National Park French tour (Dec 7, 2:00 PM)
(3, 1, 4, '2026-12-07', '16:00:00', 15, 0), -- Mole National Park Spanish tour (Dec 7, 4:00 PM)
(3, 1, 1, '2026-12-14', '08:00:00', 15, 0), -- Mole National Park English tour (Dec 14, 8:00 AM)
(3, 1, 2, '2026-12-14', '10:00:00', 15, 0), -- Mole National Park Twi tour (Dec 14, 10:00 AM)
(3, 1, 3, '2026-12-14', '14:00:00', 15, 0), -- Mole National Park French tour (Dec 14, 2:00 PM)
(3, 1, 4, '2026-12-14', '16:00:00', 15, 0); -- Mole National Park Spanish tour (Dec 14, 4:00 PM)



-- ============================================
-- SAMPLE DATA 8: BOOKINGS
-- Creates sample tourist reservations.
-- ============================================

INSERT INTO bookings
(user_id, slot_id, num_people, total_ghs, status, qr_token)
VALUES
-- Ama books two places on the English tour.
(1, 1, 2, 40.00, 'confirmed', 'AKW-AMA-001'),

-- Kwame books one place on the Twi tour.
(2, 2, 1, 20.00, 'confirmed', 'AKW-KWA-002');


-- Update the number of booked places in each tour slot.
UPDATE tour_slots
SET booked_count = 2
WHERE id = 1;

UPDATE tour_slots
SET booked_count = 1
WHERE id = 2;


-- ============================================
-- SAMPLE DATA 9: SITE_VIDEOS
-- Adds example YouTube and TikTok videos.
-- These are placeholder URLs for demonstration.
-- Replace them with valid video URLs before testing embeds.
-- ============================================

INSERT INTO site_videos
(site_id, platform, video_url, embed_url, title, description, status)
VALUES
(
    1,
    'youtube',
    'https://www.youtube.com/watch?v=VIDEO_ID_1',
    'https://www.youtube.com/embed/VIDEO_ID_1',
    'Exploring Cape Coast Castle',
    'A video introducing the history and attractions of Cape Coast Castle.',
    'active'
),
(
    2,
    'tiktok',
    'https://www.tiktok.com/@example/video/123456789',
    'https://www.tiktok.com/embed/v2/123456789',
    'Discover Kakum National Park',
    'A short video showcasing the rainforest and canopy walkway.',
    'active'
);


-- ============================================
-- SAMPLE DATA 10: PAYMENTS
-- Creates payment records for the sample bookings.
-- ============================================

INSERT INTO payments
(booking_id, method, amount_ghs, status, provider_ref)
VALUES
-- Ama's booking was paid using mobile money.
(1, 'momo', 40.00, 'paid', 'DEMO-PAY-AMA-001'),

-- Kwame will pay at the tourist site.
(2, 'pay_at_site', 20.00, 'pending', 'DEMO-PAY-KWA-002');



-- ============================================
-- SAMPLE DATA 11: POSTS
-- Creates sample posts for the community feed.
-- ============================================

INSERT INTO posts
(user_id, site_id, post_type, caption, media_url, embed_url, status)
VALUES
(
    1,
    1,
    'image',
    'Had an amazing experience exploring Cape Coast Castle!',
    'uploads/cape-coast-experience.jpg',
    NULL,
    'approved'
),
(
    2,
    2,
    'tiktok',
    'Kakum National Park is definitely worth visiting!',
    NULL,
    'https://www.tiktok.com/embed/v2/123456789',
    'approved'
);


-- ============================================
-- SAMPLE DATA 12: POST_LIKES
-- Records users who liked community posts.
-- ============================================

INSERT INTO post_likes
(post_id, user_id)
VALUES
-- Kwame likes Ama's post.
(1, 2),

-- Ama likes Kwame's post.
(2, 1),

-- Yaa also likes Ama's post.
(1, 3);


-- ============================================
-- SAMPLE DATA 13: COMMENTS
-- Adds sample comments to community posts.
-- ============================================

INSERT INTO comments
(post_id, user_id, comment)
VALUES
(
    1,
    2,
    'This looks amazing! I would love to visit again.'
),
(
    2,
    1,
    'The canopy walkway looks incredible!'
);


-- ============================================
-- SAMPLE DATA 14: REVIEWS
-- Stores a tourist's review after completing a tour.
-- ============================================

-- Mark Ama's booking as completed.
-- This allows us to demonstrate a completed tour review.
UPDATE bookings
SET status = 'completed'
WHERE id = 1;

INSERT INTO reviews
(user_id, booking_id, rating, comment)
VALUES
(
    1,
    1,
    5,
    'The guide was knowledgeable and the experience was excellent!'
);


-- ============================================
-- SAMPLE DATA 15: STAMPS
-- Awards Heritage Passport stamps to tourists.
-- ============================================

INSERT INTO stamps
(user_id, site_id, booking_id)
VALUES
(
    1,
    1,
    1
);



-- =========================================
-- SITE IMAGES
-- Sample images for the three destinations.
-- =========================================

-- Add images for Cape Coast Castle (site ID 1).
INSERT INTO site_images (site_id, image_path, alt_text, sort_order)
VALUES
(1, 'uploads/sites/cape_coast_castle/aerial-view.jpg', 'Aerial view of Cape Coast Castle', 1),
(1, 'uploads/sites/cape_coast_castle/left-sided-view.jpg', 'Left-sided view of Cape Coast Castle', 2),
(1, 'uploads/sites/cape_coast_castle/right-sided-view.jpg', 'Right-sided view of Cape Coast Castle', 3);

-- Add images for Kakum National Park (site ID 2).
INSERT INTO site_images (site_id, image_path, alt_text, sort_order)
VALUES
(2, 'uploads/sites/kakum_national_park/canopy-walk-1.jpg', 'Canopy walkway at Kakum National Park', 1),
(2, 'uploads/sites/kakum_national_park/canopy-walk-2.jpeg', 'Another view of the Kakum canopy walkway', 2),
(2, 'uploads/sites/kakum_national_park/treehouse.jpg', 'Treehouse at Kakum National Park', 3);

-- Add images for Mole National Park (site ID 3).
INSERT INTO site_images (site_id, image_path, alt_text, sort_order)
VALUES
(3, 'uploads/sites/mole_national_park/animals.jpg', 'Wildlife at Mole National Park', 1),
(3, 'uploads/sites/mole_national_park/aerial-view.jpg', 'Aerial view of Mole National Park', 2),
(3, 'uploads/sites/mole_national_park/mole-park-entrance.jpg', 'Entrance to Mole National Park', 3);



-- Update Cape Coast Castle.
UPDATE sites
SET
    category = 'Historical Site',
    status = 'active'
WHERE name = 'Cape Coast Castle';

-- Update Kakum National Park.
UPDATE sites
SET
    category = 'National Park',
    status = 'active'
WHERE name = 'Kakum National Park';

-- Update Mole National Park.
UPDATE sites
SET
    category = 'National Park',
    status = 'active'
WHERE name = 'Mole National Park';

-- Cape Coast Castle images
UPDATE site_images
SET image_path = 'images/destinations/cape-coast-castle/aerial-view.jpg.jpeg'
WHERE id = 1;

UPDATE site_images
SET image_path = 'images/destinations/cape-coast-castle/left-sided-view.jpg.jpeg'
WHERE id = 2;

UPDATE site_images
SET image_path = 'images/destinations/cape-coast-castle/right-sided-view.jpg.jpeg'
WHERE id = 3;


-- Kakum National Park images
UPDATE site_images
SET image_path = 'images/destinations/kakum-national-park/canopy-walk-1.jpg.jpeg'
WHERE id = 4;

UPDATE site_images
SET image_path = 'images/destinations/kakum-national-park/canopy-walk-2.jpeg'
WHERE id = 5;

UPDATE site_images
SET image_path = 'images/destinations/kakum-national-park/treehouse.jpg.jpeg'
WHERE id = 6;


-- Mole National Park images
UPDATE site_images
SET image_path = 'images/destinations/mole-national-park/animals.jpg.jpeg'
WHERE id = 7;

UPDATE site_images
SET image_path = 'images/destinations/mole-national-park/aerial-view.jpg(1).jpeg'
WHERE id = 8;

UPDATE site_images
SET image_path = 'images/destinations/mole-national-park/mole-park-entrance.jpg.jpeg'
WHERE id = 9;

UPDATE site_images
SET image_path = 'images/destinations/mole-national-park/aerial-view.jpg.jpeg'
WHERE id = 8;



-- Save the 360° panorama for Kakum National Park.
UPDATE sites
SET tour_embed_url = 'https://www.google.com/maps/embed?pb=!4v1795908217697!6m8!1m7!1sNVFQSd1PN8qVeeDLDWpHqQ!2m2!1d5.348870741244803!2d-1.383683880293737!3f69.53673709449156!4f-4.0190549186996805!5f0.5519044920579635'
WHERE id = 2;

-- Save the 360° panorama for Cape Coast Castle.
UPDATE sites
SET tour_embed_url = 'https://www.google.com/maps/embed?pb=!4v1795908306576!6m8!1m7!1sCAoSF0NJSE0wb2dLRUlDQWdJQ3NtYl9EdHdF!2m2!1d5.103602568601501!2d-1.240942743270341!3f164.68916019007924!4f-6.479506051426156!5f0.7820865974627469'
WHERE id = 1;

-- Save the interactive 360° satellite/map view for Mole National Park.
UPDATE sites -- Populate Mole National Park embed URL for fresh database imports
SET tour_embed_url = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d15714.6!2d-1.8555!3d9.2610!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xfd41c24e4b2b11d%3A0x49c96c7e7c5a18a2!2sMole%20National%20Park!5e1!3m2!1sen!2sgh!4v1700000000000' -- Google Maps satellite embed centered on Mole National Park
WHERE id = 3; -- Target Mole National Park (site ID 3)

-- ============================================
-- SAMPLE DATA 16: SITE_PANORAMAS
-- Stores the 9 interactive 360° equirectangular photo viewpoints (3 per destination).
-- ============================================

INSERT INTO site_panoramas -- Seed 360° photo viewpoints for all 3 active destinations
    (site_id, image_path, title_key, desc_key, start_lon, start_lat, sort_order) -- Columns matching site_panoramas schema
VALUES
-- Cape Coast Castle 360° panoramic photo viewpoints (site ID 1)
(1, 'images/panoramas/cape-coast-courtyard-360.jpg', 'vt_p1_1_title', 'vt_s1_h1_desc', 0, 0, 1), -- Main Courtyard 360°
(1, 'images/panoramas/cape-coast-cannons-360.jpg', 'vt_p1_2_title', 'vt_s1_h2_desc', 15, -2, 2), -- Seaward Cannons & Coast 360°
(1, 'images/panoramas/cape-coast-veranda-360.jpg', 'vt_p1_3_title', 'vt_s1_h4_desc', -10, 2, 3), -- Upper Veranda Overlook 360°

-- Kakum National Park 360° panoramic photo viewpoints (site ID 2)
(2, 'images/panoramas/kakum-canopy-bridge-360.jpg', 'vt_p2_1_title', 'vt_s2_h2_desc', 0, 0, 1), -- Canopy Walkway Bridge 360°
(2, 'images/panoramas/kakum-treehouse-360.jpg', 'vt_p2_2_title', 'vt_s2_h3_desc', 10, 0, 2), -- Treehouse Platform 360°
(2, 'images/panoramas/kakum-rainforest-mist-360.jpg', 'vt_p2_3_title', 'vt_s2_h4_desc', -15, 4, 3), -- Sunrise Rainforest Mist 360°

-- Mole National Park 360° panoramic photo viewpoints (site ID 3)
(3, 'images/panoramas/mole-watering-hole-360.jpg', 'vt_p3_1_title', 'vt_s3_h2_desc', 0, -2, 1), -- Elephant Watering Hole 360°
(3, 'images/panoramas/mole-escarpment-360.jpg', 'vt_p3_2_title', 'vt_s3_h1_desc', 10, -3, 2), -- Escarpment Terrace 360°
(3, 'images/panoramas/mole-safari-trail-360.jpg', 'vt_p3_3_title', 'vt_s3_h4_desc', -12, 0, 3); -- Golden Hour Safari Trail 360°