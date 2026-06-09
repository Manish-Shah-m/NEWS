    </main>

    <footer class="main-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-column">
                    <h3 class="footer-logo">THE ARTICLE</h3>
                    <p class="footer-description">
                        Your trusted source for news and editorial content. 
                        Delivering quality journalism since 2024.
                    </p>
                    <div class="social-links">
                        <a href="#" aria-label="Facebook"><i class="ri-facebook-fill"></i></a>
                        <a href="#" aria-label="Twitter"><i class="ri-twitter-x-fill"></i></a>
                        <a href="#" aria-label="Instagram"><i class="ri-instagram-fill"></i></a>
                        <a href="#" aria-label="LinkedIn"><i class="ri-linkedin-fill"></i></a>
                    </div>
                </div>

                <div class="footer-column">
                    <h4>Categories</h4>
                    <ul class="footer-links">
                        <?php
                        $footerCats = $pdo->query("SELECT name, slug FROM categories ORDER BY name ASC LIMIT 6");
                        while ($cat = $footerCats->fetch()):
                        ?>
                            <li><a href="<?= url('category.php?slug=' . sanitize_output($cat['slug'])) ?>"><?= sanitize_output($cat['name']) ?></a></li>
                        <?php endwhile; ?>
                    </ul>
                </div>

                <div class="footer-column">
                    <h4>Quick Links</h4>
                    <ul class="footer-links">
                        <li><a href="<?= url('index.php') ?>">Home</a></li>
                        <li><a href="<?= url('search.php') ?>">Search</a></li>
                        <li><a href="#">About Us</a></li>
                        <li><a href="#">Contact</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Terms of Service</a></li>
                    </ul>
                </div>

                <div class="footer-column">
                    <h4>Newsletter</h4>
                    <p>Subscribe to get the latest news delivered to your inbox.</p>
                    <form class="newsletter-form" id="newsletterForm">
                        <input type="email" placeholder="Your email address" required>
                        <button type="submit"><i class="ri-send-plane-fill"></i></button>
                    </form>
                    <p class="newsletter-message" id="newsletterMessage"></p>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> The Article. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>