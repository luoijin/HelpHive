<?php
declare(strict_types=1);

/** Owner actions for opportunity drafts, publication and cancellation. */
final class OrgOpportunityController
{
    /** Load the authenticated owner's organization. */
    private function getOrganization(array $user): array
    {
        $org = (new OrganizationModel(Database::connection()))->findByUserId((int) $user['id']);
        if (!$org) {
            Flash::error('Organization profile not found.');
            redirect('/org/dashboard');
        }
        return $org;
    }

    /**
     * @return array{data: array, error: ?string}
     */
    private function validateOpportunityInput(array $input, int $orgId, bool $isApproved): array
    {
        foreach ($input as $value) {
            if (!is_string($value)) {
                return ['data' => [], 'error' => 'Please use the opportunity form fields.'];
            }
        }
        [$data, $errors] = OpportunityValidator::validate($input);
        if ($errors) {
            return ['data' => [], 'error' => implode(' ', $errors)];
        }
        $data['organization_id'] = $orgId;
        if (!$isApproved) {
            $data['status'] = 'draft';
        }
        return ['data' => $data, 'error' => null];
    }

    /** GET /org/opportunities */
    public function index(): void
    {
        $user = Auth::requireRole(Auth::ORGANIZATION);
        $org = $this->getOrganization($user);
        $orgId = (int) $org['id'];
        $oppModel = new OpportunityModel(Database::connection());
        $opportunities = $oppModel->forOrganization($orgId);

        view('org/opportunities', [
            'title' => 'Manage Opportunities — HelpHive',
            'opportunities' => $opportunities,
            'canPublish' => (bool) $org['is_approved'],
        ]);
    }

    /** GET /org/opportunities/create */
    public function create(): void
    {
        Auth::requireRole(Auth::ORGANIZATION);
        view('org/create_opportunity', [
            'title' => 'Post an Opportunity — HelpHive',
        ]);
    }

    /** POST /org/opportunities/create */
    public function store(): void
    {
        $user = Auth::requireRole(Auth::ORGANIZATION);
        $org = $this->getOrganization($user);
        $orgId = (int) $org['id'];
        $isApproved = (int) ($org['is_approved'] ?? 0) === 1;

        $validation = $this->validateOpportunityInput($_POST, $orgId, $isApproved);
        if ($validation['error'] !== null) {
            Flash::error($validation['error']);
            redirect('/org/opportunities/create');
        }

        $data = $validation['data'];
        $requestedStatus = $_POST['status'] ?? 'draft';

        try {
            $oppModel = new OpportunityModel(Database::connection());
            $oppModel->create($data);

            if (!$isApproved && $requestedStatus === 'published') {
                Flash::error('Administrator approval is required to publish. Saved as draft.');
            } else {
                Flash::success('Opportunity created successfully!');
            }
        } catch (\PDOException $e) {
            error_log('Database error in OrgOpportunityController@store: ' . $e->getMessage());
            Flash::error('Could not create opportunity due to a database constraint error.');
            redirect('/org/opportunities/create');
        }

        redirect('/org/opportunities');
    }

    /** GET /org/opportunities/{id}/edit */
    public function edit(int $id): void
    {
        $user = Auth::requireRole(Auth::ORGANIZATION);
        $orgId = (int) $this->getOrganization($user)['id'];
        $oppModel = new OpportunityModel(Database::connection());
        $opp = $oppModel->find($id);

        if (!$opp || (int) $opp['organization_id'] !== $orgId) {
            http_response_code(403);
            exit('Forbidden: you do not own this opportunity.');
        }

        if (in_array($opp['status'], ['cancelled', 'completed'], true)) {
            Flash::error('Cancelled or completed opportunities cannot be edited.');
            redirect('/org/opportunities');
        }

        $regModel = new RegistrationModel(Database::connection());
        $registeredCount = $regModel->countRegisteredForOpportunity($id);

        view('org/edit_opportunity', [
            'title' => 'Edit Opportunity — HelpHive',
            'opportunity' => $opp,
            'registeredCount' => $registeredCount,
        ]);
    }

    /** POST /org/opportunities/{id}/edit */
    public function update(int $id): void
    {
        $user = Auth::requireRole(Auth::ORGANIZATION);
        $org = $this->getOrganization($user);
        $orgId = (int) $org['id'];
        $isApproved = (int) ($org['is_approved'] ?? 0) === 1;

        $oppModel = new OpportunityModel(Database::connection());
        $existingOpp = $oppModel->find($id);
        if (!$existingOpp || (int) $existingOpp['organization_id'] !== $orgId) {
            http_response_code(403);
            exit('Forbidden: you do not own this opportunity.');
        }

        if (in_array($existingOpp['status'], ['cancelled', 'completed'], true)) {
            Flash::error('Cancelled or completed opportunities cannot be edited.');
            redirect('/org/opportunities');
        }

        $regModel = new RegistrationModel(Database::connection());
        $registeredCount = $regModel->countRegisteredForOpportunity($id);

        $requestedCapacity = filter_var($_POST['capacity'] ?? null, FILTER_VALIDATE_INT);
        if ($requestedCapacity < $registeredCount) {
            Flash::error("Volunteer capacity cannot be reduced below the number of currently registered volunteers ({$registeredCount}).");
            redirect('/org/opportunities/' . $id . '/edit');
        }

        $requestedStatus = $_POST['status'] ?? 'draft';
        if (!in_array($requestedStatus, ['draft', 'published'], true)) {
            Flash::error('Invalid status transition. Opportunities can only be saved as draft or published via the form. Use the Cancel action to cancel an event.');
            redirect('/org/opportunities/' . $id . '/edit');
        }

        if ($existingOpp['status'] === 'published' && (!$isApproved || $requestedStatus === 'draft') && $registeredCount > 0) {
            Flash::error('Cannot revert opportunity to draft status while volunteers are registered.');
            redirect('/org/opportunities/' . $id . '/edit');
        }

        $validation = $this->validateOpportunityInput($_POST, $orgId, $isApproved);
        if ($validation['error'] !== null) {
            Flash::error($validation['error']);
            redirect('/org/opportunities/' . $id . '/edit');
        }

        $data = $validation['data'];

        try {
            if (!$oppModel->update($id, $orgId, $data)) {
                Flash::error('The opportunity or your publishing access changed. Review the current status.');
                redirect('/org/opportunities');
            }

            if (!$isApproved && $requestedStatus === 'published') {
                Flash::error('Administrator approval is required to publish. Saved as draft.');
            } else {
                Flash::success('Opportunity updated successfully.');
            }
        } catch (\PDOException $e) {
            error_log('Database error in OrgOpportunityController@update: ' . $e->getMessage());
            Flash::error('Could not update opportunity due to a database constraint error.');
            redirect('/org/opportunities/' . $id . '/edit');
        }

        redirect('/org/opportunities');
    }

    /** POST /org/opportunities/{id}/publish */
    public function publish(int $id): void
    {
        $user = Auth::requireRole(Auth::ORGANIZATION);
        $org = $this->getOrganization($user);
        $orgId = (int) $org['id'];
        $isApproved = (int) ($org['is_approved'] ?? 0) === 1;

        if (!$isApproved) {
            Flash::error('Your organization must be approved by an administrator before publishing opportunities.');
            redirect('/org/opportunities');
        }

        $oppModel = new OpportunityModel(Database::connection());
        $owned = $oppModel->find($id);
        if (!$owned || (int) $owned['organization_id'] !== $orgId || !$oppModel->publish($id, $orgId)) {
            Flash::error('Only your own draft with an open registration deadline can be published.');
            redirect('/org/opportunities');
        }

        Flash::success('Opportunity published! It is now visible to volunteers.');
        redirect('/org/opportunities');
    }

    /** POST /org/opportunities/{id}/cancel */
    public function cancel(int $id): void
    {
        $user = Auth::requireRole(Auth::ORGANIZATION);
        $orgId = (int) $this->getOrganization($user)['id'];

        $oppModel = new OpportunityModel(Database::connection());
        $owned = $oppModel->find($id);
        if (!$owned || (int) $owned['organization_id'] !== $orgId || $owned['status'] !== 'published') {
            Flash::error('Only your own published opportunity can be cancelled.');
            redirect('/org/opportunities');
        }
        $volunteers = $oppModel->cancelOpportunity($id, $orgId);

        if ($volunteers === null) {
            Flash::error('The opportunity has already changed.');
            redirect('/org/opportunities');
        }
        if (!empty($volunteers)) {

            $title = $volunteers[0]['title'] ?? 'Volunteer Activity';
            foreach ($volunteers as $v) {
                Notify::send(
                    (int) $v['volunteer_id'],
                    'opportunity',
                    "The opportunity '{$title}' has been cancelled by the organizer.",
                    '/volunteer/registrations'
                );
            }
        }

        Flash::info('Opportunity marked as cancelled.');
        redirect('/org/opportunities');
    }

    /** POST /org/opportunities/{id}/delete */
    public function delete(int $id): void
    {
        $user = Auth::requireRole(Auth::ORGANIZATION);
        $orgId = (int) $this->getOrganization($user)['id'];

        $oppModel = new OpportunityModel(Database::connection());
        $draft = $oppModel->find($id);
        if (!$draft || (int) $draft['organization_id'] !== $orgId || !$oppModel->deleteDraft($id, $orgId)) {
            Flash::error('Only your own drafts can be deleted.');
            redirect('/org/opportunities');
        }

        Flash::success('Draft opportunity deleted.');
        redirect('/org/opportunities');
    }
}
