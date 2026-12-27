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
        $type = $field('organization_type');
        $causes = $_POST['cause_areas'] ?? [];
        $street = $field('street_address');
        $phone = $field('contact_number');
        $website = $field('website');
        $person = $field('contact_person');
        $position = $field('position');
        $validCauses = ['Environment', 'Education', 'Community Support', 'Animal Welfare'];
        $_SESSION['org_old'] = array_filter($_POST, 'is_string');
        if (is_array($_POST['cause_areas'] ?? null)) {
            $_SESSION['org_old']['cause_areas'] = array_values(array_filter($_POST['cause_areas'], 'is_string'));
        }
        if ($name === '' || $description === '' || $location === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 190 || mb_strlen($name) > 160 || mb_strlen($location) > 160 || strlen($description) > 65535
            || !in_array($type, ['Nonprofit Organization', 'Community Group', 'School / Educational Institution', 'Government Organization', 'Other'], true)
            || !is_array($causes) || !$causes || count($causes) > 4
            || count(array_filter($causes, static fn(mixed $cause): bool => is_string($cause) && in_array($cause, $validCauses, true))) !== count($causes)
            || count(array_unique($causes)) !== count($causes)
            || $street === '' || mb_strlen($street) > 160 || !preg_match('/^[+0-9 ().-]{7,25}$/D', $phone)
            || !filter_var($website, FILTER_VALIDATE_URL) || !in_array(parse_url($website, PHP_URL_SCHEME), ['http', 'https'], true)
            || strlen($website) > 2048 || $person === '' || mb_strlen($person) > 120 || $position === '' || mb_strlen($position) > 120) {
            Flash::error('Check all required organization and representative details.');
            redirect('/org/profile');
        }
        $logo = null;
        $db = Database::connection();
        try {
            $logo = OrgLogo::save($_FILES['logo'] ?? []);
            $db->beginTransaction();
            $orgModel->update((int) $org['id'], (int) $user['id'], $name, $description, $email, $location);
            $orgModel->updateDetails((int) $org['id'], (int) $user['id'], [
                'type' => $type, 'causes' => $causes, 'street' => $street,
                'phone' => $phone, 'website' => $website, 'person' => $person,
                'position' => $position, 'logo' => $logo,
            ]);
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) { $db->rollBack(); }
            OrgLogo::discard($logo);
            error_log('Organization profile failed: ' . $error->getMessage());
            Flash::error($error instanceof DomainException ? $error->getMessage() : 'Organization details could not be saved.');
            redirect('/org/profile');
        }
        unset($_SESSION['org_old']);
        Flash::success($org['rejected_at'] ? 'Application resubmitted for review.' : 'Organization profile updated.');
        redirect('/org/dashboard');
    }
}
