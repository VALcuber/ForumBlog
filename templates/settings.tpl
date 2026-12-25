<?php
$h = function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
$settings = $pageData['settings'];
$flash = $pageData['flash'];
?>
<div class="container my-5" style="max-width: 760px;">

    <h1 class="h3 mb-4">Settings</h1>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>" role="alert">
            <?= $h($flash['text']) ?>
        </div>
    <?php endif; ?>

    <section class="bg-white border rounded p-4 mb-4">
        <h2 class="h5 mb-3">Appearance</h2>

        <div class="btn-group" role="group" aria-label="Theme">
            <button type="button" class="btn btn-outline-secondary js-theme-btn" data-theme="dark">Dark</button>
            <button type="button" class="btn btn-outline-secondary js-theme-btn" data-theme="light">Light</button>
            <button type="button" class="btn btn-outline-secondary js-theme-btn" data-theme="auto">Auto</button>
        </div>
        <div class="small text-muted mt-2 js-settings-status" aria-live="polite"></div>
        <div class="small text-muted mt-1">Auto follows the theme of your device.</div>
    </section>

    <form method="post" action="/settings" class="bg-white border rounded p-4 mb-4">
        <input type="hidden" name="act" value="settings_save">
        <input type="hidden" name="csrf" value="<?= $h($pageData['csrf']) ?>">

        <h2 class="h5 mb-3">Display</h2>

        <div class="form-group">
            <label for="timezone">Time zone</label>
            <select id="timezone" name="timezone" class="form-control">
                <?php foreach ($pageData['timezones'] as $tz): ?>
                    <option value="<?= $h($tz) ?>"<?= $tz === $settings['timezone'] ? ' selected' : '' ?>><?= $h($tz) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="comments_per_page">Comments per page</label>
            <select id="comments_per_page" name="comments_per_page" class="form-control">
                <?php foreach ($pageData['comments_options'] as $count): ?>
                    <option value="<?= (int)$count ?>"<?= $count === $settings['comments_per_page'] ? ' selected' : '' ?>><?= (int)$count ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Save</button>
    </form>

    <h2 class="h5 mb-3">Account</h2>

    <?php if ($pageData['has_google']): ?>
        <section class="bg-white border rounded p-4 mb-4">
            <h3 class="h6">Password</h3>
            <p class="mb-0 text-muted">This account signs in with Google, so there is no password to change.</p>
        </section>
    <?php else: ?>
        <form method="post" action="/settings" class="bg-white border rounded p-4 mb-4" autocomplete="off">
            <input type="hidden" name="act" value="password_change">
            <input type="hidden" name="csrf" value="<?= $h($pageData['csrf']) ?>">

            <h3 class="h6 mb-3">Change password</h3>

            <div class="form-group">
                <label for="current_password">Current password</label>
                <input type="password" id="current_password" name="current_password" class="form-control" autocomplete="current-password" required>
            </div>
            <div class="form-group">
                <label for="new_password">New password</label>
                <input type="password" id="new_password" name="new_password" class="form-control" autocomplete="new-password" minlength="8" maxlength="72" required>
                <small class="form-text text-muted">From 8 to 72 characters.</small>
            </div>
            <div class="form-group">
                <label for="confirm_password">Repeat the new password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" autocomplete="new-password" minlength="8" maxlength="72" required>
            </div>

            <button type="submit" class="btn btn-primary">Change password</button>
        </form>
    <?php endif; ?>

    <form method="post" action="/settings" class="bg-white border border-danger rounded p-4 mb-4" autocomplete="off"
          onsubmit="return confirm('Delete the account? This can not be undone.');">
        <input type="hidden" name="act" value="account_delete">
        <input type="hidden" name="csrf" value="<?= $h($pageData['csrf']) ?>">

        <h3 class="h6 text-danger mb-3">Delete account</h3>

        <?php if ($pageData['is_admin']): ?>
            <p class="mb-0 text-muted">An administrator account can not be deleted here.</p>
        <?php else: ?>
            <p class="text-muted">Your name, email and avatar are removed and you can not log in again.
                Your posts and comments stay on the site and are shown as written by "Deleted user".</p>

            <?php if (!$pageData['has_google']): ?>
                <div class="form-group">
                    <label for="delete_password">Your password</label>
                    <input type="password" id="delete_password" name="current_password" class="form-control" autocomplete="current-password" required>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="confirm_text">Type DELETE to confirm</label>
                <input type="text" id="confirm_text" name="confirm_text" class="form-control" autocomplete="off" required>
            </div>

            <button type="submit" class="btn btn-danger">Delete my account</button>
        <?php endif; ?>
    </form>

</div>
