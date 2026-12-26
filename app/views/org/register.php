<?php
declare(strict_types=1);

$user = Auth::user() ?? ($user ?? []);
$editing = isset($organization);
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
            <label for="org-name" class="form-field-label">Organization Name <span class="text-danger">*</span></label>
            <input type="text" id="org-name" name="organization_name" required maxlength="160" value="<?= e($organization['name'] ?? '') ?>" placeholder="e.g. Green Future Initiative" class="form-control-unified">
          </div>

          <?php if (!$editing): ?>
          <!-- Organization Type * -->
          <div class="form-group">
            <label for="org-type" class="form-field-label">Organization Type <span class="text-danger">*</span></label>
            <select id="org-type" name="organization_type" required class="form-control-unified">
              <option value="" disabled selected>Select organization type</option>
              <option value="Nonprofit Organization">Nonprofit Organization</option>
              <option value="Community Group">Community Group</option>
              <option value="School / Educational Institution">School / Educational Institution</option>
              <option value="Government Organization">Government Organization</option>
              <option value="Other">Other</option>
            </select>
          </div>

          <?php endif; ?>
          <!-- About Your Organization * -->
          <div class="form-group">
            <label for="org-about" class="form-field-label">About Your Organization <span class="text-danger">*</span></label>
            <textarea id="org-about" name="description" rows="4" required placeholder="Describe your mission and how your organization helps the community." class="form-control-unified"><?= e($organization['description'] ?? '') ?></textarea>
          </div>

          <?php if (!$editing): ?>
          <!-- Cause Area * -->
          <div class="form-group">
            <label for="org-cause" class="form-field-label">Cause Area <span class="text-danger">*</span></label>
            <select id="org-cause" name="cause_area" required class="form-control-unified">
              <option value="" disabled selected>Select primary cause area</option>
              <option value="Environment">Environment</option>
              <option value="Education">Education</option>
              <option value="Community Support">Community Support</option>
              <option value="Animal Welfare">Animal Welfare</option>
            </select>
          </div>
          <?php endif; ?>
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
            <input type="text" id="org-location" name="location" maxlength="160" value="<?= e($organization['location'] ?? '') ?>" required placeholder="e.g. Cebu City, Cebu" class="form-control-unified">
          </div>

          <?php if (!$editing): ?>
          <!-- Street Address -->
          <div class="form-group">
            <label for="org-street" class="form-field-label">Street Address</label>
            <input type="text" id="org-street" name="street_address" placeholder="Street, building, or office address (optional)" class="form-control-unified">
          </div>
          <?php endif; ?>

          <!-- Organization Email * -->
          <div class="form-group">
            <label for="org-email" class="form-field-label">Organization Email <span class="text-danger">*</span></label>
            <input type="email" id="org-email" name="email" required maxlength="190" value="<?= e($organization['contact_email'] ?? $user['email'] ?? '') ?>" placeholder="contact@organization.org" class="form-control-unified">
          </div>

          <?php if (!$editing): ?>
          <!-- Contact Number -->
          <div class="form-group">
            <label for="org-phone" class="form-field-label">Contact Number</label>
            <input type="tel" id="org-phone" name="contact_number" placeholder="e.g. 09Xx xxx xxxx" class="form-control-unified">
          </div>

          <!-- Website or Social Media Page -->
          <div class="form-group">
            <label for="org-website" class="form-field-label">Website or Social Media Page</label>
            <input type="url" id="org-website" name="website" placeholder="https:// ... (optional)" class="form-control-unified">
          </div>
          <?php endif; ?>
        </div>

        <?php if (!$editing): ?>
        <!-- Section 3: Organization Representative -->
        <div class="form-section-block">
          <div class="form-section-header">
            <h2 class="form-section-title">Organization Representative</h2>
            <p class="form-section-desc">Who will manage your organization's HelpHive account?</p>
          </div>

          <!-- Contact Person's Full Name * -->
          <div class="form-group">
            <label for="org-rep-name" class="form-field-label">Contact Person's Full Name <span class="text-danger">*</span></label>
            <input type="text" id="org-rep-name" name="contact_person" required value="<?= e($user['full_name'] ?? $user['name'] ?? '') ?>" placeholder="Enter full name" class="form-control-unified">
          </div>

          <!-- Position / Role * -->
          <div class="form-group">
            <label for="org-rep-role" class="form-field-label">Position / Role <span class="text-danger">*</span></label>
            <input type="text" id="org-rep-role" name="position" required placeholder="e.g. Volunteer Coordinator" class="form-control-unified">
          </div>
        </div>
        <?php endif; ?>

        <!-- Submit & Terms Agreement -->
        <div class="form-submit-block">
          <button type="submit" class="btn btn-primary btn-full org-submit-btn"><?= !$editing ? 'Submit Organization Registration' : ($organization['rejected_at'] ? 'Resubmit for review' : 'Save profile') ?></button>
          <?php if (!$editing): ?>
          <p class="form-terms-text">
            By submitting, you agree to HelpHive's Terms of Use and acknowledge its Privacy Policy.
          </p>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
</section>
