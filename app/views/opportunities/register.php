<?php
declare(strict_types=1);

$opp = $opportunity ?? [
    'id' => 1,
    'title' => 'Coastal Cleanup Drive',
    'org_name' => 'Blue Shores Initiative',
    'start_at' => '2026-10-31 07:00:00',
];
$currentUser = Auth::user();
$userEmail = $currentUser['email'] ?? '';
if ($userEmail === '' && !empty($currentUser['id'])) {
    $u = (new UserModel(Database::connection()))->findById((int) $currentUser['id']);
    $userEmail = $u['email'] ?? '';
}
?>
<!-- 4. VOLUNTEER REGISTRATION FORM (Figma 381:11859) -->
<section id="view-volunteer-reg" class="page-view active org-register-page-section" style="background-image: url('<?= asset('assets/images/abstract-bg.png') ?>');">
  <div class="org-register-container">
    <div style="margin-bottom: 20px;">
      <a href="/opportunities/<?= (int) $opp['id'] ?>" class="btn-back" style="text-decoration: none;">
        <i data-lucide="arrow-left"></i> Back to Opportunity
      </a>
    </div>

    <div class="org-register-card">
      <div class="org-form-header">
        <h1 class="org-form-main-title">VOLUNTEER REGISTRATION</h1>
        <p class="org-form-main-subtitle">Complete this registration form to join and reserve your spot in this opportunity.</p>
      </div>

      <form action="/opportunities/<?= (int) $opp['id'] ?>/register" method="POST" id="volunteer-registration-form">
        <?= Csrf::field() ?>

        <!-- Selected Opportunity Header Preview -->
        <div class="selected-opportunity-box">
          <span class="box-label">Registering For:</span>
          <h4 id="reg-form-opp-title"><?= e($opp['title']) ?></h4>
          <p id="reg-form-opp-org"><?= e($opp['org_name'] ?? 'HelpHive Partner') ?> &bull; <?= e(date('M d, Y', strtotime($opp['start_at'] ?? 'now'))) ?></p>
        </div>

        <div class="form-section-block">
          <div class="form-section-header">
            <h2 class="form-section-title">Your Information</h2>
            <p class="form-section-desc">Use your account details to complete your registration.</p>
          </div>

          <div class="form-group">
            <label for="reg-full-name" class="form-field-label">Full Name <span class="text-danger">*</span></label>
            <input type="text" id="reg-full-name" name="full_name" required placeholder="Enter your full name" value="<?= e($currentUser['name'] ?? '') ?>" class="form-control-unified">
          </div>

          <div class="form-group">
            <label for="reg-email" class="form-field-label">Email Address <span class="text-danger">*</span></label>
            <input type="email" id="reg-email" name="email" required placeholder="johnSmith@example.com" value="<?= e($userEmail) ?>" class="form-control-unified">
          </div>

          <div class="form-group">
            <label for="reg-phone" class="form-field-label">Contact Number <span class="text-danger">*</span></label>
            <input type="tel" id="reg-phone" name="phone" required placeholder="+63 9XX XXX XXXX" class="form-control-unified">
          </div>
        </div>

        <div class="form-section-block">
          <div class="form-section-header">
            <h2 class="form-section-title">A Few More Details</h2>
            <p class="form-section-desc">Help the organizer coordinate activity logistics and preparation.</p>
          </div>

          <div class="form-group">
            <label for="reg-reason" class="form-field-label">Why would you like to volunteer?</label>
            <textarea id="reg-reason" name="reason" rows="3" placeholder="Tell the organizer a little about your interest" class="form-control-unified"></textarea>
          </div>

          <div class="form-group">
            <label for="reg-notes" class="form-field-label">Is there anything you want to ask or tell us?</label>
            <textarea id="reg-notes" name="notes" rows="2" placeholder="Let us know what's on your mind" class="form-control-unified"></textarea>
          </div>

          <div class="checkbox-group">
            <label class="custom-checkbox">
              <input type="checkbox" name="agree_attendance" required checked>
              <span class="checkmark"></span>
              <span class="checkbox-label">I confirm that I can attend the scheduled activity.</span>
            </label>

            <label class="custom-checkbox">
              <input type="checkbox" name="agree_guidelines" required checked>
              <span class="checkmark"></span>
              <span class="checkbox-label">I agree to follow the organizer's instructions or safety guidelines.</span>
            </label>
          </div>
        </div>

        <div class="form-submit-block">
          <button type="submit" class="btn btn-primary btn-full org-submit-btn">Submit Registration</button>
          <p class="form-terms-text">
            Review your details before submitting. You will receive a confirmation upon completion.
          </p>
        </div>
      </form>
    </div>
  </div>
</section>
