<?php
declare(strict_types=1);

/** Validates and normalizes opportunity form input. */
final class OpportunityValidator
{
    /** @return array{0:array<string,mixed>,1:array<string,string>} */
    public static function validate(array $input, ?int $currentRegisteredCount = null): array
    {
        foreach ($input as $value) {
            if (!is_scalar($value)) {
                return [[], ['form' => 'Invalid input. Please use the opportunity form.']];
            }
        }
        $clean = [];
        $errors = [];
        foreach (['title','description','cause_area','location'] as $field) {
            $clean[$field] = trim((string)($input[$field] ?? ''));
            if ($clean[$field] === '') $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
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
