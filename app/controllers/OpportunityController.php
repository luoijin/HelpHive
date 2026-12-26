<?php
declare(strict_types=1);

/** Public opportunity discovery and details. */
final class OpportunityController
{
    /** GET /opportunities — Search & Browse */
    public function index(): void
    {
        if ((Auth::user()['role'] ?? '') === Auth::ADMIN) {
            redirect('/admin/dashboard');
        }
        $criteria = [];
        $searchError = '';
        foreach (['keyword' => 180, 'location' => 160, 'cause' => 80, 'distance' => 20, 'date_from' => 10, 'date_to' => 10] as $param => $limit) {
            $value = $_GET[$param] ?? '';
            if (!is_string($value) || str_contains($value, "\0") || mb_strlen($value) > $limit) {
                $searchError = 'Check the length and format of your search fields.';
                $value = '';
            }
            $criteria[$param] = trim($value);
        }
        foreach (['date_from', 'date_to'] as $field) {
            $value = $criteria[$field];
            if ($value === '') {
                continue;
            }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if (!$date || $date->format('Y') < '1000' || $date->format('Y-m-d') !== $value) {
                $searchError = 'Select valid start and end dates.';
                $criteria[$field] = '';
            }
        }
        $dateFrom = $criteria['date_from'];
        $dateTo = $criteria['date_to'];
        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            $searchError = 'The end date must be on or after the start date.';
        }
        $keyword = $criteria['keyword'];
        $location = $criteria['location'];
        $cause = $criteria['cause'];
        $includeClosed = ($_GET['include_closed'] ?? '') === '1';
        $criteria['include_closed'] = $includeClosed;
        $page = max(1, (int) filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT));
        $perPage = 6;
        $total = 0;
        $totalPages = 1;
        $opportunities = [];

        if ($searchError === '') {
            try {
                $model = new OpportunityModel(Database::connection());
                $total = $model->countPublished($keyword, $cause, $location, $dateFrom, $dateTo, $includeClosed);
                $totalPages = max(1, (int) ceil($total / $perPage));
                $page = min($page, $totalPages);
                $offset = ($page - 1) * $perPage;
                $opportunities = $model->allPublished($keyword, $cause, $location, $dateFrom, $dateTo, $perPage, $offset, $includeClosed);
            } catch (PDOException $e) {
                $searchError = 'Search is temporarily unavailable. Please retry.';
                error_log('Database connection error in OpportunityController@index: ' . $e->getMessage());
            }
        }

        $user = Auth::user();
        $savedIds = [];
        if (($user['role'] ?? '') === Auth::VOLUNTEER) {
            try {
                $savedModel = new SavedOpportunityModel(Database::connection());
                $savedIds = $savedModel->idsForUser((int) $user['id']);
            } catch (\PDOException $e) {
                error_log('Database error loading saved opportunities: ' . $e->getMessage());
            }
        }

        view('opportunities/index', [
            'title' => 'Search Opportunities — HelpHive',
            'opportunities' => $opportunities,
            'criteria' => $criteria,
            'searchError' => $searchError,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalCount' => $total,
            'perPage' => $perPage,
            'savedOpportunityIds' => $savedIds,
        ]);
    }

    /** GET /opportunities/{id} — Show details */
    public function show(int $id): void
    {
        $opp = null;
        try {
            $model = new OpportunityModel(Database::connection());
            $opp = $model->findPublished($id);
        } catch (\PDOException $e) {
            error_log('Database connection error in OpportunityController@show: ' . $e->getMessage());
        }

        if (!$opp) {
            http_response_code(404);
            view('opportunities/index', [
                'title' => 'Opportunity Not Found — HelpHive',
                'opportunities' => [],
            ]);
            return;
        }

        $user = Auth::user();
        $isSaved = false;
        if (($user['role'] ?? '') === Auth::VOLUNTEER) {
            try {
                $savedModel = new SavedOpportunityModel(Database::connection());
                $isSaved = $savedModel->isSaved((int) $user['id'], $id);
            } catch (\PDOException $e) {
                error_log('Database error checking saved opportunity: ' . $e->getMessage());
            }
        }

        view('opportunities/show', [
            'title' => $opp['title'] . ' — HelpHive',
            'opportunity' => $opp,
            'isSaved' => $isSaved,
        ]);
    }
}
