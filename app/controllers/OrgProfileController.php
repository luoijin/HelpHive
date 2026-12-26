<?php
declare(strict_types=1);

/** Organization profile editing and application resubmission. */
final class OrgProfileController
{
    /** GET /org/profile */
    public function edit(): void
    {
        $user = Auth::requireRole(Auth::ORGANIZATION);
        $orgModel = new OrganizationModel(Database::connection());
        $org = $orgModel->findByUserId((int) $user['id']);

        view('org/register', [
            'title' => 'Organization Profile — HelpHive',
            'organization' => $org,
        ]);
    }

    /** POST /org/profile */
    public function update(): void
    {
        $user = Auth::requireRole(Auth::ORGANIZATION);
        $orgModel = new OrganizationModel(Database::connection());
        $org = $orgModel->findByUserId((int) $user['id']);

        if (!$org) {
            Flash::error('Organization profile not found.');
            redirect('/org/dashboard');
        }

        $field = static fn(string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
        $name = $field('organization_name');
        $email = strtolower($field('email'));
        $description = $field('description');
        $location = $field('location');
        if ($name === '' || $description === '' || $location === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 190 || mb_strlen($name) > 160 || mb_strlen($location) > 160 || strlen($description) > 65535) {
            Flash::error('Provide a name and location up to 160 characters, a description and a valid email.');
            redirect('/org/profile');
        }
        if (!$orgModel->update((int) $org['id'], (int) $user['id'], $name, $description, $email, $location)) {
            Flash::info('No changes saved. Update the application before resubmitting.');
            redirect('/org/profile');
        }

        Flash::success($org['rejected_at'] ? 'Application resubmitted for review.' : 'Organization profile updated.');
        redirect('/org/dashboard');
    }
}
