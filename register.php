<?php
/**
 * =============================================================================
 * MANIVERSE — Customer Registration Page (register.php)
 * Implements Proposal UC01 & Section 10 OAIC Privacy: collects minimal required
 * details, hashes passwords via password_hash(), and provides explicit opt-in.
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

if (current_user() !== null) {
    header('Location: ' . url('account.php'));
    exit;
}

$errors = [];
$name   = '';
$email  = '';
$phone  = '';
$optIn  = 0;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired. Please refresh and try again.';
    } else {
        $name     = trim((string) ($_POST['name'] ?? ''));
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone    = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm  = (string) ($_POST['password_confirm'] ?? '');
        $optIn    = isset($_POST['marketing_opt_in']) ? 1 : 0;

        if (mb_strlen($name) < 2) {
            $errors[] = 'Please enter your full name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (mb_strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        } elseif ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }

        if ($errors === []) {
            $pdo = db();
            // Verify email uniqueness cleanly before inserting
            $check = $pdo->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
            $check->execute([':email' => $email]);

            if ($check->fetchColumn()) {
                $errors[] = 'An account with this email already exists. Please sign in instead.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins  = $pdo->prepare(
                    'INSERT INTO users (name, email, password_hash, phone, role, marketing_opt_in)
                     VALUES (:name, :email, :hash, :phone, \'customer\', :opt)'
                );
                $ins->execute([
                    ':name'  => mb_substr($name, 0, 120),
                    ':email' => $email,
                    ':hash'  => $hash,
                    ':phone' => mb_substr($phone, 0, 30) ?: null,
                    ':opt'   => $optIn,
                ]);
                $userId = (int) $pdo->lastInsertId();

                // Auto-login cleanly after registration with regenerated session ID
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'user_id' => $userId,
                    'name'    => $name,
                    'email'   => $email,
                    'role'    => 'customer',
                ];
                audit_log('USER_REGISTERED', 'user', $userId, 'New customer registered');
                header('Location: ' . url('account.php'));
                exit;
            }
        }
    }
}

$pageTitle  = 'Create Account — MANIVERSE';
$activePage = 'account';
require __DIR__ . '/src/views/header.php';
?>

<section class="mv-container py-14 lg:py-20">
    <div class="max-w-lg mx-auto bg-white border border-[#eadadd] rounded-sm p-6 sm:p-9 shadow-[0_12px_34px_rgba(38,19,26,0.06)]">
        <div class="text-center space-y-2 mb-7">
            <span class="mv-eyebrow justify-center">Join the Atelier</span>
            <h1 class="font-editorial text-4xl text-[#26131a] m-0">Create Your Account</h1>
            <p class="text-sm text-[#644a52] m-0">Order press-ons, submit private custom nail measurements, and reserve salon appointments.</p>
        </div>

        <?php if ($errors !== []): ?>
            <div class="mb-5 p-3.5 rounded-sm bg-[#fdf1f4] border border-[#b80f48]/40 text-sm text-[#960a3a] space-y-1" role="alert">
                <?php foreach ($errors as $err): ?>
                    <p class="m-0"><?= e($err) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('register.php')) ?>" class="space-y-4" novalidate>
            <?= csrf_field() ?>

            <div>
                <label for="reg-name" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Full Name</label>
                <input id="reg-name" name="name" type="text" required autocomplete="name" value="<?= e($name) ?>"
                       class="w-full min-h-[46px] px-3.5 text-sm border border-[#eadadd] rounded-sm focus:border-[#b80f48]">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="reg-email" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Email Address</label>
                    <input id="reg-email" name="email" type="email" required autocomplete="email" value="<?= e($email) ?>"
                           class="w-full min-h-[46px] px-3.5 text-sm border border-[#eadadd] rounded-sm focus:border-[#b80f48]">
                </div>
                <div>
                    <label for="reg-phone" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Phone (Optional)</label>
                    <input id="reg-phone" name="phone" type="tel" autocomplete="tel" value="<?= e($phone) ?>"
                           placeholder="04XX XXX XXX"
                           class="w-full min-h-[46px] px-3.5 text-sm border border-[#eadadd] rounded-sm focus:border-[#b80f48]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="reg-pass" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Password (Min 8 chars)</label>
                    <input id="reg-pass" name="password" type="password" required minlength="8" autocomplete="new-password"
                           class="w-full min-h-[46px] px-3.5 text-sm border border-[#eadadd] rounded-sm focus:border-[#b80f48]">
                </div>
                <div>
                    <label for="reg-confirm" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Confirm Password</label>
                    <input id="reg-confirm" name="password_confirm" type="password" required minlength="8" autocomplete="new-password"
                           class="w-full min-h-[46px] px-3.5 text-sm border border-[#eadadd] rounded-sm focus:border-[#b80f48]">
                </div>
            </div>

            <!-- OAIC Privacy-Compliant Explicit Opt-In -->
            <label class="flex items-start gap-3 p-3.5 rounded-sm bg-[#fcf7f6] border border-[#eadadd] cursor-pointer text-xs text-[#644a52]">
                <input type="checkbox" name="marketing_opt_in" value="1" <?= $optIn ? 'checked' : '' ?> class="mt-0.5 accent-[#b80f48]">
                <span>Send me seasonal press-on drops and exclusive studio offers (optional — you can opt out anytime in your Account page).</span>
            </label>

            <button type="submit" class="mv-btn mv-btn-primary w-full">Create Account</button>
        </form>

        <p class="text-center text-sm text-[#644a52] mt-6 mb-0">
            Already have an account?
            <a href="<?= e(url('login.php')) ?>" class="font-semibold text-[#b80f48] hover:underline underline-offset-4">Sign in</a>
        </p>
    </div>
</section>

<?php require __DIR__ . '/src/views/footer.php'; ?>
