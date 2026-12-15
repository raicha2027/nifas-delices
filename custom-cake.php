
<?php

/*
AI Declaration:

AI contribution: 40%
Independent contribution: 60%

AI assisted with writing and correcting parts of the custom cake request
code, including form processing, handling customer details and debugging.

I independently provided the idea and requirements for the custom cake
request feature, decided what information customers should submit, guided
the development process, reviewed the code and tested the functionality.
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/core/functions.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pageTitle = "Custom Cake Request | Nifa's Délices";

$isLoggedIn = isset($_SESSION['user_id']);
$isCustomer = $isLoggedIn && (($_SESSION['role'] ?? '') === 'customer');

$success = isset($_GET['success']);
$error = $_GET['error'] ?? '';

include __DIR__ . '/views/header.php';
?>

<main class="custom-cake-page">
    <section class="custom-cake-intro">
        <h1>Order a Custom Cake</h1>
        <p>
            Have a special cake design in mind? Tell us what you would like,
            upload a reference picture, and let us help make it happen.
        </p>
    </section>

    <section class="custom-cake-form-section">

        <?php if ($success): ?>
            <div class="custom-message success-message">
                Your custom cake request has been submitted successfully!
                We will review your request and contact you through WhatsApp
                to discuss the design and price.
            </div>
        <?php endif; ?>

        <?php if ($error === 'missing'): ?>
            <div class="custom-message error-message">
                Please complete all required fields.
            </div>
        <?php elseif ($error === 'image'): ?>
            <div class="custom-message error-message">
                Please upload a valid JPG, PNG or WEBP image smaller than 3 MB.
            </div>
        <?php elseif ($error === 'date'): ?>
            <div class="custom-message error-message">
                Please choose a valid date that is not in the past.
            </div>
        <?php elseif ($error === 'failed'): ?>
            <div class="custom-message error-message">
                Something went wrong. Please try submitting your request again.
            </div>
        <?php endif; ?>

        <?php if (!$isLoggedIn): ?>

            <div class="custom-login-message">
                <h2>Ready to request your cake?</h2>
                <p>Please log in or create an account before submitting a custom cake request.</p>
                <a href="login.php" class="btn-custom">Log In</a>
                <a href="register.php" class="btn-custom btn-custom-secondary">Create Account</a>
            </div>

        <?php elseif (!$isCustomer): ?>

            <div class="custom-login-message">
                <h2>Customer requests</h2>
                <p>This form is available to customer accounts.</p>
            </div>

        <?php else: ?>

            <form action="actions/submit_custom_cake_request.php"
                  method="POST"
                  enctype="multipart/form-data"
                  class="custom-cake-form">

                <input type="hidden" name="csrf_token"
                       value="<?= e($_SESSION['csrf_token'] ?? '') ?>">

                <h2>Tell Us About Your Cake</h2>

                <div class="form-group">
                    <label for="occasion">What is the occasion? *</label>
                    <select name="occasion" id="occasion" required>
                        <option value="">Select an occasion</option>
                        <option value="Birthday">Birthday</option>
                        <option value="Wedding">Wedding</option>
                        <option value="Anniversary">Anniversary</option>
                        <option value="Graduation">Graduation</option>
                        <option value="Baby Shower">Baby Shower</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="cake_size">Cake size</label>
                    <select name="cake_size" id="cake_size">
                        <option value="">Select cake size</option>
                        <option value="Small">Small</option>
                        <option value="Medium">Medium</option>
                        <option value="Large">Large</option>
                        <option value="Extra Large">Extra Large</option>
                        <option value="Not sure yet">Not sure yet</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="preferred_flavour">Preferred flavour</label>
                    <select name="preferred_flavour" id="preferred_flavour">
                        <option value="">Select a flavour</option>
                        <option value="Vanilla">Vanilla</option>
                        <option value="Chocolate">Chocolate</option>
                        <option value="Red Velvet">Red Velvet</option>
                        <option value="Marble">Marble</option>
                        <option value="Strawberry">Strawberry</option>
                        <option value="Other / Not sure">Other / Not sure</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="preferred_date">When do you need the cake?</label>
                    <input type="date" name="preferred_date" id="preferred_date"
                           min="<?= date('Y-m-d') ?>">
                </div>

                <div class="form-group">
                    <label for="description">Describe the cake you want *</label>
                    <textarea name="description" id="description" rows="5"
                              maxlength="5000"
                              placeholder="Tell us about the colours, design, writing on the cake, number of people, or any other details..."
                              required></textarea>
                </div>

                <div class="form-group">
                    <label for="reference_image">Upload a reference picture (optional)</label>
                    <input type="file" name="reference_image" id="reference_image"
                           accept=".jpg,.jpeg,.png,.webp">
                    <small>Accepted formats: JPG, PNG and WEBP. Maximum size: 3 MB.</small>
                </div>

                <button type="submit" class="btn-custom">
                    Submit Cake Request
                </button>

                <p class="custom-form-note">
                    After reviewing your request, we will contact you through
                    WhatsApp to discuss the design and price before confirming your order.
                </p>

            </form>

        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/views/footer.php'; ?>
