<?php
declare(strict_types=1);
?>
<!-- ABOUT HELPHIVE VIEW (Figma Prototype Match) -->
<div class="about-page-view">
  
  <!-- 1. Hero Section -->
  <section class="about-hero-section">
    <div class="about-main-container">
      <header class="about-header-block">
        <h1 class="about-page-title">ABOUT HELPHIVE</h1>
        <p class="about-page-intro">
          We believe that a kinder world begins when people come together to help. HelpHive connects caring individuals with organizations and meaningful volunteer opportunities that make a difference in local communities.
        </p>
      </header>

      <div class="about-illustration-card">
        <img src="<?= asset('assets/images/designs/about.png') ?>" alt="Volunteers working together in the community" class="about-main-image" onerror="this.src='<?= asset('assets/images/designs/about-card.jpg') ?>'">
      </div>
    </div>
  </section>

  <!-- 2. Story, Mission, Vision Section -->
  <section class="about-narrative-section">
    <div class="about-narrative-container">
      <!-- Our Story -->
      <div class="about-narrative-block">
        <h2 class="about-narrative-title">Our Story</h2>
        <p class="about-narrative-text">
          HelpHive was created around a simple idea: everyone should have the opportunity to make a difference. Finding ways to help shouldn't be difficult, so we bring volunteers and community organizations together in one place. Whether you're giving your time, sharing your skills, or organizing a community activity, HelpHive helps turn the desire to help into meaningful action.
        </p>
      </div>

      <!-- Our Mission -->
      <div class="about-narrative-block">
        <h2 class="about-narrative-title">Our Mission</h2>
        <p class="about-narrative-text">
          To make volunteering more accessible by connecting passionate people with organizations that need helping hands, while supporting meaningful community engagement and positive change.
        </p>
      </div>

      <!-- Our Vision -->
      <div class="about-narrative-block">
        <h2 class="about-narrative-title">Our Vision</h2>
        <p class="about-narrative-text">
          To build a kinder, more connected world where everyone can contribute to their communities and every act of kindness has the chance to grow.
        </p>
      </div>
    </div>
  </section>

  <!-- 3. What We Do Section -->
  <section class="about-what-we-do-section">
    <div class="about-what-we-do-container">
      <div class="about-what-we-do-left">
        <h2 class="about-what-we-do-title">WHAT WE DO</h2>
      </div>

      <div class="about-what-we-do-list">
        <!-- Item 1: Discover Opportunities -->
        <div class="about-what-we-do-item">
          <div class="about-what-we-do-icon-badge">
            <img src="<?= asset('assets/icons/about/what-we-do-discover-opp.svg') ?>" alt="Discover Opportunities">
          </div>
          <div class="about-what-we-do-item-content">
            <h3>Discover Opportunities</h3>
            <p>Help volunteers find activities that match their interests, skills, and availability.</p>
          </div>
        </div>

        <!-- Item 2: Connect Organizations and Volunteers -->
        <div class="about-what-we-do-item">
          <div class="about-what-we-do-icon-badge">
            <img src="<?= asset('assets/icons/about/what-we-do-heart-handshake.svg') ?>" alt="Connect Organizations and Volunteers">
          </div>
          <div class="about-what-we-do-item-content">
            <h3>Connect Organizations and Volunteers</h3>
            <p>Give community organizations a place to share opportunities and welcome people who want to help.</p>
          </div>
        </div>

        <!-- Item 3: Recognize Every Contribution -->
        <div class="about-what-we-do-item">
          <div class="about-what-we-do-icon-badge">
            <img src="<?= asset('assets/icons/about/what-we-do-medal.svg') ?>" alt="Recognize Every Contribution">
          </div>
          <div class="about-what-we-do-item-content">
            <h3>Recognize Every Contribution</h3>
            <p>Support the tracking of volunteer participation and verified hours to help organizations recognize their volunteers' efforts.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 4. OUR VALUES Section -->
  <section class="about-values-section">
    <div class="about-main-container">
      <h2 class="about-values-heading">OUR VALUES</h2>

      <div class="about-values-grid">
        <!-- Value 1: Kindness -->
        <div class="about-value-item">
          <div class="about-value-icon">
            <img src="<?= asset('assets/icons/about/our-values-heart.svg') ?>" alt="Kindness">
          </div>
          <h3 class="about-value-title">Kindness</h3>
          <p class="about-value-text">Every act of helping matters.</p>
        </div>

        <!-- Value 2: Community -->
        <div class="about-value-item">
          <div class="about-value-icon">
            <img src="<?= asset('assets/icons/about/our-values-team.svg') ?>" alt="Community">
          </div>
          <h3 class="about-value-title">Community</h3>
          <p class="about-value-text">We achieve more when we work together.</p>
        </div>

        <!-- Value 3: Trust -->
        <div class="about-value-item">
          <div class="about-value-icon">
            <img src="<?= asset('assets/icons/about/our-values-check-badge.svg') ?>" alt="Trust">
          </div>
          <h3 class="about-value-title">Trust</h3>
          <p class="about-value-text">We value honesty and accountability.</p>
        </div>

        <!-- Value 4: Impact -->
        <div class="about-value-item">
          <div class="about-value-icon">
            <img src="<?= asset('assets/icons/about/our-values-plant.svg') ?>" alt="Impact">
          </div>
          <h3 class="about-value-title">Impact</h3>
          <p class="about-value-text">Small efforts can inspire lasting change.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- 5. Yellow CTA Banner Card -->
  <section class="about-cta-section">
    <div class="about-main-container">
      <div class="about-cta-banner">
        <h2 class="about-cta-title">A KINDER WORLD BEGINS WITH YOU.</h2>
        <p class="about-cta-sub">Find a cause you care about and turn your kindness into action.</p>
        <button type="button" class="btn-register-now" onclick="openModal('signup-modal')">Register Now</button>
      </div>
    </div>
  </section>

</div>
