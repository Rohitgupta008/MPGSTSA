<?php
declare(strict_types=1);

const DOCUMENT_MANAGERS = ['general_secretary', 'president'];  // who adds, corrects and removes; every member reads
const DOCUMENT_MB = 10;

/** kind => [heading, what its date means] */
function document_kinds(): array
{
    return [
        'seniority' => [t('Seniority lists', 'वरिष्ठता सूचियाँ'), t('Position as on', 'स्थिति दिनांक')],
        'minutes'   => [t('Meeting minutes', 'बैठक कार्यवृत्त'), t('Meeting held on', 'बैठक दिनांक')],
    ];
}

/** Documents of one kind, latest first. */
function documents(string $kind): array
{
    return query('SELECT d.*, m.name AS by_name FROM documents d JOIN members m ON m.id = d.changed_by WHERE d.kind = ? AND d.removed = 0 ORDER BY d.dated DESC, d.id DESC', [$kind])->fetchAll();
}

function document_by_id(int $id): ?array
{
    return query('SELECT * FROM documents WHERE id = ? AND removed = 0', [$id])->fetch() ?: null;
}

/** Adds a document, or corrects $old. The file may be left out when correcting. Returns an error message, or null. */
function save_document(array $me, ?array $old, string $kind, string $title, string $dated, array $file): ?string
{
    if (!isset(document_kinds()[$kind])) return t('Please choose the type.', 'कृपया प्रकार चुनें।');
    if ($title === '' || !mb_check_encoding($title, 'UTF-8') || mb_strlen($title) > 150) return t('Please write a title, in at most 150 characters.', 'कृपया शीर्षक लिखें, अधिकतम 150 अक्षरों में।');
    $d = DateTime::createFromFormat('!Y-m-d', $dated);
    if (!$d || $d->format('Y-m-d') !== $dated || $dated < '1950-01-01') return t('Please enter a valid date.', 'कृपया सही दिनांक दर्ज करें।');
    // A seniority list can be prepared ahead of its date.
    if ($d > new DateTime($kind === 'minutes' ? 'now' : '+1 year')) return t('This date is in the future.', 'यह दिनांक भविष्य की है।');

    $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    $none = $code === UPLOAD_ERR_NO_FILE;
    if ($none && !$old) return t('Please choose the PDF file.', 'कृपया PDF फ़ाइल चुनें।');
    if (!$none) {
        if ($code === UPLOAD_ERR_INI_SIZE || ($code === UPLOAD_ERR_OK && $file['size'] > DOCUMENT_MB * 1048576)) return document_too_large();
        if ($code !== UPLOAD_ERR_OK) return t('The file did not arrive completely. Please choose it again.', 'फ़ाइल पूरी नहीं पहुँची। कृपया पुनः चुनें।');
        if ((new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) !== 'application/pdf') return t('Only PDF files are accepted.', 'केवल PDF फ़ाइल स्वीकार्य है।');
    }
    if (query('SELECT 1 FROM documents WHERE kind = ? AND title = ? AND dated = ? AND removed = 0 AND id <> ?', [$kind, $title, $dated, $old['id'] ?? 0])->fetch()) {
        return t('A document with this title and date is already listed.', 'इस शीर्षक एवं दिनांक का दस्तावेज़ पहले से सूची में है।');
    }

    $row = ['kind' => $kind, 'title' => $title, 'dated' => $dated, 'changed_by' => $me['id']];
    if (!$none) {
        if (!is_dir(STORAGE)) mkdir(STORAGE, 0700, true);
        $row += ['file' => bin2hex(random_bytes(16)) . '.pdf', 'size' => $file['size']];
        if (!move_uploaded_file($file['tmp_name'], STORAGE . '/' . $row['file'])) throw new RuntimeException('Could not store the file');
    }
    try {
        if ($old) query('UPDATE documents SET ' . implode(' = ?, ', array_keys($row)) . ' = ? WHERE id = ? AND removed = 0', [...array_values($row), $old['id']]);
        else query('INSERT INTO documents (' . implode(', ', array_keys($row)) . ') VALUES (?, ?, ?, ?, ?, ?)', array_values($row));
    } catch (Throwable $e) {
        if (!$none) @unlink(STORAGE . '/' . $row['file']);
        throw $e;
    }
    if ($old && !$none) @unlink(STORAGE . '/' . $old['file']);
    return null;
}

function document_too_large(): string { return t('The file is larger than ' . DOCUMENT_MB . ' MB.', 'फ़ाइल ' . DOCUMENT_MB . ' MB से बड़ी है।'); }

/** Deletes the file. The title, and who removed it, stay in the database. */
function remove_document(array $me, array $d): void
{
    query('UPDATE documents SET removed = 1, changed_by = ? WHERE id = ?', [$me['id'], $d['id']]);
    @unlink(STORAGE . '/' . $d['file']);
}
