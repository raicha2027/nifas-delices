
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

$pdo = db_connection::connect();

$stmt = $pdo->query("
    SELECT
        r.*,
        u.full_name,
        u.email,
        u.phone,
        p.payment_status AS custom_payment_status,
        p.payment_reference,
        p.amount AS payment_amount,
        p.payment_method,
        p.paid_at
    FROM final_custom_cake_request r
    JOIN final_user u ON r.user_id = u.user_id
    LEFT JOIN final_custom_cake_payment p
        ON p.custom_payment_id = (
            SELECT MAX(p2.custom_payment_id)
            FROM final_custom_cake_payment p2
            WHERE p2.request_id = r.request_id
        )
    ORDER BY r.created_at DESC
");

$requests = $stmt->fetchAll();

$pageTitle = 'Custom Cake Requests';
include __DIR__ . '/../views/header.php';
?>

<main class="admin-page custom-requests-page">

    <section class="admin-heading">
        <div>
            <p class="section-label">NIFA'S DÉLICES</p>
            <h1>Custom Cake Requests</h1>
            <p>Review customer cake designs and manage their requests.</p>
        </div>

        <a href="index.php" class="btn btn-outline">Back to Dashboard</a>
    </section>

    <?php if (empty($requests)): ?>

        <div class="empty-orders">
            <h2>No custom cake requests yet</h2>
            <p>Customer requests will appear here.</p>
        </div>

    <?php else: ?>

        <div class="admin-orders-table-wrapper">
            <table class="admin-orders-table">

                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Occasion</th>
                        <th>Preferred Date</th>
                        <th>Quoted Price</th>
                        <th>Request Status</th>
                        <th>Payment Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($requests as $request): ?>
                        <tr>
                            <td>
                                <?= e($request['full_name']) ?>
                                <small><?= e($request['email']) ?></small>
                            </td>

                            <td><?= e($request['occasion']) ?></td>

                            <td>
                                <?= !empty($request['preferred_date'])
                                    ? date('d M Y', strtotime($request['preferred_date']))
                                    : 'Not specified' ?>
                            </td>

                            <td>
                                <?= $request['quoted_price'] !== null
                                    ? format_price($request['quoted_price'])
                                    : 'Not quoted' ?>
                            </td>

                            <td>
                                <span class="admin-status status-<?= e($request['request_status']) ?>">
                                    <?= e(ucfirst($request['request_status'])) ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($request['custom_payment_status'] === 'successful'): ?>

                                    <span class="admin-status status-confirmed">
                                        Paid
                                    </span>

                                <?php elseif ($request['custom_payment_status'] === 'pending'): ?>

                                    <span class="admin-status status-pending">
                                        Pending
                                    </span>

                                <?php elseif ($request['custom_payment_status'] === 'failed'): ?>

                                    <span class="admin-status status-cancelled">
                                        Failed
                                    </span>

                                <?php elseif ($request['custom_payment_status'] === 'refunded'): ?>

                                    <span class="admin-status status-cancelled">
                                        Refunded
                                    </span>

                                <?php else: ?>

                                    <span class="admin-status">
                                        Not paid
                                    </span>

                                <?php endif; ?>
                            </td>

                            <td>
                                <a
                                    href="custom-request-details.php?id=<?= (int)$request['request_id'] ?>"
                                    class="btn btn-primary"
                                >
                                    View Request
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>
        </div>

    <?php endif; ?>

</main>

<?php include __DIR__ . '/../views/footer.php'; ?>
