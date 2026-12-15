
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

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/classes/db_class.php';
require_once __DIR__ . '/core/functions.php';
require_once __DIR__ . '/core/contact_config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'customer') {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$db = db_connection::connect();

$stmt = $db->prepare("
    SELECT
        r.*,
        p.payment_status,
        p.payment_reference,
        p.amount AS payment_amount,
        p.authorization_url
    FROM final_custom_cake_request r
    LEFT JOIN final_custom_cake_payment p
        ON p.custom_payment_id = (
            SELECT MAX(p2.custom_payment_id)
            FROM final_custom_cake_payment p2
            WHERE p2.request_id = r.request_id
        )
    WHERE r.user_id = :user_id
    ORDER BY r.created_at DESC
");

$stmt->execute([
    ':user_id' => (int) $_SESSION['user_id']
]);

$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "My Custom Cake Requests | Nifa's Délices";

include __DIR__ . '/views/header.php';
?>

<main class="my-custom-requests-page">

    <div class="custom-requests-heading">
        <h1>My Custom Cake Requests</h1>
        <p>View your cake requests, their progress and the prices quoted by Nifa's Délices.</p>
    </div>

    <?php if (isset($_GET['payment']) && $_GET['payment'] === 'pending'): ?>
        <p class="success-message">
            A payment is already in progress for this request. You can continue it below.
        </p>
    <?php endif; ?>

    <?php if (isset($_GET['payment']) && $_GET['payment'] === 'already_paid'): ?>
        <p class="success-message">
            This custom cake request has already been paid for.
        </p>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <p class="error-message">
            We could not start your payment. Please refresh the page and try again.
        </p>
    <?php endif; ?>

    <?php if (empty($requests)): ?>

        <div class="custom-requests-empty">
            <h2>No custom cake requests yet</h2>
            <p>You have not submitted any custom cake requests.</p>

            <a href="custom-cake.php" class="btn-custom">
                Request a Custom Cake
            </a>
        </div>

    <?php else: ?>

        <?php foreach ($requests as $request): ?>

            <?php
            $status = ucfirst(str_replace('_', ' ', $request['request_status']));

            $whatsappMessage = "Hello Nifa's Délices, I am contacting you about my custom cake request.\n\n";
            $whatsappMessage .= "Occasion: " . $request['occasion'] . "\n";

            if (!empty($request['cake_size'])) {
                $whatsappMessage .= "Cake size: " . $request['cake_size'] . "\n";
            }

            if (!empty($request['preferred_flavour'])) {
                $whatsappMessage .= "Flavour: " . $request['preferred_flavour'] . "\n";
            }

            if ($request['quoted_price'] !== null) {
                $whatsappMessage .= "Quoted price: " . format_price($request['quoted_price']) . "\n";
            }

            $whatsappMessage .= "\nI would like to discuss my custom cake request.";

            $whatsappLink = get_business_whatsapp_link($whatsappMessage);
            ?>

            <div class="customer-custom-request-card">

                <div class="customer-request-header">
                    <div>
                        <h2><?= e($request['occasion']) ?> Cake</h2>

                        <small>
                            Submitted:
                            <?= date('d M Y', strtotime($request['created_at'])) ?>
                        </small>
                    </div>

                    <span class="customer-request-status status-<?= e($request['request_status']) ?>">
                        <?= e($status) ?>
                    </span>
                </div>

                <div class="customer-request-content">

                    <div class="customer-request-details">

                        <?php if (!empty($request['cake_size'])): ?>
                            <p><strong>Cake size:</strong> <?= e($request['cake_size']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($request['preferred_flavour'])): ?>
                            <p><strong>Flavour:</strong> <?= e($request['preferred_flavour']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($request['preferred_date'])): ?>
                            <p>
                                <strong>Preferred date:</strong>
                                <?= date('d M Y', strtotime($request['preferred_date'])) ?>
                            </p>
                        <?php endif; ?>

                        <p><strong>Description:</strong></p>

                        <p class="customer-request-description">
                            <?= nl2br(e($request['description'])) ?>
                        </p>

                        <?php if (!empty($request['reference_image'])): ?>
                            <div class="customer-reference-image">
                                <strong>Your reference picture:</strong>

                                <img
                                    src="<?= e($request['reference_image']) ?>"
                                    alt="Your custom cake reference picture"
                                >
                            </div>
                        <?php endif; ?>

                    </div>

                    <div class="customer-request-price">

                        <h3>Quoted Price</h3>

                        <?php if ($request['quoted_price'] !== null): ?>

                            <p class="quoted-price">
                                <?= format_price($request['quoted_price']) ?>
                            </p>

                        <?php else: ?>

                            <p class="awaiting-quote">
                                Price not available yet
                            </p>

                        <?php endif; ?>

                        <?php if ($request['request_status'] === 'quoted'): ?>

                            <p>
                                Your custom cake quote is ready. If you are happy with the price and details,
                                proceed to payment to confirm your order. If you have questions or would like
                                to discuss anything before paying, chat with us on WhatsApp.
                            </p>

                            <div class="custom-request-actions">

                                <?php if ($request['payment_status'] === 'successful'): ?>

                                    <p class="success-message">
                                        <strong>Payment Successful</strong><br>
                                        Your payment has been received.
                                    </p>

                                <?php elseif ($request['payment_status'] === 'pending'): ?>

                                    <p class="awaiting-quote">
                                        Payment is currently in progress.
                                        You can continue your payment below.
                                    </p>

                                    <?php if (!empty($request['authorization_url'])): ?>
                                        <a
                                            href="<?= e($request['authorization_url']) ?>"
                                            class="btn btn-primary"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            Continue Payment
                                        </a>
                                    <?php else: ?>
                                        <p class="awaiting-quote">
                                            Your payment link is not available. Please contact us on WhatsApp for assistance.
                                        </p>
                                    <?php endif; ?>

                                <?php else: ?>

                                    <form
                                        action="actions/initialize_custom_cake_payment.php"
                                        method="POST"
                                    >
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['csrf_token']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="request_id"
                                            value="<?= (int) $request['request_id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-primary"
                                        >
                                            Proceed to Payment
                                        </button>
                                    </form>

                                <?php endif; ?>

                                <a
                                    href="<?= e($whatsappLink) ?>"
                                    class="btn btn-outline"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    Chat on WhatsApp
                                </a>

                            </div>

                        <?php elseif ($request['request_status'] === 'pending'): ?>

                            <p>We have received your request. We will review it soon.</p>

                        <?php elseif ($request['request_status'] === 'reviewing'): ?>

                            <p>We are currently reviewing your cake request.</p>

                        <?php elseif ($request['request_status'] === 'accepted'): ?>

                            <p>Your custom cake request has been accepted.</p>

                            <?php if ($request['payment_status'] === 'successful'): ?>
                                <p class="success-message">
                                    Payment confirmed:
                                    <?= format_price($request['payment_amount']) ?>
                                </p>
                            <?php endif; ?>

                        <?php elseif ($request['request_status'] === 'rejected'): ?>

                            <p>Unfortunately, we cannot proceed with this request.</p>

                        <?php elseif ($request['request_status'] === 'completed'): ?>

                            <p>This custom cake request has been completed.</p>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</main>

<?php include __DIR__ . '/views/footer.php'; ?>
