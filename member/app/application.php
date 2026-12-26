<?php
declare(strict_types=1);

const MEMBERSHIP_FEE = '₹2,000';
const MAX_FILE_MB = 5;
const STORAGE = __DIR__ . '/../storage';  // outside public/, so files open only through file.php and document.php
const FILE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];

/** The points of the printed form, in its order and wording. Point 9, the email, is checked before the form opens. */
function form_fields(): array
{
    return [
        // name => [number, type, longest, label]
        'name'          => [1, 'text', 120, t('Full name', 'पूरा नाम')],
        'joined_on'     => [2, 'date', 10, t('Date of joining the department', 'विभाग में प्रथम नियुक्ति की दिनांक')],
        'first_post'    => [3, 'text', 200, t('First designation and first posting', 'प्रथम पदनाम एवं प्रथम पदस्थापना')],
        'cadre_on'      => [4, 'date', 10, t('Date of entry into the cadre eligible for membership (Assistant Commissioner, MP GST)', 'सदस्यता हेतु पात्र संवर्ग (सहायक आयुक्त, मध्य प्रदेश जीएसटी) में प्रवेश की दिनांक')],
        'cadre_posting' => [5, 'text', 200, t('Posting at the time of entry into the eligible cadre', 'पात्र संवर्ग में प्रवेश के समय पदस्थापना')],
        'posting'       => [6, 'text', 120, t('Office of current posting', 'वर्तमान पदस्थापना का कार्यालय')],
        'designation'   => [7, 'text', 120, t('Current designation', 'वर्तमान पदनाम')],
        'mobile'        => [8, 'tel', 15, t('Mobile number (WhatsApp)', 'मोबाइल नंबर (व्हाट्सऐप)')],
        'address'       => [10, 'textarea', 500, t('Postal address with landmark', 'डाक पता, निकटस्थ पहचान स्थल सहित')],
        'interests'     => [11, 'textarea', 2000, t('Extracurricular interests and achievements', 'पाठ्येतर रुचियाँ एवं उपलब्धियाँ')],
        'introduction'  => [12, 'textarea', 2000, t('Self-introduction (in your own words)', 'स्वपरिचय (अपने शब्दों में)')],
        'payment_ref'   => ['', 'text', 40, t('Payment reference (UTR or transaction number)', 'भुगतान संदर्भ (UTR या लेन-देन क्रमांक)')],
        'payment_on'    => ['', 'date', 10, t('Date of payment', 'भुगतान की दिनांक')],
    ];
}

function file_fields(): array
{
    return [
        'id_card' => [t('Departmental identity card (JPG, PNG or PDF)', 'विभागीय पहचान-पत्र (JPG, PNG या PDF)'), ['jpg', 'png', 'pdf']],
        'photo'   => [t('Recent passport-size photograph (JPG or PNG)', 'हाल का पासपोर्ट आकार का छायाचित्र (JPG या PNG)'), ['jpg', 'png']],
    ];
}

function application_no(array $a): string { return 'APP-' . str_pad((string) $a['id'], 4, '0', STR_PAD_LEFT); }
function show_date(string $d): string { return date('d-m-Y', strtotime($d)); }

/** Checks what was typed. Returns [clean values, errors by field]. */
function check_form(array $post): array
{
    $values = $errors = [];
    foreach (form_fields() as $key => [, $type, $max]) {
        $v = is_string($post[$key] ?? null) ? trim(str_replace("\r\n", "\n", $post[$key])) : '';
        if ($type === 'tel') $v = preg_replace('/^(\+?91|0)(?=\d{10}$)/', '', preg_replace('/[\s-]+/', '', $v));
        $values[$key] = $v;
        if ($v === '') $errors[$key] = t('Please fill this in.', 'कृपया इसे भरें।');
        elseif (!mb_check_encoding($v, 'UTF-8') || mb_strlen($v) > $max) $errors[$key] = t("Please use at most $max characters.", "कृपया अधिकतम $max अक्षर लिखें।");
        elseif ($type === 'tel' && !preg_match('/^[6-9]\d{9}$/', $v)) $errors[$key] = t('Please enter a 10-digit mobile number.', 'कृपया 10 अंकों का मोबाइल नंबर दर्ज करें।');
        elseif ($type === 'date') {
            $d = DateTime::createFromFormat('!Y-m-d', $v);
            if (!$d || $d->format('Y-m-d') !== $v || $v < '1950-01-01') $errors[$key] = t('Please enter a valid date.', 'कृपया सही दिनांक दर्ज करें।');
            elseif ($d > new DateTime()) $errors[$key] = t('This date is in the future.', 'यह दिनांक भविष्य की है।');
        }
    }
    if (!isset($errors['payment_ref']) && !preg_match('/^[A-Za-z0-9\/-]{6,40}$/', $values['payment_ref'])) {
        $errors['payment_ref'] = t('Please enter the reference as shown by the bank: letters and digits, without spaces.', 'कृपया बैंक द्वारा दिया गया संदर्भ दर्ज करें: अक्षर एवं अंक, बिना रिक्त स्थान।');
    }
    if (!isset($errors['cadre_on']) && !isset($errors['joined_on']) && $values['cadre_on'] < $values['joined_on']) {
        $errors['cadre_on'] = t('This cannot be before the date of joining the department.', 'यह विभाग में नियुक्ति की दिनांक से पहले नहीं हो सकती।');
    }
    return [$values, $errors];
}

/** Checks the uploaded files by their contents. Returns [field => extension, errors by field]. */
function check_files(array $files, bool $required): array
{
    $good = $errors = [];
    foreach (file_fields() as $key => [, $allowed]) {
        $code = $files[$key]['error'] ?? UPLOAD_ERR_NO_FILE;
        if (!is_int($code)) $code = UPLOAD_ERR_PARTIAL;
        if ($code === UPLOAD_ERR_NO_FILE) {
            if ($required) $errors[$key] = t('Please choose a file.', 'कृपया फ़ाइल चुनें।');
        } elseif ($code === UPLOAD_ERR_INI_SIZE || ($code === UPLOAD_ERR_OK && $files[$key]['size'] > MAX_FILE_MB * 1048576)) {
            $errors[$key] = t('The file is larger than ' . MAX_FILE_MB . ' MB.', 'फ़ाइल ' . MAX_FILE_MB . ' MB से बड़ी है।');
        } elseif ($code !== UPLOAD_ERR_OK) {
            $errors[$key] = t('The file did not arrive completely. Please choose it again.', 'फ़ाइल पूरी नहीं पहुँची। कृपया पुनः चुनें।');
        } else {
            $ext = FILE_TYPES[(new finfo(FILEINFO_MIME_TYPE))->file($files[$key]['tmp_name'])] ?? '';
            if (in_array($ext, $allowed, true)) $good[$key] = $ext;
            else $errors[$key] = t('This type of file is not accepted.', 'इस प्रकार की फ़ाइल स्वीकार्य नहीं है।');
        }
    }
    return [$good, $errors];
}

/** Saves a new application, or a corrected one that was returned. */
function save_application(string $email, ?array $old, array $values, array $files): void
{
    if (!is_dir(STORAGE)) mkdir(STORAGE, 0700, true);
    $stored = [];
    foreach ($files as $key => $ext) {
        $stored[$key] = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($_FILES[$key]['tmp_name'], STORAGE . '/' . $stored[$key])) throw new RuntimeException('Could not store the file');
    }
    $row = $values + $stored;
    db()->beginTransaction();
    try {
        if ($old) {
            // A confirmed payment stays confirmed unless its details were changed.
            $same = $old['payment_ref'] === $values['payment_ref'] && $old['payment_on'] === $values['payment_on'];
            $row += ['status' => 'submitted', 'payment_confirmed' => (int) ($old['payment_confirmed'] && $same)];
            $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($row)));
            $saved = query("UPDATE applications SET $set WHERE id = ? AND status = 'returned'", [...array_values($row), $old['id']])->rowCount();
            $id = (int) $old['id'];
        } else {
            $row += ['email' => $email];
            $cols = implode(', ', array_keys($row));
            $saved = query("INSERT IGNORE INTO applications ($cols) VALUES (" . rtrim(str_repeat('?, ', count($row)), ', ') . ')', array_values($row))->rowCount();
            $id = (int) db()->lastInsertId();
        }
        if ($saved) log_action($id, null, 'submitted');
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        foreach ($stored as $f) @unlink(STORAGE . '/' . $f);
        throw $e;
    }
    if (!$saved) {  // sent twice: the first one counts
        foreach ($stored as $f) @unlink(STORAGE . '/' . $f);
        return;
    }
    foreach ($old ? array_keys($stored) : [] as $key) @unlink(STORAGE . '/' . $old[$key]);

    $no = application_no(['id' => $id]);
    notify($email, "Application $no received", "Dear {$values['name']},\n\nWe have received your membership application $no. The Treasurer confirms the payment, then the General Secretary approves the membership. We will email you.\nआपका सदस्यता आवेदन $no प्राप्त हुआ। कोषाध्यक्ष भुगतान की पुष्टि करेंगे, फिर महासचिव सदस्यता स्वीकृत करेंगे। हम आपको ईमेल करेंगे।");
    if (empty($row['payment_confirmed'])) notify_role('treasurer', "Payment to confirm: $no", "A membership application is waiting for you to confirm its payment. Please log in to the member area.");
    else notify_role('general_secretary', "Application to approve: $no", 'A corrected membership application is waiting for your approval. Please log in to the member area.');
}

function log_action(int $application, ?int $member, string $action, string $note = ''): void
{
    query('INSERT INTO application_log (application_id, member_id, action, note) VALUES (?, ?, ?, ?)', [$application, $member, $action, $note]);
}

function application_by(string $column, string|int $value): ?array
{
    assert(in_array($column, ['id', 'email'], true));
    return query("SELECT * FROM applications WHERE $column = ?", [$value])->fetch() ?: null;
}

/** Applications waiting for this office bearer. */
function queue(string $role): array
{
    return query("SELECT a.*, (SELECT MAX(created_at) FROM application_log l WHERE l.application_id = a.id AND l.action = 'submitted') AS sent_at
                  FROM applications a WHERE status = 'submitted' AND payment_confirmed = ? ORDER BY sent_at", [$role === 'treasurer' ? 0 : 1])->fetchAll();
}

function queue_title(string $role): string
{
    return $role === 'treasurer' ? t('Membership payments to confirm', 'पुष्टि हेतु सदस्यता भुगतान') : t('Applications to approve', 'स्वीकृति हेतु आवेदन');
}

/** The application, if it is waiting for this office bearer. */
function waiting_for(string $role, int $id): ?array
{
    $a = application_by('id', $id);
    return $a && $a['status'] === 'submitted' && (bool) $a['payment_confirmed'] === ($role === 'general_secretary') ? $a : null;
}

/** A rejected application, which only the General Secretary can open again, by returning it to the applicant. */
function rejected_one(string $role, int $id): ?array
{
    $a = application_by('id', $id);
    return $a && $a['status'] === 'rejected' && $role === 'general_secretary' ? $a : null;
}

/** The latest reason given for returning or rejecting an application. */
function last_reason(array $a): string
{
    return (string) query("SELECT note FROM application_log WHERE application_id = ? AND action = ? ORDER BY id DESC LIMIT 1", [$a['id'], $a['status']])->fetchColumn();
}

/** The Treasurer's or General Secretary's decision. Returns an error message, or null. */
function decide(array $member, array $a, string $action, string $note, string $member_no): ?string
{
    $id = (int) $a['id'];
    $paid = (int) $a['payment_confirmed'];
    $no = application_no($a);
    $taken = t('This application has already been dealt with.', 'इस आवेदन पर कार्यवाही हो चुकी है।');
    $from = $action === 'return' && $a['status'] === 'rejected' ? 'rejected' : 'submitted';
    $still = "WHERE id = ? AND status = '$from' AND payment_confirmed = $paid";
    $needs_reason = in_array($action, ['return', 'reject'], true);
    if ($needs_reason && ($note === '' || mb_strlen($note) > 500)) return t('Please write the reason, in at most 500 characters.', 'कृपया कारण लिखें, अधिकतम 500 अक्षरों में।');
    if ($action === 'approve' && !preg_match('/^[A-Za-z0-9\/-]{1,20}$/', $member_no)) return t('Please enter the new member number.', 'कृपया नया सदस्य क्रमांक दर्ज करें।');

    db()->beginTransaction();
    try {
        $done = match (true) {
            $action === 'return' => query("UPDATE applications SET status = 'returned' $still", [$id]),
            $action === 'confirm' && $member['role'] === 'treasurer' => query("UPDATE applications SET payment_confirmed = 1 $still", [$id]),
            $action === 'approve' && $member['role'] === 'general_secretary' => query("UPDATE applications SET status = 'approved' $still", [$id]),
            $action === 'reject' && $member['role'] === 'general_secretary' => query("UPDATE applications SET status = 'rejected' $still", [$id]),
            default => not_allowed(),
        };
        if (!$done->rowCount()) { db()->rollBack(); return $taken; }
        if ($action === 'approve') {
            query('INSERT INTO members (member_no, name, email, designation, posting) VALUES (?, ?, ?, ?, ?)',
                [$member_no, $a['name'], $a['email'], $a['designation'], $a['posting']]);
        }
        log_action($id, (int) $member['id'], ['return' => 'returned', 'confirm' => 'payment_confirmed', 'approve' => 'approved', 'reject' => 'rejected'][$action], $needs_reason ? $note : '');
        db()->commit();
    } catch (PDOException $e) {
        db()->rollBack();
        if ($e->errorInfo[1] === 1062) return t('That member number or email address already belongs to a member.', 'यह सदस्य क्रमांक या ईमेल पता पहले से किसी सदस्य का है।');
        throw $e;
    }
    if ($action === 'confirm') notify_role('general_secretary', "Application to approve: $no", 'The Treasurer has confirmed the payment for a membership application. It is waiting for your approval. Please log in to the member area.');
    if ($action === 'return') notify($a['email'], "Please correct your application $no", "Dear {$a['name']},\n\nYour membership application $no was returned for correction. Reason:\nआपका सदस्यता आवेदन $no सुधार हेतु लौटाया गया है। कारण:\n\n$note\n\nPlease open the application page again with this email address, correct it and send it.\nकृपया इसी ईमेल पते से आवेदन पृष्ठ पुनः खोलें, सुधार करें और भेजें।");
    if ($action === 'reject') notify($a['email'], "Your application $no was not accepted", "Dear {$a['name']},\n\nYour membership application $no was not accepted. Reason:\nआपका सदस्यता आवेदन $no स्वीकार नहीं किया गया है। कारण:\n\n$note\n\nIf you have a question about this or about the fee you paid, please contact the association.\nइस संबंध में या जमा शुल्क के संबंध में प्रश्न हो तो कृपया संघ से संपर्क करें।");
    if ($action === 'approve') notify($a['email'], 'Your MPGSTSA membership is approved', "Dear {$a['name']},\n\nYour membership is approved. Your member number is $member_no. You can now log in with this email address.\nआपकी सदस्यता स्वीकृत हो गई है। आपका सदस्य क्रमांक $member_no है। अब आप इस ईमेल पते से लॉगिन कर सकते हैं।");
    return null;
}
