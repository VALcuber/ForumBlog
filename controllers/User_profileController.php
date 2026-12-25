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

        $this->controller();

        if (($_POST['act'] ?? '') === 'Set theme') {
            $this->save_theme(); // answers with JSON and stops
        }

        if(isset($_FILES['image'])){
            $id = $this->current_user();
            $this->image_upload();
            $logo = $this->model->check_logo($id['id']);
            $this->setLogo($logo);
        }

        $this->pageData['script_profile'] = '<script src="../assets/js/profile.js"></script><script src="../assets/js/dark_theme.js"></script>';
        $this->pageData['user_forum_posts'] = $this->user_forum_posts();
        $this->pageData['user_blog_posts'] = $this->user_blog_posts();
        $this->pageData['user_messages_unread_inbox'] = $this->unread_inbox();
        $this->pageData['user_friends_no_friends'] = $this->no_friends();
        $this->pageData['user_settings'] = $this->user_settings();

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

    private function user_forum_posts(){

        $id = $this->current_user();

        $result_forum_HTML = '';

        $user_posts_array = $this->model->user_forum_posts($id['id']);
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

    private function user_blog_posts(){

        $id = $this->current_user();

        $result_blog_HTML = '';

        $user_posts_array = $this->model->user_blog_posts($id['id']);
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
            $this->pageData['senders'] = implode("\n", $senders);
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

}