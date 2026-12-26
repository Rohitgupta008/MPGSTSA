<?php
declare(strict_types=1);

const CODE_MINUTES = 10;       // a code works for this long
const CODE_TRIES = 5;          // wrong entries allowed for one code
const CODES_PER_DAY = 10;      // codes for one email address
const CODES_PER_IP_HOUR = 60;  // high, because a whole office can share one internet address
const IDLE_MINUTES = 30;       // logged out after this long without activity
const SESSION_HOURS = 12;      // and always after this long

/** Creates a code and emails it if the address belongs to an active member. Returns an error message, or null. */
function request_code(string $email): ?string
{
    $email = strtolower(trim($email));
    if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return t('Please enter a valid email address.', 'कृपया सही ईमेल पता दर्ज करें।');
    }
    $ip = $_SERVER['REMOTE_ADDR'];
    $lock = 'code-' . sha1($email);
    query('SELECT GET_LOCK(?, 5)', [$lock])->fetchAll();  // two clicks at once cannot get past the limits
    query('DELETE FROM login_codes WHERE created_at < NOW() - INTERVAL 2 DAY');

    $seen = query('SELECT COUNT(*) AS day, COALESCE(SUM(created_at > NOW() - INTERVAL 1 MINUTE), 0) AS minute
                   FROM login_codes WHERE email = ? AND created_at > NOW() - INTERVAL 1 DAY', [$email])->fetch();
    if ($seen['minute'] > 0) {
        return t('A code was requested less than a minute ago. Please wait a minute, then try again.', 'एक मिनट के भीतर कोड माँगा जा चुका है। कृपया एक मिनट बाद पुनः प्रयास करें।');
    }
    $from_ip = query('SELECT COUNT(*) FROM login_codes WHERE ip = ? AND created_at > NOW() - INTERVAL 1 HOUR', [$ip])->fetchColumn();
    if ($seen['day'] >= CODES_PER_DAY || $from_ip >= CODES_PER_IP_HOUR) {
        return t('Too many codes were requested. Please try again later.', 'बहुत अधिक कोड माँगे गए हैं। कृपया बाद में पुनः प्रयास करें।');
    }

    $member = query("SELECT id, name FROM members WHERE email = ? AND status = 'active'", [$email])->fetch();
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    query('INSERT INTO login_codes (email, member_id, code_hash, ip, created_at, expires_at)
           VALUES (?, ?, ?, ?, NOW(), NOW() + INTERVAL ' . CODE_MINUTES . ' MINUTE)',
        [$email, $member['id'] ?? null, code_hash($code), $ip]);

    // The code only works in the browser that asked for it.
    $_SESSION['code_id'] = (int) db()->lastInsertId();
    $_SESSION['code_email'] = $email;
    if ($member) send_code($email, $member['name'], $code);
    return null;
}

function code_hash(string $code): string { return hash_hmac('sha256', $code, config('APP_KEY')); }

/** Logs the member in if the code is right. Returns an error message, or null. */
function verify_code(string $code): ?string
{
    $id = $_SESSION['code_id'] ?? 0;
    $code = preg_replace('/\s+/', '', $code);
    // Count the try before checking it, so parallel guesses cannot exceed the limit.
    $open = query('UPDATE login_codes SET attempts = attempts + 1
                   WHERE id = ? AND used_at IS NULL AND expires_at > NOW() AND attempts < ' . CODE_TRIES, [$id])->rowCount();
    if (!$open) {
        return t('This code has expired or was tried too many times. Please ask for a new one.', 'इस कोड की अवधि समाप्त हो गई है या बहुत बार गलत दर्ज हुआ है। कृपया नया कोड माँगें।');
    }
    $row = query('SELECT member_id, code_hash FROM login_codes WHERE id = ?', [$id])->fetch();
    $right = hash_equals($row['code_hash'], code_hash($code));
    if (!$right || !$row['member_id']) {
        return t('That code is not correct. Please check it and try again.', 'यह कोड सही नहीं है। कृपया जाँचकर पुनः दर्ज करें।');
    }
    if (!query('UPDATE login_codes SET used_at = NOW() WHERE id = ? AND used_at IS NULL', [$id])->rowCount()) {
        return t('This code was already used. Please ask for a new one.', 'यह कोड उपयोग हो चुका है। कृपया नया कोड माँगें।');
    }
    session_regenerate_id(true);
    $_SESSION = ['member_id' => (int) $row['member_id'], 'since' => time(), 'seen' => time()];
    return null;
}

/** The logged-in member, read fresh each time so that removing access works at once. */
function current_member(): ?array
{
    if (empty($_SESSION['member_id'])) return null;
    $now = time();
    $member = $now - $_SESSION['seen'] > IDLE_MINUTES * 60 || $now - $_SESSION['since'] > SESSION_HOURS * 3600 ? false
        : query("SELECT * FROM members WHERE id = ? AND status = 'active'", [$_SESSION['member_id']])->fetch();
    if (!$member) { $_SESSION = []; return null; }
    $_SESSION['seen'] = $now;
    return $member;
}

function require_member(): array
{
    return current_member() ?? redirect('login.php');
}

function send_code(string $email, string $name, string $code): void
{
    // Real sending is added once the hosting and the office mailbox exist.
    if (!is_local()) throw new RuntimeException('Email sending is not set up yet');
    $minutes = CODE_MINUTES;
    $dir = __DIR__ . '/../dev/outbox';
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    file_put_contents($dir . '/' . sprintf('%.6f', microtime(true)) . '.txt', <<<MAIL
        To: $email
        Subject: $code is your MPGSTSA login code

        Dear $name,

        Your login code is $code. It works once and expires in $minutes minutes.
        आपका लॉगिन कोड $code है। यह एक बार काम करेगा और $minutes मिनट में समाप्त हो जाएगा।

        Do not share this code with anyone. If you did not ask for it, ignore this email.
        यह कोड किसी को न बताएँ। यदि आपने इसे नहीं माँगा है, तो इस ईमेल को अनदेखा करें।

        MPGSTSA
        MAIL);
}
