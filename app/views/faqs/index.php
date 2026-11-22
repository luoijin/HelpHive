<?php
declare(strict_types=1);

$user = Auth::user();
?>
<!-- FREQUENTLY ASKED QUESTIONS VIEW -->
<div class="faq-page-view">

  <!-- Hero Header Section -->
  <section class="faq-hero-section">
    <div class="faq-main-container">
      <header class="faq-header-block">
        <span class="faq-eyebrow">HELP & SUPPORT</span>
        <h1 class="faq-page-title">FREQUENTLY ASKED QUESTIONS</h1>
        <p class="faq-page-intro">
          Everything you need to know about joining HelpHive, discovering community opportunities, logging volunteer hours, and registering your organization.
        </p>
      </header>

      <!-- Category Filter Pills -->
      <div class="faq-category-pills">
        <button type="button" class="faq-pill active" onclick="filterFaqCategory('all', this)">All Questions</button>
        <button type="button" class="faq-pill" onclick="filterFaqCategory('volunteers', this)">For Volunteers</button>
        <button type="button" class="faq-pill" onclick="filterFaqCategory('organizations', this)">For Organizations</button>
        <button type="button" class="faq-pill" onclick="filterFaqCategory('hours', this)">Hours & Verification</button>
        <button type="button" class="faq-pill" onclick="filterFaqCategory('platform', this)">Platform & Safety</button>
      </div>
    </div>
  </section>

  <!-- FAQ Accordion List Section -->
  <section class="faq-content-section">
    <div class="faq-main-container max-w-800">
      
      <!-- Category 1: For Volunteers -->
      <div class="faq-group" data-category="volunteers">
        <h2 class="faq-group-title">
          <i data-lucide="heart-handshake" class="faq-group-icon"></i>
          Volunteering on HelpHive
        </h2>
        
        <div class="faq-accordion">
          <div class="faq-item">
            <button type="button" class="faq-question" onclick="toggleFaq(this)">
              <span>What is HelpHive and how does it work?</span>
              <i data-lucide="chevron-down"></i>
            </button>
            <div class="faq-answer">
              <p>HelpHive is a community platform connecting caring individuals with local non-profit organizations, grassroots initiatives, and community drives. You can browse published opportunities, filter by causes you care about, register with one click, and track your verified volunteer service hours all in one place.</p>
            </div>
          </div>

          <div class="faq-item">
            <button type="button" class="faq-question" onclick="toggleFaq(this)">
              <span>Is HelpHive completely free for volunteers?</span>
              <i data-lucide="chevron-down"></i>
            </button>
            <div class="faq-answer">
              <p>Yes, 100% free! Creating an account, browsing volunteer opportunities, registering for events, and claiming verified service hours costs nothing for volunteers.</p>
            </div>
          </div>

          <div class="faq-item">
            <button type="button" class="faq-question" onclick="toggleFaq(this)">
              <span>How do I sign up and apply for an opportunity?</span>
              <i data-lucide="chevron-down"></i>
            </button>
            <div class="faq-answer">
              <p>Click "Sign Up" at the top right to create a volunteer account. Once logged in, browse our <a href="/opportunities" class="faq-inline-link">Search Opportunities</a> page. When you find an event or program that fits your schedule and interests, click "Register Now" to reserve your spot before the registration deadline.</p>
            </div>
          </div>

          <div class="faq-item">
            <button type="button" class="faq-question" onclick="toggleFaq(this)">
              <span>Can I save opportunities to review later?</span>
              <i data-lucide="chevron-down"></i>
            </button>
            <div class="faq-answer">
              <p>Yes! Simply click the bookmark icon on any opportunity card or detail page. You can view all your saved items anytime under <a href="/volunteer/saved" class="faq-inline-link">Saved Opportunities</a> from your profile menu.</p>
            </div>
          </div>

          <div class="faq-item">
            <button type="button" class="faq-question" onclick="toggleFaq(this)">
              <span>What if I can no longer attend an event I registered for?</span>
              <i data-lucide="chevron-down"></i>
            </button>
            <div class="faq-answer">
              <p>We understand that schedules can change! Please visit <a href="/volunteer/registrations" class="faq-inline-link">My Applications</a> and click "Cancel Registration" as early as possible so that other volunteers on the waitlist or in the community can take your place.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Category 2: For Organizations -->
      <div class="faq-group" data-category="organizations">
        <h2 class="faq-group-title">
          <i data-lucide="building-2" class="faq-group-icon"></i>
          For Community Organizations
        </h2>

        <div class="faq-accordion">
          <div class="faq-item">
            <button type="button" class="faq-question" onclick="toggleFaq(this)">
              <span>How do I register our organization or charity on HelpHive?</span>
              <i data-lucide="chevron-down"></i>
            </button>
            <div class="faq-answer">
              <p>Visit our <a href="/register?role=organization" class="faq-inline-link">Register Organization</a> page. Provide your organization's legal or operating name, description, contact email, location, and optional logo. Our administrators review applications to maintain a trusted, safe network for community volunteers.</p>
            </div>
          </div>

          <div class="faq-item">
            <button type="button" class="faq-question" onclick="toggleFaq(this)">
              <span>How long does organization approval take?</span>
              <i data-lucide="chevron-down"></i>
            </button>
            <div class="faq-answer">
              <p>Our admin team typically reviews new organization registrations within 24 to 48 business hours. You can draft opportunities right away while awaiting verification approval before publishing them live to the community.</p>
            </div>
          </div>

          <div class="faq-item">
            <button type="button" class="faq-question" onclick="toggleFaq(this)">
              <span>How do we post and manage volunteer opportunities?</span>
              <i data-lucide="chevron-down"></i>
            </button>
            <div class="faq-answer">
              <p>Once registered as an organization, access your <a href="/org/dashboard" class="faq-inline-link">Organization Dashboard</a>. From there you can click "Post Opportunity" to specify cause areas, dates, capacity, location (on-site or remote), and requirements. You can save as draft, publish, or edit details at any time.</p>
            </div>
          </div>

          <div class="faq-item">
            <button type="button" class="faq-question" onclick="toggleFaq(this)">
              <span>Can our organization export attendance reports and hours?</span>
              <i data-lucide="chevron-down"></i>
            </button>
            <div class="faq-answer">
              <p>Yes. HelpHive provides integrated CSV and PDF report generation for organization leads to track participation metrics, active volunteers, and total hours contributed over time.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Category 3: Hours & Verification -->
      <div class="faq-group" data-category="hours">
        <h2 class="faq-group-title">
          <i data-lucide="clock" class="faq-group-icon"></i>
          Hours & Verification
        </h2>

        <div class="faq-accordion">
          <div class="faq-item">
            <button type="button" class="faq-question" onclick="toggleFaq(this)">
              <span>How does volunteer hour logging and verification work?</span>
              <i data-lucide="chevron-down"></i>
            </button>
            <div class="faq-answer">
              <p>When you complete a registered volunteering activity, you can submit an hours claim from your <a href="/volunteer/hours" class="faq-inline-link">Service Hours</a> page. The hosting organization marks attendance (Present) and reviews your submitted hours. Once approved, the status turns to "Verified" and counts toward your total official hours.</p>
            </div>
          </div>

          <div class="faq-item">
            <button type="button" class="faq-question" onclick="toggleFaq(this)">
              <span>Can I use HelpHive verified hours for school or workplace credit?</span>
              <i data-lucide="chevron-down"></i>
            </button>
            <div class="faq-answer">
              <p>Yes! HelpHive provides an official, verified record of hours with organization verification stamps and dates. You can export or print your verified service summary directly from your volunteer dashboard for educational institutions, employers, or scholarship boards.</p>
            </div>
          </div>

          <div class="faq-item">
            <button type="button" class="faq-question" onclick="toggleFaq(this)">
              <span>What happens if my hours are marked as rejected or disputed?</span>
              <i data-lucide="chevron-down"></i>
            </button>
            <div class="faq-answer">
              <p>If an organization rejects or requests clarification on hours, you will receive an in-app notification. You can contact the organization directly or reach out to HelpHive support if there appears to be an error in attendance records.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Category 4: Platform & Safety -->
      <div class="faq-group" data-category="platform">
        <h2 class="faq-group-title">
          <i data-lucide="shield-check" class="faq-group-icon"></i>
          Account & Safety
        </h2>

        <div class="faq-accordion">
          <div class="faq-item">
            <button type="button" class="faq-question" onclick="toggleFaq(this)">
              <span>How does HelpHive ensure community safety?</span>
              <i data-lucide="chevron-down"></i>
            </button>
            <div class="faq-answer">
              <p>All organizations posting public opportunities undergo manual administrative verification. We enforce clear community guidelines, SSL/TLS data encryption, CSRF protection, and privacy controls to ensure a safe environment for everyone.</p>
            </div>
          </div>

          <div class="faq-item">
            <button type="button" class="faq-question" onclick="toggleFaq(this)">
              <span>Can I have both a volunteer account and an organization profile?</span>
              <i data-lucide="chevron-down"></i>
            </button>
            <div class="faq-answer">
              <p>HelpHive supports dual capacity! If you manage an organization, you can also explore, save, and participate in opportunities as an individual volunteer using your account dashboard.</p>
            </div>
          </div>

          <div class="faq-item">
            <button type="button" class="faq-question" onclick="toggleFaq(this)">
              <span>I have a question that isn't answered here. How do I contact you?</span>
              <i data-lucide="chevron-down"></i>
            </button>
            <div class="faq-answer">
              <p>We are here to help! Feel free to send us a message via our <a href="/contact" class="faq-inline-link">Contact Us page</a> or email us directly at <a href="mailto:support@helphive.org" class="faq-inline-link">support@helphive.org</a>.</p>
            </div>
          </div>
        </div>
      </div>

    </div>
  </section>

  <!-- Help CTA Box Section -->
  <section class="faq-help-cta-section">
    <div class="faq-main-container">
      <div class="faq-help-card">
        <div class="faq-help-card-content">
          <div class="faq-help-icon-wrap">
            <i data-lucide="help-circle" class="faq-help-icon"></i>
          </div>
          <div class="faq-help-text">
            <h3 class="faq-help-title">Still have questions?</h3>
            <p class="faq-help-subtitle">Our team is always ready to assist volunteers and organizations alike.</p>
          </div>
        </div>
        <div class="faq-help-actions">
          <a href="/contact" class="btn btn-primary faq-contact-btn">Get in Touch</a>
        </div>
      </div>
    </div>
  </section>

</div>

<script>
function filterFaqCategory(category, buttonEl) {
  // Update active pill button
  const pills = document.querySelectorAll('.faq-pill');
  pills.forEach(pill => pill.classList.remove('active'));
  if (buttonEl) buttonEl.classList.add('active');

  // Filter groups
  const groups = document.querySelectorAll('.faq-group');
  groups.forEach(group => {
    if (category === 'all' || group.getAttribute('data-category') === category) {
      group.style.display = 'block';
    } else {
      group.style.display = 'none';
    }
  });
}
</script>
