<?php /** KaajBondhu - Footer */ declare(strict_types=1); ?>
</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <div class="brand"><span class="brand-mark" aria-hidden="true">K</span><span class="brand-text light">Kaaj<span>Bondhu</span></span></div>
      <p class="footer-tag">Find Solutions. Connect Locally. Work Together.</p>
      <p class="footer-note">AI guidance is general information, not a professional diagnosis. Availability depends on each worker's latest update.</p>
    </div>
    <nav aria-label="Footer">
      <h3>Explore</h3>
      <a href="<?= kb_e(kb_url('about.php')) ?>">About Us</a>
      <a href="<?= kb_e(kb_url('find-worker.php')) ?>">Find Workers</a>
      <a href="<?= kb_e(kb_url('ai-assistant.php')) ?>">AI Assistant</a>
      <a href="<?= kb_e(kb_url('become-worker.php')) ?>">Become a Worker</a>
    </nav>
    <nav aria-label="Legal">
      <h3>Legal</h3>
      <a href="<?= kb_e(kb_url('privacy-policy.php')) ?>">Privacy Policy</a>
      <a href="<?= kb_e(kb_url('terms.php')) ?>">Terms &amp; Conditions</a>
      <a href="<?= kb_e(kb_url('contact.php')) ?>">Contact</a>
    </nav>
    <div>
      <h3>Pilot Region</h3>
      <p>Debra &amp; nearby villages<br>Paschim Medinipur, West Bengal, India</p>
      <p class="footer-note">Currency: INR (₹) · Timezone: Asia/Kolkata</p>
    </div>
  </div>
  <div class="container footer-bottom">
    <span>© <?= date('Y') ?> KaajBondhu. Built for local communities.</span>
  </div>
</footer>
<script src="<?= kb_e(kb_url('assets/js/main.js')) ?>"></script>
<?php if (!empty($pageJs)): ?><script src="<?= kb_e(kb_url($pageJs)) ?>"></script><?php endif; ?>
</body>
</html>
