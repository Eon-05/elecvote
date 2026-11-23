<?php
// shared validation rules (the browser checks the same rules in js/validation.js)

// the security question bank (VIII.3)
function security_questions(): array
{
    return [
        1 => 'What is the name of your first pet?',
        2 => 'What is the name of your best friend in elementary school?',
        3 => 'Who was your favorite teacher in high school?',
        4 => "What is your mother's maiden first name?",
        5 => 'What is the name of the street you lived on in Grade 1?',
        6 => 'What is the first song you learned by heart?',
        7 => 'What is the name of your elementary school?',
        8 => 'What is the first dish you cooked?',
    ];
}

// form input helpers
function post_text(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// passwords are never trimmed
function post_raw(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

// names

// how many letters a text has (digits, spaces and marks do not count)
function count_letters(string $text): int
{
    return (int) preg_match_all('/\p{L}/u', $text);
}

// a name starts with a letter, may hold spaces, hyphens, apostrophes and periods, and needs real letters
function validate_name(string $value, string $label, bool $required = true, int $min_letters = 2): ?string
{
    if ($value === '') {
        return $required ? $label . ' is required.' : null;
    }
    $length = mb_strlen($value, 'UTF-8');
    if ($length < $min_letters || $length > 50) {
        return $label . ' must be ' . $min_letters . ' to 50 characters.';
    }
    if (!preg_match('/^\p{L}[\p{L} .\'\-]*$/u', $value)) {
        return $label . ' must start with a letter and can only have letters, spaces, hyphens, apostrophes, and periods.';
    }
    if (count_letters($value) < $min_letters) {
        return $label . ' must have at least ' . $min_letters . ' letters.';
    }
    if (preg_match('/ {2,}|-{2,}|\'{2,}|\.{2,}/', $value)) {
        return $label . ' cannot have repeated spaces or punctuation marks.';
    }
    return null;
}

function validate_extension(string $value): ?string
{
    if ($value === '') {
        return null;
    }
    if (!preg_match('/^[A-Za-z][A-Za-z.]{0,9}$/', $value)) {
        return 'Name extension must start with a letter and can only have letters and periods (up to 10 characters).';
    }
    return null;
}

// birthdate and age (BR-21)

function calculate_age(string $birthdate): int
{
    return (new DateTime($birthdate))->diff(new DateTime('today'))->y;
}

function validate_birthdate(string $value): ?string
{
    if ($value === '') {
        return 'Birthdate is required.';
    }
    // the | sets the time to midnight, so a birthdate of today is not seen as later than today
    $date = DateTime::createFromFormat('Y-m-d|', $value);
    // a date like 2023-02-30 rolls over, so compare it back
    if ($date === false || $date->format('Y-m-d') !== $value) {
        return 'Enter a valid birthdate.';
    }
    if ($date > new DateTime('today')) {
        return 'Birthdate cannot be in the future.';
    }
    $age = calculate_age($value);
    if ($age < 18) {
        return 'You must be at least 18 years old to register.';
    }
    if ($age > 120) {
        return 'Enter a valid birthdate.';
    }
    return null;
}

// address

function validate_street(string $value): ?string
{
    if ($value === '') {
        return 'Street is required.';
    }
    $length = mb_strlen($value, 'UTF-8');
    if ($length < 2 || $length > 100) {
        return 'Street must be 2 to 100 characters.';
    }
    if (!preg_match('/^[\p{L}\p{N} .,#\'\/\-]+$/u', $value)) {
        return 'Street can only have letters, numbers, spaces, and these marks: . , # \' / -';
    }
    // "123" or "-----" is not a street
    if (count_letters($value) < 2) {
        return 'Street must include a name with letters, not only numbers or symbols.';
    }
    if (preg_match('/[.,#\'\/\-]{3,}/', $value)) {
        return 'Street cannot have repeated symbols.';
    }
    return null;
}

// barangay can have a number (for example Barangay 12), but it needs letters too
function validate_barangay(string $value): ?string
{
    if ($value === '') {
        return 'Barangay is required.';
    }
    $length = mb_strlen($value, 'UTF-8');
    if ($length < 2 || $length > 50) {
        return 'Barangay must be 2 to 50 characters.';
    }
    if (!preg_match('/^[\p{L}\p{N} .\'\-]+$/u', $value)) {
        return 'Barangay can only have letters, numbers, spaces, periods, apostrophes, and hyphens.';
    }
    if (count_letters($value) < 2) {
        return 'Barangay must include letters, not only numbers or symbols.';
    }
    if (preg_match('/ {2,}|-{2,}|\'{2,}|\.{2,}/', $value)) {
        return 'Barangay cannot have repeated spaces or punctuation marks.';
    }
    return null;
}

// city or municipality, province, country: letters only
function validate_place(string $value, string $label): ?string
{
    if ($value === '') {
        return $label . ' is required.';
    }
    $length = mb_strlen($value, 'UTF-8');
    if ($length < 2 || $length > 50) {
        return $label . ' must be 2 to 50 characters.';
    }
    if (!preg_match('/^\p{L}[\p{L} .\'\-]*$/u', $value)) {
        return $label . ' must start with a letter and can only have letters, spaces, hyphens, apostrophes, and periods.';
    }
    if (count_letters($value) < 2) {
        return $label . ' must have at least 2 letters.';
    }
    if (preg_match('/ {2,}|-{2,}|\'{2,}|\.{2,}/', $value)) {
        return $label . ' cannot have repeated spaces or punctuation marks.';
    }
    return null;
}

function validate_zip(string $value): ?string
{
    if (!preg_match('/^(?!0000)\d{4}$/', $value)) {
        return 'ZIP code must be 4 digits and cannot be 0000.';
    }
    return null;
}

// account

function validate_email_format(string $value): ?string
{
    if ($value === '') {
        return 'Email is required.';
    }
    if (mb_strlen($value, 'UTF-8') > 100) {
        return 'Email must be 100 characters or fewer.';
    }
    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
        return 'Enter a valid email address, for example name@example.com.';
    }
    return null;
}

function validate_username_format(string $value): ?string
{
    if ($value === '') {
        return 'Username is required.';
    }
    $length = mb_strlen($value, 'UTF-8');
    if ($length < 6 || $length > 20) {
        return 'Username must be 6 to 20 characters.';
    }
    if (!preg_match('/^[A-Za-z0-9_]+$/', $value)) {
        return 'Username can only have letters, numbers, and underscores.';
    }
    // letters alone are fine, but "123456" or "______" is not a name
    if (count_letters($value) < 3) {
        return 'Username must have at least 3 letters.';
    }
    return null;
}

// weak, medium, or strong (FR-4). Weak cannot be submitted
function password_strength(string $password): string
{
    if (mb_strlen($password, 'UTF-8') < 8) {
        return 'weak';
    }
    $types = 0;
    if (preg_match('/[a-z]/', $password)) {
        $types++;
    }
    if (preg_match('/[A-Z]/', $password)) {
        $types++;
    }
    if (preg_match('/\d/', $password)) {
        $types++;
    }
    if (preg_match('/[^a-zA-Z\d]/', $password)) {
        $types++;
    }
    if ($types <= 2) {
        return 'weak';
    }
    if ($types === 4 && mb_strlen($password, 'UTF-8') >= 10) {
        return 'strong';
    }
    return 'medium';
}

// parts of passwords that everybody tries first
const COMMON_PASSWORD_PARTS = ['password', 'qwerty', '12345678', '11111111', 'letmein', 'welcome', 'iloveyou', 'admin123'];

function validate_password(string $password, string $username = ''): ?string
{
    if ($password === '') {
        return 'Password is required.';
    }
    $length = mb_strlen($password, 'UTF-8');
    // bcrypt only reads the first 72 bytes, so longer passwords are refused
    if ($length < 8 || $length > 64 || strlen($password) > 72) {
        return 'Password must be 8 to 64 characters.';
    }
    if (password_strength($password) === 'weak') {
        return 'Password is too weak. Use at least 3 of these: lowercase letters, uppercase letters, numbers, and symbols.';
    }
    $lower = mb_strtolower($password, 'UTF-8');
    foreach (COMMON_PASSWORD_PARTS as $part) {
        if (str_contains($lower, $part)) {
            return 'Password is too common. Choose something harder to guess.';
        }
    }
    if (mb_strlen($username, 'UTF-8') >= 3 && str_contains($lower, mb_strtolower($username, 'UTF-8'))) {
        return 'Password cannot contain your username.';
    }
    return null;
}

// personal details (IX.4)

function validate_sex(string $value): ?string
{
    return in_array($value, ['Male', 'Female'], true) ? null : 'Please select a valid option for Sex.';
}

function validate_civil_status(string $value): ?string
{
    $allowed = ['Single', 'Married', 'Widowed', 'Separated'];
    return in_array($value, $allowed, true) ? null : 'Please select a valid civil status.';
}

function validate_occupation(string $value): ?string
{
    if ($value === '') {
        return 'Occupation is required.';
    }
    $length = mb_strlen($value, 'UTF-8');
    if ($length < 2 || $length > 40) {
        return 'Occupation must be 2 to 40 characters.';
    }
    // "-----" is not an occupation
    if (!preg_match('/^\p{L}[\p{L} .\-]*$/u', $value)) {
        return 'Occupation must start with a letter and can only have letters, spaces, hyphens, and periods.';
    }
    if (count_letters($value) < 2) {
        return 'Occupation must have at least 2 letters.';
    }
    if (preg_match('/ {2,}|-{2,}|\.{2,}/', $value)) {
        return 'Occupation cannot have repeated spaces, hyphens, or periods.';
    }
    return null;
}

// spaces and dashes typed by the user are dropped
function normalize_contact(string $value): string
{
    return preg_replace('/[\s\-]/', '', $value);
}

function validate_contact(string $value): ?string
{
    if (!preg_match('/^09\d{9}$/', normalize_contact($value))) {
        return 'Contact number must be 11 digits and start with 09.';
    }
    return null;
}

// security answers (SR-14, SR-22, SR-23)

// lowercase before hashing, so "Maria" and "maria" match
function normalize_answer(string $answer): string
{
    return mb_strtolower(trim($answer), 'UTF-8');
}

// answers nobody should use
const WEAK_ANSWERS = ['none', 'nothing', 'answer', 'noanswer', 'secret', 'test', 'unknown', 'password', 'qwerty', 'asdf', 'abcd', 'idontknow', 'dontknow', 'notapplicable'];

function validate_answer(string $answer): ?string
{
    $answer = trim($answer);
    if ($answer === '') {
        return 'Please answer this security question.';
    }
    // letters and single spaces only
    if (!preg_match('/^\p{L}+( \p{L}+)*$/u', $answer)) {
        return 'Answer must use letters and spaces only. Spell out any numbers.';
    }
    if (mb_strlen($answer, 'UTF-8') > 50) {
        return 'Answer must be 50 characters or fewer.';
    }
    if (count_letters($answer) < 4) {
        return 'Answer must have at least 4 letters.';
    }
    $plain = mb_strtolower(preg_replace('/\s/u', '', $answer), 'UTF-8');
    if (count(array_unique(mb_str_split($plain))) < 3) {
        return 'Answer is too simple. Enter a real answer.';
    }
    if (in_array($plain, WEAK_ANSWERS, true)) {
        return 'Answer is too common. Enter a real answer.';
    }
    return null;
}

// CAPTCHA (SR-15): the code is drawn by auth/captcha.php and kept in the session

function captcha_new_code(): string
{
    // no 0, O, 1, I or L, so the letters are not confused
    $letters = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 5; $i++) {
        $code .= $letters[random_int(0, strlen($letters) - 1)];
    }
    $_SESSION['captcha_code'] = $code;
    return $code;
}

// a code works once, right or wrong
function captcha_verify(string $input): bool
{
    $real = $_SESSION['captcha_code'] ?? '';
    unset($_SESSION['captcha_code']);
    return $real !== '' && hash_equals($real, strtoupper(trim($input)));
}
