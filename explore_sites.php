<?php
// =====================================================
// AKWAABA 360
// EXPLORE SITES PAGE
// =====================================================

// Load the authentication system and database connection.
require_once __DIR__ . '/includes/auth.php';

// Load the functions used to retrieve destination information.
require_once __DIR__ . '/includes/site_functions.php';

// Load the language system used by the shared website components.
require_once __DIR__ . '/includes/language.php';

// =====================================================
// RETRIEVE ACTIVE DESTINATIONS
// =====================================================

// Retrieve all destinations whose status is active.
// This keeps the page connected to the database rather than
// displaying a permanently hardcoded list of destinations.
try {
    $sites = getActiveSites();
} catch (PDOException $exception) {
    // Log the database error for the developer.
    error_log('Explore Sites database error: ' . $exception->getMessage());

    // Use an empty array so the page can display a friendly message.
    $sites = [];
}

// =====================================================
// DESTINATION COVER IMAGE CONFIGURATION
// =====================================================

// Associate each existing destination ID with its actual image path.
// These paths match the image folders and filenames provided.
$destinationImages = [
    1 => 'images/destinations/cape-coast-castle/aerial-view.jpg.jpeg',
    2 => 'images/destinations/kakum-national-park/canopy-walk-1.jpg.jpeg',
    3 => 'images/destinations/mole-national-park/mole-park-entrance.jpg.jpeg'
];

// =====================================================
// OUTPUT ESCAPING FUNCTION
// =====================================================

// Safely escape database content before displaying it in HTML.
// This helps prevent HTML injection and cross-site scripting.
if (!function_exists('escapeSiteOutput')) {
    function escapeSiteOutput($value): string
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

// =====================================================
// PREPARE DESTINATION INFORMATION
// =====================================================

// Check that the database returned an array before displaying it.
if (!is_array($sites)) {
    $sites = [];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Set the character encoding for the page. -->
    <meta charset="UTF-8">

    <!-- Make the page responsive on phones, tablets and computers. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the browser tab title. -->
    <title>Explore Ghana | Akwaaba 360</title>

    <!-- Load the shared Akwaaba 360 stylesheet. -->
    <link rel="stylesheet" href="assets/css/calm.css">

    <!-- Load the website fonts. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap"
        rel="stylesheet"
    >

    <!-- Add only small page-specific styles where needed. -->
    <style>
        /* Keep the destination introduction visually consistent. */
        .explore-introduction {
            margin-bottom: 35px;
        }

        /* Keep destination photographs at a consistent height. */
        .destination-card img {
            width: 100%;
            height: 230px;
            object-fit: cover;
            display: block;
        }

        /* Provide a visual fallback when a destination has no mapped image. */
        .destination-image-placeholder {
            width: 100%;
            height: 230px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #087F5B, #073B32);
            color: #FFFFFF;
            font-weight: 600;
        }

        /* Keep destination descriptions readable and consistent. */
        .destination-card-content p {
            line-height: 1.7;
        }

        /* Add space between the destination cards and their buttons. */
        .destination-card-content .btn {
            margin-top: 12px;
        }

        /* Style the empty-results message. */
        .no-destinations {
            padding: 35px;
            text-align: center;
            background: #E4F3E9;
            border-radius: 12px;
        }
    </style>
</head>

<body>

<?php
// Display the shared website navigation and header.
require_once __DIR__ . '/includes/header.php';
?>

<main>

    <!-- =================================================
         EXPLORE SITES INTRODUCTION
         ================================================= -->

    <section class="container">

        <div class="hero explore-introduction">

            <!-- Small introductory label. -->
            <span class="hero-label">Discover Ghana</span>

            <!-- Main heading for the Explore Sites page. -->
            <h1>Explore the Beauty of Ghana</h1>

            <!-- Brief explanation of the destinations section. -->
            <p>
                Discover Ghana's remarkable landmarks, beautiful landscapes,
                cultural attractions and unforgettable experiences.
                Choose a destination to explore its photographs, videos
                and other visitor information.
            </p>

        </div>

    </section>


    <!-- =================================================
         ACTIVE DESTINATIONS
         ================================================= -->

    <section class="container section">

        <!-- Section heading and description. -->
        <div class="section-heading">
            <h2>Explore Our Destinations</h2>

            <p>
                Find a destination and discover what makes it special.
            </p>
        </div>


        <?php if (!empty($sites)): ?>

            <!-- Display the destinations using the shared grid layout. -->
            <div class="destination-grid">

                <?php foreach ($sites as $site): ?>

                    <?php
                    // Retrieve the destination's unique database ID.
                    $siteId = (int) ($site['id'] ?? 0);

                    // Retrieve the destination name safely.
                    $siteName = trim((string) ($site['name'] ?? 'Unnamed Destination'));

                    // Retrieve the destination description if available.
                    $siteDescription = trim((string) ($site['description'] ?? ''));

                    // Retrieve the destination region if available.
                    $siteRegion = trim((string) ($site['region'] ?? ''));

                    // Retrieve the destination category if available.
                    $siteCategory = trim((string) ($site['category'] ?? ''));

                    // Find the correct cover image for this destination.
                    $coverImage = $destinationImages[$siteId] ?? null;

                    // Confirm that the image exists before displaying it.
                    $imageExists = (
                        $coverImage !== null &&
                        file_exists(__DIR__ . '/' . $coverImage)
                    );

                    // Create the destination detail-page URL.
                    $destinationUrl = 'destination.php?id=' . $siteId;
                    ?>

                    <!-- Individual destination card. -->
                    <article class="destination-card">

                        <?php if ($imageExists): ?>

                            <!-- Display the destination's actual cover photograph. -->
                            <img
                                src="<?= escapeSiteOutput($coverImage); ?>"
                                alt="<?= escapeSiteOutput($siteName); ?>"
                                loading="lazy"
                            >

                        <?php else: ?>

                            <!-- Display a styled fallback if no cover image exists. -->
                            <div class="destination-image-placeholder">
                                Photograph coming soon
                            </div>

                        <?php endif; ?>


                        <!-- Destination information and navigation link. -->
                        <div class="destination-card-content">

                            <!-- Display the destination category when available. -->
                            <?php if ($siteCategory !== ''): ?>
                                <span class="badge">
                                    <?= escapeSiteOutput($siteCategory); ?>
                                </span>
                            <?php endif; ?>


                            <!-- Display the destination name. -->
                            <h3>
                                <?= escapeSiteOutput($siteName); ?>
                            </h3>


                            <!-- Display the destination region when available. -->
                            <?php if ($siteRegion !== ''): ?>
                                <p>
                                    <strong>Location:</strong>
                                    <?= escapeSiteOutput($siteRegion); ?>
                                </p>
                            <?php endif; ?>


                            <!-- Display a short description when available. -->
                            <?php if ($siteDescription !== ''): ?>

                                <p>
                                    <?= escapeSiteOutput($siteDescription); ?>
                                </p>

                            <?php else: ?>

                                <!-- Use a general description if the database field is empty. -->
                                <p>
                                    Discover this destination and explore
                                    its unique attractions and experiences.
                                </p>

                            <?php endif; ?>


                            <!-- Open the destination's individual detail page. -->
                            <a
                                href="<?= escapeSiteOutput($destinationUrl); ?>"
                                class="btn btn-primary"
                            >
                                Explore Destination
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <!-- Friendly message when no active destinations are available. -->
            <div class="no-destinations">

                <h3>No Destinations Available</h3>

                <p>
                    There are currently no active destinations to display.
                    Please check again later.
                </p>

            </div>

        <?php endif; ?>

    </section>

</main>


<?php
// Display the shared website footer.
require_once __DIR__ . '/includes/footer.php';
?>

</body>
</html>