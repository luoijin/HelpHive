<?php
declare(strict_types=1);

final class ReportController
{
    private function filters(int $orgId): array
    {
        $period = in_array($_GET['period'] ?? '', ['30','90','365'], true) ? (int) $_GET['period'] : 0;
        $to = $period ? date('Y-m-d 23:59:59') : null;
        $days = $period - 1;
        $from = $period ? (new DateTimeImmutable('today'))->modify("-{$days} days")->format('Y-m-d 00:00:00') : null;
        if (!$period) {
            foreach (['from', 'to'] as $key) {
                $value = $_GET[$key] ?? '';
                if ($value === '') continue;
                if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)
                    || date('Y-m-d', strtotime($value) ?: 0) !== $value) {
                    http_response_code(400);
                    exit('Invalid reporting date.');
                }
                if ($key === 'from') $from = $value . ' 00:00:00';
                else $to = $value . ' 23:59:59';
            }
            if ($from && $to && $from > $to) {
                http_response_code(400);
                exit('Invalid reporting period.');
            }
        }
        $opps = (new OpportunityModel(Database::connection()))->forOrganization($orgId);
        $raw = filter_var($_GET['opportunity'] ?? 0, FILTER_VALIDATE_INT);
        $opportunity = $raw && in_array($raw, array_map(static fn(array $row): int => (int) $row['id'], $opps), true) ? $raw : null;
        return [$period, $from, $to, $opportunity, $opps];
    }
    private function getOrgId(array $user): int
    {
        return (new OrganizationModel(Database::connection()))->idForUser((int) $user['id']);
    }

    /** GET /org/reports — Organization view of verified participation */
    public function index(): void
    {
        $user = Auth::requireRole(Auth::ORGANIZATION);
        $orgId = $this->getOrgId($user);
        [$period, $from, $to, $opportunity, $opps] = $this->filters($orgId);
        $hours = new HourModel(Database::connection());
        $rows = $hours->reportRows($orgId, $from, $to, $opportunity);
        $roster = array_values(array_filter($hours->rosterForOrg($orgId, $opportunity), static fn(array $row): bool => (!$from || $row['start_at'] >= $from) && (!$to || $row['start_at'] <= $to)));

        view('org/reports', [
            'title' => 'Participation Reports — HelpHive',
            'reportRows' => $rows,
            'roster' => $roster,
            'opportunities' => $opps,
            'period' => $period, 'from' => $from, 'to' => $to,
            'selectedOpportunityId' => $opportunity,
            'organization' => (new OrganizationModel(Database::connection()))->findByUserId((int) $user['id']),
        ]);
    }

    /** GET /org/reports/export/csv — Organization only. */
    public function csv(): void
    {
        $user = Auth::requireRole(Auth::ORGANIZATION);
        $orgId = $this->getOrgId($user);
        [, $from, $to, $opportunity] = $this->filters($orgId);
        $rows = (new HourModel(Database::connection()))->reportRows($orgId, $from, $to, $opportunity);
        CsvExporter::download($rows, 'helphive-report-' . date('Ymd') . '.csv');
    }

    /** GET /org/reports/export/pdf — Organization only. */
    public function pdf(): void
    {
        $user = Auth::requireRole(Auth::ORGANIZATION);
        $org = (new OrganizationModel(Database::connection()))->findByUserId((int) $user['id']);
        if (!$org) {
            Flash::error('Organization profile not found.');
            redirect('/org/dashboard');
        }
        [, $from, $to, $opportunity] = $this->filters((int) $org['id']);
        $rows = (new HourModel(Database::connection()))->reportRows((int) $org['id'], $from, $to, $opportunity);
        PdfExporter::download($rows, (string) $org['name'], 'helphive-report-' . date('Ymd') . '.pdf');
    }
}
