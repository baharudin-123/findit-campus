<?php
/** Simpan gambar upload. Return path relatif, atau null jika tidak ada file. Lempar RuntimeException jika tidak valid. */
function save_image(string $field, string $subdir): ?string {
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload gagal. Coba lagi.');
    if ($f['size'] > 2 * 1024 * 1024) throw new RuntimeException('Ukuran foto maksimal 2 MB.');
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($types[$mime])) throw new RuntimeException('Foto harus berformat JPG, PNG, atau WebP.');
    $name = bin2hex(random_bytes(8)) . '.' . $types[$mime];
    $dir = __DIR__ . '/../uploads/' . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new RuntimeException('Gagal menyimpan foto.');
    return "uploads/$subdir/$name";
}
function delete_file(?string $rel): void {
    if ($rel && str_starts_with($rel, 'uploads/') && is_file(__DIR__ . '/../' . $rel)) @unlink(__DIR__ . '/../' . $rel);
}
