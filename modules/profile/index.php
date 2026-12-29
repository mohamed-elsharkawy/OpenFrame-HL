<?php
/**
 * OpenFrame — Module: Profile (view)
 * Personal profile information and self-service two-factor authentication
 * (enable / regenerate / disable OTP).
 * Action handling is delegated to modules/profile/actions/.
 */

require_framework();
require_login();

$currentUserId = (int) app_session_get('user_id', 0);
$currentUser = db_row('SELECT * FROM ' . db_table('users') . ' WHERE id = ?', [$currentUserId]);

if (!$currentUser) {
    redirect(url('index.php?module=login'));
}

// Dispatch to action handler (otp_enable, otp_verify_enable, otp_disable, otp_cancel_setup)
$action = input('action');
if ($action !== '' && preg_match('/^[A-Za-z0-9_]+$/', $action) && is_file(__DIR__ . '/actions/' . $action . '.php')) {
    require __DIR__ . '/actions/' . $action . '.php';
    exit;
}

$otpEnabled   = !empty($currentUser['otp_enabled']) && !empty($currentUser['otp_secret']);
$setupPending = app_session_has('otp_setup_secret');
$setupSecret  = (string) app_session_get('otp_setup_secret', '');
$qrHtml       = '';

if ($setupPending && $setupSecret !== '') {
    $issuer = config('appname', 'OpenFrame');
    $otpUri = otp_provisioning_uri($setupSecret, $currentUser['username'], $issuer);
    $qrHtml = otp_qr_html($otpUri, 6);
}
?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">
                    <i class="bi bi-person me-2"></i><?php echo e(lang('common.profile', 'My Profile')); ?>
                </h5>
            </div>
            <div class="card-body">
                <table class="table table-borderless mb-3">
                    <tr>
                        <th style="width: 40%;"><?php echo e(lang('common.name', 'Username')); ?></th>
                        <td><?php echo e($currentUser['username']); ?></td>
                    </tr>
                    <tr>
                        <th><?php echo e(lang('common.full_name', 'Full Name')); ?></th>
                        <td><?php echo e($currentUser['full_name'] ?? ''); ?></td>
                    </tr>
                    <tr>
                        <th><?php echo e(lang('common.level', 'Level')); ?></th>
                        <td>
                            <span class="badge text-bg-<?php echo $currentUser['level'] === 'superadmin' ? 'danger' : ($currentUser['level'] === 'admin' ? 'primary' : 'info'); ?>">
                                <?php echo e(ucfirst($currentUser['level'])); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th><?php echo e(lang('common.created', 'Created')); ?></th>
                        <td><?php echo e($currentUser['created_at'] ?? ''); ?></td>
                    </tr>
                </table>
                <a href="<?php echo e(url('index.php?module=home')); ?>" class="btn btn-primary">
                    <i class="bi bi-house-door me-1"></i><?php echo e(lang('common.home', 'Home')); ?>
                </a>
                <a href="<?php echo e(url('index.php?module=login&action=logout')); ?>" class="btn btn-outline-danger">
                    <i class="bi bi-box-arrow-right me-1"></i><?php echo e(lang('login.signout', 'Sign out')); ?>
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="bi bi-shield-lock me-2"></i><?php echo e(lang('otp.manage_title', 'Two-factor authentication')); ?>
                </h5>
                <?php if ($otpEnabled): ?>
                    <span class="badge text-bg-success"><?php echo e(lang('otp.enabled', 'Enabled')); ?></span>
                <?php else: ?>
                    <span class="badge text-bg-secondary"><?php echo e(lang('otp.disabled', 'Disabled')); ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body">

                <?php if ($setupPending): ?>
                    <!-- STEP 1: scan QR + verify new secret -->
                    <h6 class="mb-3">
                        <i class="bi bi-qr-code me-2"></i><?php echo e(lang('otp.setup_title', 'Set up authenticator')); ?>
                    </h6>
                    <p class="small text-muted">
                        <?php echo e(lang('otp.setup_help', 'Scan this QR code with Google Authenticator, Microsoft Authenticator or a similar app, then enter the 6-digit code.')); ?>
                    </p>
                    <style>
                        .otp-qr, .otp-qr td { border-collapse: collapse !important; border-spacing: 0 !important; }
                        .otp-qr td { padding: 0 !important; margin: 0 !important; border: 0 !important; }
                    </style>
                    <div class="text-center mb-3">
                        <div class="d-inline-block bg-white p-3 border rounded">
                            <?php echo $qrHtml; ?>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted"><?php echo e(lang('otp.secret_label', 'Or enter this key manually')); ?></label>
                        <input class="form-control font-monospace text-center" value="<?php echo e($setupSecret); ?>" readonly
                               onclick="this.select()">
                    </div>
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end align-items-end">
                        <form method="post" class="d-inline">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="otp_cancel_setup">
                            <button class="btn btn-outline-secondary" type="submit">
                                <?php echo e(lang('common.cancel', 'Cancel')); ?>
                            </button>
                        </form>
                        <form method="post" class="d-inline" autocomplete="off">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="otp_verify_enable">
                            <div class="mb-2">
                                <label class="form-label"><?php echo e(lang('otp.code', 'Authentication code')); ?></label>
                                <input class="form-control form-control-lg text-center font-monospace"
                                       name="otp_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                                       autocomplete="one-time-code" required autofocus>
                            </div>
                            <button class="btn btn-primary" type="submit">
                                <i class="bi bi-shield-check me-1"></i><?php echo e(lang('otp.verify', 'Verify')); ?>
                            </button>
                        </form>
                    </div>

                <?php elseif ($otpEnabled): ?>
                    <!-- Enabled: regenerate secret or disable -->
                    <p class="small text-muted mb-3">
                        <i class="bi bi-check-circle me-1 text-success"></i>
                        <?php echo e(lang('otp.enabled_ok', 'Two-factor authentication is enabled for your account.')); ?>
                    </p>
                    <form method="post" class="mb-3">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="otp_enable">
                        <button class="btn btn-outline-primary" type="submit">
                            <i class="bi bi-arrow-clockwise me-1"></i><?php echo e(lang('otp.regenerate_btn', 'Regenerate secret')); ?>
                        </button>
                    </form>
                    <form method="post" class="border rounded p-3 bg-body-tertiary">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="otp_disable">
                        <label class="form-label small text-muted">
                            <?php echo e(lang('otp.enter_current_code', 'Enter the current 6-digit code to disable two-factor authentication.')); ?>
                        </label>
                        <div class="input-group">
                            <input class="form-control font-monospace" name="otp_code" inputmode="numeric"
                                   pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
                            <button class="btn btn-outline-danger" type="submit">
                                <i class="bi bi-shield-x me-1"></i><?php echo e(lang('otp.disable_btn', 'Disable 2FA')); ?>
                            </button>
                        </div>
                    </form>

                <?php else: ?>
                    <!-- Disabled: enable -->
                    <p class="small text-muted mb-3">
                        <i class="bi bi-info-circle me-1"></i>
                        <?php echo e(lang('otp.setup_help', 'Scan this QR code with Google Authenticator, Microsoft Authenticator or a similar app, then enter the 6-digit code.')); ?>
                    </p>
                    <form method="post">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="otp_enable">
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-shield-plus me-1"></i><?php echo e(lang('otp.enable_btn', 'Enable 2FA')); ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php
        // Delegation of responsibilities (same level + permission profile).
        $delegatableUsers = function_exists('of_delegatable_users') ? of_delegatable_users($currentUser) : array();
        $delegations = function_exists('of_user_delegations') ? of_user_delegations($currentUserId) : array('as_delegator' => array(), 'as_delegatee' => array());
        $activeDelegatee = function_exists('of_active_delegatee') ? of_active_delegatee($currentUserId) : null;
        $activeDelegation = null;
        foreach ($delegations['as_delegator'] as $d) {
            if ($d['status'] === 'active') {
                $activeDelegation = $d;
                break;
            }
        }
        ?>
        <div class="card shadow-sm mt-3">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="bi bi-arrow-left-right me-2"></i><?php echo e(lang('delegation.title', 'Delegation of responsibilities')); ?>
                </h5>
                <?php if ($activeDelegation): ?>
                    <span class="badge text-bg-success"><?php echo e(lang('delegation.active', 'Active')); ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body">

                <?php if ($activeDelegation): ?>
                    <div class="alert alert-info py-2 mb-3">
                        <i class="bi bi-info-circle me-1"></i>
                        <?php echo e(lang('delegation.active_to', '{name} can act on your pending tasks while this delegation is active.', array('{name}' => $activeDelegation['other_name']))); ?>
                        <?php if ($activeDelegation['reason']): ?>
                            <div class="small mt-1 text-muted"><?php echo e($activeDelegation['reason']); ?></div>
                        <?php endif; ?>
                    </div>
                    <form method="post" action="<?php echo e(url('index.php?module=profile&action=delegation')); ?>" class="d-inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delegation_end">
                        <input type="hidden" name="delegation_id" value="<?php echo (int) $activeDelegation['id']; ?>">
                        <button class="btn btn-outline-danger" type="submit">
                            <i class="bi bi-x-circle me-1"></i><?php echo e(lang('delegation.end', 'End delegation')); ?>
                        </button>
                    </form>

                <?php elseif (!empty($delegatableUsers)): ?>
                    <form method="post" action="<?php echo e(url('index.php?module=profile&action=delegation')); ?>">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delegation_start">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label"><?php echo e(lang('delegation.delegate_to', 'Delegate to')); ?></label>
                                <select class="form-select select2-single" name="delegatee_id" required>
                                    <option value=""><?php echo e(lang('delegation.select_user', 'Choose a user')); ?></option>
                                    <?php foreach ($delegatableUsers as $candidate): ?>
                                        <option value="<?php echo (int) $candidate['id']; ?>">
                                            <?php echo e($candidate['full_name']); ?> (<?php echo e($candidate['username']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text"><?php echo e(lang('delegation.compatible_only', 'Only users with the same account level and permission profile are listed.')); ?></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><?php echo e(lang('delegation.reason', 'Reason (optional)')); ?></label>
                                <input type="text" class="form-control" name="reason" placeholder="<?php echo e(lang('delegation.reason_placeholder', 'e.g. Annual leave')); ?>">
                            </div>
                        </div>
                        <div class="mt-3">
                            <button class="btn btn-primary" type="submit">
                                <i class="bi bi-arrow-left-right me-1"></i><?php echo e(lang('delegation.start', 'Start delegation')); ?>
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <p class="text-muted mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        <?php echo e(lang('delegation.no_compatible', 'No user with the same account level and permission profile is available to delegate to.')); ?>
                    </p>
                <?php endif; ?>

                <?php if (!empty($delegations['as_delegatee'])): ?>
                    <hr>
                    <h6 class="small text-muted"><?php echo e(lang('delegation.incoming', 'Delegated to me')); ?></h6>
                    <?php foreach ($delegations['as_delegatee'] as $d): ?>
                        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                            <div>
                                <span class="badge text-bg-<?php echo $d['status'] === 'active' ? 'success' : 'secondary'; ?>"><?php echo e($d['status']); ?></span>
                                <span class="ms-2"><?php echo e($d['other_name']); ?></span>
                                <?php if ($d['reason']): ?>
                                    <small class="text-muted ms-2"><?php echo e($d['reason']); ?></small>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted"><?php echo e($d['created_at']); ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
