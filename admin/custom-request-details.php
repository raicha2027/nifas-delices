
<?php


/*
AI DECLARATION

AI contribution: 40%
Independent contribution: 60%

AI-assisted sections:
AI was used to assist with writing and correcting PHP code
for submitting custom cake requests, handling reference image
uploads, displaying requests and managing quotation details.
AI also helped identify errors and suggest solutions.

My contribution:
I provided the idea and requirements for the customized cake
ordering process. I decided what information customers should
submit, how the owner should review requests, provide quotations
and proposed dates, and how customers should respond to quotes.
I guided the development, reviewed the code and tested the
different stages of the request process.

*/

require_once __DIR__ . '/../core/admin_auth.php';
require_once __DIR__ . '/../classes/db_class.php';
require_once __DIR__ . '/../core/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$requestId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$requestId || $requestId < 1) {
    header('Location: custom-requests.php');
    exit;
}

$pdo = db_connection::connect();

// Get custom cake request and customer information.
$stmt = $pdo->prepare("
    SELECT
        r.*,
        u.full_name,
        u.email,
        u.phone
    FROM final_custom_cake_request r
    JOIN final_user u ON r.user_id = u.user_id
    WHERE r.request_id = ?
");

$stmt->execute([$requestId]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
    header('Location: custom-requests.php');
    exit;
}

// Get the latest payment for this request.
$paymentStmt = $pdo->prepare("
    SELECT *
    FROM final_custom_cake_payment
    WHERE request_id = ?
    ORDER BY custom_payment_id DESC
    LIMIT 1
");

$paymentStmt->execute([$requestId]);
$payment = $paymentStmt->fetch(PDO::FETCH_ASSOC);

$pageTitle = 'Custom Cake Request Details';

$statuses = [
    'pending',
    'reviewing',
    'quoted',
    'rejected',
    'completed'
];

// Validate customer reference image path.
$imagePath = '';

if (!empty($request['reference_image'])) {
    $referenceImage = ltrim($request['reference_image'], '/');

    if (
        strpos($referenceImage, 'uploads/') === 0 &&
        strpos($referenceImage, '..') === false
    ) {
        $imagePath = '/~raicha.ibrahim/E-commerce/nifas-delices/' . $referenceImage;
    }
}

include __DIR__ . '/../views/header.php';
?>

<main class="admin-page custom-request-details">

    <a href="custom-requests.php" class="admin-back-button">
        <span>←</span> Back to Custom Cake Requests
    </a>

    <section class="admin-heading">
        <div>
            <p class="section-label">NIFA'S DÉLICES</p>
            <h1>Custom Cake Request</h1>
            <p>Review the customer's requirements and provide a quote.</p>
        </div>
    </section>

    <?php if (isset($_GET['updated'])): ?>
        <p class="success-message">Request updated successfully.</p>
    <?php endif; ?>

    <?php if (isset($_GET['payment_locked'])): ?>
        <p class="error-message">
            This request cannot be changed because a payment is pending
            or has already been completed.
        </p>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <p class="error-message">
            Unable to update the request. Please check the information and try again.
        </p>
    <?php endif; ?>

    <div class="admin-order-card">

        <h2>Request #<?= (int)$request['request_id'] ?></h2>

        <h3>Customer Information</h3>

        <p><strong>Name:</strong> <?= e($request['full_name']) ?></p>
        <p><strong>Email:</strong> <?= e($request['email']) ?></p>
        <p><strong>Phone:</strong> <?= e($request['phone'] ?? 'Not provided') ?></p>

        <hr>

        <h3>Cake Requirements</h3>

        <p><strong>Occasion:</strong> <?= e($request['occasion']) ?></p>

        <p>
            <strong>Cake Size:</strong>
            <?= e($request['cake_size'] ?: 'Not specified') ?>
        </p>

        <p>
            <strong>Preferred Flavour:</strong>
            <?= e($request['preferred_flavour'] ?: 'Not specified') ?>
        </p>

        <p>
            <strong>Preferred Date:</strong>
            <?= !empty($request['preferred_date'])
                ? e(date('d M Y', strtotime($request['preferred_date'])))
                : 'Not specified' ?>
        </p>

        <p><strong>Description:</strong></p>

        <div class="request-description">
            <?= nl2br(e($request['description'])) ?>
        </div>

        <?php if (!empty($imagePath)): ?>
            <h3>Customer Reference Image</h3>

            <div class="reference-image-container">
                <img
                    src="<?= e($imagePath) ?>"
                    alt="Customer's cake design reference"
                    class="reference-image"
                >
            </div>
        <?php else: ?>
            <p><strong>Reference Image:</strong> No image provided.</p>
        <?php endif; ?>

        <hr>

        <h3>Payment Information</h3>

        <?php if (!$payment): ?>

            <p>No payment has been made for this request yet.</p>

        <?php else: ?>

            <p>
                <strong>Payment Status:</strong>

                <span class="admin-status status-<?= e($payment['payment_status']) ?>">
                    <?= e(ucfirst($payment['payment_status'])) ?>
                </span>
            </p>

            <p>
                <strong>Payment Amount:</strong>
                <?= format_price($payment['amount']) ?>
            </p>

            <p>
                <strong>Payment Method:</strong>
                <?= e($payment['payment_method'] ?? 'Not specified') ?>
            </p>

            <p>
                <strong>Payment Reference:</strong>
                <?= e($payment['payment_reference']) ?>
            </p>

            <p>
                <strong>Payment Date:</strong>
                <?= !empty($payment['paid_at'])
                    ? e(date('d M Y, h:i A', strtotime($payment['paid_at'])))
                    : 'Not completed' ?>
            </p>

        <?php endif; ?>

        <hr>

        <h3>Update Request</h3>

        <form action="/~raicha.ibrahim/E-commerce/nifas-delices/admin/update_custom_request.php" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="request_id"
                value="<?= (int)$request['request_id'] ?>"
            >

            <div class="form-group">
                <label for="quoted_price">Quoted Price (FCFA)</label>

                <input
                    type="number"
                    name="quoted_price"
                    id="quoted_price"
                    min="0"
                    step="1"
                    value="<?= e($request['quoted_price'] ?? '') ?>"
                    placeholder="Enter the price for the cake"
                >
            </div>

            <div class="form-group">
                <label for="request_status">Request Status</label>

                <select name="request_status" id="request_status" required>
                    <?php foreach ($statuses as $status): ?>
                        <option
                            value="<?= e($status) ?>"
                            <?= $request['request_status'] === $status ? 'selected' : '' ?>
                        >
                            <?= e(ucfirst($status)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <p class="form-help">
                Select Quoted only after confirming that the cake can be prepared
                for the customer's requested date and entering the final price.
                The customer can then proceed to payment.
            </p>

            <div class="form-group">
                <label for="admin_note">Note to Customer / Internal Note</label>

                <textarea
                    name="admin_note"
                    id="admin_note"
                    rows="4"
                    placeholder="Add a note about this request..."
                ><?= e($request['admin_note'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">
                Save Changes
            </button>

        </form>

    </div>

</main>

<?php include __DIR__ . '/../views/footer.php'; ?>
