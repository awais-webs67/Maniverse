<?php
/**
 * =============================================================================
 * MANIVERSE — Contact, Studio Hours & FAQ Page (contact.php)
 * Implements Proposal Must (Contact) + Should (FAQ/Contact Support saved to DB).
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

$error   = '';
$sent    = false;
$name    = '';
$email   = '';
$subject = '';
$message = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Session expired. Please refresh and send your inquiry again.';
    } else {
        $name    = trim((string) ($_POST['name'] ?? ''));
        $email   = trim((string) ($_POST['email'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($subject) < 3 || mb_strlen($message) < 10) {
            $error = 'Please fill in your name, a valid email, a subject, and a message (at least 10 characters).';
        } else {
            $pdo  = db();
            $stmt = $pdo->prepare(
                'INSERT INTO contact_messages (name, email, subject, message) VALUES (:n, :e, :s, :m)'
            );
            $stmt->execute([
                ':n' => mb_substr($name, 0, 120),
                ':e' => mb_substr($email, 0, 190),
                ':s' => mb_substr($subject, 0, 160),
                ':m' => $message,
            ]);
            $sent = true;
            $name = $email = $subject = $message = '';
        }
    }
}

$pageTitle  = 'Contact & FAQ — MANIVERSE';
$activePage = 'contact';
require __DIR__ . '/src/views/header.php';
?>

<section class="bg-[#f8ecef] border-b border-[#eadadd] py-12 lg:py-16">
    <div class="mv-container max-w-3xl mx-0 space-y-2">
        <span class="mv-eyebrow">Atelier Support &amp; Inquiries</span>
        <h1 class="mv-section-title">Contact MANIVERSE</h1>
        <p class="text-sm sm:text-base text-[#644a52] m-0">Questions about custom bridal nail sets, sizing measurements, offline payment details, or private salon rituals? We’re here to help.</p>
    </div>
</section>

<section class="mv-container py-10 lg:py-14 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    <!-- Left 6 Cols: Contact Form -->
    <div class="lg:col-span-6 bg-white border border-[#eadadd] rounded-sm p-6 sm:p-8 space-y-5">
        <h2 class="font-editorial text-3xl text-[#26131a] m-0">Send Us a Note</h2>

        <?php if ($sent): ?>
            <div class="p-4 rounded-sm bg-[#eef7f2] border border-[#2d6a4f]/40 text-sm text-[#1b4332]" role="status">
                Thank you for reaching out! Your message has been received by our atelier owner.
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="p-4 rounded-sm bg-[#fdf1f4] border border-[#b80f48]/40 text-sm text-[#960a3a]" role="alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('contact.php')) ?>" class="space-y-4">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="ct-name" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Your Name</label>
                    <input id="ct-name" name="name" type="text" required value="<?= e($name) ?>" class="w-full min-h-[46px] px-3.5 text-sm border border-[#eadadd] rounded-sm">
                </div>
                <div>
                    <label for="ct-email" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Email Address</label>
                    <input id="ct-email" name="email" type="email" required value="<?= e($email) ?>" class="w-full min-h-[46px] px-3.5 text-sm border border-[#eadadd] rounded-sm">
                </div>
            </div>
            <div>
                <label for="ct-subject" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Subject</label>
                <input id="ct-subject" name="subject" type="text" required value="<?= e($subject) ?>" placeholder="e.g., Bridal custom set inquiry" class="w-full min-h-[46px] px-3.5 text-sm border border-[#eadadd] rounded-sm">
            </div>
            <div>
                <label for="ct-msg" class="block text-xs font-semibold uppercase tracking-wider text-[#644a52] mb-1.5">Message</label>
                <textarea id="ct-msg" name="message" rows="4" required class="w-full p-3 text-sm border border-[#eadadd] rounded-sm"><?= e($message) ?></textarea>
            </div>
            <button type="submit" class="mv-btn mv-btn-primary w-full">Send Message</button>
        </form>
    </div>

    <!-- Right 6 Cols: Studio Info + Accessible Native <details> FAQ Accordion -->
    <div class="lg:col-span-6 space-y-6">
        <div class="bg-[#240d17] text-white rounded-sm p-6 space-y-2">
            <span class="text-xs font-semibold uppercase tracking-[0.16em] text-[#c9a489]">Melbourne Beauty Atelier</span>
            <h2 class="font-editorial text-2xl text-white m-0">Visit or Reach Us</h2>
            <p class="text-sm text-[#e3cfd5] m-0">Hours: Monday – Saturday, 9:30 AM – 6:00 PM</p>
            <p class="text-sm text-[#e3cfd5] m-0">Email: hello@maniverse.com.au • Phone: 0412 345 678</p>
        </div>

        <div class="bg-white border border-[#eadadd] rounded-sm p-6 space-y-3">
            <h2 class="font-editorial text-3xl text-[#26131a] m-0 mb-2">Frequently Asked Questions</h2>

            <details class="border-b border-[#f2e4e7] pb-3" open>
                <summary class="font-semibold text-sm text-[#26131a] cursor-pointer py-1">How do offline payments work?</summary>
                <p class="text-sm text-[#644a52] mt-2 mb-0">At checkout you can choose Cash on Delivery, Direct Bank Transfer, or Pay In-Salon on pickup. Your order is saved immediately with status Unpaid until our studio owner confirms payment.</p>
            </details>

            <details class="border-b border-[#f2e4e7] pb-3">
                <summary class="font-semibold text-sm text-[#26131a] cursor-pointer py-1">When does custom nail production begin?</summary>
                <p class="text-sm text-[#644a52] mt-2 mb-0">Never before you approve! After you submit your measurements and optional photo, our owner sends a quote. Crafting starts strictly after you click "Approve Quote" in your Account.</p>
            </details>

            <details class="border-b border-[#f2e4e7] pb-3">
                <summary class="font-semibold text-sm text-[#26131a] cursor-pointer py-1">Is my Live Camera Try-On video stored anywhere?</summary>
                <p class="text-sm text-[#644a52] mt-2 mb-0">No — hand tracking runs 100% locally inside your browser GPU. Zero camera video is ever uploaded to any server.</p>
            </details>

            <details class="pb-1">
                <summary class="font-semibold text-sm text-[#26131a] cursor-pointer py-1">Can two customers double-book the same nail artist?</summary>
                <p class="text-sm text-[#644a52] mt-2 mb-0">No. Every booking locks the nail technician’s database row inside an atomic InnoDB transaction, verifying shift hours and zero overlap before confirming.</p>
            </details>
        </div>
    </div>
</section>

<?php require __DIR__ . '/src/views/footer.php'; ?>
