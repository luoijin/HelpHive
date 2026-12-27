<?php
declare(strict_types=1);

$user = Auth::user() ?? ($user ?? []);
$editing = isset($organization);
$old = $_SESSION['org_old'] ?? [];
unset($_SESSION['org_old']);
$storedCauses = json_decode($organization['cause_areas'] ?? '[]', true);
$selectedCauses = $old['cause_areas'] ?? (is_array($storedCauses) ? $storedCauses : []);
$selectedCauses = is_array($selectedCauses) ? $selectedCauses : [];
?>
<!-- REGISTER ORGANIZATION VIEW (User-Side Form with Abstract Background) -->
<section id="view-register-org" class="page-view active org-register-page-section" style="background-image: url('<?= asset('assets/images/abstract-bg.png') ?>');">
  <div class="org-register-container">
    <div class="org-register-card">
      <div class="org-form-header">
        <h1 class="org-form-main-title"><?= $editing ? 'ORGANIZATION PROFILE' : 'REGISTER YOUR ORGANIZATION' ?></h1>
        <?php if ($editing): ?>
          <p class="org-form-main-subtitle">Keep your contact and application details up to date.</p>
        <?php else: ?>
        <p class="org-form-main-subtitle">Bring your organization to HelpHive and connect with volunteers who care about your cause.</p>
        <?php endif; ?>
      </div>

      <form action="<?= $editing ? '/org/profile' : '/org/register' ?>" method="POST" id="org-registration-form" enctype="multipart/form-data">
        <?= Csrf::field() ?>
        <?php if (!$editing): ?><input type="hidden" name="role" value="organization"><?php endif; ?>

        <!-- Section 1: Organization Information -->
        <div class="form-section-block">
          <div class="form-section-header">
            <h2 class="form-section-title">Organization Information</h2>
            <p class="form-section-desc">Tell us about your organization and the work you do.</p>
          </div>

          <!-- Organization Name * -->
          <div class="form-group">
            <label for="org-logo" class="form-field-label">Organization Logo <?= $editing ? '' : '*' ?></label>
            <input class="sr-only" type="file" id="org-logo" name="logo" accept=".jpg,.jpeg,.png,image/jpeg,image/png" <?= $editing ? '' : 'required' ?>>
            <label for="org-logo" class="org-logo-upload">
              <img id="org-logo-preview" src="<?= !empty($organization['logo_path']) ? e(asset($organization['logo_path'])) : '' ?>" alt="Organization logo preview" <?= empty($organization['logo_path']) ? 'hidden' : '' ?>>
              <span id="org-logo-prompt" <?= !empty($organization['logo_path']) ? 'hidden' : '' ?>><i data-lucide="image-up" aria-hidden="true"></i><strong>Upload Organization Logo</strong><small>Choose an image from your device</small><small>JPG, PNG · Recommended: landscape image · Up to 2 MB</small></span>
              <span id="org-logo-change" <?= empty($organization['logo_path']) ? 'hidden' : '' ?>>Click to change image</span>
            </label>
          </div>
          <div class="form-group">
            <label for="org-name" class="form-field-label">Organization Name <span class="text-danger">*</span></label>
            <input type="text" id="org-name" name="organization_name" required maxlength="160" value="<?= e($old['organization_name'] ?? $organization['name'] ?? '') ?>" placeholder="e.g. Green Future Initiative" class="form-control-unified">
          </div>

          <!-- Organization Type * -->
          <div class="form-group">
            <label for="org-type" class="form-field-label">Organization Type <span class="text-danger">*</span></label>
            <select id="org-type" name="organization_type" required class="form-control-unified">
              <option value="" disabled <?= empty($old['organization_type'] ?? $organization['organization_type'] ?? '') ? 'selected' : '' ?>>Select organization type</option>
              <?php foreach (['Nonprofit Organization', 'Community Group', 'School / Educational Institution', 'Government Organization', 'Other'] as $type): ?>
                <option value="<?= e($type) ?>" <?= ($old['organization_type'] ?? $organization['organization_type'] ?? '') === $type ? 'selected' : '' ?>><?= e($type) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <!-- About Your Organization * -->
          <div class="form-group">
            <label for="org-about" class="form-field-label">About Your Organization <span class="text-danger">*</span></label>
            <textarea id="org-about" name="description" rows="4" required placeholder="Describe your mission and how your organization helps the community." class="form-control-unified"><?= e($old['description'] ?? $organization['description'] ?? '') ?></textarea>
          </div>

          <!-- Cause Area * -->
          <fieldset class="form-group org-causes">
            <legend class="form-field-label">Cause Area <span class="text-danger">*</span></legend>
            <div class="org-cause-options">
            <?php foreach (['Environment', 'Education', 'Community Support', 'Animal Welfare'] as $cause): ?>
              <label class="org-cause-choice"><input type="checkbox" name="cause_areas[]" value="<?= e($cause) ?>" <?= in_array($cause, $selectedCauses, true) ? 'checked' : '' ?>><?= e($cause) ?></label>
            <?php endforeach; ?>
            </div>
          </fieldset>
        </div>

        <!-- Section 2: Location and Contact -->
        <div class="form-section-block">
          <div class="form-section-header">
            <h2 class="form-section-title">Location and Contact</h2>
            <p class="form-section-desc">Help volunteers learn where you're based and how to reach you.</p>
          </div>

          <!-- City / Province * -->
          <div class="form-group">
            <label for="org-location" class="form-field-label">City / Province <span class="text-danger">*</span></label>
            <input type="text" id="org-location" name="location" maxlength="160" value="<?= e($old['location'] ?? $organization['location'] ?? '') ?>" required placeholder="e.g. Cebu City, Cebu" class="form-control-unified">
          </div>

          <!-- Street Address -->
          <div class="form-group">
            <label for="org-street" class="form-field-label">Street Address <span class="text-danger">*</span></label>
            <input type="text" id="org-street" name="street_address" required maxlength="160" value="<?= e($old['street_address'] ?? $organization['street_address'] ?? '') ?>" class="form-control-unified">
          </div>

          <!-- Organization Email * -->
          <div class="form-group">
            <label for="org-email" class="form-field-label">Organization Email <span class="text-danger">*</span></label>
            <input type="email" id="org-email" name="email" required maxlength="190" value="<?= e($old['email'] ?? $organization['contact_email'] ?? $user['email'] ?? '') ?>" placeholder="contact@organization.org" class="form-control-unified">
          </div>

          <!-- Contact Number -->
          <div class="form-group">
            <label for="org-phone" class="form-field-label">Contact Number <span class="text-danger">*</span></label>
            <input type="tel" id="org-phone" name="contact_number" required maxlength="25" value="<?= e($old['contact_number'] ?? $organization['contact_number'] ?? '') ?>" class="form-control-unified">
          </div>

          <!-- Website or Social Media Page -->
          <div class="form-group">
            <label for="org-website" class="form-field-label">Website or Social Media Page <span class="text-danger">*</span></label>
            <input type="url" id="org-website" name="website" required maxlength="2048" value="<?= e($old['website'] ?? $organization['website'] ?? '') ?>" placeholder="https://..." class="form-control-unified">
          </div>
        </div>

        <!-- Section 3: Organization Representative -->
        <div class="form-section-block">
          <div class="form-section-header">
            <h2 class="form-section-title">Organization Representative</h2>
            <p class="form-section-desc">Who will manage your organization's HelpHive account?</p>
          </div>

          <!-- Contact Person's Full Name * -->
          <div class="form-group">
            <label for="org-rep-name" class="form-field-label">Contact Person's Full Name <span class="text-danger">*</span></label>
            <input type="text" id="org-rep-name" name="contact_person" required maxlength="120" value="<?= e($old['contact_person'] ?? $organization['contact_person'] ?? $user['full_name'] ?? $user['name'] ?? '') ?>" placeholder="Enter full name" class="form-control-unified">
          </div>

          <!-- Position / Role * -->
          <div class="form-group">
            <label for="org-rep-role" class="form-field-label">Position / Role <span class="text-danger">*</span></label>
            <input type="text" id="org-rep-role" name="position" required maxlength="120" value="<?= e($old['position'] ?? $organization['representative_position'] ?? '') ?>" placeholder="e.g. Volunteer Coordinator" class="form-control-unified">
          </div>
        </div>

        <!-- Submit & Terms Agreement -->
        <div class="form-submit-block">
          <button type="submit" class="btn btn-primary btn-full org-submit-btn"><?= !$editing ? 'Submit Organization Registration' : ($organization['rejected_at'] ? 'Resubmit for review' : 'Save profile') ?></button>
          <?php if (!$editing): ?>
          <p class="form-terms-text">
            By submitting, you agree to HelpHive's <a href="/terms">Terms of Use</a> and acknowledge its <a href="/privacy">Privacy Policy</a>.
          </p>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
</section>
<script>
(() => {
  const input = document.getElementById('org-logo');
  const preview = document.getElementById('org-logo-preview');
  const prompt = document.getElementById('org-logo-prompt');
  const change = document.getElementById('org-logo-change');
  let temporaryUrl;
  input?.addEventListener('change', () => {
    const file = input.files?.[0];
    if (!file) return;
    if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 2000000) {
      input.setCustomValidity('Choose a JPG or PNG image smaller than 2 MB.');
      input.reportValidity();
      return;
    }
    input.setCustomValidity('');
    if (temporaryUrl) URL.revokeObjectURL(temporaryUrl);
    temporaryUrl = URL.createObjectURL(file);
    preview.src = temporaryUrl;
    preview.hidden = false;
    prompt.hidden = true;
    change.hidden = false;
  });
})();
</script>
