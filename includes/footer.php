<!-- Close the main content area opened in header.php. -->
</main>

<!-- Create the shared website footer with the Ghana flag stripe and Black Star. -->
<footer class="site-footer">

    <!-- Centered Black Star medallion accenting the Ghana flag footer stripe. -->
    <span class="footer-ghana-star" aria-hidden="true">&#9733;</span>

    <div class="footer-inner">

        <!-- Display the platform's brand and purpose. -->
        <p class="footer-brand"><strong>Akwaaba 360</strong></p>

        <!-- Display a short description of the platform. -->
        <p class="footer-tagline"><?php echo ak360_t('footer_tagline'); ?></p>

        <!-- Quick editorial footer links. -->
        <nav class="footer-links" aria-label="Footer navigation">
            <!-- Link back to the homepage. -->
            <a href="/akwaaba/index.php"><?php echo ak360_t('home'); ?></a>
            <!-- Link to the Explore Sites catalog (which includes 3D Virtual Tours). -->
            <a href="/akwaaba/explore_sites.php"><?php echo ak360_t('explore_sites'); ?></a>
            <!-- Link to the community Experience Feed. -->
            <a href="/akwaaba/feed/feed.php"><?php echo ak360_t('experiences'); ?></a>
            <!-- Only show Book a Tour in the footer to guests and tourists (hidden for admins and guides). -->
            <?php if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] === 'tourist'): ?>
                <!-- Link to the guided tour booking page. -->
                <a href="/akwaaba/booking/book.php"><?php echo ak360_t('book_a_tour'); ?></a>
            <?php endif; ?>
        </nav>

        <!-- Display the copyright notice with the current year. -->
        <p class="footer-copy">
            &copy; <?php echo date('Y'); ?> Akwaaba 360.
            <?php echo ak360_t('all_rights_reserved'); ?>
        </p>

    </div>

</footer>

<!-- Lightweight instant link prefetcher & immediate top navigation progress bar for snappy clicks. -->
<script>
(function () { // Encapsulate hover/touch link prefetching and instant navigation bar
    const prefetched = new Set(); // Track URLs already prefetched during this page view

    function canPrefetch(anchor) { // Permit safe read-only same-origin links only
        if (!anchor || !anchor.href) return false; // Require valid anchor href
        if (anchor.target && anchor.target !== '_self') return false; // Skip new-tab links
        if (anchor.hasAttribute('download')) return false; // Skip file downloads
        try { // Inspect parsed URL safely
            const u = new URL(anchor.href, window.location.href); // Parse absolute URL
            if (u.origin !== window.location.origin) return false; // Skip external sites
            if (u.pathname === window.location.pathname && u.search === window.location.search) return false; // Skip current page or hash-only links
            if (/logout\.php|cancel\.php|delete/i.test(u.pathname) || u.searchParams.has('lang')) return false; // Never prefetch state-changing links
            return true; // Safe internal navigation link
        } catch (e) { // Ignore malformed hrefs
            return false; // Invalid URL
        }
    }

    function prefetchUrl(href) { // Insert a low-priority prefetch hint into <head>
        if (prefetched.has(href)) return; // Avoid duplicate prefetch tags
        prefetched.add(href); // Mark URL as prefetched
        const link = document.createElement('link'); // Create <link rel="prefetch">
        link.rel = 'prefetch'; // Hint browser to fetch page before click finishes
        link.as = 'document'; // Target HTML document
        link.href = href; // Target URL
        document.head.appendChild(link); // Trigger speculative background prefetch
    }

    // Warm up the next page on hover (desktop) or touchstart (mobile phones) ~150-300ms before click.
    ['mouseover', 'touchstart'].forEach(function (evtName) { // Listen passively to hover and touch gestures
        document.addEventListener(evtName, function (e) { // Find nearest anchor under pointer/finger
            const a = e.target && e.target.closest ? e.target.closest('a[href]') : null; // Locate link
            if (canPrefetch(a)) prefetchUrl(a.href); // Start background prefetch immediately
        }, { passive: true }); // Passive listener never blocks scrolling
    });

    // Show a slim Ghanaian gold progress bar immediately when a navigation link is clicked.
    document.addEventListener('click', function (e) { // Give instant visual feedback on page transitions
        if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return; // Ignore modified clicks
        const a = e.target && e.target.closest ? e.target.closest('a[href]') : null; // Locate clicked link
        if (!a || !canPrefetch(a)) return; // Only show bar for real internal page transitions
        let bar = document.getElementById('ak360-nav-progress'); // Reuse progress bar if present
        if (!bar) { // Create sleek 3px Ghanaian tricolor top loading bar
            bar = document.createElement('div'); // Top bar node
            bar.id = 'ak360-nav-progress'; // Unique ID
            bar.style.cssText = 'position:fixed;top:0;left:0;height:3px;width:0;z-index:99999;background:linear-gradient(90deg,#CE1126,#FCD116,#006B3F);transition:width 0.45s cubic-bezier(.22,1,.36,1);pointer-events:none;'; // Visual bar style
            document.body.appendChild(bar); // Mount at top of viewport
        }
        requestAnimationFrame(function () { bar.style.width = '78%'; }); // Glide immediately to show active navigation
    });

    // Hide progress bar cleanly when returning via browser Back/Forward cache.
    window.addEventListener('pageshow', function () { // Reset bar on BFCache restore
        const bar = document.getElementById('ak360-nav-progress'); // Lookup bar
        if (bar) bar.remove(); // Clear stale progress bar
    });
})();
</script>

<!-- Close the HTML body. -->
</body>

<!-- Close the HTML document. -->
</html>
