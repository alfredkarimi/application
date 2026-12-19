<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $payload): never {
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['success' => false, 'message' => 'Method not allowed.']);
}

$required = ['fullName', 'email', 'phone', 'date', 'location', 'ward', 'institution', 'admissionNumber'];
$data = [];
foreach ($required as $field) {
    $data[$field] = trim((string)($_POST[$field] ?? ''));
    if ($data[$field] === '') respond(422, ['success' => false, 'message' => 'Please complete all mandatory fields.']);
}
if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) respond(422, ['success' => false, 'message' => 'Please enter a valid email address.']);

$allowedLocations = ['Kiine North', 'Kiine South', 'Mukure', 'Mwerua'];
$allowedWards = ['Gacharu', 'Karima', 'Kathaka', 'Kariti', 'Kiine', 'Mukure', 'Mwerua'];
if (!in_array($data['location'], $allowedLocations, true) || !in_array($data['ward'], $allowedWards, true)) {
    respond(422, ['success' => false, 'message' => 'Please select a valid location and ward.']);
}

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0750, true)) respond(500, ['success' => false, 'message' => 'Unable to prepare secure document storage.']);
$finfo = new finfo(FILEINFO_MIME_TYPE);
$allowedMimes = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
$stored = ['nationalId' => null, 'votersCard' => null];

function saveUpload(string $field, bool $mandatory, string $uploadDir, finfo $finfo, array $allowedMimes): ?string {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        if ($mandatory) throw new RuntimeException('Please attach the applicant’s National ID.');
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('A document upload failed. Please try again.');
    if ($file['size'] > 5 * 1024 * 1024) throw new RuntimeException('Each document must be 5 MB or smaller.');
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowedMimes[$mime])) throw new RuntimeException('Documents must be PDF, JPG or PNG files.');
    $name = bin2hex(random_bytes(18)) . '.' . $allowedMimes[$mime];
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $name)) throw new RuntimeException('Unable to save an uploaded document.');
    return $name;
}

try {
    $stored['nationalId'] = saveUpload('nationalId', true, $uploadDir, $finfo, $allowedMimes);
    $stored['votersCard'] = saveUpload('votersCard', false, $uploadDir, $finfo, $allowedMimes);
    require __DIR__ . '/config.php';
    $reference = 'MWB-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
    $sql = 'INSERT INTO applications (reference_no, full_name, email, phone, application_date, location, ward, institution, admission_number, national_id_file, voters_card_file) VALUES (:reference, :full_name, :email, :phone, :application_date, :location, :ward, :institution, :admission_number, :national_id, :voters_card)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':reference' => $reference, ':full_name' => $data['fullName'], ':email' => $data['email'],
        ':phone' => $data['phone'], ':application_date' => $data['date'], ':location' => $data['location'],
        ':ward' => $data['ward'], ':institution' => $data['institution'], ':admission_number' => $data['admissionNumber'],
        ':national_id' => $stored['nationalId'], ':voters_card' => $stored['votersCard']
    ]);
    respond(201, ['success' => true, 'reference' => $reference, 'message' => 'Application submitted successfully.']);
} catch (RuntimeException $e) {
    foreach ($stored as $filename) if ($filename && is_file($uploadDir . '/' . $filename)) @unlink($uploadDir . '/' . $filename);
    respond(422, ['success' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    foreach ($stored as $filename) if ($filename && is_file($uploadDir . '/' . $filename)) @unlink($uploadDir . '/' . $filename);
    error_log('Bursary submission error: ' . $e->getMessage());
    respond(500, ['success' => false, 'message' => 'The application could not be saved. Please try again later.']);
}
