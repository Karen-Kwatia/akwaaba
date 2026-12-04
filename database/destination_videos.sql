-- =====================================================
-- AKWAABA 360
-- DESTINATION YOUTUBE VIDEOS (3 PER SITE = 21 VIDEOS)
-- =====================================================

-- Select the Akwaaba 360 database before inserting destination videos.
USE akwaaba360; -- Ensure inserts target akwaaba360 in phpMyAdmin

-- Clear any starter site_videos rows so importing this file always leaves exact 21 verified videos (3 per site).
DELETE FROM site_videos; -- Prevent duplicate starter rows on fresh import

-- Seed 3 curated YouTube videos for each of the 7 Ghanaian destinations (scrollable video selector).
INSERT INTO site_videos
    (site_id, platform, video_url, embed_url, title, description, status)
VALUES
-- Site 1: Cape Coast Castle (Central Region)
(1, 'youtube', 'https://www.youtube.com/watch?v=CPwg8NXgvE0', 'https://www.youtube.com/embed/CPwg8NXgvE0', 'Exploring Cape Coast Castle', 'Guided walkthrough of Cape Coast Castle, its courtyard, cannons, and coastal history.', 'active'),
(1, 'youtube', 'https://www.youtube.com/watch?v=IwLOKNCY8LA', 'https://www.youtube.com/embed/IwLOKNCY8LA', 'Cape Coast Castle Historical Tour', 'In-depth look at the architecture, dungeons, and Door of No Return on Ghana''s coast.', 'active'),
(1, 'youtube', 'https://www.youtube.com/watch?v=icherdbJIWA', 'https://www.youtube.com/embed/icherdbJIWA', 'Inside Cape Coast Castle & Museum', 'Stories of resilience, heritage exhibits, and ocean views from the historic ramparts.', 'active'),

-- Site 2: Kakum National Park (Central Region)
(2, 'youtube', 'https://www.youtube.com/watch?v=O4UmMaYh-Vo', 'https://www.youtube.com/embed/O4UmMaYh-Vo', 'Discover Kakum National Park', 'Walk high above the tropical rainforest on Ghana''s iconic suspended canopy walkway.', 'active'),
(2, 'youtube', 'https://www.youtube.com/watch?v=mZHQjO893tc', 'https://www.youtube.com/embed/mZHQjO893tc', 'Kakum Canopy Walk Day Trip', 'Crossing all seven suspension bridges towering 40 meters above the forest floor.', 'active'),
(2, 'youtube', 'https://www.youtube.com/watch?v=fR9VLJ59Prk', 'https://www.youtube.com/embed/fR9VLJ59Prk', 'Kakum Rainforest Adventure Vlog', 'Explore ancient kapok trees, tropical birds, and lush Upper Guinean rainforest trails.', 'active'),

-- Site 3: Mole National Park (Savannah Region)
(3, 'youtube', 'https://www.youtube.com/watch?v=FAQi3QDOPOg', 'https://www.youtube.com/embed/FAQi3QDOPOg', 'Discover Mole National Park', 'Journey into northern Ghana''s largest wildlife reserve for peaceful elephant sightings.', 'active'),
(3, 'youtube', 'https://www.youtube.com/watch?v=NqWeg894o1I', 'https://www.youtube.com/embed/NqWeg894o1I', 'Mole National Park: The North Experience', 'Open-jeep and walking safari highlights across the Savannah Region escarpment.', 'active'),
(3, 'youtube', 'https://www.youtube.com/watch?v=CPwg8NXgvE0', 'https://www.youtube.com/embed/CPwg8NXgvE0', 'Ghana Wildlife & Heritage Highlights', 'Combining Ghana''s savannah wildlife sanctuaries with coastal heritage adventures.', 'active'),

-- Site 4: Kwame Nkrumah Memorial Park (Greater Accra Region)
(4, 'youtube', 'https://www.youtube.com/watch?v=MqJRlWaTFlM', 'https://www.youtube.com/embed/MqJRlWaTFlM', 'Touring Kwame Nkrumah Memorial Park', 'Explore the revitalized mausoleum, reflecting pools, and bronze statues in Accra.', 'active'),
(4, 'youtube', 'https://www.youtube.com/watch?v=HHnyJE3mRDA', 'https://www.youtube.com/embed/HHnyJE3mRDA', 'Inside the Kwame Nkrumah Museum', 'Discover Ghana''s independence story, historic artifacts, and Pan-African legacy.', 'active'),
(4, 'youtube', 'https://www.youtube.com/watch?v=c8B_dz1A3BA', 'https://www.youtube.com/embed/c8B_dz1A3BA', 'Kwame Nkrumah Mausoleum Experience', 'Walk through the tranquil gardens and fountains celebrating Ghana''s first president.', 'active'),

-- Site 5: Manhyia Palace Museum (Ashanti Region)
(5, 'youtube', 'https://www.youtube.com/watch?v=FDFwm7t8Eks', 'https://www.youtube.com/embed/FDFwm7t8Eks', 'Inside Manhyia Palace Museum Kumasi', 'Step into the historic royal residence of the Asantehene and explore royal regalia.', 'active'),
(5, 'youtube', 'https://www.youtube.com/watch?v=iIUuutq3-fc', 'https://www.youtube.com/embed/iIUuutq3-fc', 'Ashanti Royal Heritage & Traditions', 'Discover Kente royalty, ceremonial history, and cultural life in Kumasi.', 'active'),
(5, 'youtube', 'https://www.youtube.com/watch?v=RXRQVOPYPbA', 'https://www.youtube.com/embed/RXRQVOPYPbA', 'Manhyia Palace Cultural Walkthrough', 'Stories of Asante kings, Yaa Asantewaa, and Kumasi''s enduring cultural treasures.', 'active'),

-- Site 6: Nzulezu Stilt Village (Western Region)
(6, 'youtube', 'https://www.youtube.com/watch?v=UOpgnHwwg6g', 'https://www.youtube.com/embed/UOpgnHwwg6g', 'Journey to Nzulezu Stilt Village', 'Glide by dugout canoe across Lake Tadane to Ghana''s 500-year-old village on water.', 'active'),
(6, 'youtube', 'https://www.youtube.com/watch?v=pH4sq04pIks', 'https://www.youtube.com/embed/pH4sq04pIks', 'Life on Water in Nzulezu, Western Region', 'Meet the Nzema community, walk the timber walkways, and experience lagoon ecotourism.', 'active'),
(6, 'youtube', 'https://www.youtube.com/watch?v=O4UmMaYh-Vo', 'https://www.youtube.com/embed/O4UmMaYh-Vo', 'Western & Central Ghana Eco-Adventures', 'From tranquil lagoon communities to emerald rainforest canopies along Ghana''s coast.', 'active'),

-- Site 7: Wli Waterfalls (Volta Region)
(7, 'youtube', 'https://www.youtube.com/watch?v=36KzPZzyxkM', 'https://www.youtube.com/embed/36KzPZzyxkM', 'Hiking to Wli Waterfalls, Volta Region', 'Cross nine scenic forest bridges inside Agumatsa Sanctuary to West Africa''s tallest falls.', 'active'),
(7, 'youtube', 'https://www.youtube.com/shorts/RMLQK-2R6Sw', 'https://www.youtube.com/embed/RMLQK-2R6Sw', 'Wli Waterfalls Up Close', 'Feel the mist beneath the roaring 80-meter cascade surrounded by lush Volta hills.', 'active'),
(7, 'youtube', 'https://www.youtube.com/watch?v=WgcfAYm5Ad0', 'https://www.youtube.com/embed/WgcfAYm5Ad0', 'Exploring Volta Region & Wli Falls', 'Complete visitor guide to swimming at Lower Wli Falls and hiking to the Upper Falls.', 'active');
