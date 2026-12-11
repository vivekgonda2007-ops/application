<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');

function isAjaxRequest(): bool
{
    return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function cleanInput(?string $value): string
{
    if ($value === null) {
        return '';
    }
    return trim($value);
}

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function strLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

// Collect and sanitize raw inputs
$fullName      = cleanInput($_POST['full_name'] ?? '');
$email         = cleanInput($_POST['email'] ?? '');
$phone         = cleanInput($_POST['phone'] ?? '');
$dob           = cleanInput($_POST['dob'] ?? '');
$gender        = cleanInput($_POST['gender'] ?? '');
$program       = cleanInput($_POST['program'] ?? '');
$qualification = cleanInput($_POST['qualification'] ?? '');
$score         = cleanInput($_POST['score'] ?? '');
$studyMode     = cleanInput($_POST['study_mode'] ?? '');
$city          = cleanInput($_POST['city'] ?? '');
$state         = cleanInput($_POST['state'] ?? '');
$address       = cleanInput($_POST['address'] ?? '');
$statement     = cleanInput($_POST['statement'] ?? '');
$declaration   = cleanInput($_POST['declaration'] ?? '');

$skillsRaw = $_POST['skills'] ?? [];
$skills = [];
if (is_array($skillsRaw)) {
    foreach ($skillsRaw as $skill) {
        $cleaned = cleanInput((string) $skill);
        if ($cleaned !== '') {
            $skills[] = $cleaned;
        }
    }
}

// Server-side validation
$errors = [];

if (strLength($fullName) < 2) {
    $errors[] = 'Full Name must be at least 2 characters.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'A valid Email Address is required.';
}
$phoneDigits = preg_replace('/\D+/', '', $phone) ?? '';
if (strlen($phoneDigits) < 10 || strlen($phoneDigits) > 15) {
    $errors[] = 'Phone Number must contain between 10 and 15 digits.';
}
if ($dob === '' || strtotime($dob) === false || $dob > date('Y-m-d')) {
    $errors[] = 'A valid Date of Birth is required.';
}
if ($gender === '') {
    $errors[] = 'Gender selection is required.';
}
if ($program === '') {
    $errors[] = 'Program selection is required.';
}
if ($qualification === '') {
    $errors[] = 'Highest Qualification is required.';
}
if ($score === '') {
    $errors[] = 'Percentage / CGPA is required.';
}
if ($studyMode === '') {
    $errors[] = 'Study Mode selection is required.';
}
if ($city === '' || $state === '' || strLength($address) < 5) {
    $errors[] = 'Complete City, State, and Mailing Address are required.';
}
if ($declaration !== 'Agreed') {
    $errors[] = 'You must accept the declaration to submit.';
}

if (!empty($errors)) {
    if (isAjaxRequest()) {
        http_response_code(422);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => implode(' ', $errors),
            'errors'  => $errors,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(422);
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Submission Error</title>
        <link rel="stylesheet" href="css/style.css">
    </head>
    <body>
        <div class="page-wrapper">
            <div class="card">
                <div class="alert alert-error">
                    <strong>Unable to process your application:</strong>
                    <ul style="margin-top: 8px; padding-left: 20px;">
                        <?php foreach ($errors as $err): ?>
                            <li><?= escapeHtml($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="form-actions">
                    <a href="index.html" class="btn btn-primary">Return to Registration Form</a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Format processed submission data
$formattedDob = date('d M Y', strtotime($dob));
$applicationId = 'APP-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
$submittedAt = date('d M Y, h:i A T');

$payload = [
    'application_id' => $applicationId,
    'submitted_at'   => $submittedAt,
    'full_name'      => $fullName,
    'email'          => $email,
    'phone'          => $phone,
    'dob'            => $formattedDob,
    'gender'         => $gender,
    'program'        => $program,
    'qualification'  => $qualification,
    'score'          => $score,
    'study_mode'     => $studyMode,
    'skills'         => $skills,
    'city'           => $city,
    'state'          => $state,
    'address'        => $address,
    'statement'      => $statement,
    'declaration'    => 'Accepted',
];

if (isAjaxRequest()) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => true,
        'data'    => $payload,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Fallback full HTML confirmation page when submitted without JavaScript/AJAX
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Submitted - <?= escapeHtml($applicationId) ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="page-wrapper">
        <header class="site-header">
            <div class="header-badge">Academic Session 2026–27</div>
            <h1>Online Application &amp; Registration Portal</h1>
        </header>

        <main class="container">
            <section class="card result-card">
                <div class="success-banner">
                    <div class="success-icon" aria-hidden="true">&#10003;</div>
                    <div>
                        <h2>Application Submitted Successfully!</h2>
                        <p>Your registration has been processed and formatted below.</p>
                    </div>
                </div>

                <div class="meta-bar">
                    <div class="meta-item">
                        <span class="meta-label">Application ID</span>
                        <strong class="meta-value highlight"><?= escapeHtml($payload['application_id']) ?></strong>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Submission Date &amp; Time</span>
                        <strong class="meta-value"><?= escapeHtml($payload['submitted_at']) ?></strong>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Status</span>
                        <span class="status-badge">Confirmed</span>
                    </div>
                </div>

                <div class="summary-section">
                    <h3>Applicant Summary</h3>
                    <div class="summary-grid">
                        <div class="summary-item">
                            <span class="summary-key">Full Name</span>
                            <div class="summary-val"><?= escapeHtml($payload['full_name']) ?></div>
                        </div>
                        <div class="summary-item">
                            <span class="summary-key">Email Address</span>
                            <div class="summary-val"><?= escapeHtml($payload['email']) ?></div>
                        </div>
                        <div class="summary-item">
                            <span class="summary-key">Phone Number</span>
                            <div class="summary-val"><?= escapeHtml($payload['phone']) ?></div>
                        </div>
                        <div class="summary-item">
                            <span class="summary-key">Date of Birth</span>
                            <div class="summary-val"><?= escapeHtml($payload['dob']) ?></div>
                        </div>
                        <div class="summary-item">
                            <span class="summary-key">Gender</span>
                            <div class="summary-val"><?= escapeHtml($payload['gender']) ?></div>
                        </div>
                        <div class="summary-item">
                            <span class="summary-key">Study Mode</span>
                            <div class="summary-val"><?= escapeHtml($payload['study_mode']) ?></div>
                        </div>
                        <div class="summary-item full">
                            <span class="summary-key">Program / Course</span>
                            <div class="summary-val"><?= escapeHtml($payload['program']) ?></div>
                        </div>
                        <div class="summary-item">
                            <span class="summary-key">Highest Qualification</span>
                            <div class="summary-val"><?= escapeHtml($payload['qualification']) ?></div>
                        </div>
                        <div class="summary-item">
                            <span class="summary-key">Percentage / CGPA</span>
                            <div class="summary-val"><?= escapeHtml($payload['score']) ?></div>
                        </div>
                        <div class="summary-item">
                            <span class="summary-key">City &amp; State</span>
                            <div class="summary-val"><?= escapeHtml($payload['city'] . ', ' . $payload['state']) ?></div>
                        </div>
                        <div class="summary-item">
                            <span class="summary-key">Declaration</span>
                            <div class="summary-val"><?= escapeHtml($payload['declaration']) ?></div>
                        </div>
                        <div class="summary-item full">
                            <span class="summary-key">Mailing Address</span>
                            <div class="summary-val"><?= nl2br(escapeHtml($payload['address'])) ?></div>
                        </div>
                        <div class="summary-item full">
                            <span class="summary-key">Technical Skills / Interests</span>
                            <?php if (!empty($payload['skills'])): ?>
                                <div class="skill-tags">
                                    <?php foreach ($payload['skills'] as $skill): ?>
                                        <span class="skill-tag"><?= escapeHtml($skill) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="summary-val">None selected</div>
                            <?php endif; ?>
                        </div>
                        <?php if ($payload['statement'] !== ''): ?>
                            <div class="summary-item full">
                                <span class="summary-key">Statement of Purpose</span>
                                <div class="summary-val"><?= nl2br(escapeHtml($payload['statement'])) ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="result-actions no-print">
                    <button type="button" onclick="window.print()" class="btn btn-secondary">Print / Save as PDF</button>
                    <a href="index.html" class="btn btn-primary">Submit Another Application</a>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
