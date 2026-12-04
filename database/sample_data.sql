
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
-- Adds verified playable YouTube videos for starter destinations.
-- Importing database/destination_videos.sql replaces these with all 21 videos (3 per site).
-- ============================================

INSERT INTO site_videos -- Seed starter verified YouTube destination videos
(site_id, platform, video_url, embed_url, title, description, status) -- Columns matching site_videos schema
VALUES -- Two starter verified YouTube videos
(
    1, -- Cape Coast Castle site ID
    'youtube', -- Verified YouTube platform
    'https://www.youtube.com/watch?v=CPwg8NXgvE0', -- Verified Cape Coast Castle watch URL
    'https://www.youtube.com/embed/CPwg8NXgvE0', -- Verified Cape Coast Castle embed URL
    'Exploring Cape Coast Castle', -- Video display title
    'Guided walkthrough of Cape Coast Castle, its courtyard, cannons, and coastal history.', -- Video summary
    'active' -- Active display status
),
(
    2, -- Kakum National Park site ID
    'youtube', -- Verified YouTube platform
    'https://www.youtube.com/watch?v=O4UmMaYh-Vo', -- Verified Kakum National Park watch URL
    'https://www.youtube.com/embed/O4UmMaYh-Vo', -- Verified Kakum National Park embed URL
    'Discover Kakum National Park', -- Video display title
    'Walk high above the tropical rainforest on Ghana''s iconic suspended canopy walkway.', -- Video summary
    'active' -- Active display status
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

INSERT INTO posts -- Seed initial approved Experience Feed posts (referenced by sample likes/comments)
(user_id, site_id, post_type, caption, media_url, embed_url, status) -- Columns matching posts schema
VALUES -- Two starter verified posts
(
    1, -- Ama Mensah user ID
    1, -- Cape Coast Castle site ID
    'image', -- Verified local photograph post
    'Had an amazing experience exploring Cape Coast Castle!', -- Post caption
    'images/destinations/cape-coast-castle/aerial-view.jpg.jpeg', -- Verified existing destination image path
    NULL, -- No external embed URL needed for photo
    'approved' -- Approved for public feed
),
(
    2, -- Kwame Asante user ID
    2, -- Kakum National Park site ID
    'youtube', -- Verified playable YouTube video post
    'Kakum National Park is definitely worth visiting!', -- Post caption
    NULL, -- No local upload path needed for YouTube embed
    'https://www.youtube.com/embed/O4UmMaYh-Vo', -- Verified playable Kakum YouTube embed URL
    'approved' -- Approved for public feed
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

-- ============================================
-- SAMPLE DATA 17: EXPANDED 6 GHANAIAN REGIONS (SITES 4-7),
-- RICHER SITE DESCRIPTIONS, 7 MORE GUIDES, 4-LANG SLOTS,
-- EXPERIENCE FEED VIDEOS/TIKTOKS & VISITOR REVIEWS
-- ============================================

-- Enrich existing Sites 1-3 descriptions and verify local cover image paths.
UPDATE sites SET cover_image = 'images/destinations/cape-coast-castle/aerial-view.jpg.jpeg', description = 'Built in 1653 along Ghana''s Atlantic coastline, Cape Coast Castle is a UNESCO World Heritage monument and one of the most significant historical sites in West Africa. Visitors explore the sunlit courtyard, coastal cannons, preserved dungeons, the Door of No Return, and the West African Historical Museum.' WHERE id = 1; -- Rich description for Cape Coast Castle
UPDATE sites SET cover_image = 'images/destinations/kakum-national-park/canopy-walk-1.jpg.jpeg', description = 'Spanning 375 square kilometers of Upper Guinean tropical rainforest in Ghana''s Central Region, Kakum National Park is celebrated worldwide for its seven suspension canopy bridges 40 meters above the forest floor, forest elephants, and over 650 butterfly species.' WHERE id = 2; -- Rich description for Kakum National Park
UPDATE sites SET cover_image = 'images/destinations/mole-national-park/mole-park-entrance.jpg.jpeg', description = 'Covering 4,577 square kilometers of Guinea savannah in Ghana''s Savannah Region, Mole National Park is Ghana''s largest wildlife refuge, famous for peaceful walking and jeep safaris with savanna elephants, antelopes, and over 300 bird species.' WHERE id = 3; -- Rich description for Mole National Park

-- Insert 4 additional regional destinations covering Greater Accra, Ashanti, Western, and Volta Regions (6 regions total).
INSERT INTO sites (id, name, category, region, description, opening_hours, latitude, longitude, cover_image, accessibility, tour_embed_url, status) VALUES -- Seed Sites 4-7
(4, 'Kwame Nkrumah Memorial Park', 'Heritage & History', 'Greater Accra Region', 'Located along Accra''s historic oceanfront where Ghana''s independence was declared on March 6, 1957, the Kwame Nkrumah Memorial Park and Mausoleum honors Ghana''s first President with a revitalized marble mausoleum, bronze fountain reflecting pools, and presidential museum.', 'Tuesday - Sunday: 9:00 AM - 5:00 PM', 5.5446000, -0.2030000, 'images/destinations/kwame-nkrumah-memorial-park/mausoleum.jpg', 'Fully paved pathways and step-free museum galleries throughout the park.', 'https://www.google.com/maps?q=Kwame+Nkrumah+Memorial+Park+Accra+Ghana&t=k&z=18&output=embed', 'active'), -- Greater Accra Region
(5, 'Manhyia Palace Museum', 'Culture & Heritage', 'Ashanti Region', 'Set in Kumasi in Ghana''s Ashanti Region, Manhyia Palace Museum preserves the royal heritage of the Asante Kingdom inside the 1925 royal palace featuring royal regalia, Kente textiles, gold weights, ceremonial palanquins, and lush courtyard gardens.', 'Daily: 9:00 AM - 5:00 PM', 6.7042000, -1.6164000, 'images/destinations/manhyia-palace-museum/palace-courtyard.jpg', 'Ground-floor museum galleries and courtyard are wheelchair accessible.', 'https://www.google.com/maps?q=Manhyia+Palace+Museum+Kumasi+Ghana&t=k&z=18&output=embed', 'active'), -- Ashanti Region
(6, 'Nzulezu Stilt Village', 'Culture & Ecotourism', 'Western Region', 'Resting on stilts over Lake Tadane in Ghana''s Western Region, Nzulezu is a 500-year-old community reached by peaceful dugout canoe rides through palm-lined wetland channels and wooden stilt walkways.', 'Daily: 8:00 AM - 4:30 PM (Guided Canoe Departures)', 5.0169000, -2.5964000, 'images/destinations/nzulezo-stilt-village/lake-tadane.jpg', 'Reached by traditional dugout canoe with life jackets provided and raised timber boardwalks.', 'https://www.google.com/maps?q=Nzulezu+Stilt+Village+Ghana&t=k&z=16&output=embed', 'active'), -- Western Region
(7, 'Wli Waterfalls', 'Nature & Adventure', 'Volta Region', 'Thundering 80 meters down a forested cliff inside Agumatsa Wildlife Sanctuary near Hohoe in Ghana''s Volta Region, Wli Waterfalls is West Africa''s tallest waterfall, reached via a shaded forest walk across nine wooden bridges.', 'Daily: 8:00 AM - 5:00 PM', 7.1257000, 0.5924000, 'images/destinations/wli-waterfalls/agumatsa-falls.jpg', 'The Lower Falls trail is mostly flat across nine small footbridges; Upper Falls is a steeper hike.', 'https://www.google.com/maps?q=Wli+Waterfalls+Volta+Region+Ghana&t=k&z=16&output=embed', 'active'); -- Volta Region

-- Admission prices for Sites 4-7 (Ghanaian ticket category displays as Adult in UI).
INSERT INTO site_prices (site_id, ticket_type, price_ghs) VALUES -- Seed admission prices for Sites 4-7
(4, 'Ghanaian', 25.00), (4, 'foreigner', 100.00), (4, 'student', 15.00), (4, 'child', 10.00), -- Kwame Nkrumah prices
(5, 'Ghanaian', 30.00), (5, 'foreigner', 90.00), (5, 'student', 15.00), (5, 'child', 10.00), -- Manhyia Palace prices
(6, 'Ghanaian', 45.00), (6, 'foreigner', 120.00), (6, 'student', 25.00), (6, 'child', 15.00), -- Nzulezu prices
(7, 'Ghanaian', 30.00), (7, 'foreigner', 80.00), (7, 'student', 15.00), (7, 'child', 10.00); -- Wli Waterfalls prices

-- Gallery images & 360° panoramas for Sites 4-7.
INSERT INTO site_images (site_id, image_path, alt_text, sort_order) VALUES -- Seed cover gallery photos
(4, 'images/destinations/kwame-nkrumah-memorial-park/mausoleum.jpg', 'Kwame Nkrumah Memorial Park Mausoleum', 1), -- Site 4 photo
(5, 'images/destinations/manhyia-palace-museum/palace-courtyard.jpg', 'Manhyia Palace Museum Courtyard', 1), -- Site 5 photo
(6, 'images/destinations/nzulezo-stilt-village/lake-tadane.jpg', 'Nzulezu Stilt Village on Lake Tadane', 1), -- Site 6 photo
(7, 'images/destinations/wli-waterfalls/agumatsa-falls.jpg', 'Wli Waterfalls in Volta Region', 1); -- Site 7 photo

INSERT INTO site_panoramas (site_id, image_path, title_key, desc_key, start_lon, start_lat, sort_order) VALUES -- Seed 360° panoramas for Sites 4-7
(4, 'images/panoramas/kwame-nkrumah-360.jpg', 'vt_p4_1_title', 'vt_p4_1_desc', 0, 0, 1), -- Kwame Nkrumah 360°
(5, 'images/panoramas/manhyia-palace-360.jpg', 'vt_p5_1_title', 'vt_p5_1_desc', 0, 0, 1), -- Manhyia Palace 360°
(6, 'images/panoramas/nzulezo-stilt-village-360.jpg', 'vt_p6_1_title', 'vt_p6_1_desc', 0, 0, 1), -- Nzulezu 360°
(7, 'images/panoramas/wli-waterfalls-360.jpg', 'vt_p7_1_title', 'vt_p7_1_desc', 0, 0, 1); -- Wli Waterfalls 360°

-- Additional certified tour guide accounts (all demo passwords: Password123!).
INSERT INTO users (id, name, email, password_hash, role, status, country, preferred_language, preferred_currency) VALUES -- Seed 7 additional guide user accounts
(5, 'Kofi Boateng', 'kofi.guide@example.com', '$2y$10$9AwcDHGzJ20n3BDhlUSASOqVXeJvox92yQOvFwqX.LDlCyBhMToH2', 'guide', 'active', 'Ghana', 'en', 'GHS'), -- Kakum guide
(6, 'Ibrahim Sulemana', 'ibrahim.guide@example.com', '$2y$10$9AwcDHGzJ20n3BDhlUSASOqVXeJvox92yQOvFwqX.LDlCyBhMToH2', 'guide', 'active', 'Ghana', 'en', 'GHS'), -- Mole guide
(7, 'Abena Osei-Tutu', 'abena.guide@example.com', '$2y$10$9AwcDHGzJ20n3BDhlUSASOqVXeJvox92yQOvFwqX.LDlCyBhMToH2', 'guide', 'active', 'Ghana', 'en', 'GHS'), -- Accra guide
(8, 'Nana Kwaku Agyeman', 'kwaku.guide@example.com', '$2y$10$9AwcDHGzJ20n3BDhlUSASOqVXeJvox92yQOvFwqX.LDlCyBhMToH2', 'guide', 'active', 'Ghana', 'en', 'GHS'), -- Kumasi guide
(9, 'Esi Ackah', 'esi.guide@example.com', '$2y$10$9AwcDHGzJ20n3BDhlUSASOqVXeJvox92yQOvFwqX.LDlCyBhMToH2', 'guide', 'active', 'Ghana', 'en', 'GHS'), -- Nzulezu guide
(10, 'Delali Agbeko', 'delali.guide@example.com', '$2y$10$9AwcDHGzJ20n3BDhlUSASOqVXeJvox92yQOvFwqX.LDlCyBhMToH2', 'guide', 'active', 'Ghana', 'en', 'GHS'), -- Wli guide
(11, 'Samuel Kojo Arhin', 'samuel.guide@example.com', '$2y$10$9AwcDHGzJ20n3BDhlUSASOqVXeJvox92yQOvFwqX.LDlCyBhMToH2', 'guide', 'active', 'Ghana', 'en', 'GHS'); -- Cape Coast guide 2

INSERT INTO guides (id, user_id, site_id, bio, years_experience) VALUES -- Seed guide profiles across all 7 destinations
(2, 5, 2, 'Certified rainforest ecologist and Kakum canopy specialist leading botany walks, birdwatching, and school eco-excursions.', 6), -- Kakum guide
(3, 6, 3, 'Senior savannah wildlife tracker and Mole National Park safari ranger with 11 years leading safe elephant safaris.', 11), -- Mole guide
(4, 7, 4, 'Accra cultural historian specializing in Ghana''s independence era, Pan-African diplomacy, and educational group tours.', 7), -- Accra guide
(5, 8, 5, 'Asante heritage storyteller and royal museum curator sharing Ashanti kingdom history and Kente royalty.', 10), -- Kumasi guide
(6, 9, 6, 'Born in Beyin near Lake Tadane, Esi leads peaceful dugout canoe journeys and community heritage tours in Nzulezu.', 5), -- Nzulezu guide
(7, 10, 7, 'Volta Region mountain and eco-adventure guide leading Lower & Upper Wli Waterfalls treks and sanctuary tours.', 9), -- Wli guide
(8, 11, 1, 'Central Region heritage interpreter with 9 years leading historical tours of Cape Coast Castle and Elmina.', 9); -- Cape Coast guide 2

INSERT INTO guide_languages (guide_id, language_id) VALUES -- Map all 4 languages to the new guides
(2,1),(2,2),(2,3),(2,4), (3,1),(3,2),(3,3),(3,4), (4,1),(4,2),(4,3),(4,4),
(5,1),(5,2),(5,3),(5,4), (6,1),(6,2),(6,3),(6,4), (7,1),(7,2),(7,3),(7,4), (8,1),(8,2),(8,3); -- Spoken languages

-- Upcoming 4-language tour slots for Sites 4-7.
INSERT INTO tour_slots (site_id, guide_id, language_id, tour_date, start_time, capacity, booked_count) VALUES -- Seed upcoming slots for Sites 4-7
(4, 4, 1, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '09:00:00', 20, 0), (4, 4, 2, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '11:00:00', 20, 0), (4, 4, 3, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '13:30:00', 20, 0), (4, 4, 4, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '15:30:00', 20, 0),
(5, 5, 1, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '09:00:00', 20, 0), (5, 5, 2, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '11:00:00', 20, 0), (5, 5, 3, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '13:30:00', 20, 0), (5, 5, 4, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '15:30:00', 20, 0),
(6, 6, 1, DATE_ADD(CURDATE(), INTERVAL 6 DAY), '09:00:00', 20, 0), (6, 6, 2, DATE_ADD(CURDATE(), INTERVAL 6 DAY), '11:00:00', 20, 0), (6, 6, 3, DATE_ADD(CURDATE(), INTERVAL 6 DAY), '13:30:00', 20, 0), (6, 6, 4, DATE_ADD(CURDATE(), INTERVAL 6 DAY), '15:30:00', 20, 0),
(7, 7, 1, DATE_ADD(CURDATE(), INTERVAL 7 DAY), '09:00:00', 20, 0), (7, 7, 2, DATE_ADD(CURDATE(), INTERVAL 7 DAY), '11:00:00', 20, 0), (7, 7, 3, DATE_ADD(CURDATE(), INTERVAL 7 DAY), '13:30:00', 20, 0), (7, 7, 4, DATE_ADD(CURDATE(), INTERVAL 7 DAY), '15:30:00', 20, 0);

-- Approved verified playable showcase videos & shorts across all 7 destinations in the Experience Feed.
INSERT INTO posts (user_id, site_id, post_type, caption, media_url, embed_url, status) VALUES -- Seed verified playable Experience Feed videos
(1, 1, 'youtube', 'Walking through the sunlit courtyard and coastal cannons at Cape Coast Castle!', NULL, 'https://www.youtube.com/embed/IwLOKNCY8LA', 'approved'),
(2, 1, 'youtube', 'Drone aerial views and coastal heritage at Cape Coast Castle! #CapeCoastCastle #VisitGhana', NULL, 'https://www.youtube.com/embed/CPwg8NXgvE0', 'approved'),
(1, 2, 'youtube', '40 meters above the rainforest crossing all 7 bridges at Kakum National Park! #Kakum', NULL, 'https://www.youtube.com/embed/fR9VLJ59Prk', 'approved'),
(2, 2, 'youtube', 'Morning mist rising over the emerald canopy at Kakum National Park.', NULL, 'https://www.youtube.com/embed/mZHQjO893tc', 'approved'),
(1, 3, 'youtube', 'Spotting savanna elephants up close on a walking safari at Mole National Park!', NULL, 'https://www.youtube.com/embed/NqWeg894o1I', 'approved'),
(2, 3, 'youtube', 'Aerial drone views across Mole National Park in the Savannah Region! #MoleNationalPark', NULL, 'https://www.youtube.com/embed/FAQi3QDOPOg', 'approved'),
(1, 4, 'youtube', 'Touring the revitalized Kwame Nkrumah Memorial Park & Mausoleum in Accra!', NULL, 'https://www.youtube.com/embed/MqJRlWaTFlM', 'approved'),
(2, 4, 'youtube', 'Inside the Kwame Nkrumah Memorial Park museum and bronze fountains in Greater Accra! #Accra #Ghana', NULL, 'https://www.youtube.com/embed/HHnyJE3mRDA', 'approved'),
(1, 5, 'youtube', 'Royal Ashanti heritage and regalia inside Manhyia Palace Museum in Kumasi.', NULL, 'https://www.youtube.com/embed/FDFwm7t8Eks', 'approved'),
(2, 5, 'youtube', 'Kumasi culture at its finest at Manhyia Palace Museum! #Ashanti #Kumasi', NULL, 'https://www.youtube.com/embed/iIUuutq3-fc', 'approved'),
(1, 6, 'youtube', 'Gliding by dugout canoe across Lake Tadane to Nzulezu Stilt Village!', NULL, 'https://www.youtube.com/embed/UOpgnHwwg6g', 'approved'),
(2, 6, 'youtube', 'A 500-year-old village built over water in Ghana''s Western Region! #Nzulezu', NULL, 'https://www.youtube.com/embed/pH4sq04pIks', 'approved'),
(1, 7, 'youtube', 'Hiking across nine bridges to West Africa''s tallest waterfall — Wli Waterfalls!', NULL, 'https://www.youtube.com/embed/36KzPZzyxkM', 'approved'),
(2, 7, 'youtube', 'Cooling off under the mist at Wli Waterfalls in the Volta Region! #VoltaRegion', NULL, 'https://www.youtube.com/embed/RMLQK-2R6Sw', 'approved');

-- Initial visitor reviews across all 7 destinations.
INSERT INTO site_reviews (site_id, user_id, rating, comment) VALUES -- Seed initial destination ratings & feedback
(1, 1, 5, 'Deeply educational and thoughtfully guided tour along Cape Coast Castle''s ramparts.'),
(2, 2, 5, 'The Kakum canopy walkway is unforgettable! Visit early for morning mist.'),
(3, 1, 5, 'Seeing wild elephants peacefully at the Mole watering hole was magical!'),
(4, 2, 5, 'World-class renovated memorial park and museum in central Accra.'),
(5, 1, 5, 'Rich Ashanti royal heritage and welcoming guides in Kumasi.'),
(6, 2, 5, 'Peaceful canoe ride across Lake Tadane and wonderful Nzulezu hospitality.'),
(7, 1, 5, 'Breathtaking 80-meter waterfall and shady forest hike in the Volta Region!');