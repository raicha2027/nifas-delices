
<?php


/*
AI DECLARATION

AI contribution: 40%
Independent contribution: 60%

AI-assisted sections:
AI was used to assist with writing and correcting PHP code
that processes customer actions, including cart operations
and form submissions. AI also helped identify errors and
suggest solutions.

My contribution:
I provided the requirements for how customers should interact
with the website and guided how these actions should work.
I made decisions about the application flow, reviewed the code
and tested the different actions to confirm they worked
correctly.

*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../classes/db_class.php';

function redirect_with_error($error)
{
    header('Location: ../custom-cake.php?error=' . urlencode($error));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../custom-cake.php');
    exit;
}

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'customer'
) {
    header('Location: ../login.php');
    exit;
}

// Check the form security token.
if (
    empty($_POST['csrf_token']) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    redirect_with_error('failed');
}

$occasion = trim($_POST['occasion'] ?? '');
$cakeSize = trim($_POST['cake_size'] ?? '');
$flavour = trim($_POST['preferred_flavour'] ?? '');
$description = trim($_POST['description'] ?? '');
$preferredDate = trim($_POST['preferred_date'] ?? '');

$allowedOccasions = [
    'Birthday',
    'Wedding',
    'Anniversary',
    'Graduation',
    'Baby Shower',
    'Other'
];

$allowedSizes = [
    '',
    'Small',
    'Medium',
    'Large',
    'Extra Large',
    'Not sure yet'
];

$allowedFlavours = [
    '',
    'Vanilla',
    'Chocolate',
    'Red Velvet',
    'Marble',
    'Strawberry',
    'Other / Not sure'
];

if (
    $occasion === '' ||
    !in_array($occasion, $allowedOccasions, true) ||
    $description === '' ||
    strlen($description) > 5000 ||
    !in_array($cakeSize, $allowedSizes, true) ||
    !in_array($flavour, $allowedFlavours, true)
) {
    redirect_with_error('missing');
}

// Validate the preferred date if one was provided.
if ($preferredDate !== '') {
    $date = DateTime::createFromFormat('Y-m-d', $preferredDate);

    if (
        !$date ||
        $date->format('Y-m-d') !== $preferredDate ||
        $preferredDate < date('Y-m-d')
    ) {
        redirect_with_error('date');
    }
} else {
    $preferredDate = null;
}

$imagePath = null;
$uploadedFilePath = null;

// Process the optional reference image.
if (
    isset($_FILES['reference_image']) &&
    $_FILES['reference_image']['error'] !== UPLOAD_ERR_NO_FILE
) {
    if ($_FILES['reference_image']['error'] !== UPLOAD_ERR_OK) {
        redirect_with_error('image');
    }

    if ($_FILES['reference_image']['size'] > 3 * 1024 * 1024) {
        redirect_with_error('image');
    }

    $tmpFile = $_FILES['reference_image']['tmp_name'];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($tmpFile);

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowedTypes[$mimeType])) {
        redirect_with_error('image');
    }

    $uploadDirectory = __DIR__ . '/../uploads/';

    if (!is_dir($uploadDirectory)) {
        if (!mkdir($uploadDirectory, 0755, true)) {
            redirect_with_error('failed');
        }
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];

    $uploadedFilePath = $uploadDirectory . $fileName;

    if (!move_uploaded_file($tmpFile, $uploadedFilePath)) {
        redirect_with_error('failed');
    }

    $imagePath = 'uploads/' . $fileName;
}

try {
    $db = db_connection::connect();

    $sql = "INSERT INTO final_custom_cake_request
            (user_id, occasion, cake_size, preferred_flavour,
             description, reference_image, preferred_date)
            VALUES
            (:user_id, :occasion, :cake_size, :flavour,
             :description, :reference_image, :preferred_date)";

    $stmt = $db->prepare($sql);

    $stmt->execute([
        ':user_id' => (int) $_SESSION['user_id'],
        ':occasion' => $occasion,
        ':cake_size' => $cakeSize !== '' ? $cakeSize : null,
        ':flavour' => $flavour !== '' ? $flavour : null,
        ':description' => $description,
        ':reference_image' => $imagePath,
        ':preferred_date' => $preferredDate
    ]);

    // Create a fresh token after successful submission.
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    header('Location: ../custom-cake.php?success=1');
    exit;

} catch (PDOException $e) {

    // Remove the uploaded image if saving the request failed.
    if ($uploadedFilePath && file_exists($uploadedFilePath)) {
        unlink($uploadedFilePath);
    }

    redirect_with_error('failed');
}
