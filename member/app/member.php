<?php
declare(strict_types=1);

const ADMINISTRATORS = ['general_secretary', 'president'];  // decided 26 December 2026
const ONE_HOLDER = ['treasurer', 'general_secretary', 'president'];  // giving one of these to someone takes it from the holder
const PASTE_ROWS = 500;

/** What someone is in the association => [label, role, council]. The role gives duties here, the council lets them read grievances. */
function positions(): array
{
    return [
        'member'            => [t('Member', 'सदस्य'), 'member', 'none'],
        'executive'         => [t('Executive Council member', 'कार्यकारिणी सदस्य'), 'member', 'executive'],
        'cadre'             => [t('Cadre Council member', 'कैडर काउंसिल सदस्य'), 'member', 'cadre'],
        'office_bearer'     => [t('Other office bearer (Vice-President, Auditor, Joint Secretary)', 'अन्य पदाधिकारी (उपाध्यक्ष, अंकेक्षक, संयुक्त सचिव)'), 'member', 'office_bearer'],
        'treasurer'         => [t('Treasurer', 'कोषाध्यक्ष'), 'treasurer', 'none'],
        'general_secretary' => [t('General Secretary', 'महासचिव'), 'general_secretary', 'none'],
        'president'         => [t('President', 'अध्यक्ष'), 'president', 'none'],
    ];
}

function position_of(array $m): string { return $m['role'] !== 'member' ? $m['role'] : ($m['council'] === 'none' ? 'member' : $m['council']); }

function member_fields(): array
{
    return [
        // name => [label, longest]
        'member_no'   => [t('Member number', 'सदस्य क्रमांक'), 20],
        'name'        => [t('Name', 'नाम'), 120],
        'email'       => [t('Email', 'ईमेल'), 190],
        'designation' => [t('Designation', 'पदनाम'), 120],
        'posting'     => [t('Posting', 'पदस्थापना'), 120],
    ];
}

function member_by_id(int $id): ?array { return query('SELECT * FROM members WHERE id = ?', [$id])->fetch() ?: null; }

/** Changes when anyone changes the member, so that one administrator cannot overwrite another's correction unseen. */
function member_version(array $m): string { return sha1(serialize($m)); }

/** Tidies and checks the details. Returns [clean values, error message or null]. $id is the member being corrected, or 0. */
function check_member(array $in, int $id): array
{
    $v = [];
    foreach (member_fields() as $k => [$label, $max]) {
        $v[$k] = is_string($in[$k] ?? null) ? $in[$k] : '';
        if (!mb_check_encoding($v[$k], 'UTF-8')) return [$v, t("$label: please type this again.", "$label: कृपया पुनः लिखें।")];
        $v[$k] = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $v[$k]));
        if ($v[$k] === '' && in_array($k, ['member_no', 'name', 'email'], true)) return [$v, t("$label: please fill this in.", "$label: कृपया इसे भरें।")];
        if (mb_strlen($v[$k]) > $max) return [$v, t("$label: please use at most $max characters.", "$label: कृपया अधिकतम $max अक्षर लिखें।")];
    }
    $v['email'] = strtolower($v['email']);
    if (!preg_match('/^[A-Za-z0-9\/-]+$/', $v['member_no'])) return [$v, t('Member number: please use only letters, digits, - and /.', 'सदस्य क्रमांक: कृपया केवल अक्षर, अंक, - एवं / लिखें।')];
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) return [$v, t('Please enter a valid email address.', 'कृपया सही ईमेल पता दर्ज करें।')];
    foreach (['member_no', 'email'] as $k) {
        $other = query("SELECT name, member_no FROM members WHERE $k = ? AND id <> ?", [$v[$k], $id])->fetch();
        if ($other) return [$v, t("{$v[$k]} already belongs to {$other['name']} ({$other['member_no']}).", "{$v[$k]} पहले से {$other['name']} ({$other['member_no']}) का है।")];
    }
    $a = application_by('email', $v['email']);
    if ($a && in_array($a['status'], ['submitted', 'returned'], true)) {
        $no = application_no($a);
        return [$v, t("{$v['email']} has a membership application in progress ($no). Please decide that first.", "{$v['email']} का सदस्यता आवेदन ($no) प्रक्रिया में है। कृपया पहले उस पर निर्णय लें।")];
    }
    return [$v, null];
}

/** Runs $work alone: nobody else can change members meanwhile, and the administrator must still be one.
 *  Together with "nobody changes their own position, email or access", at least one administrator always remains. */
function as_administrator(array $me, callable $work): mixed
{
    db()->beginTransaction();
    try {
        query('SELECT id FROM members ORDER BY id FOR UPDATE')->fetchAll();
        $now = member_by_id((int) $me['id']);
        if (!$now || $now['status'] !== 'active' || !in_array($now['role'], ADMINISTRATORS, true)) { db()->rollBack(); not_allowed(); }
        $result = $work();
        db()->commit();
        return $result;
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
}

function add_member_row(array $me, array $v, string $note = ''): int
{
    query('INSERT INTO members (member_no, name, email, designation, posting) VALUES (?, ?, ?, ?, ?)', [$v['member_no'], $v['name'], $v['email'], $v['designation'], $v['posting']]);
    $id = (int) db()->lastInsertId();
    log_member($id, (int) $me['id'], 'added', '', '', $note);
    return $id;
}

function log_member(int $id, int $by, string $what, string $old = '', string $new = '', string $note = ''): void
{
    query('INSERT INTO member_log (member_id, changed_by, what, old_value, new_value, note) VALUES (?, ?, ?, ?, ?, ?)', [$id, $by, $what, $old, $new, $note]);
}

function set_position(int $by, array $m, string $position): void
{
    $was = position_of($m);
    if ($was === $position) return;
    [, $role, $council] = positions()[$position];
    query('UPDATE members SET role = ?, council = ? WHERE id = ?', [$role, $council, $m['id']]);
    log_member((int) $m['id'], $by, 'position', $was, $position);
}

/** Adds a member, or corrects $old. Returns [id, error message or null, name of the holder who would lose the office or null]. */
function save_member(array $me, ?array $old, array $in, string $position, string $version, bool $replace): array
{
    $id = (int) ($old['id'] ?? 0);
    if ($self = $id === (int) $me['id']) {
        $in['email'] = $old['email'];
        $position = position_of($old);
    }
    if (!isset(positions()[$position])) return [$id, t('Please choose the position.', 'कृपया पद चुनें।'), null];

    [$id, $error, $holder, $mail] = as_administrator($me, function () use ($me, $id, $in, $position, $version, $replace) {
        $was = $id ? member_by_id($id) : null;
        if ($was && !hash_equals(member_version($was), $version)) {
            return [$id, t('Someone changed this member while you were working. The latest details are shown below; please make your change again.', 'आपके कार्य के दौरान किसी ने इस सदस्य में परिवर्तन किया है। नवीनतम विवरण नीचे है; कृपया अपना परिवर्तन पुनः करें।'), null, false];
        }
        [$v, $error] = check_member($in, $id);
        if ($error) return [$id, $error, null, false];
        if ($was && $was['status'] !== 'active') $position = 'member';
        $holder = in_array($position, ONE_HOLDER, true) ? query('SELECT * FROM members WHERE role = ? AND id <> ?', [$position, $id])->fetch() : false;
        if ($holder && (int) $holder['id'] === (int) $me['id']) {
            return [$id, t('You hold this office yourself. Only the other administrator can give it to someone else.', 'यह पद आपके पास है। इसे केवल दूसरे प्रशासक ही किसी अन्य को दे सकते हैं।'), null, false];
        }
        if ($holder && !$replace) return [$id, null, $holder['name'], false];

        if ($was) {
            foreach ($v as $k => $new) {
                if ($new === $was[$k]) continue;
                query("UPDATE members SET $k = ? WHERE id = ?", [$new, $id]);
                log_member($id, (int) $me['id'], $k, $was[$k], $new);
            }
        } else $id = add_member_row($me, $v);
        if ($holder) set_position((int) $me['id'], $holder, 'member');
        set_position((int) $me['id'], member_by_id($id), $position);
        return [$id, null, null, !$was || $was['email'] !== $v['email'] ? [$was['email'] ?? null, $v, ($was['status'] ?? 'active') === 'active'] : false];
    });
    if ($mail) {
        [$before, $v, $active] = $mail;
        if ($before) notify($before, 'Your MPGSTSA login email was changed', "Dear {$v['name']},\n\nAn administrator changed the email address of your member login. This address no longer works for logging in. If you did not expect this, please contact the association.\nएक प्रशासक ने आपके सदस्य लॉगिन का ईमेल पता बदला है। अब इस पते से लॉगिन नहीं होगा। यदि आपको इसकी अपेक्षा नहीं थी, तो कृपया संघ से संपर्क करें।");
        if ($active) notify($v['email'], 'Your MPGSTSA member login', "Dear {$v['name']},\n\nYou can now log in to the MPGSTSA member area with this email address. There is no password; we send a code each time. Your member number is {$v['member_no']}.\nअब आप इस ईमेल पते से MPGSTSA सदस्य क्षेत्र में लॉगिन कर सकते हैं। पासवर्ड नहीं है; हर बार हम एक कोड भेजते हैं। आपका सदस्य क्रमांक {$v['member_no']} है।");
    }
    return [$id, $error, $holder];
}

/** Removes or restores access. Removing also takes away any office. Returns an error message, or null. */
function set_access(array $me, array $m, bool $active, string $note): ?string
{
    if ((int) $m['id'] === (int) $me['id']) return t('Only the other administrator can change your own access.', 'आपकी स्वयं की पहुँच केवल दूसरे प्रशासक बदल सकते हैं।');
    if ($note === '' || !mb_check_encoding($note, 'UTF-8') || mb_strlen($note) > 500) return t('Please write the reason, in at most 500 characters.', 'कृपया कारण लिखें, अधिकतम 500 अक्षरों में।');
    as_administrator($me, function () use ($me, $m, $active, $note) {
        $m = member_by_id((int) $m['id']);
        if (($m['status'] === 'active') === $active) return;
        if (!$active) set_position((int) $me['id'], $m, 'member');
        query('UPDATE members SET status = ? WHERE id = ?', [$active ? 'active' : 'inactive', $m['id']]);
        log_member((int) $m['id'], (int) $me['id'], $active ? 'restored' : 'removed', '', '', $note);
    });
    return null;
}

/** Reads rows copied from Excel, with the columns in the order of member_fields(). Returns [rows, errors]. */
function read_rows(string $text): array
{
    $h = fopen('php://temp', 'r+');
    fwrite($h, $text);
    rewind($h);
    $rows = $errors = $seen = [];
    $line = 0;
    while (($cells = fgetcsv($h, null, "\t", '"', '')) !== false) {
        $line++;
        if (trim(implode('', $cells)) === '') continue;
        if ($line === 1 && !str_contains($cells[2] ?? '', '@') && preg_match('/mail|मेल/iu', $cells[2] ?? '')) continue;  // the headings
        if (count($rows) >= PASTE_ROWS) { $errors[] = t('Please add at most ' . PASTE_ROWS . ' members at a time.', 'कृपया एक बार में अधिकतम ' . PASTE_ROWS . ' सदस्य जोड़ें।'); break; }
        $in = [];
        foreach (array_keys(member_fields()) as $i => $k) $in[$k] = $cells[$i] ?? '';
        [$v, $error] = check_member($in, 0);
        foreach (['member_no', 'email'] as $k) {
            $key = $k . ' ' . strtolower($v[$k] ?? '');
            if (!$error && isset($seen[$key])) $error = t("{$v[$k]} is also in row {$seen[$key]}.", "{$v[$k]} पंक्ति {$seen[$key]} में भी है।");
            $seen[$key] ??= $line;
        }
        if ($error) $errors[] = t("Row $line: ", "पंक्ति $line: ") . $error;
        $rows[] = $v;
    }
    if (!$rows && !$errors) $errors[] = t('Please paste the rows first.', 'कृपया पहले पंक्तियाँ पेस्ट करें।');
    return [$rows, $errors];
}

/** Adds all the rows, or none. No emails are sent, because there can be hundreds. Returns [number added, errors]. */
function add_rows(array $me, string $text): array
{
    return as_administrator($me, function () use ($me, $text) {
        [$rows, $errors] = read_rows($text);
        if ($errors) return [0, $errors];
        foreach ($rows as $v) add_member_row($me, $v);
        return [count($rows), []];
    });
}

/** Offices that nobody holds. */
function empty_offices(): array
{
    $held = query("SELECT role FROM members WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
    return array_map(fn($r) => role_names()[$r], array_diff(ONE_HOLDER, $held));
}

function member_history(int $id): array
{
    return query('SELECT l.*, m.name AS by_name FROM member_log l JOIN members m ON m.id = l.changed_by WHERE l.member_id = ? ORDER BY l.id DESC', [$id])->fetchAll();
}

/** One line of the history, ready to show. */
function describe_change(array $l): string
{
    $show = fn(string $v): string => $l['what'] === 'position' ? (positions()[$v][0] ?? h($v)) : ($v === '' ? t('empty', 'रिक्त') : h($v));
    return match ($l['what']) {
        'added' => t('Added', 'जोड़ा गया'),
        'removed' => t('Access removed', 'पहुँच हटाई गई'),
        'restored' => t('Access restored', 'पहुँच बहाल की गई'),
        default => ($l['what'] === 'position' ? t('Position', 'पद') : member_fields()[$l['what']][0]) . ': ' . $show($l['old_value']) . ' → <b>' . $show($l['new_value']) . '</b>',
    } . ($l['note'] !== '' ? ': ' . h($l['note']) : '');
}
