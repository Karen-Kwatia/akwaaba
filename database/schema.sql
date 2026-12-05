
-- Create the Akwaaba 360 database automatically if it does not already exist.
CREATE DATABASE IF NOT EXISTS akwaaba360 -- Create database on fresh MySQL/phpMyAdmin installs
    CHARACTER SET utf8mb4 -- Support full UTF-8 characters including Twi, French, and Spanish accents
    COLLATE utf8mb4_unicode_ci; -- Use standard case-insensitive Unicode collation

-- Select the Akwaaba 360 database.
USE akwaaba360; -- Switch active database context to akwaaba360


-- ============================================
-- TABLE 1: USERS
-- Stores all user accounts on the platform.
-- A user can be a tourist, guide or administrator.
-- ============================================

CREATE TABLE users (
    -- Unique identifier for each user.
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Stores the user's full name.
    name VARCHAR(100) NOT NULL,

    -- Stores the user's email address.
    -- Each email must be unique.
    email VARCHAR(150) NOT NULL UNIQUE,

    -- Stores the securely hashed password.
    password_hash VARCHAR(255) NOT NULL,

    -- Identifies whether the user is a tourist, guide or admin.
    role ENUM('tourist', 'guide', 'admin') NOT NULL DEFAULT 'tourist',

    -- Stores the user's country.
    country VARCHAR(100),

    -- Stores the user's preferred language.
    preferred_language VARCHAR(10),

    -- Records when the account was created.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- ============================================
-- TABLE 2: SITES
-- Stores information about Ghanaian tourist sites.
-- ============================================

CREATE TABLE sites (
    -- Unique identifier for each tourist site.
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Stores the name of the tourist site.
    name VARCHAR(150) NOT NULL,

    -- Stores the region where the site is located.
    region VARCHAR(100) NOT NULL,

    -- Stores a description of the tourist site.
    description TEXT,

    -- Stores the site's opening hours.
    opening_hours VARCHAR(255),

    -- Stores the geographical latitude of the site.
    latitude DECIMAL(10, 7),

    -- Stores the geographical longitude of the site.
    longitude DECIMAL(10, 7),

    -- Stores the path to the site's cover image.
    cover_image VARCHAR(255),

    -- Describes accessibility information for visitors.
    accessibility TEXT,

    -- Stores the URL of an external 360-degree tour.
    tour_embed_url TEXT,

    -- Stores the URL of an aerial video.
    aerial_video_url TEXT,

    -- Gives credit to the owner of external media.
    media_credit VARCHAR(255)
) ENGINE=InnoDB;


-- ============================================
-- TABLE 3: SITE_PRICES
-- Stores ticket prices for different visitor categories.
-- ============================================

CREATE TABLE site_prices (
    -- Unique identifier for each price record.
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Identifies the tourist site associated with this price.
    site_id INT NOT NULL,

    -- Identifies the visitor category for the ticket.
    ticket_type ENUM('Ghanaian', 'foreigner', 'student', 'child') NOT NULL,

    -- Stores the ticket price in Ghana cedis.
    price_ghs DECIMAL(10, 2) NOT NULL,

    -- Prevents duplicate prices for the same ticket category at one site.
    UNIQUE (site_id, ticket_type),

    -- Connects each price record to its tourist site.
    FOREIGN KEY (site_id) REFERENCES sites(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;


-- ============================================
-- TABLE 4: LANGUAGES
-- Stores languages supported by the platform.
-- ============================================

CREATE TABLE languages (
    -- Unique identifier for each language.
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Stores the short language code, such as en or fr.
    code VARCHAR(10) NOT NULL UNIQUE,

    -- Stores the full language name.
    name VARCHAR(50) NOT NULL
) ENGINE=InnoDB;


-- ============================================
-- TABLE 5: GUIDES
-- Stores additional information about tour guides.
-- Each guide must have an existing user account.
-- ============================================

CREATE TABLE guides (
    -- Unique identifier for each guide profile.
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Links the guide profile to a user account.
    user_id INT NOT NULL UNIQUE,

    -- Identifies the tourist site where the guide works.
    site_id INT NOT NULL,

    -- Stores the guide's biography.
    bio TEXT,

    -- Stores the path to the guide's profile photo.
    photo VARCHAR(255),

    -- Stores the guide's years of experience.
    years_experience INT DEFAULT 0,

    -- Connects the guide profile to a user account.
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    -- Connects the guide to a tourist site.
    FOREIGN KEY (site_id) REFERENCES sites(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;


-- ============================================
-- TABLE 6: GUIDE_LANGUAGES
-- Records the languages spoken by each tour guide.
-- This supports guides who speak multiple languages.
-- ============================================

CREATE TABLE guide_languages (
    -- Identifies the guide associated with this language.
    guide_id INT NOT NULL,

    -- Identifies the language spoken by the guide.
    language_id INT NOT NULL,

    -- Uses both identifiers as a combined primary key.
    -- This prevents the same language being assigned twice
    -- to the same guide.
    PRIMARY KEY (guide_id, language_id),

    -- Connects the record to an existing guide.
    FOREIGN KEY (guide_id) REFERENCES guides(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    -- Connects the record to an existing language.
    FOREIGN KEY (language_id) REFERENCES languages(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;



-- ============================================
-- TABLE 7: TOUR_SLOTS
-- Stores available dates and times for guided tours.
-- ============================================

CREATE TABLE tour_slots (
    -- Unique identifier for each available tour slot.
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Identifies the tourist site where the tour takes place.
    site_id INT NOT NULL,

    -- Identifies the guide assigned to the tour.
    guide_id INT NOT NULL,

    -- Identifies the language in which the tour will be conducted.
    language_id INT NOT NULL,

    -- Stores the date of the scheduled tour.
    tour_date DATE NOT NULL,

    -- Stores the starting time of the tour.
    start_time TIME NOT NULL,

    -- Stores the maximum number of tourists allowed in the slot.
    capacity INT NOT NULL,

    -- Tracks how many places have already been booked.
    booked_count INT NOT NULL DEFAULT 0,

    -- Prevents a guide from having two slots at the same date and time.
    UNIQUE (guide_id, tour_date, start_time),

    -- Connects the slot to an existing tourist site.
    FOREIGN KEY (site_id) REFERENCES sites(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    -- Connects the slot to an existing tour guide.
    FOREIGN KEY (guide_id) REFERENCES guides(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    -- Connects the slot to an existing language.
    FOREIGN KEY (language_id) REFERENCES languages(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;


-- ============================================
-- TABLE 8: BOOKINGS
-- Stores tourist reservations for guided tours.
-- ============================================

CREATE TABLE bookings (
    -- Unique identifier for each booking.
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Identifies the tourist who made the booking.
    user_id INT NOT NULL,

    -- Identifies the tour slot being booked.
    slot_id INT NOT NULL,

    -- Stores the number of people included in the booking.
    num_people INT NOT NULL,

    -- Stores the total booking cost in Ghana cedis.
    total_ghs DECIMAL(10, 2) NOT NULL,

    -- Tracks the current status of the booking.
    status ENUM('pending', 'confirmed', 'cancelled', 'completed')
        NOT NULL DEFAULT 'pending',

    -- Stores the unique token used to generate the booking QR code.
    qr_token VARCHAR(100) UNIQUE,

    -- Records when the booking was created.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Connects the booking to the tourist's account.
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    -- Connects the booking to its selected tour slot.
    FOREIGN KEY (slot_id) REFERENCES tour_slots(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;


-- ============================================
-- TABLE 9: PAYMENTS
-- Stores payment information for tourist bookings.
-- ============================================

CREATE TABLE payments (
    -- Unique identifier for each payment record.
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Identifies the booking associated with this payment.
    booking_id INT NOT NULL,

    -- Stores the payment method selected by the tourist.
    method ENUM('momo', 'card', 'pay_at_site') NOT NULL,

    -- Stores the amount paid or to be paid in Ghana cedis.
    amount_ghs DECIMAL(10, 2) NOT NULL,

    -- Tracks the current status of the payment.
    status ENUM('pending', 'paid', 'failed', 'refunded')
        NOT NULL DEFAULT 'pending',

    -- Stores the transaction reference from the payment provider.
    provider_ref VARCHAR(150) UNIQUE,

    -- Records when the payment record was created.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Connects the payment to an existing booking.
    FOREIGN KEY (booking_id) REFERENCES bookings(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;




-- ============================================
-- TABLE 10: SITE_VIDEOS
-- Stores YouTube and TikTok videos associated
-- with each tourist destination.
-- ============================================

CREATE TABLE site_videos (
    -- Unique identifier for each video.
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Identifies the tourist site associated with the video.
    site_id INT NOT NULL,

    -- Identifies the platform hosting the video.
    platform ENUM('youtube', 'tiktok') NOT NULL,

    -- Stores the original URL of the video.
    video_url VARCHAR(500) NOT NULL,

    -- Stores the URL used to embed the video on our website.
    embed_url VARCHAR(500) NOT NULL,

    -- Stores the title displayed above the video.
    title VARCHAR(200) NOT NULL,

    -- Stores a short description of the video.
    description TEXT,

    -- Determines whether the video is displayed on the website.
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',

    -- Records when the video was added.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Connects the video to an existing tourist site.
    FOREIGN KEY (site_id) REFERENCES sites(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;




-- ============================================
-- TABLE 11: POSTS
-- Stores photos, videos and TikTok content
-- shared by users on the experience feed.
-- ============================================

CREATE TABLE posts (
    -- Unique identifier for each post.
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Identifies the user who created the post.
    user_id INT NOT NULL,

    -- Identifies the tourist site associated with the post.
    -- This can be empty if the post is not about a specific site.
    site_id INT,

    -- Stores the type of content being shared.
    post_type ENUM('image', 'video', 'tiktok') NOT NULL,

    -- Stores the caption or description written by the user.
    caption TEXT,

    -- Stores the path or URL of an uploaded image or video.
    media_url VARCHAR(500),

    -- Stores the embed URL for an external TikTok video.
    embed_url VARCHAR(500),

    -- Determines whether the post is awaiting approval,
    -- approved for display or removed.
    status ENUM('pending', 'approved', 'removed')
        NOT NULL DEFAULT 'pending',

    -- Records when the post was created.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Connects the post to the user who created it.
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    -- Connects the post to its associated tourist site.
    FOREIGN KEY (site_id) REFERENCES sites(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;


-- ============================================
-- TABLE 12: POST_LIKES
-- Records which users like which posts.
-- ============================================

CREATE TABLE post_likes (
    -- Identifies the post receiving the like.
    post_id INT NOT NULL,

    -- Identifies the user who liked the post.
    user_id INT NOT NULL,

    -- Records when the user liked the post.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Prevents the same user from liking a post more than once.
    PRIMARY KEY (post_id, user_id),

    -- Connects the like to an existing post.
    FOREIGN KEY (post_id) REFERENCES posts(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    -- Connects the like to an existing user.
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;


-- ============================================
-- TABLE 13: COMMENTS
-- Stores comments users leave on posts.
-- ============================================

CREATE TABLE comments (
    -- Unique identifier for each comment.
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Identifies the post receiving the comment.
    post_id INT NOT NULL,

    -- Identifies the user who wrote the comment.
    user_id INT NOT NULL,

    -- Stores the actual comment written by the user.
    comment TEXT NOT NULL,

    -- Records when the comment was created.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Connects the comment to an existing post.
    FOREIGN KEY (post_id) REFERENCES posts(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    -- Connects the comment to the user who wrote it.
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;




-- ============================================
-- TABLE 14: REVIEWS
-- Stores tourists' ratings and reviews
-- of their guided tour experiences.
-- ============================================

CREATE TABLE reviews (
    -- Unique identifier for each review.
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Identifies the user who wrote the review.
    user_id INT NOT NULL,

    -- Identifies the booking associated with the review.
    booking_id INT NOT NULL UNIQUE,

    -- Stores the rating given by the tourist.
    -- Ratings must be between 1 and 5.
    rating TINYINT NOT NULL,

    -- Stores the written feedback from the tourist.
    comment TEXT,

    -- Records when the review was submitted.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Ensures that ratings are between 1 and 5.
    CHECK (rating BETWEEN 1 AND 5),

    -- Connects the review to the user who wrote it.
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    -- Connects the review to the booking being reviewed.
    FOREIGN KEY (booking_id) REFERENCES bookings(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;


-- ============================================
-- TABLE 15: STAMPS
-- Stores Heritage Passport stamps earned by tourists.
-- A tourist can earn one stamp per tourist site.
-- ============================================

CREATE TABLE stamps (
    -- Unique identifier for each passport stamp.
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Identifies the tourist who earned the stamp.
    user_id INT NOT NULL,

    -- Identifies the tourist site visited.
    site_id INT NOT NULL,

    -- Identifies the booking associated with the visit.
    booking_id INT NOT NULL,

    -- Records when the tourist earned the stamp.
    earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Prevents a tourist from earning duplicate stamps
    -- for the same site.
    UNIQUE (user_id, site_id),

    -- Connects the stamp to the tourist's account.
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    -- Connects the stamp to the tourist site.
    FOREIGN KEY (site_id) REFERENCES sites(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    -- Connects the stamp to the booking that confirms the visit.
    FOREIGN KEY (booking_id) REFERENCES bookings(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;



-- Create a table for securely storing persistent login tokens.
CREATE TABLE remember_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create a table for storing password reset requests.
CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);


-- Create a table to store multiple images for each destination.
CREATE TABLE site_images (
    -- Give every image a unique ID.
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Link the image to its destination in the sites table.
    site_id INT NOT NULL,

    -- Store the image's relative file path.
    image_path VARCHAR(255) NOT NULL,

    -- Describe the image for accessibility.
    alt_text VARCHAR(255),

    -- Control the order in which images appear.
    sort_order INT DEFAULT 1,

    -- Automatically record when the image was added.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Ensure each image belongs to a valid destination.
    FOREIGN KEY (site_id) REFERENCES sites(id) ON DELETE CASCADE
);



-- Add a category to classify each tourist destination.
ALTER TABLE sites
ADD COLUMN category VARCHAR(100) NULL AFTER name;


-- Control whether a destination is displayed publicly.
ALTER TABLE sites
ADD COLUMN status ENUM('active', 'inactive')
NOT NULL DEFAULT 'active' AFTER media_credit;


ALTER TABLE users
ADD COLUMN status ENUM('active', 'suspended')
NOT NULL DEFAULT 'active'
AFTER role;

-- Store each user's preferred display currency (default Ghana Cedi).
ALTER TABLE users -- Modify users table to add currency preference column
ADD COLUMN preferred_currency VARCHAR(3) -- Store 3-letter ISO currency code (GHS, USD, EUR, GBP)
NOT NULL DEFAULT 'GHS' -- Default new and existing accounts to Ghana Cedi
AFTER preferred_language; -- Place column directly after preferred_language

-- Create a table storing multiple interactive 360-degree panoramic photos per destination.
CREATE TABLE IF NOT EXISTS site_panoramas ( -- Store 360° equirectangular panorama records
    id INT AUTO_INCREMENT PRIMARY KEY, -- Unique identifier for each 360° panorama viewpoint
    site_id INT NOT NULL, -- Foreign key linking panorama to its tourist site
    image_path VARCHAR(255) NOT NULL, -- Relative path to the 360° equirectangular image file
    title_key VARCHAR(100) NOT NULL, -- Translation key for the localized viewpoint title
    desc_key VARCHAR(100) NOT NULL, -- Translation key for the localized viewpoint description
    start_lon INT NOT NULL DEFAULT 0, -- Initial horizontal viewing longitude in degrees
    start_lat INT NOT NULL DEFAULT 0, -- Initial vertical viewing latitude in degrees
    sort_order INT NOT NULL DEFAULT 1, -- Display order of viewpoints for this destination
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- Record creation timestamp
    FOREIGN KEY (site_id) REFERENCES sites(id) ON DELETE CASCADE ON UPDATE CASCADE -- Remove panoramas if parent site is deleted
) ENGINE=InnoDB; -- Use InnoDB for foreign key integrity

-- Support YouTube embeds alongside local videos, images, and TikTok posts in Experience Feed.
ALTER TABLE posts -- Extend posts.post_type enum
MODIFY COLUMN post_type ENUM('image', 'video', 'tiktok', 'youtube') NOT NULL; -- Allow YouTube showcase videos in feed

-- Create a table storing advance tour guide contact & large-group / school excursion inquiries (>15 guests).
CREATE TABLE IF NOT EXISTS guide_inquiries ( -- Store advance group & school excursion messages for guides
    id INT AUTO_INCREMENT PRIMARY KEY, -- Unique inquiry ID
    site_id INT NOT NULL, -- Target destination ID
    guide_id INT NULL, -- Optional specific tour guide ID
    user_id INT NULL, -- Optional logged-in visitor user ID
    sender_name VARCHAR(120) NOT NULL, -- Visitor or school coordinator name
    sender_email VARCHAR(150) NOT NULL, -- Contact email address
    sender_phone VARCHAR(40) NULL, -- Optional phone or WhatsApp number
    preferred_date DATE NOT NULL, -- Requested excursion date
    group_size INT NOT NULL, -- Number of visitors coming (supports large excursions beyond 15)
    group_type VARCHAR(80) NOT NULL DEFAULT 'School Excursion', -- Group category label
    message TEXT NOT NULL, -- Excursion notes and special requests
    status ENUM('pending', 'replied', 'approved', 'declined') NOT NULL DEFAULT 'pending', -- Inquiry workflow status
    guide_reply TEXT NULL, -- Guide response note
    booking_id INT NULL, -- Linked confirmed booking ID created when the tour guide approves the group request
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- Submission timestamp
    FOREIGN KEY (site_id) REFERENCES sites(id) ON DELETE CASCADE ON UPDATE CASCADE, -- Link to destination
    FOREIGN KEY (guide_id) REFERENCES guides(id) ON DELETE SET NULL ON UPDATE CASCADE, -- Link to guide
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE, -- Link to user account
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL ON UPDATE CASCADE -- Link to auto-created confirmed group booking
) ENGINE=InnoDB; -- Use InnoDB for foreign keys

-- Create a table storing visitor destination ratings & written feedback.
CREATE TABLE IF NOT EXISTS site_reviews ( -- Store 1-5 star ratings and visitor feedback per destination
    id INT AUTO_INCREMENT PRIMARY KEY, -- Unique review ID
    site_id INT NOT NULL, -- Destination being reviewed
    user_id INT NOT NULL, -- Reviewer account ID
    rating TINYINT NOT NULL, -- Star rating (1 to 5)
    comment TEXT NOT NULL, -- Written visitor feedback
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- Submission timestamp
    CHECK (rating BETWEEN 1 AND 5), -- Enforce 1-5 star range
    FOREIGN KEY (site_id) REFERENCES sites(id) ON DELETE CASCADE ON UPDATE CASCADE, -- Link to destination
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE -- Link to user
) ENGINE=InnoDB; -- Use InnoDB for foreign keys

-- Create a table storing PHP sessions for serverless deployments (e.g. Vercel).
CREATE TABLE IF NOT EXISTS php_sessions ( -- Persist PHP session payloads in MySQL on serverless hosts
    id VARCHAR(128) NOT NULL PRIMARY KEY, -- PHP session identifier
    data MEDIUMTEXT NOT NULL, -- Serialized PHP session data
    updated_at INT UNSIGNED NOT NULL, -- Unix timestamp of last session write
    INDEX idx_php_sessions_updated (updated_at) -- Index supporting garbage collection
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4; -- Use InnoDB with full UTF-8 support

-- Create a table storing uploaded experience videos on read-only serverless hosts (e.g. Vercel without Cloudinary).
CREATE TABLE IF NOT EXISTS post_media ( -- Store binary video blobs served via feed/media.php on serverless hosts
    id INT AUTO_INCREMENT PRIMARY KEY, -- Unique media blob identifier
    mime_type VARCHAR(100) NOT NULL, -- Validated video MIME type (video/mp4, video/webm, video/quicktime)
    file_size INT UNSIGNED NOT NULL, -- Original uploaded file size in bytes
    data LONGBLOB NOT NULL, -- Binary video payload streamed with HTTP Range support
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP -- Upload timestamp
) ENGINE=InnoDB; -- Use InnoDB storage engine