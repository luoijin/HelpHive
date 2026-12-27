<?php
declare(strict_types=1);
$initials = implode('', array_map(static fn(string $part): string => mb_strtoupper(mb_substr($part, 0, 1)), array_slice(preg_split('/\s+/', trim($account['full_name'])) ?: [], 0, 2)));
$causes = json_decode($account['cause_interests'] ?? '[]', true) ?: [];
$skills = json_decode($account['skills'] ?? '[]', true) ?: [];
$completed = array_values(array_filter($history ?? [], static fn(array $row): bool => $row['verification_status'] === 'verified'));
?>
<section class="account-page section-container">
  <header class="account-page-heading"><h1>My Profile</h1><p>Share your experience and interests with organizations in the HelpHive community.</p></header>
  <div class="account-panel profile-summary">
    <div class="profile-identity"><span class="profile-large-avatar" aria-hidden="true"><?= e($initials) ?></span><div><h2><?= e($account['full_name']) ?></h2><p><?= $account['role'] === Auth::ORGANIZATION ? 'Organization Member' : 'Volunteer Member' ?></p><small>Member since <?= e(date('F Y', strtotime($account['created_at']))) ?></small></div></div>
    <a href="#edit-profile" class="btn btn-outline-profile">Edit profile</a>
    <div class="profile-metrics"><div><span class="metric-icon"><i data-lucide="hourglass"></i></span><p>Verified Volunteer Hours<strong><?= e(number_format((float) $verifiedHours, 2)) ?> hrs</strong></p></div><div><span class="metric-icon"><i data-lucide="badge-check"></i></span><p>Activities Completed<strong><?= count($completed) ?></strong></p></div></div>
  </div>
  <div class="account-panel profile-details" id="edit-profile">
    <div class="panel-heading"><h2>Personal Information</h2><a href="/account/settings" class="btn btn-outline-profile">Edit account</a></div>
    <dl class="profile-info-grid"><div><dt>Full Name</dt><dd><?= e($account['full_name']) ?></dd></div><div><dt>Email Address</dt><dd><?= e($account['email']) ?></dd></div><div><dt>Phone Number</dt><dd><?= e($account['phone_number'] ?: 'Not added yet') ?></dd></div><div><dt>Location</dt><dd><?= e($account['location'] ?: 'Not added yet') ?></dd></div></dl>
    <form action="/profile" method="post" class="profile-edit-form">
      <?= Csrf::field() ?>
      <div class="profile-subsection"><h3>About Me</h3><p>Introduce yourself and share why you enjoy volunteering.</p><label for="profile-about">About Me</label><textarea id="profile-about" name="about_me" maxlength="2000" rows="4" class="form-control-unified"><?= e($account['about_me'] ?? '') ?></textarea></div>
      <div class="profile-subsection"><h3>Interests &amp; Skills</h3><div class="profile-form-grid"><fieldset><legend>Causes I'm interested in</legend><?php foreach (['Environment','Education','Community Support','Animal Welfare'] as $cause): ?><label class="profile-choice"><input type="checkbox" name="causes[]" value="<?= e($cause) ?>" <?= in_array($cause, $causes, true) ? 'checked' : '' ?>><?= e($cause) ?></label><?php endforeach; ?></fieldset><fieldset><legend>My skills</legend><?php foreach (['Teaching','Communication','First Aid','Gardening','Event Planning','Writing','Technology'] as $skill): ?><label class="profile-choice"><input type="checkbox" name="skills[]" value="<?= e($skill) ?>" <?= in_array($skill, $skills, true) ? 'checked' : '' ?>><?= e($skill) ?></label><?php endforeach; ?></fieldset></div></div>
      <label for="profile-phone">Phone Number</label><input id="profile-phone" name="phone_number" type="tel" maxlength="25" class="form-control-unified" value="<?= e($account['phone_number'] ?? '') ?>">
      <button class="btn btn-primary">Save profile</button>
    </form>
  </div>
  <div class="account-panel history-panel"><h2>Volunteering History</h2><p>A quick look at your completed activities and verified hours.</p><?php if (!$completed): ?><div class="account-empty"><h3>No volunteering history yet</h3><p>Completed activities with verified hours will show up here.</p><a href="/opportunities">Browse opportunities</a></div><?php else: ?><div class="history-list"><?php foreach ($completed as $item): ?><div><strong><?= e($item['title']) ?></strong><span><?= e(date('M j, Y', strtotime($item['start_at']))) ?> · <?= e(number_format((float) $item['hours_verified'], 2)) ?> verified hours</span></div><?php endforeach; ?></div><?php endif; ?></div>
</section>
