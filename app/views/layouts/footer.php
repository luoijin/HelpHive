<?php
declare(strict_types=1);
?>
<!-- ================= FOOTER ================= -->
<footer class="main-footer">
  <div class="footer-container">
    <!-- Col 1: Logo & Tagline -->
    <div class="footer-col brand-col">
      <div class="footer-brand">
        <a href="/" aria-label="HelpHive Home">
          <img src="<?= asset('assets/images/designs/logo.png') ?>" alt="HelpHive" class="footer-logo-img">
        </a>
      </div>
      <p class="footer-tagline">Small Acts, Lasting Impact.</p>
      <div class="legal-links footer-legal-inline" style="margin-top: 14px;">
        <a href="#" onclick="alert('HelpHive Terms of Use'); return false;">Terms</a>
        <span class="divider" style="color: var(--slate-border); margin: 0 4px;">|</span>
        <a href="#" onclick="alert('HelpHive Privacy Policy'); return false;">Privacy Policy</a>
      </div>
    </div>

    <!-- Col 2: Get Involved -->
    <div class="footer-col">
      <h4 class="footer-col-title">Get Involved</h4>
      <ul class="footer-nav-list">
        <li><a href="/about">About HelpHive</a></li>
        <li><a href="/opportunities">Search Opportunities</a></li>
        <li><a href="/register?role=organization">Register Organization</a></li>
      </ul>
    </div>

    <!-- Col 3: Support -->
    <div class="footer-col">
      <h4 class="footer-col-title">Support</h4>
      <ul class="footer-nav-list">
        <li><a href="/faqs">FAQ</a></li>
        <li><a href="/contact">Contact Us</a></li>
      </ul>
    </div>
  </div>

  <!-- Footer Bottom Bar -->
  <div class="footer-bottom-bar">
    <div class="footer-bottom-container" style="justify-content: center; text-align: center;">
      <p class="copyright">&copy; <?= date('Y') ?> HelpHive. All rights reserved.</p>
    </div>
  </div>
</footer>
