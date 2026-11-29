-- =====================================================
-- AKWAABA 360
-- DESTINATION VIDEO SAMPLE DATA
-- =====================================================

-- Select the Akwaaba 360 database before inserting destination videos.
USE akwaaba360; -- Ensure inserts target the akwaaba360 database in phpMyAdmin

-- Store the YouTube videos for the three tourist sites.
-- ON DUPLICATE KEY UPDATE is intentionally not used because
-- the site_videos table may not enforce uniqueness on site_id.

INSERT INTO site_videos
    (site_id, platform, video_url, embed_url, title, description, status)
VALUES
(
    1,
    'youtube',
    'https://www.youtube.com/watch?v=CPwg8NXgvE0',
    'https://www.youtube.com/embed/CPwg8NXgvE0',
    'Exploring Cape Coast Castle',
    'A video showcasing Cape Coast Castle and its historical attractions.',
    'active'
),
(
    2,
    'youtube',
    'https://www.youtube.com/watch?v=O4UmMaYh-Vo',
    'https://www.youtube.com/embed/O4UmMaYh-Vo',
    'Discover Kakum National Park',
    'A video showcasing Kakum National Park and its rainforest attractions.',
    'active'
),
(
    3,
    'youtube',
    'https://www.youtube.com/watch?v=FAQi3QDOPOg',
    'https://www.youtube.com/embed/FAQi3QDOPOg',
    'Discover Mole National Park',
    'A video showcasing Mole National Park and its wildlife.',
    'active'
);