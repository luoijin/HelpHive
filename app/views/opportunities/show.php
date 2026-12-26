<?php
declare(strict_types=1);

$opp = $opportunity ?? [
    'id' => 1,
    'title' => 'Coastal Cleanup Drive',
    'org_name' => 'Blue Shores Initiative',
    'cause_area' => 'Environment',
    'location' => 'Lapu-Lapu City',
    'start_at' => '2026-10-31 07:00:00',
    'end_at' => '2026-10-31 10:00:00',
    'capacity' => 50,
    'description' => 'Collect litter along the coast to protect marine life and keep local beaches clean.',
    'requirements' => 'Wear comfortable clothing, sunscreen, and bring water. Gloves and collection bags will be provided.'
];
?>
<!-- 3. OPPORTUNITY DETAILS VIEW (Figma 308:42930 / 381:11170) -->
<section id="view-details" class="page-view active" style="display: block;">
  <div class="section-container">
    <!-- Back navigation -->
    <div class="details-top-nav">
      <a href="/opportunities" class="btn-back" style="text-decoration: none;">
        <i data-lucide="arrow-left"></i> Back to opportunities
      </a>
      <span class="view-tag">OPPORTUNITY DETAILS</span>
    </div>

    <!-- Main Details Card -->
    <div class="opportunity-detail-card" id="opportunity-detail-content">
      <div class="detail-hero-banner">
        <img src="<?= e($opp['image_url'] ?? asset('assets/images/3f7a0de487a85a9f0d684274dbdcef0b89a3b92d.png')) ?>" alt="<?= e($opp['title']) ?>" onerror="this.src='https://images.unsplash.com/photo-1618477461853-cf6ed80faba5?w=600&auto=format&fit=crop&q=80'">
      </div>
      <div class="detail-body">
        <div class="detail-header-section">
          <span class="tag-badge cause" style="margin-bottom: 12px; display: inline-block;"><?= e($opp['cause_area']) ?></span>
          <div class="opp-header-row">
            <h1 class="detail-title"><?= e($opp['title']) ?></h1>
            <?php require __DIR__ . '/bookmark.php'; ?>
          </div>
          <p class="detail-org-name"><?= e($opp['org_name'] ?? 'HelpHive Partner') ?></p>
          <p class="tag-meta detail-location"><i data-lucide="map-pin"></i><?= e($opp['location']) ?></p>
        </div>

        <!-- Quick Info Bar (Figma Node 308:42930) -->
        <div class="quick-info-grid">
          <div class="info-box">
            <div class="label">Date & Time</div>
            <div class="val"><?= e(date('M d, Y • g:i A', strtotime($opp['start_at'] ?? 'now'))) ?></div>
          </div>
          <div class="info-box">
            <div class="label">Duration</div>
            <div class="val"><?= e((string) round((strtotime($opp['end_at']) - strtotime($opp['start_at'])) / 3600, 2)) ?> hours</div>
          </div>
          <div class="info-box">
            <div class="label">Location</div>
            <div class="val"><?= e($opp['location']) ?></div>
          </div>
          <div class="info-box">
            <div class="label">Available Slots</div>
            <div class="val"><?= (int) ($opp['remaining'] ?? $opp['capacity'] ?? 0) ?> volunteers</div>
          </div>
          <div class="info-box">
            <div class="label">Suitable for</div>
            <div class="val"><?= e($opp['good_for'] ?? 'Individuals & Groups') ?></div>
          </div>
        </div>

        <p class="tag-meta detail-deadline"><i data-lucide="calendar-clock"></i> Register by <?= e(date('M j, Y, g:i A', strtotime($opp['registration_deadline']))) ?></p>
        <h2 class="detail-section-title">About this opportunity</h2>
        <p class="detail-text"><?= nl2br(e($opp['description'])) ?></p>

        <?php if (!empty($opp['requirements'])): ?>
          <h3 class="detail-section-title">Requirements & What to Bring</h3>
          <p class="detail-text"><?= nl2br(e($opp['requirements'])) ?></p>
        <?php endif; ?>

        <h3 class="detail-section-title">What you'll do</h3>
        <ul class="bullet-checklist">
          <li>
            <i data-lucide="check" class="checklist-icon"></i>
            <span>Participate actively in the scheduled community service activities.</span>
          </li>
          <li>
            <i data-lucide="check" class="checklist-icon"></i>
            <span>Work collaboratively with fellow registered volunteers and staff.</span>
          </li>
          <li>
            <i data-lucide="check" class="checklist-icon"></i>
            <span>Follow the organizer's safety guidelines and check in on-site.</span>
          </li>
        </ul>

        <!-- After the activity Notice (Figma TC_HH_011) -->
        <div class="after-activity-notice">
          <h4>After the activity</h4>
          <p>Your attendance and volunteer hours will be reviewed by the organization before they appear as verified hours in your HelpHive account.</p>
        </div>

        <!-- Action Button -->
        <div class="detail-cta-wrap" id="registration-action">
          <?php if (strtotime($opp['registration_deadline']) < time()): ?>
            <button type="button" class="btn btn-cause btn-full" disabled>Registration closed</button>
          <?php elseif ((int) ($opp['remaining'] ?? $opp['capacity']) <= 0): ?>
            <button type="button" class="btn btn-cause btn-full" disabled>Registration full</button>
          <?php elseif (Auth::user()): ?>
            <a href="/opportunities/<?= (int) $opp['id'] ?>/register" class="btn btn-cause btn-full" style="padding: 16px; font-size: 18px; text-decoration: none; display: flex; align-items: center; justify-content: center; text-align: center;">
              Register for this Opportunity
            </a>
          <?php else: ?>
            <button type="button" class="btn btn-cause btn-full" style="padding: 16px; font-size: 18px;" onclick="openModal('login-modal')">
              Log In to Register
            </button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <script>window.SAVED_OPPORTUNITY_IDS = <?= json_encode($isSaved ? [(int) $opp['id']] : []) ?>;</script>
</section>
