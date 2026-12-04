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

<!-- Close the HTML body. -->
</body>

<!-- Close the HTML document. -->
</html>
