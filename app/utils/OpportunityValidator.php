<?php
declare(strict_types=1);

/** Validates and normalizes opportunity form input. */
final class OpportunityValidator
{
    /** @return array{0:array<string,mixed>,1:array<string,string>} */
    public static function validate(array $input, ?int $currentRegisteredCount = null): array
    {
        foreach ($input as $key => $value) {
            if (!is_scalar($value) && !($key === 'cause_areas' || $key === 'good_for') ) {
                return [[], ['form' => 'Invalid input. Please use the opportunity form.']];
            }
        }
        $clean = [];
        $errors = [];
        foreach (['title','description','cause_area','location'] as $field) {
            $clean[$field] = $field === 'cause_area' && !isset($input['cause_area']) && is_string($input['cause_areas'][0] ?? null) && is_array($input['cause_areas'])
                ? trim((string) ($input['cause_areas'][0] ?? '')) : trim((string)($input[$field] ?? ''));
            if ($clean[$field] === '') $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
        }
        $allowedCauses = ['Environment', 'Education', 'Community Support', 'Animal Welfare'];
        $causes = $input['cause_areas'] ?? [$clean['cause_area']];
        if (!is_array($causes) || !$causes || count($causes) > 4 ||
            count(array_filter($causes, static fn(mixed $v): bool => is_string($v) && in_array($v, $allowedCauses, true))) !== count($causes) ||
            count(array_unique($causes)) !== count($causes) || !in_array($clean['cause_area'], $causes, true)) {
            $errors['cause_area'] = 'Choose one or more valid cause areas.';
            $causes = [];
        }
        $clean['cause_areas'] = json_encode(array_values($causes));
        $goodFor = $input['good_for'] ?? [];
        $allowedGoodFor = ['Students', 'Beginners', 'Groups', 'Individuals'];
        if (!is_array($goodFor) || count($goodFor) > 4 ||
            count(array_filter($goodFor, static fn(mixed $v): bool => is_string($v) && in_array($v, $allowedGoodFor, true))) !== count($goodFor) ||
            count(array_unique($goodFor)) !== count($goodFor)) {
            $errors['good_for'] = 'Choose valid volunteer groups.';
            $goodFor = [];
        }
        $clean['good_for'] = json_encode(array_values($goodFor));
        $clean['short_description'] = trim((string) ($input['short_description'] ?? ''));
        $clean['tasks'] = trim((string) ($input['tasks'] ?? ''));
        if (isset($input['cause_areas']) && (!$clean['short_description'] || !$clean['tasks'])) {
            $errors['details'] = 'Enter a short description and volunteer tasks.';
        }
        $clean['location_type'] = trim((string) ($input['location_type'] ?? 'On-site'));
        $clean['duration'] = trim((string) ($input['duration'] ?? 'One day'));
        $clean['skills_needed'] = trim((string) ($input['skills_needed'] ?? ''));
        $clean['additional_instructions'] = trim((string) ($input['additional_instructions'] ?? ''));
        if (!in_array($clean['location_type'], ['On-site','Remote'], true)) $errors['location_type'] = 'Choose on-site or remote.';
        if (!in_array($clean['duration'], ['One day','A few days','Ongoing'], true)) $errors['duration'] = 'Choose a duration.';
        foreach (['short_description' => 500, 'description' => 10000, 'tasks' => 10000, 'requirements' => 10000, 'additional_instructions' => 10000, 'skills_needed' => 255] as $key => $limit) {
            if (mb_strlen(trim((string) ($input[$key] ?? ''))) > $limit) $errors[$key] = ucfirst(str_replace('_', ' ', $key)) . ' is too long.';
        }
        foreach (['start_at','end_at','registration_deadline'] as $field) {
            $value = trim((string)($input[$field] ?? ''));
            $time = false;
            foreach (['Y-m-d\\TH:i', 'Y-m-d\\TH:i:s', 'Y-m-d H:i:s'] as $format) {
                $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
                if ($date && $date->format($format) === $value && (int) $date->format('Y') >= 1000) {
                    $time = $date->getTimestamp();
                    break;
                }
            }
            if ($time === false) $errors[$field] = 'A valid date and time is required.';
            else $clean[$field] = date('Y-m-d H:i:s', $time);
        }
        if (isset($clean['start_at'], $clean['end_at']) && $clean['end_at'] <= $clean['start_at']) $errors['end_at'] = 'End must be after start.';
        if (isset($clean['start_at'], $clean['registration_deadline']) && $clean['registration_deadline'] > $clean['start_at']) $errors['registration_deadline'] = 'Deadline must be no later than start.';
        $capacity = filter_var($input['capacity'] ?? null, FILTER_VALIDATE_INT);
        if ($capacity === false || $capacity < 1 || $capacity > 5000) $errors['capacity'] = 'Capacity must be between 1 and 5000.';
        elseif ($currentRegisteredCount !== null && $capacity < $currentRegisteredCount) $errors['capacity'] = 'Capacity cannot be below the registered count.';
        $clean['capacity'] = $capacity === false ? 0 : $capacity;
        $clean['requirements'] = trim((string)($input['requirements'] ?? '')) ?: null;
        $clean['status'] = $input['status'] ?? '';
        if (!in_array($clean['status'], ['draft', 'published'], true)) {
            $errors['status'] = 'Choose draft or published.';
        }
        foreach (['title' => 180, 'location' => 160, 'cause_area' => 80] as $key => $limit) {
            if (mb_strlen($clean[$key]) > $limit) {
                $errors[$key] = ucfirst($key) . " must fit in {$limit} characters.";
            }
        }
        return [$clean, $errors];
    }
}
