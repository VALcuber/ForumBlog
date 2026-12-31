<?php

class Controller{

    public $model;
    public $view;
    public $env;
    protected $pageData = array();
    protected $logo;
    private $current_user_cache = false; // false = not loaded yet in this request
    private $user_settings_cache = null; // settings of the logged-in user, loaded in controller()

    public function __construct() {
        $this->view = new View();
        $this->model = new Model();
    }

    protected function controller(){
        global $env;

        $signin_modal_winwow = '';

        $env['active'] = 'active'; // Need for working blue background on active links
        $this->pageData["slash"] = null; // Need for linking files on different pages
        $this->pageData['theme'] = 'dark'; // Default theme; a logged-in user gets the saved one below

        if(($env['act'] == 'Log In') && ($_POST['email'] != '') && ($_POST['password'] != '')){

            $user_data = $this->model->checkUser();

            // checkUser() returns an array without 'id' when the email/password pair is wrong
            if (!empty($user_data['id'])) {
                $this->login_user($user_data['id']);
            }

            header('Location: /');
            exit; // Prevent form resubmission
        } //Check login info

        $data_users = $this->current_user(); // array of the logged-in user or null

        if($data_users !== null){

            $env['id'] = $data_users['id'];
            $this->user_settings_cache = $this->model->get_user_settings($env['id']);
            $this->pageData['theme'] = $this->user_settings_cache['theme'];
            $this->pageData['csrf'] = $this->csrf_token(); // for the settings forms and the quick settings window
            $this->pageData['nickname'] = $env['user_nickname'] = $data_users['nickname'];
            $env['status'] = $data_users['status'];
            $user_logo = $this->model->check_logo($data_users['id']);

            if (($_GET['ajax'] ?? '') === 'notifications') {
                header('Content-Type: application/json');
                echo json_encode($this->model->notification_counts($data_users['id']));
                exit;
            }

            $this->notifications($data_users['id']);

            if ($user_logo['logo'] == 'none') {
                $Fn = str_split($data_users['first_name']);
                $Ln = str_split($data_users['last_name']);
                $this->pageData['id_state'] = 'login';
                $result_Fn_Ln_arr = $Fn['0'] . $Ln['0'];

            } else {
                $result_Fn_Ln_arr = '<img class="toggle-btns header__profile text-center d-none d-sm-block rounded-circle" src="' . $user_logo['logo'] . '">';
                $this->pageData['id_state'] = 'login';
            }

            $user_menu_winwow = 'user-menu';
            $this->pageData['user_menu_window'] = $user_menu_winwow;

            if ($data_users['status'] == 'admin') {
                // Manage hidden class through cookie
                if (isset($_COOKIE['admin_panel']) && $_COOKIE['admin_panel'] == '0') {
                    $this->pageData['admin_panel_hidden'] = 'hidden';
                }
                else {
                    $this->pageData['admin_panel_hidden'] = '';
                }
                $adminPanel = $this->admin_panel();
                $admin_panel_switch = $this->admin_panel_switch();
            }
            else {
                $adminPanel = '';
                $admin_panel_switch = null;
            }
        } //Logged-in user
        else{
            $this->pageData['user_menu_window'] = '';
            $this->pageData['id_state'] = 'no_login';
            $result_Fn_Ln_arr = 'Log in';
            $adminPanel = '';
            $admin_panel_switch = '';
            $user_data['status'] = 'user';
            $user_data['user_id'] = '';
            $signin_modal_winwow = 'data-toggle="modal" data-target="#signinModal"';
            $this->pageData['page'] = $this->echo_form_signin();
        } // If user unauthorised

        if (isset($env['route1']) && $env['route1'] == '') {
            $active = 'active';
        } //For blue button when you are on its page
        else{
            $active = '';
        } // For transparent background on links

        if($env['act'] == 'Exit'){
            $this->logout_user();
            header('Location: /');
            exit;
        }

        if($env['act']=='Register'){
            $this->model->SingIn();
            // Use PRG pattern - redirect after POST
            header("Location: /?success=registered");
            exit; // Prevent form resubmission
        }

        if(isset($env['route1']) && $env['route1'] != 'manage_users'){
            $this->pageData['topmenu'] = $this->echo_topmenu();
        } // For displaying top menu

        $excludedPages = ['news', 'description', 'help'];

        if(($env['route2'] != '') && (
                ($env['route1'] == 'blog' || $env['route1'] == 'forum') &&
                (empty($env['route3'])) )
        ) {
            $this->pageData['script_category'] = '<script src="/assets/js/category.js"></script>';
        }  //For categories on blog and forum pages
        elseif($env['route1'] != '' && !in_array($env['route1'], $excludedPages) && $env['route2'] == ''){
            $this->pageData['script_category'] = '<script src="/assets/js/category.js"></script>';
        }
        else{
            $this->pageData['script_category'] = '';
        }

        if($env['route1'] != 'user_profile'){
            $this->pageData['script_profile'] = '';
        }  //For script on profile page

        if($env['route2'] == 'messages') {
            $this->pageData['script_conversation'] = '<script src="../assets/js/conversation.js"></script>';
            $this->pageData['script_profile'] = '';
        }
        elseif($env['route2'] == 'friends'){
            $this->pageData['script_conversation'] = '<script src="../assets/js/friends.js"></script>';
            $this->pageData['script_profile'] = '';
        }
        else
            $this->pageData['script_conversation'] = '';

        if($env['route3'] != ''){
            $this->pageData['script_page_all'] = '<script src="../assets/js/page_all.js"></script>';
        }
        else
            $this->pageData['script_page_all'] = '';

        if($env['route1'] != ''){
            $this->pageData['script_page_pagination'] = '<script src="../assets/js/page_pagination.js"></script>';
        }
        else
            $this->pageData['script_page_pagination'] = '';

        $settings = $this->model->getSettings();
        $settings_array = [];

        foreach($settings as $row) {
            $settings_array[$row['name']] = $row['value'];
            $env['settings_array'] = $settings_array;
        } // Get settings from DB

        // Forbidden category names, used by the client-side check in the "add content" form
        $this->pageData['category_blacklist'] = Model::parseCategoryBlacklist($settings_array['category_blacklist'] ?? '');

        if(!empty($env['route2']) && !empty($env['route3']) && !empty($env['route4'])) {
            if (!empty($env['route2']) && empty($env['route3'])) {
                $this->pageData['tree'] = '<a href="/' . $env['route1'] .'">/' . $env['route1'] .'</a>';
            }
            elseif (!empty($env['route3']) && empty($env['route4'])) {
                $this->pageData['tree'] = '<a href="/' . $env['route1'] . '/' . $env['route2'] . '">/' . $env['route1'] . '/' . $env['route2'] . '</a>';
            }
            elseif (!empty($env['route4'])) {
                $this->pageData['tree'] = '<a href="/' . $env['route1'] . '/' . $env['route2'] . '/' . $env['route3'] .'">/' . $env['route1'] . '/' . $env['route2'] . '/' . $env['route3'] .'</a>';
            }
        }
        else{
            $this->pageData['tree'] = '';
        }

        $this->pageData['title'] = "Forum-blog";
        /** @noinspection PhpUndefinedVariableInspection */
        $this->pageData['panel'] = $adminPanel;
        $this->pageData['admin_panel_switch'] = $admin_panel_switch;
        /** @noinspection PhpUndefinedVariableInspection */
        $this->pageData['check'] = $result_Fn_Ln_arr;
        $this->pageData['signin_modal_winwow'] = $signin_modal_winwow;
        $this->pageData['active'] = $active;
        $this->pageData['burger'] = $this->echo_burger();
        $this->pageData['publick_admin_email'] = $settings_array;

    }

    private function admin_panel(){
        $admin_panel_hidden = $this->pageData['admin_panel_hidden'];
        return $adminPanel =
            '<div id="adminPanel" class="admin_navbar admin-panel '.$admin_panel_hidden.'">
                
                  <div class="admin_dropdown">
                  
                    <button class="dropbtn"> Admin Panel
                    
                      <i class="fa fa-caret-down"></i>
                      
                    </button>
                    
                    <div class="dropdown-content">
                    
                      <a href="/admin">Dashboard</a>
                      
                      <a href="/admin/users">Users</a>
                      
                      <a href="/admin/content">Content</a>
                      
                      <a href="/admin/settings">Settings</a>
                      
                      <a href="/admin/reports">Reports</a>
                      
                    </div>
                    
                  </div>
                  
                  <div class="admin_dropdown">
                  
                    <button class="dropbtn"> Quick Actions
                    
                      <i class="fa fa-caret-down"></i>
                      
                    </button>
                    
                    <div class="dropdown-content">
                    
                      <a href="/AddNews">Add News</a>
                      
                      <a href="/manage_users">Manage Users</a>
                      
                    </div>
                    
                  </div>
                  
                </div>';
    }

    private function echo_topmenu(){
        global $env;

        $result_html_category = "";

        $topics = $this->model->gettopic();

        if (count($topics) > 0) {

            foreach ($topics as $cat) {

                $route_title = $cat['table_name'];
                $category = $cat['Category'];
                $subcategory = $cat['Subcategory'];

                if (isset($env['route1'], $env['route2'], $env['route3']) && $env['route1'] == $route_title && $env['route2'] == $category && $env['route3'] == $subcategory) {
                    $activist = 'active';
                } // Need for displaying blue button on active page
                else{
                    $activist = '';
                }

                if($route_title == 'blog'){
                    $categories = $category. '_blog';
                } // Need for displaying correct links
                else{
                    $categories = $category. '_forum';
                }

                $html_category = <<<"EOT"
                        <li class="nav-item">
                            <a href="/$route_title/$category/$subcategory" class="nav-link $activist categories__link text-nowrap">$categories</a>
                        </li>
EOT;
                $result_html_category .= $html_category;
            }

            if (isset($env['route1']) && $env['route1'] == 'all') {
                $active = 'active';
            }
            else{
                $active = '';
            }

            $buttonall = '<li class="nav-item">
                                  <a href="/all" class="nav-link ' . $active . ' categories__link text-nowrap">All</a>
                              </li>
                          </ul>

                      </nav>

                  </div>';

            return $result_html_category . $buttonall;
        }

        return '';
    }

    private function echo_burger(){
        global $env;

        $resulthtmlburger = ""; // Need for correct work links

        if (isset($env['route1']) && $env['route1'] == 'all') {
            $active = 'active';
        }
        else{
            $active = '';
        }

        $buttonall = '<li class="navbar-item p-2">
                    <a href="/all" class="nav-link categories__link '.$active.' text-nowrap">All</a>
                </li>';

        $category_from_bd = $this->model->getburger();

        $arrSize = count($category_from_bd);

        for($i = 0; $i < $arrSize; $i++){

            $category = $category_from_bd[$i]['Category'];
            $structure = $category_from_bd[$i]['structure'];

            if(isset($env['route2'])) {
                if(isset($env['route1']) && $env['route1'] == $structure && $env['route2'] == $category) {
                    $activist = 'active';
                }
                else{
                    $activist = '';
                }
            }
            else{
                $activist = '';
            }

            if($structure == 'blog'){
                $categories = $category. '_blog';
            }
            else{
                $categories = $category. '_forum';
            }

            $htmlburger = <<<"EOT"
				<li class= "navbar-item p-2">
				    <a href="/$structure/$category" class="nav-link $activist categories__link text-nowrap">$categories</a>
				</li>
EOT;
            $resulthtmlburger =  $resulthtmlburger.$htmlburger;
        }
        $resulthtmlburger = $resulthtmlburger.$buttonall;

        return $resulthtmlburger;
    }

    private function echo_form_signin(){

        return $form_signin = <<<"EOT"
          <h1>This is user page</h1>
          <div class="d-flex justify-content-between">
          <form method="post">

            <button type="button" class="btn btn-secondary">Registration</button>

            <input type="submit" class="btn btn-primary" name="act" value="Login"/>
          </form>

          </div>
EOT;
    }

    // ---- Authorization on PHP sessions -------------------------------------

    /**
     * Logs the user in: gives the session a new id (protection against session fixation)
     * and remembers only the user id. Call it after the password / Google check succeeded.
     */
    protected function login_user($user_id) {
        $user_id = (int)$user_id;

        if ($user_id <= 0) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = $user_id;
        $this->current_user_cache = false;

        return true;
    }

    /**
     * Logs the user out: clears the session data, the cookie and the session on the server.
     */
    protected function logout_user() {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        session_destroy();
        $this->current_user_cache = false;
    }

    /**
     * The logged-in user (fresh data from the DB, once per request) or null for a guest.
     * Keys: id, first_name, last_name, nickname, status, logo.
     */
    protected function current_user() {
        if ($this->current_user_cache !== false) {
            return $this->current_user_cache;
        }

        $this->current_user_cache = null;

        if (!empty($_SESSION['user_id'])) {
            $user = $this->model->get_user_by_id($_SESSION['user_id']);

            if ($user) {
                $this->current_user_cache = $user;
            } else {
                // The user was deleted while the session was alive
                $this->logout_user();
            }
        }

        return $this->current_user_cache;
    }

    /**
     * @deprecated Old name from the cookie/file scheme. Use current_user().
     */
    protected function get_decrypted_post_data() {
        return $this->current_user();
    }

    // ---- Settings of the user, CSRF -----------------------------------------------

    /** Settings of the logged-in user (defaults for a guest). */
    protected function user_settings_data() {
        if ($this->user_settings_cache === null) {
            $this->user_settings_cache = ['theme' => 'dark', 'timezone' => 'UTC', 'comments_per_page' => 5];
        }

        return $this->user_settings_cache;
    }

    /** How many comments are shown on one page (5 by default). */
    protected function comments_per_page() {
        $settings = $this->user_settings_data();
        return (int)$settings['comments_per_page'];
    }

    /**
     * Shows a date from the database in the time zone chosen by the user.
     * The date is read in the PHP time zone of the server (date_default_timezone_get()).
     */
    protected function user_date($datetime, $format = 'Y-m-d H:i') {
        $settings = $this->user_settings_data();

        try {
            $date = new DateTime($datetime, new DateTimeZone(date_default_timezone_get()));
            $date->setTimezone(new DateTimeZone($settings['timezone']));
            return $date->format($format);
        } catch (Exception $e) {
            return (string)$datetime;
        }
    }

    /** One random token per session: forms that change data send it back and csrf_check() compares it. */
    protected function csrf_token() {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf'];
    }

    protected function csrf_check($token) {
        return !empty($_SESSION['csrf']) && is_string($token) && hash_equals($_SESSION['csrf'], $token);
    }

    // -------------------------------------------------------------------------

    protected function translit($translit) {

        $translit = strip_tags($translit); // Deleting HTML-tegs
        $translit = str_replace(array("\n", "\r"), " ", $translit); // remove carriage return
        $translit = preg_replace("/\s+/", ' ', $translit); // remove duplicate spaces
        $translit = trim($translit); // remove spaces at the beginning and end of the line

        // Check if text contains Cyrillic characters
        $has_cyrillic = preg_match('/[а-яё]/ui', $translit);

        if ($has_cyrillic) {
            $translit = strtr($translit, array(
                "а"=>"a",
                "б"=>"b",
                "в"=>"v",
                "г"=>"g",
                "д"=>"d",
                "е"=>"e",
                "ё"=>"yo",
                "ж"=>"j",
                "з"=>"z",
                "и"=>"i",
                "й"=>"ij",
                "к"=>"k",
                "л"=>"l",
                "м"=>"m",
                "н"=>"n",
                "о"=>"o",
                "п"=>"p",
                "р"=>"r",
                "с"=>"s",
                "т"=>"t",
                "у"=>"y",
                "ф"=>"f",
                "х"=>"h",
                "ц"=>"c",
                "ч"=>"ch",
                "ш"=>"sh",
                "щ"=>"shch",
                "ы"=>"jj",
                "э"=>"e",
                "ю"=>"u",
                "я"=>"ya",
                "А"=>"A",
                "Б"=>"B",
                "В"=>"V",
                "Г"=>"G",
                "Д"=>"D",
                "Е"=>"E",
                "Ё"=>"Yo",
                "Ж"=>"J",
                "З"=>"Z",
                "И"=>"I",
                "Й"=>"I",
                "К"=>"K",
                "Л"=>"L",
                "М"=>"M",
                "Н"=>"N",
                "О"=>"O",
                "П"=>"P",
                "Р"=>"R",
                "С"=>"S",
                "Т"=>"T",
                "У"=>"Y",
                "Ф"=>"F",
                "Х"=>"H",
                "Ц"=>"C",
                "Ч"=>"Ch",
                "Ш"=>"Sh",
                "Щ"=>"Shch",
                "Ы"=>"JJ",
                "Э"=>"E",
                "Ю"=>"U",
                "Я"=>"Ya",
                "ь"=>"'",
                "Ь"=>"''",
                "ъ"=>"`",
                "Ъ"=>"~",
                "ї"=>"j",
                "і"=>"i",
                "ґ"=>"g",
                "є"=>"ye",
                "Ї"=>"J",
                "І"=>"I",
                "Ґ"=>"G",
                "Є"=>"YE"
            ));
            // Replace spaces with hyphens only for Cyrillic text
            $translit = str_replace(" ", "-", $translit); // replace spaces with a minus sign
        }
        // For English text, keep spaces as they are

        return $translit; // return the result
    }

    protected function translit_reverse($translit_reverse) {

        /** @noinspection PhpDuplicateArrayKeysInspection */
        $translit_reverse = strtr($translit_reverse, array(
            "a"=>"а",
            "b"=>"б",
            "v"=>"в",
            "g"=>"г",
            "d"=>"д",
            "e"=>"е",
            "yo"=>"ё",
            "j"=>"ж",
            "z"=>"з",
            "i"=>"и",
            "ij"=>"й",
            "k"=>"к",
            "l"=>"л",
            "m"=>"м",
            "n"=>"н",
            "o"=>"о",
            "p"=>"п",
            "r"=>"р",
            "s"=>"с",
            "t"=>"т",
            "y"=>"у",
            "f"=>"ф",
            "h"=>"х",
            "c"=>"ц",
            "ch"=>"ч",
            "sh"=>"ш",
            "shch"=>"щ",
            "jj"=>"ы",
            "e"=>"е",
            "u"=>"у",
            "ya"=>"я",
            "A"=>"А",
            "B"=>"Б",
            "V"=>"В",
            "G"=>"Г",
            "D"=>"Д",
            "E"=>"Е",
            "Yo"=>"Ё",
            "J"=>"Ж",
            "Z"=>"З",
            "I"=>"И",
            "I"=>"Й",
            "K"=>"К",
            "L"=>"Л",
            "M"=>"М",
            "N"=>"Н",
            "O"=>"О",
            "P"=>"П",
            "R"=>"Р",
            "S"=>"С",
            "T"=>"Т",
            "Y"=>"Ю",
            "F"=>"Ф",
            "H"=>"Х",
            "C"=>"Ц",
            "Ch"=>"Ч",
            "Sh"=>"Ш",
            "Shch"=>"Щ",
            "JJ"=>"Ы",
            "E"=>"Е",
            "U"=>"У",
            "Ya"=>"Я",
            "'"=>"ь",
            "''"=>"Ь",
            "`"=>"ъ",
            "~"=>"Ъ",
            "j"=>"ї",
            "i"=>"и",
            "g"=>"ґ",
            "ye"=>"є",
            "J"=>"Ї",
            "I"=>"І",
            "G"=>"Ґ",
            "Є"=>"YE"
        ));
        $translit_reverse = str_replace("-", " ", $translit_reverse); // replace minus signs with spaces

        return $translit_reverse; // return the result
    }

    protected function setLogo($logo) {
        $this->logo = $logo;
    }

    protected function admin_panel_switch(){
        return $adminPanel = <<<"EOT"
                                        <div class="admin-toggle">
                                            <label class="switch">
                                                <input type="checkbox" id="adminPanelToggle">
                                                <span class="slider"></span>
                                            </label>
                                            <span class="toggle-label"></br>Admin Panel</span>
                                        </div>
EOT;

    }

    private function notifications($userId) {
        $counts = $this->model->notification_counts($userId);
        $badge = '<sup class="badge rounded-pill bg-danger" style="font-size:0.6rem; top:-1.2em;">%d</sup>';

        $this->pageData['friend-notification'] = $counts['friends'] ? sprintf($badge, $counts['friends']) : '';
        $this->pageData['message-notification'] = $counts['messages'] ? sprintf($badge, $counts['messages']) : '';
        $this->pageData['group-notification'] = ($counts['friends'] || $counts['messages'])
            ? '<span class="translate-middle p-1 bg-danger border border-light rounded-circle ms-2"></span>'
            : '';
    }

}