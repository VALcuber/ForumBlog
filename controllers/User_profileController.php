<?php
/** @used-by Router */
class User_profileController extends Controller {

    private $pageTpl = '/templates/user_profile.tpl';

    public function __construct() {
        parent::__construct();
        $this->model = new User_profileModel();
        $this->view = new View();
    }

    public function index() {
        global $env;

        $this->controller();

        if (($_POST['act'] ?? '') === 'Set theme') {
            $this->save_theme();
        }

        $profile = $this->model->get_user_by_nickname($env['route-2'] ?? '');

        if (!$profile) {
            throw new Exception("Page", 404);
        }

        $me = $this->current_user();
        $isOwner = $me && $me['id'] == $profile['id'];

        if ($isOwner && isset($_FILES['image'])) {
            $this->image_upload();
        }

        $logo = $this->model->check_logo($profile['id']);

        if (empty($_SESSION['friend_token'])) {
            $_SESSION['friend_token'] = bin2hex(random_bytes(16));
        }
        $token = $_SESSION['friend_token'];

        if ($me && isset($_POST['friend_action']) && hash_equals($token, (string)($_POST['token'] ?? ''))) {
            $this->friend_action($me['id'], $profile['id'], $isOwner);
        }

        if ($me && isset($_POST['message_action']) && hash_equals($token, (string)($_POST['token'] ?? ''))) {
            $this->message_action($me['id'], $profile['id'], $isOwner);
        }

        $this->notifications($isOwner,$me,$profile,$token);

        if (($_GET['ajax'] ?? '') === 'get_inbox') {
            $this->inbox_json($isOwner);
        }

        $this->pageData['is_owner'] = $isOwner;
        $this->pageData['profile_nickname'] = htmlspecialchars($profile['nickname']);
        $this->pageData['profile_avatar'] = $logo['logo'] == 'none' ? '' : '<img class="rounded-circle header__profile" src="' . $logo['logo'] . '">';

        $this->pageData['script_profile'] = '<script src="../assets/js/profile.js"></script><script src="../assets/js/dark_theme.js"></script>';
        $this->pageData['user_forum_posts'] = $this->user_forum_posts($profile['id']);
        $this->pageData['user_blog_posts'] = $this->user_blog_posts($profile['id']);
        $this->pageData['user_settings'] = $isOwner ? $this->user_settings() : '';

        $this->view->render($this->pageTpl, $this->pageData);
    }

    /**
     * Saves the theme chosen in the profile (AJAX). Works only for a logged-in user.
     */
    private function save_theme() {
        global $env;

        header('Content-Type: application/json; charset=utf-8');

        $theme = $_POST['theme'] ?? '';

        if (empty($env['id']) || !in_array($theme, ['dark', 'light'], true)) {
            http_response_code(400);
            echo json_encode(['ok' => false]);
            exit;
        }

        $saved = $this->model->set_user_theme((int)$env['id'], $theme);

        echo json_encode(['ok' => (bool)$saved, 'theme' => $theme]);
        exit;
    }

    private function image_upload(){

        $id = $this->current_user();
        // Checking for sending file
        if(isset($_FILES['image'])){
            $errors = array();
            $file_name = $_FILES['image']['name'];
            $file_size =$_FILES['image']['size'];
            $file_tmp =$_FILES['image']['tmp_name'];
            //$file_type=$_FILES['image']['type'];
            $file_ext=pathinfo($file_name, PATHINFO_EXTENSION);
            $extensions= array("jpeg","jpg","png");

            // Checking the file extension
            if(!in_array($file_ext,$extensions)){
                $errors[]="Extension not allowed, please choose a JPEG or PNG file.";
            }

            // Check the file size (maximum 2MB)
            if($file_size > 2097152){
                $errors[]='File size must be less than 2 MB';
            }

            // If there are no errors, move the file to the desired directory
            if(empty($errors)==true){
                move_uploaded_file($file_tmp,__DIR__ ."/../assets/uploads/".$file_name);
                $this->model->user_profile_logo($file_name, $id['id']);
                return;
            } else {
                print_r($errors);
                return;
            }
        }

    }

    private function user_forum_posts($userId){

        $result_forum_HTML = '';

        $user_posts_array = $this->model->user_forum_posts($userId);

        $count_user_posts = count($user_posts_array);

        for ($i = 0; $i < $count_user_posts; $i++) {
            $user_posts_category_from_bd = $user_posts_array[$i]['Category'];
            $user_posts_description_from_bd = $user_posts_array[$i]['Description'];
            $user_posts_part_from_bd = $user_posts_array[$i]['Part'];

            $user_posts = <<<"EOT"
<a href="/$user_posts_part_from_bd/$user_posts_category_from_bd/$user_posts_description_from_bd">$user_posts_description_from_bd</a>
EOT;
            $result_forum_HTML .= $user_posts;
        }
        return $result_forum_HTML;
    }

    private function user_blog_posts($userId){

        $result_blog_HTML = '';

        $user_posts_array = $this->model->user_blog_posts($userId);

        $count_user_posts = count($user_posts_array);

        for ($i = 0; $i < $count_user_posts; $i++) {
            $user_posts_category_from_bd = $user_posts_array[$i]['Category'];
            $user_posts_description_from_bd = $user_posts_array[$i]['Description'];
            $user_posts_part_from_bd = $user_posts_array[$i]['Part'];

            $user_posts = <<<"EOT"
<a href="/$user_posts_part_from_bd/$user_posts_category_from_bd/$user_posts_description_from_bd">$user_posts_description_from_bd</a>
EOT;
            $result_blog_HTML .= $user_posts;
        }

        return $result_blog_HTML;
    }

    public function unread_inbox(){
        global $env;

        $users_inbox = $this->model->users_inbox($env['id']);
        $senders[] = '';

        if ($users_inbox != NULL){
            foreach ($users_inbox as $value) {
                $id = ($value['sender_id'] == $env['id']) ? $value['receiver_id'] : $value['sender_id'];
                $nickname = htmlspecialchars($value['nickname']);

                $user_posts = <<<"EOT"
        <div class="card" style="width: 500px; height: 250px; overflow-y: auto;">
          <div class="card-header text-center">Messages</div>
          <ul class="list-group list-group-flush">
            <li class="list-group-item" data-user-id="$id" data-user="$nickname" style="cursor:pointer">$nickname</li>
          </ul>
          <div class="card-footer text-center">
            <a href="/user_profile/messages" class="btn btn-sm btn-primary">All messages</a>
          </div>
        </div>
EOT;
                $senders[] = $user_posts;
            }
            return implode("\n", $senders);
        }
        else{
            return $user_posts = <<<"EOT"
        <div class="card" style="width: 500px; height: 205px; overflow-y: auto;">
          <ul class="list-group list-group-flush">
            <li class="d-flex list-group-item justify-content-center">Please</li>
            <li class="d-flex list-group-item justify-content-center">start</li>
            <li class="d-flex list-group-item justify-content-center">conversation</li>
          </ul>
          <div class="card-footer text-center">
            <a href="/user_profile/messages" class="btn btn-sm btn-primary">All messages</a>
          </div>
        </div>
EOT;
        }
    }

    public function no_friends(){
        global $env;

        $friends_inbox = $this->model->users_friends($env['id']);
        $friends[] = '';

        if ($friends_inbox != NULL){
            foreach ($friends_inbox as $value) {
                $id = ($value['friend1_id'] == $env['id']) ? $value['friend2_id'] : $value['friend1_id'];
                $nickname = htmlspecialchars($value['nickname']);

                $user_posts = <<<"EOT"
        <div class="card" style="width: 500px; max-height: 250px; overflow-y: auto;">
          <div class="card-header text-center">Friends</div>
          <ul class="list-group list-group-flush">
            <li class="list-group-item" data-user-id="$id" data-user="$nickname" style="cursor:pointer">$nickname</li>
          </ul>
          <div class="card-footer text-center">
            <a href="/user_profile/friends" class="btn btn-sm btn-primary">All friends</a>
          </div>
        </div>
EOT;
                $friends[] = $user_posts;
            }
            return $this->pageData['friends'] = implode("\n", $friends);
        }
        else{
            return $user_posts = <<<"EOT"
        <div class="card" style="width: 500px; height: 205px; overflow-y: auto;">
          <ul class="list-group list-group-flush">
            <li class="d-flex list-group-item justify-content-center">Please</li>
            <li class="d-flex list-group-item justify-content-center">make</li>
            <li class="d-flex list-group-item justify-content-center">friends</li>
          </ul>
          <div class="card-footer text-center">
            <a href="/user_profile/friends" class="btn btn-sm btn-primary">All friends</a>
          </div>
        </div>
EOT;
        }
    }

    public function user_settings(){
        // Same card as MESSAGES and FRIENDS. The buttons are handled by assets/js/settings.js
        return <<<'EOT'
        <div class="card" style="width: 500px; overflow-y: auto;">
          <div class="card-header text-center">Settings</div>
          <ul class="list-group list-group-flush">
            <li class="list-group-item">
              <div class="small mb-1">Theme</div>
              <div class="btn-group btn-group-sm d-flex" role="group" aria-label="Theme">
                <button type="button" class="btn btn-outline-secondary js-theme-btn" data-theme="dark">Dark</button>
                <button type="button" class="btn btn-outline-secondary js-theme-btn" data-theme="light">Light</button>
                <button type="button" class="btn btn-outline-secondary js-theme-btn" data-theme="auto">Auto</button>
              </div>
              <div class="small text-muted mt-1 js-settings-status" aria-live="polite"></div>
            </li>
          </ul>
          <div class="card-footer text-center">
            <a href="/settings" class="btn btn-sm btn-primary">All settings</a>
          </div>
        </div>
EOT;
    }

    private function friend_action($myId, $profileId, $isOwner) {
        $action = $_POST['friend_action'];
        $fromId = (int)($_POST['from_id'] ?? 0);

        if ($isOwner && ($action === 'accept' || $action === 'decline')) {
            $deleted = $this->model->delete_request($fromId, $myId);

            if ($deleted && $action === 'accept' && !$this->model->are_friends($myId, $fromId)) {
                $this->model->add_friend($fromId, $myId);
            }
        } elseif (!$isOwner && $action === 'send'
            && !$this->model->are_friends($myId, $profileId)
            && !$this->model->request_exists($profileId, $myId)) {
            $this->model->send_request($myId, $profileId);
        }

        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }

    private function friend_form($token, $action, $label, $fromId = 0) {
        return '<div class="card" style="width: 260px; height: auto; overflow-y: auto;">'
            .'<form method="post" class="text-center" action="" style="display:inline">'
            . '<input type="hidden" name="token" value="' . $token . '">'
            . '<input type="hidden" name="from_id" value="' . (int)$fromId . '">'
            . '<button type="submit" class="btn btn-sm btn-primary m-1" name="friend_action" value="' . $action . '">' . $label . '</button></form></div>';
    }

    private function friend_button($me, $profileId, $token) {
        if (!$me) {
            return '<div class="card" style="width: 260px; height: auto; overflow-y: auto;">'
                .'<p class="text-center">Log In to become friends</p></div>';
        }
        if ($this->model->are_friends($me['id'], $profileId)) {
            return '<div class="card" style="width: 260px; height: auto; overflow-y: auto;">'
                .'<p class="text-center">You are already friends</p></div>';
        }
        if ($this->model->request_exists($me['id'], $profileId)) {
            return '<div class="card" style="width: 260px; height: auto; overflow-y: auto;">'
                .'<p class="text-center">Request send</p></div>';
        }
        if ($this->model->request_exists($profileId, $me['id'])) {
            return '<div class="card" style="width: 260px; height: auto; overflow-y: auto;">'
            .'<p class="text-center">Check profile for accept friend request.</p></div>';
        }
        return $this->friend_form($token, 'send', 'Add friend');
    }

    private function inbox_json($isOwner) {
        if (ob_get_length()) ob_clean();
        header('Content-Type: application/json');

        if (!$isOwner) {
            echo json_encode(['status' => 'error']);
            exit;
        }

        echo json_encode([
            'status' => 'success',
            'html' => $this->pageData['user_messages_unread_inbox']
        ]);
        exit;
    }

    private function message_action($myId, $profileId, $isOwner) {
        $action = $_POST['message_action'];
        $fromId = (int)($_POST['from_id'] ?? 0);
        $location = $_SERVER['REQUEST_URI'];

        if ($isOwner && ($action === 'accept' || $action === 'decline')) {
            $deleted = $this->model->delete_message_request($fromId, $myId);

            if ($deleted && $action === 'accept') {
                if (!$this->model->has_conversation($myId, $fromId)) {
                    $this->model->start_conversation($myId, $fromId);
                }
                $location = '/user_profile/messages?chat=' . $fromId;
            }
        } elseif (!$isOwner && $action === 'send'
            && !$this->model->has_conversation($myId, $profileId)
            && !$this->model->message_request_exists($profileId, $myId)) {
            $this->model->send_message_request($myId, $profileId);
        }

        header('Location: ' . $location);
        exit;
    }

    private function message_form($token, $action, $label, $fromId = 0) {
        return '<div class="card" style="width: 260px; height: auto; overflow-y: auto;">'
            .'<form method="post" class="text-center" action="" style="display:inline">'
            . '<input type="hidden" name="token" value="' . $token . '">'
            . '<input type="hidden" name="from_id" value="' . (int)$fromId . '">'
            . '<button type="submit" class="btn btn-sm btn-primary m-1" name="message_action" value="' . $action . '">' . $label . '</button></form></div>';
    }

    private function message_button($me, $profileId, $token) {
        $card = '<div class="card" style="width: 260px;"><p class="text-center">';

        if (!$me) {
            return $card . 'Log in to send messages</p></div>';
        }
        if ($this->model->has_conversation($me['id'], $profileId)) {
            return '<div class="card text-center" style="width: 260px;"><a href="/user_profile/messages?chat=' . (int)$profileId . '" class="btn btn-sm btn-primary m-1">Send message request</a></div>';
        }
        if ($this->model->message_request_exists($me['id'], $profileId)) {
            return $card . 'Request sent</p></div>';
        }
        if ($this->model->message_request_exists($profileId, $me['id'])) {
            return $card . 'Check your profile to accept the request.</p></div>';
        }
        return '<div class="card text-center" style="width: 260px;">' . $this->message_form($token, 'send', 'Write message') . '</div>';
    }

    private function message_requests_card($requests, $token) {
        $items = '';

        foreach ($requests as $r) {
            $items .= '<li class="list-group-item d-flex justify-content-between align-items-center">'
                . '<a href="/user_profile/' . rawurlencode($r['nickname']) . '">' . htmlspecialchars($r['nickname']) . '</a>'
                . '<div class="d-flex gap-1">'
                . $this->message_form($token, 'accept', 'Accept', $r['id'])
                . $this->message_form($token, 'decline', 'Decline', $r['id'])
                . '</div></li>';
        }

        return '<div class="card" style="width: 500px; max-height: 250px; overflow-y: auto;">'
            . '<div class="card-header text-center">Message requests</div>'
            . '<ul class="list-group list-group-flush">' . $items . '</ul></div>';
    }

    private function requests_card($requests, $token) {
        $items = '';

        foreach ($requests as $r) {
            $nickname = htmlspecialchars($r['nickname']);
            $items .= '<li class="list-group-item d-flex justify-content-between align-items-center">'
                . '<a href="/user_profile/' . rawurlencode($r['nickname']) . '">' . $nickname . '</a>'
                . '<div class="d-flex gap-1">'
                . $this->friend_form($token, 'accept', 'Accept', $r['id'])
                . $this->friend_form($token, 'decline', 'Decline', $r['id'])
                . '</div></li>';
        }

        return '<div class="card" style="width: 500px; max-height: 250px; overflow-y: auto;">'
            . '<div class="card-header text-center">New requests</div>'
            . '<ul class="list-group list-group-flush">' . $items . '</ul>'
            . '<div class="card-footer text-center">'
            . '<a href="/user_profile/friends" class="btn btn-sm btn-primary">All friends</a>'
            . '</div></div>';
    }

    private function notifications($isOwner,$me,$profile,$token){

        $this->pageData['friend-notification'] = $this->pageData['message-notification'] = $this->pageData['group-notification'] = '';

        if ($isOwner) {
            $all = $this->model->incoming_requests($me['id']);

            $requests = array_filter($all, function ($r) { return $r['type'] === 'friend'; });
            $friend_requests_count = count($requests);

            $requests2 = array_filter($all, function ($r) { return $r['type'] === 'message'; });
            $message_requests_count = count($requests2);

            $this->pageData['user_friends_no_friends'] = $requests
                ? $this->requests_card($requests, $token)
                : $this->no_friends();

            $this->pageData['user_messages_unread_inbox'] = $requests2
                ? $this->message_requests_card($requests2, $token)
                : $this->unread_inbox();
        } else {
            $this->pageData['user_friends_no_friends'] = $this->friend_button($me, $profile['id'], $token);
            $this->pageData['user_messages_unread_inbox'] = $this->message_button($me, $profile['id'], $token);
        }

        /** Friends button notification */

        if (!empty($friend_requests_count)){
            $this->pageData['friend-notification'] = <<<"EOT"
                <sup class="badge rounded-pill bg-danger" style="font-size:0.6rem; top:-1.2em;">$friend_requests_count</sup>
EOT;
        }

        /** Friends button notification */

        if (!empty($message_requests_count)){
            $this->pageData['message-notification'] = <<<"EOT"
                <sup class="badge rounded-pill bg-danger" style="font-size:0.6rem; top:-1.2em;">$message_requests_count</sup>
EOT;
        }

        /** Group notofocation */

        if (!empty($all)){ // Add message count
            $this->pageData['group-notification'] = <<<"EOT"
                <span class="translate-middle p-1 bg-danger border border-light rounded-circle ms-2"></span>
EOT;
        }

    }

}