<?php
declare(strict_types=1);

$opp = $opportunity ?? [
    'id' => 1,
    'title' => 'Coastal Cleanup Drive',
    'org_name' => 'Blue Shores Initiative',
    'start_at' => '2026-10-31 07:00:00',
];
$currentUser = Auth::user();
$input = $input ?? [];
$errors = $errors ?? [];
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
            <input type="text" id="reg-full-name" readonly value="<?= e($currentUser['name'] ?? '') ?>" class="form-control-unified">
          </div>

          <div class="form-group">
            <label for="reg-email" class="form-field-label">Email Address <span class="text-danger">*</span></label>
            <input type="email" id="reg-email" readonly value="<?= e($userEmail) ?>" class="form-control-unified">
          </div>

          <div class="form-group">
            <label for="reg-phone" class="form-field-label">Contact Number <span class="text-danger">*</span></label>
            <input type="tel" id="reg-phone" name="phone" required maxlength="25" value="<?= e($input['phone'] ?? '') ?>" placeholder="+63 9XX XXX XXXX" class="form-control-unified" aria-invalid="<?= isset($errors['phone']) ? 'true' : 'false' ?>" aria-describedby="reg-phone-error">
            <p id="reg-phone-error" class="text-danger" role="alert"><?= e($errors['phone'] ?? '') ?></p>
          </div>
        </div>

        <div class="form-section-block">
          <div class="form-section-header">
            <h2 class="form-section-title">A Few More Details</h2>
            <p class="form-section-desc">Help the organizer coordinate activity logistics and preparation. Your contact number, reason and notes are private to you and the hosting organization.</p>
          </div>

          <div class="form-group">
            <label for="reg-reason" class="form-field-label">Why would you like to volunteer?</label>
            <textarea id="reg-reason" name="reason" rows="3" maxlength="2000" placeholder="Tell the organizer a little about your interest" class="form-control-unified" aria-invalid="<?= isset($errors['reason']) ? 'true' : 'false' ?>" aria-describedby="reg-reason-error"><?= e($input['reason'] ?? '') ?></textarea>
            <p id="reg-reason-error" class="text-danger" role="alert"><?= e($errors['reason'] ?? '') ?></p>
          </div>

          <div class="form-group">
            <label for="reg-notes" class="form-field-label">Is there anything you want to ask or tell us?</label>
            <textarea id="reg-notes" name="notes" rows="2" maxlength="2000" placeholder="Let us know what's on your mind" class="form-control-unified" aria-invalid="<?= isset($errors['notes']) ? 'true' : 'false' ?>" aria-describedby="reg-notes-error"><?= e($input['notes'] ?? '') ?></textarea>
            <p id="reg-notes-error" class="text-danger" role="alert"><?= e($errors['notes'] ?? '') ?></p>
          </div>

          <div class="checkbox-group">
            <label class="custom-checkbox">
              <input type="checkbox" name="agree_attendance" value="1" required <?= ($input['agree_attendance'] ?? '') === '1' ? 'checked' : '' ?> aria-invalid="<?= isset($errors['agree_attendance']) ? 'true' : 'false' ?>" aria-describedby="reg-attendance-error">
              <span class="checkmark"></span>
              <span class="checkbox-label">I confirm that I can attend the scheduled activity.</span>
            </label>
            <p id="reg-attendance-error" class="text-danger" role="alert"><?= e($errors['agree_attendance'] ?? '') ?></p>

            <label class="custom-checkbox">
              <input type="checkbox" name="agree_guidelines" value="1" required <?= ($input['agree_guidelines'] ?? '') === '1' ? 'checked' : '' ?> aria-invalid="<?= isset($errors['agree_guidelines']) ? 'true' : 'false' ?>" aria-describedby="reg-guidelines-error">
              <span class="checkmark"></span>
              <span class="checkbox-label">I agree to follow the organizer's instructions or safety guidelines.</span>
            </label>
            <p id="reg-guidelines-error" class="text-danger" role="alert"><?= e($errors['agree_guidelines'] ?? '') ?></p>
          </div>
        </div>

        <div class="form-submit-block">
          <button type="submit" class="btn btn-primary btn-full org-submit-btn">Submit Registration</button>
          <p class="form-terms-text">
            Review your details before submitting. Both confirmations are recorded with a timestamp (<?= e(RegistrationModel::TERMS_VERSION) ?>). You will receive a confirmation upon completion.
          </p>
        </div>
      </form>
    </div>
  </div>
</section>
