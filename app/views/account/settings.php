<?php
declare(strict_types=1);

$parts = explode(' ', $account['full_name'], 2);
?>
<div class="account-settings section-container">
  <h1>Account Settings</h1>
  <nav class="settings-jump" aria-label="Settings sections">
    <a href="#personal">Personal Information</a><a href="#preferences">Additional Information</a>
    <a href="#password">Password</a><a href="#export">Export Data</a><a href="#delete">Delete Account</a>
  </nav>
  <section id="personal" class="settings-card">
    <h2>Personal Information</h2>
    <form method="post" action="/account/settings/profile">
      <?= Csrf::field() ?>
      <label>First Name<input class="form-control-unified" name="first_name" required maxlength="120" value="<?= e($parts[0]) ?>"></label>
      <label>Last Name<input class="form-control-unified" name="last_name" required maxlength="120" value="<?= e($parts[1] ?? '') ?>"></label>
      <label>Email<input class="form-control-unified" type="email" name="email" required maxlength="190" value="<?= e($account['email']) ?>"></label>
      <label>Location<input class="form-control-unified" name="location" maxlength="160" value="<?= e($account['location'] ?? '') ?>"></label>
      <fieldset><legend>Language Preference</legend>
        <?php foreach (['English', 'Español'] as $language): ?>
          <label><input type="radio" name="language" value="<?= e($language) ?>" <?= ($account['language_preference'] ?? 'English') === $language ? 'checked' : '' ?>><?= e($language) ?></label>
        <?php endforeach; ?>
      </fieldset>
      <div id="preferences">
        <h2>Additional Information</h2>
        <p>Choose the activities you are interested in.</p>
        <label class="settings-choice"><input type="checkbox" name="volunteer_interest" value="1" <?= $account['volunteer_interest'] ? 'checked' : '' ?>> Volunteer with local organizations</label>
        <label class="settings-choice"><input type="checkbox" name="organization_interest" value="1" <?= $account['organization_interest'] ? 'checked' : '' ?>> Post opportunities for an organization</label>
      </div>
      <button class="btn btn-primary">Update Personal Information</button>
    </form>
  </section>
  <section id="password" class="settings-card">
    <h2>Update Password</h2>
    <form method="post" action="/account/settings/password">
      <?= Csrf::field() ?>
      <label>Current Password<input class="form-control-unified" type="password" name="current_password" required autocomplete="current-password"></label>
      <label>New Password<input class="form-control-unified" type="password" name="new_password" required minlength="10" autocomplete="new-password"></label>
      <label>Confirm New Password<input class="form-control-unified" type="password" name="password_confirmation" required minlength="10" autocomplete="new-password"></label>
      <button class="btn btn-primary">Update Password</button>
    </form>
  </section>
  <section id="export" class="settings-card"><h2>Export My Data</h2><a class="btn btn-primary" href="/account/settings/export">Export My Data</a></section>
  <?php if ($account['role'] !== Auth::ADMIN): ?>
    <section id="delete" class="settings-card">
      <h2>Delete My Account</h2>
      <form method="post" action="/account/settings/delete" onsubmit="return confirm('Delete your account and its related data? This cannot be undone.')">
        <?= Csrf::field() ?>
        <label>Current Password<input class="form-control-unified" type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn btn-primary">Delete My Account</button>
      </form>
    </section>
  <?php endif; ?>
</div>
