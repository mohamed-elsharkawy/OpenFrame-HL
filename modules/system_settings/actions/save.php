<?php
/**
 * System Settings - save general settings (name, logo, landing mode)
 */
require_framework();
require_login();

$authUser = current_user();
if (!is_array($authUser) || !in_array($authUser['level'], array('superadmin', 'admin'), true)) {
    abort(403, lang('err_permission_denied'));
}

csrf_check();

$appName   = trim((string) input('app_name', ''));
$logoPath  = trim((string) input('app_logo_path', ''));
$landing   = input('landing_mode', 'login') === 'landing' ? 'landing' : 'login';

$local = array();

if ($appName !== '') {
    of_setting_set('app_name', $appName);
    $local['APP_NAME'] = $appName;
}

// Logo upload (overrides the text path).
if (!empty($_FILES['logo_file']['name'])) {
    $file = $_FILES['logo_file'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = array('png', 'jpg', 'jpeg', 'gif', 'webp');

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        flash('danger', lang('system_settings.logo_upload_failed', 'Logo upload failed.'));
        redirect(url('index.php?module=system_settings'));
    }
    if (!in_array($ext, $allowed, true)) {
        flash('danger', lang('system_settings.logo_bad_type', 'Allowed logo types: PNG, JPG, GIF, SVG, WEBP.'));
        redirect(url('index.php?module=system_settings'));
    }
    // Validate the real content, not just the client-supplied name/type.
    $allowedMimes = array('image/png', 'image/jpeg', 'image/gif', 'image/webp');
    $detected = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $detected = (string) finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        }
    }
    if (!in_array($detected, $allowedMimes, true) || @getimagesize($file['tmp_name']) === false) {
        flash('danger', lang('system_settings.logo_bad_type', 'Allowed logo types: PNG, JPG, GIF, SVG, WEBP.'));
        redirect(url('index.php?module=system_settings'));
    }

    $relative = 'assets/img/logo_' . date('YmdHis') . '.' . $ext;
    $target = OPENFRAME_PATH . '/' . $relative;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        flash('danger', lang('system_settings.logo_upload_failed', 'Logo upload failed.'));
        redirect(url('index.php?module=system_settings'));
    }
    $logoPath = $relative;
}

if ($logoPath !== '') {
    // Store a URL that works from any module page.
    if (strpos($logoPath, 'http') !== 0 && substr($logoPath, 0, 1) !== '/') {
        $logoPath = rtrim(OPENFRAME_URL ?? '', '/') . '/' . ltrim($logoPath, '/');
    }
    of_setting_set('app_logo', $logoPath);
    $local['APP_LOGO_PATH'] = $logoPath;
}

of_setting_set('landing_mode', $landing);
$local['OPENFRAME_LANDING_PAGE'] = $landing;

if (!empty($local)) {
    of_local_config_update($local);
}

flash('success', lang('system_settings.saved', 'Settings saved.'));
redirect(url('index.php?module=system_settings'));
