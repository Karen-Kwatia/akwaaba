// =====================================================
// AKWAABA 360
// EXPERIENCE FEED INTERACTIONS
// =====================================================

document.addEventListener('DOMContentLoaded', function () { // Wait until the DOM is fully parsed before querying videos
    // Collect all locally hosted experience videos currently rendered on the page.
    const videos = Array.from(document.querySelectorAll('.experience-feed .post-video')); // Convert video NodeList to an Array

    // Exit early on views without video players (e.g., destination selector view).
    if (!videos.length) { // Check whether any video elements were found
        return; // Stop initializing playback handlers when no videos exist
    }

    // Ensure only one experience video plays at a time.
    videos.forEach(function (video) { // Attach a play listener to each video element
        video.addEventListener('play', function () { // Trigger whenever this video starts playing
            videos.forEach(function (other) { // Iterate across all videos on the page
                // Pause any other playing video when a new one starts.
                if (other !== video && !other.paused) { // Identify other videos currently playing
                    other.pause(); // Pause the other video so audio streams never overlap
                }
            });
        });
    });

    // Pause videos automatically when they scroll mostly out of the viewport.
    if ('IntersectionObserver' in window) { // Confirm the browser supports IntersectionObserver
        const observer = new IntersectionObserver(function (entries) { // Create viewport visibility observer
            entries.forEach(function (entry) { // Inspect each observed video whose visibility changed
                if (!entry.isIntersecting && !entry.target.paused) { // Check if a playing video scrolled out of view
                    entry.target.pause(); // Pause the off-screen video automatically
                }
            });
        }, { threshold: 0.15 }); // Require at least 15% visibility to keep playing

        // Observe every video element on the feed page.
        videos.forEach(function (video) { // Register each video with the observer
            observer.observe(video); // Begin tracking viewport intersection for this video
        });
    }
});
