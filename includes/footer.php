</main>

<footer class="footer no-print">
    <div class="container">
        <div class="footer-content">
            <div class="footer-brand">
                <div class="brand" style="font-size:1.15rem; margin-bottom:0.25rem;">
                    <span>⚡</span> <span>QueueLess</span>
                </div>
                <p style="font-size:0.85rem; max-width:380px;">
                    A Virtual Queue Management System replacing manual physical lines with digital token issuance & live counter tracking.
                </p>
            </div>

            <div class="footer-credit">
                <div style="font-weight:700; color:var(--text-main); margin-bottom:0.2rem;">
                    BCA Semester 3 Project
                </div>
                <div>Submitted By: <strong>Durge Palakshi Dhananjay</strong> (B59) & <strong>Chauhan Pragati Ashvinkumar</strong> (B63)</div>
                <div class="text-muted" style="font-size:0.8rem; margin-top:0.25rem;">
                    Academic Year 2026–2027 &bull; Tech Stack: PHP, HTML, CSS, MySQL
                </div>
            </div>

            <div class="footer-links" style="display:flex; flex-direction:column; gap:0.35rem; font-size:0.88rem;">
                <a href="<?= getBasePath() ?>admin/login.php" class="text-muted">Admin Portal</a>
                <a href="<?= getBasePath() ?>live_display.php" target="_blank" class="text-muted">Public TV Display</a>
                <a href="<?= getBasePath() ?>config/setup.php" class="text-muted">Database Setup / Check</a>
            </div>
        </div>
    </div>
</footer>

<script src="<?= getBasePath() ?>assets/js/app.js"></script>
</body>
</html>
