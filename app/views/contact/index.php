<?php
declare(strict_types=1);

$user = Auth::user();
$defaultName = $user['name'] ?? '';
$defaultEmail = $user ? ((new UserModel(Database::connection()))->findById((int) $user['id'])['email'] ?? '') : '';
$old = $_SESSION['contact_old'] ?? [];
unset($_SESSION['contact_old']);
?>
<!-- CONTACT US VIEW -->
<div class="contact-page-view">

  <!-- Hero Header Section -->
  <section class="contact-hero-section">
    <div class="contact-main-container">
      <header class="contact-header-block">
        <span class="contact-eyebrow">WE'RE HERE TO HELP</span>
        <h1 class="contact-page-title">CONTACT US</h1>
        <p class="contact-page-intro">
          Have a question about volunteering, registering your organization, or partnering with HelpHive? We'd love to hear from you. Send us a message and our team will get back to you shortly.
        </p>
      </header>
    </div>
  </section>

  <!-- Main Content: Form + Information Cards -->
  <section class="contact-content-section">
    <div class="contact-main-container">
      <div class="contact-grid">
        
        <!-- Left Column: Contact Form -->
        <div class="contact-form-column">
          <div class="contact-form-card">
            <h2 class="contact-card-title">Send Us a Message</h2>
            <p class="contact-card-desc">Fill out the form below and our team will respond within 24 hours.</p>

            <form action="/contact" method="POST" class="contact-form-inner">
              <?= Csrf::field() ?>

              <div class="form-row-2col">
                <!-- Name -->
                <div class="form-group">
                  <label for="contact-name" class="form-field-label">Your Name <span class="text-danger">*</span></label>
                  <input type="text" id="contact-name" name="name" required maxlength="120" class="form-control-unified" placeholder="e.g. Jane Doe" value="<?= e($old['name'] ?? $defaultName) ?>">
                </div>

                <!-- Email -->
                <div class="form-group">
                  <label for="contact-email" class="form-field-label">Email Address <span class="text-danger">*</span></label>
                  <input type="email" id="contact-email" name="email" required maxlength="190" class="form-control-unified" placeholder="jane@example.com" value="<?= e($old['email'] ?? $defaultEmail) ?>">
                </div>
              </div>

              <!-- Subject / Topic -->
              <div class="form-group">
                <label for="contact-subject" class="form-field-label">Subject</label>
                <select id="contact-subject" name="subject" class="form-control-unified">
                  <?php foreach (['General Inquiry' => 'General Inquiry', 'Volunteer Support' => 'Volunteer Support & Hours Claim', 'Organization Partnership' => 'Organization Registration & Verification', 'Technical Support' => 'Technical Support / Bug Report', 'Community Feedback' => 'Feedback & Suggestions'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= ($old['subject'] ?? 'General Inquiry') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <!-- Message -->
              <div class="form-group">
                <label for="contact-message" class="form-field-label">Your Message <span class="text-danger">*</span></label>
                <textarea id="contact-message" name="message" rows="5" required maxlength="5000" class="form-control-unified" placeholder="Tell us how we can help you..."><?= e($old['message'] ?? '') ?></textarea>
              </div>

              <!-- Submit Button -->
              <div class="contact-submit-wrap">
                <button type="submit" class="btn btn-primary contact-submit-btn">
                  <span>Send Message</span>
                  <i data-lucide="send" class="btn-icon"></i>
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- Right Column: Info Cards & Quick Help -->
        <div class="contact-info-column">
          <!-- Contact Detail Cards -->
          <div class="contact-info-card">
            <h3 class="contact-info-title">Contact Information</h3>
            <p class="contact-info-desc">Reach out directly via email, phone, or stop by our community partner hub.</p>

            <div class="contact-detail-items">
              <!-- Item 1: Email -->
              <div class="contact-detail-item">
                <div class="contact-icon-badge">
                  <i data-lucide="mail"></i>
                </div>
                <div class="contact-detail-text">
                  <span class="contact-detail-label">Email Us</span>
                  <a href="mailto:support@helphive.org" class="contact-detail-val">support@helphive.org</a>
                  <span class="contact-detail-sub">We answer within 24 hours</span>
                </div>
              </div>

              <!-- Item 2: Phone -->
              <div class="contact-detail-item">
                <div class="contact-icon-badge">
                  <i data-lucide="phone"></i>
                </div>
                <div class="contact-detail-text">
                  <span class="contact-detail-label">Call Us</span>
                  <a href="tel:+63321234567" class="contact-detail-val">+63 (32) 123-4567</a>
                  <span class="contact-detail-sub">Mon &ndash; Fri from 9am to 6pm PHT</span>
                </div>
              </div>

              <!-- Item 3: Office -->
              <div class="contact-detail-item">
                <div class="contact-icon-badge">
                  <i data-lucide="map-pin"></i>
                </div>
                <div class="contact-detail-text">
                  <span class="contact-detail-label">Community Hub</span>
                  <span class="contact-detail-val">Cebu City, Philippines</span>
                  <span class="contact-detail-sub">Open for volunteer partner meetups</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Quick FAQ card link -->
          <div class="contact-faq-callout-card">
            <div class="contact-faq-callout-icon">
              <i data-lucide="help-circle"></i>
            </div>
            <div class="contact-faq-callout-body">
              <h4 class="contact-faq-callout-title">Looking for fast answers?</h4>
              <p class="contact-faq-callout-desc">Check out our frequently asked questions for immediate help with common questions.</p>
              <a href="/faqs" class="contact-faq-link">
                <span>Browse Help FAQs</span>
                <i data-lucide="arrow-right"></i>
              </a>
            </div>
          </div>

        </div>

      </div>
    </div>
  </section>

</div>
