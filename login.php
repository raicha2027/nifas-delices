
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

// Redirect users who are already logged in
if (isset($_SESSION['user_id'])) {
    if (($_SESSION['role'] ?? '') === 'admin') {
        header('Location: /~raicha.ibrahim/E-commerce/nifas-delices/admin/index.php');
    } else {
        header('Location: /~raicha.ibrahim/E-commerce/nifas-delices/index.php');
    }
    exit;
}

$userModel = new user_class();
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($submittedToken)) {
        $error = 'Your login session has expired. Please refresh and try again.';
    } elseif (!auth_rate_limit('login')['allowed']) {
        $error = 'Too many login attempts. Please wait 15 minutes before trying again.';
    } elseif ($email === '' || $password === '') {
        auth_rate_limit_record_failure('login');
        $error = 'Please enter your email and password.';
    } else {
        $user = $userModel->login($email, $password);

        if ($user) {
            auth_rate_limit_reset('login');
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header('Location: /~raicha.ibrahim/E-commerce/nifas-delices/admin/index.php');
            } else {
                header('Location: /~raicha.ibrahim/E-commerce/nifas-delices/index.php');
            }

            exit;
        } else {
            auth_rate_limit_record_failure('login');
            $error = 'Incorrect email or password.';
        }
    }
}

$pageTitle = 'Login';
include __DIR__ . '/views/header.php';
?>

<main class="auth-page">
    <div class="auth-card">
        <p class="section-label">WELCOME BACK</p>
        <h1>Log In</h1>
        <p class="auth-intro">Log in to continue shopping with us.</p>

        <?php if ($error !== ''): ?>
            <div class="form-error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="/~raicha.ibrahim/E-commerce/nifas-delices/login.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?php echo e($email); ?>"
                required
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                required
            >

            <button type="submit" class="auth-button">Log In</button>
        </form>

        <p class="auth-switch">
            Don't have an account?
            <a href="register.php">Create an account</a>
        </p>
    </div>
</main>

<?php include __DIR__ . '/views/footer.php'; ?>
