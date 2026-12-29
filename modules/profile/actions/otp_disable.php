<?php
/**
 * OpenFrame — Module: Profile / Action: otp_disable
 * Disable two-factor authentication for the current user.
 * Requires a valid current TOTP code so an attacker with a stolen session
 * alone cannot silently disable 2FA. 2FA is optional for every level, so
 * the account simply signs in without the OTP step from now on.
 */

require_framework();
require_login();
csrf_check();

$user = current_user();
if (!$user) {
    redirect(url('index.php?module=login'));
}

$code = preg_replace('/\D+/', '', input('otp_code'));
if (empty($user['otp_secret']) || $code === '' || !otp_verify($user['otp_secret'], $code)) {
    flash('danger', lang('otp.invalid', 'Invalid or expired code. Try again.'));
    redirect(url('index.php?module=profile'));
    exit;
}

db_update('users', array(
    'otp_secret'  => null,
    'otp_enabled' => 0,
    'updated_at'  => now(),
), 'id = ?', array((int) $user['id']));

flash('success', lang('otp.disabled_ok', 'Two-factor authentication disabled.'));

redirect(url('index.php?module=profile'));
