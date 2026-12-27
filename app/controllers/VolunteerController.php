<?php
declare(strict_types=1);

/** Volunteer dashboard, saved listings, registrations and hour claims. */
final class VolunteerController
{
    /** GET /volunteer/dashboard */
    public function dashboard(): void
    {
        $user = Auth::requireRole(Auth::VOLUNTEER, Auth::ORGANIZATION);
        $hourModel = new HourModel(Database::connection());
        $regModel = new RegistrationModel(Database::connection());

        $verifiedHours = $hourModel->verifiedTotalForVolunteer((int) $user['id']);
        $pendingHours = $hourModel->pendingTotalForVolunteer((int) $user['id']);
        $registrations = $regModel->forVolunteer((int) $user['id']);

        view('volunteer/dashboard', [
            'title' => 'Volunteer Dashboard — HelpHive',
            'verifiedHours' => $verifiedHours,
            'pendingHours' => $pendingHours,
            'registrationsCount' => count($registrations),
        ]);
    }

    /** GET /volunteer/registrations */
    public function registrations(): void
    {
        $user = Auth::requireRole(Auth::VOLUNTEER, Auth::ORGANIZATION);
        $regModel = new RegistrationModel(Database::connection());
        $registrations = $regModel->forVolunteer((int) $user['id']);

        view('volunteer/registrations', [
            'title' => 'My Applications — HelpHive',
            'registrations' => $registrations,
        ]);
    }

    /** GET /volunteer/hours — Verified and pending hours shown separately */
    public function hours(): void
    {
        $user = Auth::requireRole(Auth::VOLUNTEER, Auth::ORGANIZATION);
        $hourModel = new HourModel(Database::connection());
        $regModel = new RegistrationModel(Database::connection());

        $verifiedHours = $hourModel->verifiedTotalForVolunteer((int) $user['id']);
        $pendingHours = $hourModel->pendingTotalForVolunteer((int) $user['id']);
        $attendanceRecords = $regModel->attendanceHistoryForVolunteer((int) $user['id']);

        view('volunteer/hours', [
            'title' => 'My Service Hours — HelpHive',
            'verifiedHours' => $verifiedHours,
            'pendingHours' => $pendingHours,
            'attendanceRecords' => $attendanceRecords,
        ]);
    }

    /** GET /volunteer/saved — Always load the complete private list. */
    public function saved(): void
    {
        $user = Auth::requireRole(Auth::VOLUNTEER);
        $model = new SavedOpportunityModel(Database::connection());
        $saved = $model->listForUser((int) $user['id']);
        view('volunteer/saved', [
            'title' => 'Saved Opportunities — HelpHive',
            'savedOpportunities' => $saved,
            'savedOpportunityIds' => array_column($saved, 'id'),
        ]);
    }

    /** POST /opportunities/{id}/save */
    public function saveOpportunity(int $id): void
    {
        $this->bookmark($id, true);
    }

    /** POST /opportunities/{id}/unsave */
    public function unsaveOpportunity(int $id): void
    {
        $this->bookmark($id, false);
    }

    /** Verify the owner and respond with the persisted state, or redirect a normal form. */
    private function bookmark(int $id, bool $save): void
    {
        $user = Auth::requireRole(Auth::VOLUNTEER);
        $owner = (int) $user['id'];
        $json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
        $status = 200;
        $error = '';
        try {
            $model = new SavedOpportunityModel(Database::connection());
            $published = $save && (new OpportunityModel(Database::connection()))->findPublished($id);
            if ($save && (!$published || !$model->save($owner, $id))) {
                $status = 404;
                $error = 'This opportunity is no longer available to save.';
            } elseif (!$save) {
                $model->unsave($owner, $id);
            }
            $count = $model->countForUser($owner);
        } catch (PDOException $ex) {
            error_log('Bookmark update failed: ' . $ex->getMessage());
            $status = 503;
            $error = 'Could not update your saved opportunities. Please try again.';
        }
        if ($json) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode($error ? ['status' => 'error', 'message' => $error] : [
                'status' => 'ok', 'id' => $id, 'saved' => $save, 'count' => $count,
            ]);
            return;
        }
        if ($error) {
            Flash::error($error);
        } else {
            Flash::success($save ? 'Opportunity saved.' : 'Bookmark removed.');
        }
        redirect($save && !$error ? '/opportunities/' . $id : '/volunteer/saved');
    }

    /** POST /volunteer/hours/{id}/claim */
    public function claimHours(int $id): void
    {
        $user = Auth::requireRole(Auth::VOLUNTEER, Auth::ORGANIZATION);
        $hours = filter_var($_POST['hours'] ?? null, FILTER_VALIDATE_FLOAT);

        if ($hours === false || !is_finite($hours) || $hours < 0.5 || $hours > 24) {
            Flash::error('Please enter a valid hour claim between 0.5 and 24 hours.');
            redirect('/volunteer/hours');
        }

        $hourModel = new HourModel(Database::connection());
        $claimed = $hourModel->claimHours($id, (int) $user['id'], $hours);

        if ($claimed) {
            Flash::success("Successfully submitted claim for {$hours} hours. Pending organization verification.");
        } else {
            Flash::error('Could not claim hours. Ensure the event has started, your registration is active, and attendance is not marked absent.');
        }

        redirect('/volunteer/hours');
    }
}
