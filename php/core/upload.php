<?php
// file uploads (NFR-10, SR-16): the real type and size are checked on the server,
// the file gets a random name and is stored in uploads/, which is outside the web root
// the original file name is never used on disk. Files are read back only through /api/file

const UPLOAD_MAX_BYTES = 2097152; // 2 MB

// allowed real types (from the file content, not the name) and the extension each one gets
const UPLOAD_KINDS = [
    'image' => [
        'image/png'  => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ],
    'image_or_pdf' => [
        'image/png'       => 'png',
        'image/jpeg'      => 'jpg',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
    ],
];

// folders inside uploads/
const UPLOAD_FOLDERS = ['logos', 'photos', 'candidates', 'documents'];

function upload_root(): string
{
    return ROOT_PATH . '/uploads';
}

function upload_error_text(string $kind, string $label = 'File'): string
{
    if ($kind === 'image') {
        return $label . ' must be a PNG, JPG, or WebP image of 2 MB or less.';
    }
    return $label . ' must be an image or PDF of 2 MB or less.';
}

// true when the person picked a file (an empty file box is not an error)
function upload_was_sent(?array $file): bool
{
    return $file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

// checks one entry of $_FILES. Returns ['error' => message or null, 'ext' => 'png' ...]
function upload_check(array $file, string $kind, string $label = 'File'): array
{
    $fail = static fn (string $message): array => ['error' => $message, 'ext' => ''];
    $types = UPLOAD_KINDS[$kind] ?? [];

    $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        return $fail(upload_error_text($kind, $label));
    }
    if ($code !== UPLOAD_ERR_OK) {
        return $fail($label . ' could not be uploaded. Please choose the file again.');
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return $fail($label . ' could not be uploaded. Please choose the file again.');
    }
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > UPLOAD_MAX_BYTES) {
        return $fail(upload_error_text($kind, $label));
    }
    if (!function_exists('finfo_open')) {
        log_error('Upload check needs the PHP fileinfo extension');
        return $fail($label . ' could not be checked. Please try again later.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = (string) finfo_file($finfo, $tmp);
    finfo_close($finfo);
    if (!isset($types[$mime])) {
        return $fail(upload_error_text($kind, $label));
    }
    // an image must really open as an image, a PDF must start like a PDF
    if ($mime === 'application/pdf') {
        $head = (string) file_get_contents($tmp, false, null, 0, 5);
        if ($head !== '%PDF-') {
            return $fail(upload_error_text($kind, $label));
        }
    } elseif (@getimagesize($tmp) === false) {
        return $fail(upload_error_text($kind, $label));
    }

    return ['error' => null, 'ext' => $types[$mime]];
}

// checks and stores one file. Returns ['path' => 'logos/<random>.png' or null, 'error' => message or null]
// the path is what goes into the database column
function upload_save(array $file, string $folder, string $kind, string $label = 'File'): array
{
    if (!in_array($folder, UPLOAD_FOLDERS, true)) {
        return ['path' => null, 'error' => $label . ' could not be saved.'];
    }
    $check = upload_check($file, $kind, $label);
    if ($check['error'] !== null) {
        return ['path' => null, 'error' => $check['error']];
    }

    $dir = upload_root() . '/' . $folder;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        log_error('Upload folder could not be created: ' . $dir);
        return ['path' => null, 'error' => $label . ' could not be saved. Please try again later.'];
    }

    $name = bin2hex(random_bytes(16)) . '.' . $check['ext'];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        log_error('Upload could not be moved to ' . $dir);
        return ['path' => null, 'error' => $label . ' could not be saved. Please try again later.'];
    }
    @chmod($dir . '/' . $name, 0644);

    return ['path' => $folder . '/' . $name, 'error' => null];
}

// the stored value must look exactly like one that upload_save made, so a changed
// database value can never point outside uploads/. Returns the full path or null
function upload_full_path(?string $stored): ?string
{
    if ($stored === null || !preg_match('#^(logos|photos|candidates|documents)/[a-f0-9]{32}\.(png|jpg|webp|pdf)$#', $stored)) {
        return null;
    }
    $full = upload_root() . '/' . $stored;
    return is_file($full) ? $full : null;
}

// removes a stored file, for example the old logo after a new one was saved
function upload_delete(?string $stored): void
{
    $full = upload_full_path($stored);
    if ($full !== null) {
        @unlink($full);
    }
}
