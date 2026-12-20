<?php
/**
 * =============================================================================
 * MANIVERSE — Customer & Owner Login Page (login.php)
 * Implements Proposal UC01: secure password_verify(), session ID regeneration
 * against session fixation, CSRF verification, and role-aware redirects.
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

// Redirect already authenticated users to their appropriate dashboard
if ($existing = current_user()) {
    header('Location: ' . ($existing['role'] === 'admin' ? url('admin/index.php') : url('account.php')));
    exit;
}

$error = '';
$email = '';
$next  = (string) ($_GET['next'] ?? $_POST['next'] ?? '');

// Process login form submission
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Your session expired. Please refresh and try signing in again.';
    } else {
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Please enter a valid email address and password.';
        } else {
            $pdo  = db();
            $stmt = $pdo->prepare(
                'SELECT user_id, name, email, password_hash, role FROM users WHERE email = :email LIMIT 1'
            );
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, (string) $user['password_hash'])) {
                audit_log('LOGIN_FAILED', 'user', null, 'Failed login for ' . $email);
                $error = 'Incorrect email address or password. Please try again.';
            } else {
                // Prevent session fixation attacks on privilege elevation
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'user_id' => (int) $user['user_id'],
                    'name'    => $user['name'],
                    'email'   => $user['email'],
                    'role'    => $user['role'],
                ];
                audit_log('LOGIN_SUCCESS', 'user', (int) $user['user_id'], 'Signed in as ' . $user['role']);

                // Allow safe internal relative redirects only (blocks open redirects)
                if ($next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//')) {
                    header('Location: ' . $next);
                } else {
                    header('Location: ' . ($user['role'] === 'admin' ? url('admin/index.php') : url('account.php')));
                }
                exit;
            }
        }
    }
}

$pageTitle  = 'Sign In — MANIVERSE';
$activePage = 'account';
require __DIR__ . '/src/views/header.php';
?>

<section class="mv-container py-14 lg:py-20">
    <div class="max-w-md mx-auto bg-white border border-[#eadadd] rounded-sm p-6 sm:p-9 shadow-[0_12px_34px_rgba(38,19,26,0.06)]">
        <div class="text-center space-y-2 mb-7">
            <span class="mv-eyebrow justify-center">Member &amp; Owner Access</span>
            <h1 class="font-editorial text-4xl text-[#26131a] m-0">Welcome Back</h1>
            <p class="text-sm text-[#644a52] m-0">Sign in to view your orders, approve custom nail quotes, or manage salon bookings.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="mb-5 p-3.5 rounded-sm bg-[#fdf1f4] border border-[#b80f48]/40 text-sm text-[#960a3a]" role="alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('login.php')) ?>" class="space-y-4" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <div>
                <label for="login-email" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Email Address</label>
                <input id="login-email"
                       name="email"
                       type="email"
                       autocomplete="email"
                       required
                       value="<?= e($email) ?>"
                       class="w-full min-h-[46px] px-3.5 text-sm border border-[#eadadd] rounded-sm focus:border-[#b80f48]">
            </div>

            <div>
                <label for="login-password" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Password</label>
                <input id="login-password"
                       name="password"
                       type="password"
                       autocomplete="current-password"
                       required
                       class="w-full min-h-[46px] px-3.5 text-sm border border-[#eadadd] rounded-sm focus:border-[#b80f48]">
            </div>

            <button type="submit" class="mv-btn mv-btn-primary w-full">Sign In</button>
        </form>

        <p class="text-center text-sm text-[#644a52] mt-6 mb-0">
            New to MANIVERSE?
            <a href="<?= e(url('register.php')) ?>" class="font-semibold text-[#b80f48] hover:underline underline-offset-4">Create an account</a>
        </p>

        <!-- Helpful Demo Account Reference for ICT313 Testing -->
        <div class="mt-6 pt-5 border-t border-[#f2e4e7] text-xs text-[#644a52] space-y-1.5 bg-[#fcf7f6] p-3.5 rounded-sm">
            <p class="font-semibold uppercase tracking-wider text-[#26131a] m-0">Demo Accounts (Seeded)</p>
            <p class="m-0"><strong>Customer:</strong> sophia@example.com / <code>Customer@2026</code></p>
            <p class="m-0"><strong>Owner Admin:</strong> owner@maniverse.com.au / <code>Maniverse@2026</code></p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/src/views/footer.php'; ?>
