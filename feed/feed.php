<?php
/*
 * feed.php
 *
 * PURPOSE
 * The Experience Feed. It shows posts that tourists shared about their own
 * visits. Each post fills the whole screen and the visitor scrolls up and
 * down to move between posts.
 *
 * POST TYPES
 * The posts table has a post_type column with three possible values:
 *   video  : a video file uploaded to our own uploads folder
 *   image  : a photo uploaded to our own uploads folder
 *   tiktok : an embedded TikTok, stored as a link in embed_url
 * This page knows how to draw all three.
 */

// Start (or continue) the visitor's session.
session_start();

// Load the shared database connection. It creates a mysqli object in $conn.
require_once __DIR__ . '/../config/db.php';

// The query collects everything one post needs.
//   p, u and s are short nicknames for the posts, users and sites tables.
//   JOIN users: every post must belong to a user, so a normal join is fine.
//   LEFT JOIN sites: site_id is allowed to be empty in the posts table, so
//   a LEFT JOIN keeps those posts instead of dropping them.
//   WHERE keeps only posts the admin approved.
//   ORDER BY shows the newest posts first.
$sql = "SELECT p.id, p.post_type, p.media_url, p.embed_url, p.caption,
               s.name AS site_name,
               u.name AS user_name
        FROM posts p
        JOIN users u ON u.id = p.user_id
        LEFT JOIN sites s ON s.id = p.site_id
        WHERE p.status = 'approved'
        ORDER BY p.created_at DESC";

// Run the query. $result is false if the query failed, for example because
// of a wrong column name.
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <?php /* The viewport tag makes the page fit a phone screen properly. */ ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Experience Feed | Akwaaba 360</title>
    <link rel="stylesheet" href="feed.css">
</head>

<body>

    <?php /* A button fixed in the top right corner that opens the upload form. */ ?>
    <a class="upload-btn" href="upload.php">+ Share your experience</a>

    <?php /* The feed container. It is one screen tall, it scrolls, and the CSS
 makes it snap to one post at a time. */ ?>
    <div class="feed">

        <?php if ($result && $result->num_rows > 0): ?>

            <?php
            // fetch_assoc gives one row at a time, with column names as keys.
            // The loop repeats until every row has been used.
            while ($row = $result->fetch_assoc()):
                ?>

                <?php /* One post is one full screen section. */ ?>
                <section class="post">

                    <?php if ($row['post_type'] === 'video'): ?>

                        <?php /*
                            A video we host ourselves.
                            The saved path is relative to the project root, so we add "../"
                            to step out of the feed folder.
                            playsinline stops iPhones from forcing full screen playback.
                            muted is required, because browsers only allow autoplay when
                            the sound is off.
                            loop restarts the video when it ends.
                          */ ?>
                        <video class="post-video" src="../<?= htmlspecialchars($row['media_url']) ?>" playsinline muted
                            loop></video>

                    <?php elseif ($row['post_type'] === 'image'): ?>

                        <?php /* A photo we host ourselves. The alt text describes the
                                   photo for screen readers. */ ?>
                        <img class="post-image" src="../<?= htmlspecialchars($row['media_url']) ?>"
                            alt="<?= htmlspecialchars($row['caption'] ?? 'Visitor photo') ?>">

                    <?php elseif ($row['post_type'] === 'tiktok'): ?>

                        <?php /* A TikTok shown inside a frame. ASSUMPTION: embed_url holds
                                   a link that works as an iframe source. Ask Nkunim what
                                   exactly is stored in this column. */ ?>
                        <iframe class="post-embed" src="<?= htmlspecialchars($row['embed_url']) ?>" allow="fullscreen"
                            loading="lazy"></iframe>

                    <?php endif; ?>

                    <?php /* The text layer shown over the bottom of the media. */ ?>
                    <div class="post-info">

                        <?php /* site_name is empty when the post has no site chosen, so we
                           only print the site line when there is something to show. */ ?>
                        <?php if (!empty($row['site_name'])): ?>
                            <p class="post-site">
                                <?= htmlspecialchars($row['site_name']) ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($row['caption'])): ?>
                            <p class="post-caption">
                                <?= htmlspecialchars($row['caption']) ?>
                            </p>
                        <?php endif; ?>

                        <p class="post-user">by
                            <?= htmlspecialchars($row['user_name']) ?>
                        </p>
                    </div>

                </section>

            <?php endwhile; ?>

        <?php else: ?>

            <?php /* No approved posts yet, so show a friendly message instead of a
             blank screen. */ ?>
            <section class="post empty">
                <p>No experiences shared yet.<br>Be the first to post!</p>
            </section>

        <?php endif; ?>

    </div>

    <?php /* Load feed.js last, so the posts already exist on the page when the
 script goes looking for them. */ ?>
    <script src="feed.js"></script>
</body>

</html>