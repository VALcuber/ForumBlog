<?php
/** @used-by Router */
class SettingsController extends Controller {

    private $pageTpl = '/templates/settings.tpl';

    public function __construct() {
        parent::__construct();
        $this->model = new SettingsModel();
        $this->view = new View();
    }

    public function index() {
        global $env;

        $this->controller();

        if (empty($env['id'])) { // guests have no settings
            header('Location: /');
            exit;
        }

        $userId = (int)$env['id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            switch ($env['act']) {
                case 'settings_save':
                    $this->save_settings($userId);   // answers and stops
                    break;
                case 'password_change':
                    $this->change_password($userId); // answers and stops
                    break;
                case 'account_delete':
                    $this->delete_account($userId);  // answers and stops
                    break;
            }
        }

        // A message left by the previous request (shown once)
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->pageData['title'] = 'Settings';
        $this->pageData['settings'] = $this->model->get_user_settings($userId);
        $this->pageData['timezones'] = DateTimeZone::listIdentifiers();
        $this->pageData['comments_options'] = [5, 10, 20, 50];
        $this->pageData['has_google'] = $this->model->user_has_google($userId);
        $this->pageData['is_admin'] = (($env['status'] ?? '') === 'admin');
        $this->pageData['flash'] = $flash;

        $this->view->render($this->pageTpl, $this->pageData);
    }

    /** Theme (also from the quick settings window, AJAX), time zone, comments per page. */
    private function save_settings($userId) {
        $ajax = !empty($_POST['ajax']);

        if (!$this->csrf_check($_POST['csrf'] ?? '')) {
            $this->respond($ajax, false, 'The page is out of date. Reload it and try again.');
        }

        $values = [];

        if (isset($_POST['theme'])) {
            $values['theme'] = (string)$_POST['theme'];
        }
        if (isset($_POST['timezone'])) {
            $values['timezone'] = (string)$_POST['timezone'];
        }
        if (isset($_POST['comments_per_page'])) {
            $values['comments_per_page'] = (int)$_POST['comments_per_page'];
        }

        if (!$values) {
            $this->respond($ajax, false, 'Nothing to save.');
        }

        foreach ($values as $field => $value) {
            if (!$this->model->save_user_setting($userId, $field, $value)) {
                $this->respond($ajax, false, 'Could not save the settings.');
            }
        }

        $this->respond($ajax, true, 'Settings saved.');
    }

    private function change_password($userId) {
        if (!$this->csrf_check($_POST['csrf'] ?? '')) {
            $this->respond(false, false, 'The page is out of date. Reload it and try again.');
        }

        if ($this->model->user_has_google($userId)) {
            $this->respond(false, false, 'This account signs in with Google, there is no password to change.');
        }

        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if (!$this->model->verify_user_password($userId, $current)) {
            $this->respond(false, false, 'The current password is wrong.');
        }
        if (strlen($new) < 8) {
            $this->respond(false, false, 'The new password must be at least 8 characters long.');
        }
        if (strlen($new) > 72) { // bcrypt ignores everything after 72 bytes
            $this->respond(false, false, 'The new password must be at most 72 characters long.');
        }
        if ($new !== $confirm) {
            $this->respond(false, false, 'The new passwords do not match.');
        }
        if ($new === $current) {
            $this->respond(false, false, 'The new password must differ from the current one.');
        }
        if (!$this->model->set_user_password($userId, $new)) {
            $this->respond(false, false, 'Could not change the password.');
        }

        session_regenerate_id(true); // the password changed: the session gets a new id
        $this->respond(false, true, 'The password was changed.');
    }

    private function delete_account($userId) {
        global $env;

        if (!$this->csrf_check($_POST['csrf'] ?? '')) {
            $this->respond(false, false, 'The page is out of date. Reload it and try again.');
        }

        if (($env['status'] ?? '') === 'admin') { // so that the site is never left without an administrator
            $this->respond(false, false, 'An administrator account can not be deleted here.');
        }

        if (($_POST['confirm_text'] ?? '') !== 'DELETE') {
            $this->respond(false, false, 'Type DELETE to confirm.');
        }

        // Google accounts have no password the user knows: for them the typed word is the confirmation
        if (!$this->model->user_has_google($userId)
            && !$this->model->verify_user_password($userId, (string)($_POST['current_password'] ?? ''))) {
            $this->respond(false, false, 'The password is wrong.');
        }

        if (!$this->model->anonymize_user($userId)) {
            $this->respond(false, false, 'Could not delete the account.');
        }

        $this->logout_user();
        header('Location: /');
        exit;
    }

    /** JSON for AJAX, otherwise a message for the next page view and a redirect. Always stops the script. */
    private function respond($ajax, $ok, $message) {
        if ($ajax) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['ok' => (bool)$ok, 'message' => $message]);
            exit;
        }

        $_SESSION['flash'] = ['type' => $ok ? 'success' : 'danger', 'text' => $message];
        header('Location: /settings');
        exit;
    }
}
