<?php
/** Ikon SVG inline (gaya outline). */
function icon(string $name, int $size = 22): string {
    $p = [
        'mail'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'lock'   => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'eye'    => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'home'   => '<path d="M3 11 12 3l9 8"/><path d="M5 10v10h14V10"/>',
        'back'   => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>',
        'edit'   => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'chat'   => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'send'   => '<path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/>',
        'clip'   => '<path d="m21.4 11-9.2 9.2a5 5 0 0 1-7-7l9.2-9.2a3.3 3.3 0 0 1 4.7 4.7l-9.2 9.2a1.7 1.7 0 0 1-2.4-2.4l8.5-8.5"/>',
        'chev'   => '<path d="m15 18-6-6 6-6"/>',
        'camera' => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'x'      => '<path d="M18 6 6 18M6 6l12 12"/>',
        'list'   => '<path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/>',
    ];
    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}

/** Input berbentuk pil dengan ikon di kiri dan (opsional) tombol mata. */
function auth_field(string $icon, string $name, string $type, string $ph, string $val = '', bool $eye = false, string $attr = 'required'): string {
    return '<div class="pill-field">' . icon($icon) . '<input type="' . $type . '" name="' . $name . '" placeholder="' . e($ph) . '" value="' . e($val) . '" ' . $attr . '>'
         . ($eye ? '<button type="button" class="eye" data-eye aria-label="Tampilkan/sembunyikan kata sandi">' . icon('eye') . '</button>' : '') . '</div>';
}

function logo_img(string $class): string {
    return '<img class="' . $class . '" src="' . url('assets/img/logo-findit.png') . '" alt="FindIt Campus" onerror="this.outerHTML=\'<b>FIND IT</b>\'">';
}

function avatar(?string $foto, int $size = 56): string {
    return '<span class="av" style="width:' . $size . 'px;height:' . $size . 'px">'
         . ($foto ? '<img src="' . url(e($foto)) . '" alt="">' : icon('user', (int)($size * 0.55))) . '</span>';
}

/** Tombol "Kembali" ke halaman induk yang tetap (bukan riwayat browser). */
function back_button(string $to = 'index.php', string $label = 'Kembali'): string {
    return '<a class="btn back-link" href="' . e(url($to)) . '">' . icon('back', 20) . ' ' . e($label) . '</a>';
}
