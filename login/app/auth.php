<?php
declare(strict_types=1);

const CODE_MINUTES = 10;       // a code works for this long
const CODE_TRIES = 5;          // wrong entries allowed for one code
const CODES_PER_DAY = 10;      // codes for one email address
const CODES_PER_IP_HOUR = 60;  // high, because a whole office can share one internet address
const IDLE_MINUTES = 30;       // logged out after this long without activity
const SESSION_HOURS = 12;      // and always after this long

/** Creates a code and emails it: to log in, only to an active member; to apply, only to someone who is not one.
 *  Returns an error message, or null. */
function request_code(string $email, string $purpose): ?string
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
    $usable = $purpose === 'login' ? (bool) $member : !$member;
    query('INSERT INTO login_codes (email, purpose, member_id, usable, code_hash, ip, created_at, expires_at)
           VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW() + INTERVAL ' . CODE_MINUTES . ' MINUTE)',
        [$email, $purpose, $member['id'] ?? null, (int) $usable, code_hash($code), $ip]);

    // The code only works in the browser that asked for it.
    $_SESSION['code_id'] = (int) db()->lastInsertId();
    $_SESSION['code_email'] = $email;
    $_SESSION['code_purpose'] = $purpose;
    if ($usable) mail_code($email, $member['name'] ?? '', $code);
    elseif ($purpose === 'apply') mail_already_member($email, $member['name']);
    // Only the owner of the address learns of the application; the page says the same to everyone.
    elseif (($a = application_by('email', $email)) && $a['status'] !== 'approved') mail_not_yet_member($a);
    return null;
}

function code_hash(string $code): string { return hash_hmac('sha256', $code, config('APP_KEY')); }

/** Logs the member in, or lets the applicant continue, if the code is right. Returns an error message, or null. */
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
    $row = query('SELECT email, purpose, member_id, usable, code_hash FROM login_codes WHERE id = ?', [$id])->fetch();
    $right = hash_equals($row['code_hash'], code_hash($code));
    if (!$right || !$row['usable']) {
        return t('That code is not correct. Please check it and try again.', 'यह कोड सही नहीं है। कृपया जाँचकर पुनः दर्ज करें।');
    }
    if (!query('UPDATE login_codes SET used_at = NOW() WHERE id = ? AND used_at IS NULL', [$id])->rowCount()) {
        return t('This code was already used. Please ask for a new one.', 'यह कोड उपयोग हो चुका है। कृपया नया कोड माँगें।');
    }
    session_regenerate_id(true);
    $_SESSION = ['since' => time(), 'seen' => time()]
        + ($row['purpose'] === 'login' ? ['member_id' => (int) $row['member_id'], 'email' => $row['email']] : ['applicant' => $row['email']]);
    return null;
}

/** The logged-in member, read fresh each time so that removing access works at once. Changing the email address also logs out. */
function current_member(): ?array
{
    if (empty($_SESSION['member_id'])) return null;
    $now = time();
    $member = $now - $_SESSION['seen'] > IDLE_MINUTES * 60 || $now - $_SESSION['since'] > SESSION_HOURS * 3600 ? false
        : query("SELECT * FROM members WHERE id = ? AND email = ? AND status = 'active'", [$_SESSION['member_id'], $_SESSION['email'] ?? ''])->fetch();
    if (!$member) { $_SESSION = []; return null; }
    $_SESSION['seen'] = $now;
    return $member;
}

function require_member(string ...$roles): array
{
    $member = current_member();
    if (!$member) {
        // Come back to the page that was asked for, once logged in.
        if ($_SERVER['REQUEST_METHOD'] === 'GET') $_SESSION['next'] = basename($_SERVER['SCRIPT_NAME']) . ($_GET ? '?' . http_build_query($_GET) : '');
        redirect('login.php');
    }
    if ($roles && !in_array($member['role'], $roles, true)) not_allowed();
    return $member;
}

/** The checked email address of the person applying, for up to two hours. */
function current_applicant(): ?string
{
    if (empty($_SESSION['applicant'])) return null;
    if (time() - $_SESSION['since'] > 7200) { $_SESSION = []; return null; }
    return $_SESSION['applicant'];
}
