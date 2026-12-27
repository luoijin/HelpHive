<?php
declare(strict_types=1);
$selectedCauses = json_decode($opp['cause_areas'] ?? '[]', true);
if (!is_array($selectedCauses) || !$selectedCauses) $selectedCauses = isset($opp['cause_area']) ? [$opp['cause_area']] : [];
$selectedGoodFor = json_decode($opp['good_for'] ?? '[]', true);
if (!is_array($selectedGoodFor)) $selectedGoodFor = [];
$registeredCount = (int) ($registeredCount ?? 0);
$canDraft = !$editing || ($opp['status'] ?? '') === 'draft' || $registeredCount === 0;
?>
<section class="org-workspace section-container" id="view-create-opportunity">
  <header class="account-page-heading"><h1><?= $editing ? 'Edit Opportunity' : 'Post an Opportunity' ?></h1><p>Share a volunteering activity and connect with people who care about your cause.</p></header>
  <form class="org-panel opportunity-form" action="<?= $editing ? '/org/opportunities/' . (int) $opp['id'] . '/edit' : '/org/opportunities/create' ?>" method="post" enctype="multipart/form-data">
    <?= Csrf::field() ?>
    <div class="org-panel-heading"><h2>Opportunity Details</h2><p>Posting as <?= e($organization['name'] ?? $opp['org_name'] ?? 'your organization') ?></p></div>
    <div class="org-field"><label for="opp-image">Opportunity Image</label><input class="sr-only" id="opp-image" type="file" name="image" accept="image/jpeg,image/png,.jpg,.jpeg,.png"><label class="opportunity-upload" for="opp-image"><img id="opp-image-preview" src="<?= !empty($opp['image_path']) ? e(asset($opp['image_path'])) : '' ?>" alt="Opportunity image preview" <?= empty($opp['image_path']) ? 'hidden' : '' ?>><span id="opp-image-prompt" <?= !empty($opp['image_path']) ? 'hidden' : '' ?>><i data-lucide="image-plus"></i><strong>Upload an Opportunity Image</strong><small>Choose an image from your device</small><small>JPG, PNG · Landscape recommended · Up to 4 MB</small></span><span id="opp-image-change" <?= empty($opp['image_path']) ? 'hidden' : '' ?>>Click to change image</span></label></div>
    <div class="org-field"><label for="opp-title">Opportunity Title <b>*</b></label><input id="opp-title" name="title" required maxlength="180" value="<?= e($opp['title'] ?? '') ?>" placeholder="e.g. Community Cleanup Drive"></div>
    <fieldset class="org-field org-check-list"><legend>Cause Area <b>*</b></legend><?php foreach (['Environment','Education','Community Support','Animal Welfare'] as $cause): ?><label><input type="checkbox" name="cause_areas[]" value="<?= e($cause) ?>" <?= in_array($cause, $selectedCauses, true) ? 'checked' : '' ?>><?= e($cause) ?></label><?php endforeach; ?></fieldset>
    <div class="org-field"><label for="opp-short">Short Description <b>*</b></label><input id="opp-short" name="short_description" required maxlength="500" value="<?= e($opp['short_description'] ?? '') ?>" placeholder="A brief summary shown on the public listing"></div>
    <div class="org-field"><label for="opp-description">About This Opportunity <b>*</b></label><textarea id="opp-description" name="description" required maxlength="10000" rows="4" placeholder="Explain the purpose of the activity and why it matters."><?= e($opp['description'] ?? '') ?></textarea></div>
    <div class="org-field"><label for="opp-tasks">What You'll Do <b>*</b></label><textarea id="opp-tasks" name="tasks" required maxlength="10000" rows="3" placeholder="List the main tasks volunteers will perform."><?= e($opp['tasks'] ?? '') ?></textarea></div>
    <h2 class="org-form-section-heading">Date &amp; Location</h2>
    <div class="org-form-grid"><div class="org-field"><label for="opp-start">Activity Start <b>*</b></label><input type="datetime-local" id="opp-start" name="start_at" required value="<?= !empty($opp['start_at']) ? e(date('Y-m-d\TH:i', strtotime($opp['start_at']))) : '' ?>"></div><div class="org-field"><label for="opp-end">Activity End <b>*</b></label><input type="datetime-local" id="opp-end" name="end_at" required value="<?= !empty($opp['end_at']) ? e(date('Y-m-d\TH:i', strtotime($opp['end_at']))) : '' ?>"></div><div class="org-field"><label for="opp-deadline">Registration Deadline <b>*</b></label><input type="datetime-local" id="opp-deadline" name="registration_deadline" required value="<?= !empty($opp['registration_deadline']) ? e(date('Y-m-d\TH:i', strtotime($opp['registration_deadline']))) : '' ?>"></div><fieldset class="org-field org-radio-list"><legend>Location Type <b>*</b></legend><label><input type="radio" name="location_type" value="On-site" <?= ($opp['location_type'] ?? 'On-site') === 'On-site' ? 'checked' : '' ?>>On-site</label><label><input type="radio" name="location_type" value="Remote" <?= ($opp['location_type'] ?? '') === 'Remote' ? 'checked' : '' ?>>Remote</label></fieldset></div>
    <div class="org-field"><label for="opp-location">Activity Location <b>*</b></label><input id="opp-location" name="location" required maxlength="160" value="<?= e($opp['location'] ?? '') ?>" placeholder="Enter venue and city, or online meeting details"></div>
    <h2 class="org-form-section-heading">Volunteer Requirements</h2>
    <div class="org-field"><label for="opp-capacity">Number of Volunteers Needed <b>*</b></label><input type="number" id="opp-capacity" name="capacity" required min="<?= max(1, $registeredCount) ?>" max="5000" value="<?= (int) ($opp['capacity'] ?? 25) ?>"></div>
    <fieldset class="org-field org-check-list"><legend>Good For</legend><?php foreach (['Students','Beginners','Groups','Individuals'] as $group): ?><label><input type="checkbox" name="good_for[]" value="<?= e($group) ?>" <?= in_array($group, $selectedGoodFor, true) ? 'checked' : '' ?>><?= e($group) ?></label><?php endforeach; ?></fieldset>
    <fieldset class="org-field org-radio-list"><legend>Duration</legend><?php foreach (['One day','A few days','Ongoing'] as $duration): ?><label><input type="radio" name="duration" value="<?= e($duration) ?>" <?= ($opp['duration'] ?? 'One day') === $duration ? 'checked' : '' ?>><?= e($duration) ?></label><?php endforeach; ?></fieldset>
    <div class="org-field"><label for="opp-skills">Skills or Requirements</label><input id="opp-skills" name="skills_needed" maxlength="255" value="<?= e($opp['skills_needed'] ?? '') ?>" placeholder="e.g. No experience required"></div>
    <div class="org-field"><label for="opp-requirements">Requirements &amp; Guidelines</label><textarea id="opp-requirements" name="requirements" maxlength="10000" rows="3" placeholder="Attire, age requirements, items to bring, etc."><?= e($opp['requirements'] ?? '') ?></textarea></div>
    <div class="org-field"><label for="opp-instructions">Additional Instructions</label><textarea id="opp-instructions" name="additional_instructions" maxlength="10000" rows="3" placeholder="What should volunteers bring or prepare?"><?= e($opp['additional_instructions'] ?? '') ?></textarea></div>
    <div class="org-form-actions"><?php if ($canDraft): ?><button type="submit" name="status" value="draft" class="org-outline-button">Save as Draft</button><?php endif; ?><button type="submit" name="status" value="published" class="org-yellow-button" <?= !empty($organization) && !$organization['is_approved'] ? 'disabled title="Organization approval is required before publishing"' : '' ?>><?= $editing ? 'Save Changes' : 'Publish Opportunity' ?></button></div><p class="org-form-note">Drafts remain private until published. Published opportunities are visible to volunteers after organization approval.</p>
  </form>
</section>
<script>
(() => {
  const file = document.getElementById('opp-image');
  const preview = document.getElementById('opp-image-preview');
  const prompt = document.getElementById('opp-image-prompt');
  const change = document.getElementById('opp-image-change');
  let url;
  file?.addEventListener('change', () => {
    const image = file.files?.[0];
    if (!image) return;
    if (!['image/jpeg','image/png'].includes(image.type) || image.size > 4000000) {
      file.setCustomValidity('Choose a JPG or PNG image smaller than 4 MB.');
      file.reportValidity();
      return;
    }
    file.setCustomValidity('');
    if (url) URL.revokeObjectURL(url);
    url = URL.createObjectURL(image);
    preview.src = url;
    preview.hidden = false;
    prompt.hidden = true;
    change.hidden = false;
  });
})();
</script>
