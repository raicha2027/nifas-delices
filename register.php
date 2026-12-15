
<?php

/*
AI DECLARATION

AI contribution: 35%
Independent contribution: 65%

AI-assisted sections:
AI was used to assist with writing and correcting some PHP code
for customer registration, login validation, password hashing
and session management. AI also helped identify errors and
suggest possible solutions during development.

My contribution:
I provided the requirements and guided how the account
management features should work. I also provided security
requirements, including password hashing, reviewed the code,
made decisions about the implementation and tested the
registration, login and logout processes to ensure they worked
as expected.

*/

session_start();

require_once __DIR__ . '/classes/user_class.php';
require_once __DIR__ . '/core/functions.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$userModel = new user_class();
$error = '';

$full_name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($submittedToken)) {
        $error = 'Your registration session has expired. Please refresh and try again.';
    } elseif (!auth_rate_limit('register')['allowed']) {
        $error = 'Too many registration attempts. Please wait 15 minutes before trying again.';
    } elseif ($full_name === '' || $email === '' || $phone === '' || $password === '') {
        $error = 'Please complete all fields.';
        auth_rate_limit_record_failure('register');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
        auth_rate_limit_record_failure('register');
    } elseif (
        strlen($password) < 8 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password)
    ) {
        $error = 'Password must have at least 8 characters, one uppercase letter, one lowercase letter and one number.';
        auth_rate_limit_record_failure('register');
    } elseif ($password !== $confirm_password) {
        $error = 'The passwords do not match.';
        auth_rate_limit_record_failure('register');
    } elseif ($userModel->email_exists($email)) {
        $error = 'This email address is already registered.';
        auth_rate_limit_record_failure('register');
    } else {
        $userId = $userModel->register(
            $full_name,
            $email,
            $phone,
            $password
        );

        if ($userId) {
            auth_rate_limit_reset('register');
            session_regenerate_id(true);

            $_SESSION['user_id'] = $userId;
            $_SESSION['full_name'] = $full_name;
            $_SESSION['role'] = 'customer';

            header('Location: index.php');
            exit;
        } else {
            auth_rate_limit_record_failure('register');
            $error = 'Registration could not be completed. Please try again.';
        }
    }
}

$pageTitle = 'Create Account';
include __DIR__ . '/views/header.php';
?>

<main class="auth-page">
    <div class="auth-card">
        <p class="section-label">WELCOME TO NIFA'S DÉLICES</p>
        <h1>Create Your Account</h1>
        <p class="auth-intro">Sign up to order your favourite treats.</p>

        <?php if ($error !== ''): ?>
            <div class="form-error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="/~raicha.ibrahim/E-commerce/nifas-delices/register.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label for="full_name">Full Name</label>
            <input
                type="text"
                id="full_name"
                name="full_name"
                value="<?php echo e($full_name); ?>"
                required
            >

            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?php echo e($email); ?>"
                required
            >

            <label for="phone">Phone Number</label>
            <input
                type="tel"
                id="phone"
                name="phone"
                value="<?php echo e($phone); ?>"
                required
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                required
            >

            <label for="confirm_password">Confirm Password</label>
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                minlength="8"
                required
            >

            <button type="submit" class="auth-button">Create Account</button>
        </form>

        <p class="auth-switch">
            Already have an account?
            <a href="login.php">Log in</a>
        </p>
    </div>
</main>

<?php include __DIR__ . '/views/footer.php'; ?>
