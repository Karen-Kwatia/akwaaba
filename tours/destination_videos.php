<?php
// =====================================================
// AKWAABA 360
// DESTINATION VIDEO DISPLAY
// =====================================================

// Load the shared destination functions.
// This file also loads the PDO database connection.
require_once __DIR__ . '/../includes/site_functions.php';

// Obtain the destination ID from the page that includes this file.
// The GET fallback allows independent testing.
$videoSiteId = $siteId
    ?? $destinationId
    ?? filter_input(INPUT_GET, 'site_id', FILTER_VALIDATE_INT);

// Check that a valid destination ID was supplied.
if (
    filter_var($videoSiteId, FILTER_VALIDATE_INT) === false ||
    (int) $videoSiteId < 1
) {
    echo '<p class="destination-video-message">Destination videos are currently unavailable.</p>';
    return;
}

// Convert the destination ID to an integer.
$videoSiteId = (int) $videoSiteId;

// Retrieve active videos using the existing project function.
try {
    $destinationVideos = getSiteVideos($videoSiteId);
} catch (PDOException $e) {
    // Keep technical database details in the server log.
    error_log('Destination video retrieval failed: ' . $e->getMessage());

    echo '<p class="destination-video-message">We could not load the videos. Please try again later.</p>';
    return;
}
?>

<section class="destination-videos">

    <h2>Explore This Destination</h2>

    <?php
    // Keep only YouTube videos for this display component.
    $youtubeVideos = array_filter(
        $destinationVideos,
        function ($video) {
            return strtolower($video['platform'] ?? '') === 'youtube';
        }
    );
    ?>

    <?php if (empty($youtubeVideos)): ?>

        <p class="destination-video-message">
            No videos are currently available for this destination.
        </p>

    <?php else: ?>

        <div class="destination-video-grid">

            <?php foreach ($youtubeVideos as $video): ?>

                <?php
                // Read the YouTube embed URL from the database.
                $embedUrl = trim($video['embed_url'] ?? '');

                // Check that the URL is a valid YouTube embed address.
                $parsedUrl = parse_url($embedUrl);

                $validEmbedUrl =
                    isset($parsedUrl['scheme'], $parsedUrl['host'], $parsedUrl['path']) &&
                    $parsedUrl['scheme'] === 'https' &&
                    in_array(
                        strtolower($parsedUrl['host']),
                        [
                            'www.youtube.com',
                            'youtube.com',
                            'www.youtube-nocookie.com',
                            'youtube-nocookie.com'
                        ],
                        true
                    ) &&
                    preg_match('#^/embed/[A-Za-z0-9_-]{11}$#', $parsedUrl['path']);

                // Safely prepare the video's title and description.
                $videoTitle = htmlspecialchars(
                    $video['title'] ?? 'Destination video',
                    ENT_QUOTES,
                    'UTF-8'
                );

                $videoDescription = htmlspecialchars(
                    $video['description'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>

                <?php if ($validEmbedUrl): ?>

                    <article class="destination-video-card">

                        <div class="destination-video-frame">

                            <iframe
                                src="<?= htmlspecialchars($embedUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                title="<?= $videoTitle; ?>"
                                loading="lazy"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                referrerpolicy="strict-origin-when-cross-origin"
                                allowfullscreen>
                            </iframe>

                        </div>

                        <div class="destination-video-details">

                            <h3><?= $videoTitle; ?></h3>

                            <?php if (!empty($videoDescription)): ?>
                                <p><?= $videoDescription; ?></p>
                            <?php endif; ?>

                        </div>

                    </article>

                <?php endif; ?>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</section>

<style>
.destination-videos {
    width: 100%;
    margin: 30px 0;
}

.destination-videos h2 {
    margin-bottom: 20px;
}

.destination-video-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 24px;
}

.destination-video-card {
    overflow: hidden;
    border-radius: 12px;
    background: #ffffff;
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
}

.destination-video-frame {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    background: #000000;
}

.destination-video-frame iframe {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    border: 0;
}

.destination-video-details {
    padding: 16px;
}

.destination-video-details h3 {
    margin: 0 0 8px;
}

.destination-video-details p,
.destination-video-message {
    line-height: 1.6;
}
</style>