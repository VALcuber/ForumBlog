<?php

class Model{

    protected $db = null;

    public function __construct(){
        $this->db = DB::connToDB();
    }

    public function gettopic(){

        $categories = array();

        $sql = "SELECT 
                    table_name, 
                    Category, 
                    Subcategory, 
                    MAX(id) AS id
                        FROM (
                            SELECT 
                                'blog' AS `table_name`, 
                                b.Category, 
                                bc.Subcategory,
                                bc.id
                                    FROM blog_category bc
                                        JOIN blog b ON bc.Category = b.id
                        UNION ALL 
                            SELECT 
                                'forum' AS `table_name`, 
                                f.Category, 
                                fc.Subcategory,
                                fc.id
                                    FROM forum_category fc
                                        JOIN forum f ON fc.Category = f.id
                        ) AS combined_results
                            GROUP BY table_name, Category, Subcategory
                                ORDER BY RAND()
                                    LIMIT 9";

        $smtpt = $this->db->prepare($sql);
        $smtpt->execute();

        while ($row = $smtpt->fetch(PDO::FETCH_ASSOC)) {

            array_push($categories, $row);
        }

        return $categories;
    }

    public function getburger(){

        $categories = array();

        $sql = "SELECT `id`,`Category`,`structure` FROM `blog`UNION ALL SELECT `id`,`Category`,`structure` FROM `forum`  ORDER BY `id` DESC LIMIT 49";

        $smtpt = $this->db->prepare($sql);
        $smtpt->execute();

        while ($row = $smtpt->fetch(PDO::FETCH_ASSOC)) {
            array_push($categories, $row);
        }
        return $categories;

    }

    public function checkUser () {

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        $resultchkuser = array();

        $sql = "SELECT `id`, `first_name`, `last_name`,`nickname`, `status`, `logo`, `pass` FROM `users` WHERE `email` = :email LIMIT 10";

        $smtpc = $this->db->prepare($sql);
        $smtpc->bindValue(":email", $email, PDO::PARAM_STR);
        $smtpc->execute();

        $rows = $smtpc->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            if (!$this->password_matches($row['pass'], $password)) {
                continue;
            }

            // The password was stored as plain text: turn it into a hash after the first successful login
            if (!$this->password_is_hashed($row['pass'])) {
                $this->set_user_password($row['id'], $password);
            }

            unset($row['pass']); // the password never leaves the model
            return $row;
        }

        $resultchkuser['user_id'] = '';
        return $resultchkuser;

    }

    public function SingIn(){
        global $env;

        $email = $env['email'];
        $first_name = $env['first-name'];
        $last_name = $env['last-name'];
        $nickname = $env['nickname'];
        $birthday = $env['birthday'];
        $password = $env['password'];
        //$crypt = $env['crypt'];

        $sql = "SELECT `id` FROM `users` WHERE `email`= :email";

        $smtps = $this->db->prepare($sql);
        $smtps->bindValue(":email", $email, PDO::PARAM_STR);
        $smtps->execute();

        $ress=$smtps->fetch(PDO::FETCH_ASSOC);

        if(!empty($ress)){
            return 'User already exist';
        }

        elseif($ress == NULL){

            $sql = "INSERT INTO `users` (`first_name`,`last_name`,`nickname`,`birthday`,`email`,`pass` ) VALUES (:first_name,:last_name,:nickname,:birthday,:email,:password)";

            $smtpr = $this->db->prepare($sql);
            $smtpr->bindValue(":first_name", $first_name, PDO::PARAM_STR);
            $smtpr->bindValue(":last_name", $last_name, PDO::PARAM_STR);
            $smtpr->bindValue(":nickname", $nickname, PDO::PARAM_STR);
            $smtpr->bindValue(":birthday", $birthday, PDO::PARAM_STR);
            $smtpr->bindValue(":email", $email, PDO::PARAM_STR);
            $smtpr->bindValue(":password", $password, PDO::PARAM_STR);
            $smtpr->execute();

            $resr=$smtpr->fetch(PDO::FETCH_ASSOC);

            if(!empty($resr)){
                return $this->db->lastInsertId();
            }
            else{
                echo "Proval";
            }
        }
    }

    public function check_logo($user_id){

        $sql = "SELECT `logo` FROM `users` WHERE `id` = :id";

        $smtpc = $this->db->prepare($sql);
        $smtpc->bindValue(":id", $user_id, PDO::PARAM_STR);
        $smtpc->execute();

        return $smtpc->fetch(PDO::FETCH_ASSOC);

    }

    public function getSettings(){

        $sql = "SELECT `id`,`name`,`value` FROM `settings`";

        $smtpt = $this->db->prepare($sql);
        $smtpt->execute();

        return $smtpt->fetchall(PDO::FETCH_ASSOC);
    }

    /**
     * Fresh data of the logged-in user by id (used by Controller::current_user()).
     * Returns false if there is no such user.
     */
    public function get_user_by_id($id) {

        $sql = "SELECT `id`, `first_name`, `last_name`, `nickname`, `status`, `logo` FROM `users` WHERE `id` = :id";

        $smtpc = $this->db->prepare($sql);
        $smtpc->bindValue(":id", (int)$id, PDO::PARAM_INT);
        $smtpc->execute();

        return $smtpc->fetch(PDO::FETCH_ASSOC);
    }

    // ---- User settings (table user_settings) ---------------------------------------

    /** Allowed values of every setting. The key is the column name in user_settings. */
    public static function settings_rules() {
        return [
            'theme'             => ['dark', 'light', 'auto'],
            'timezone'          => DateTimeZone::listIdentifiers(),
            'comments_per_page' => [5, 10, 20, 50],
        ];
    }

    /** Settings of the user. Anything missing or invalid is replaced by the default. */
    public function get_user_settings($id) {
        $settings = ['theme' => 'dark', 'timezone' => 'UTC', 'comments_per_page' => 5];
        $row = false;

        try {
            $stmt = $this->db->prepare("SELECT `theme`, `timezone`, `comments_per_page` FROM `user_settings` WHERE `user_id` = :id ORDER BY `id` LIMIT 1");
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            // The new columns are not there yet (update_user_settings.sql was not run): the theme must still work
            try {
                $stmt = $this->db->prepare("SELECT `theme` FROM `user_settings` WHERE `user_id` = :id ORDER BY `id` LIMIT 1");
                $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
                $stmt->execute();
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Exception $e2) {
                return $settings;
            }
        }

        if (!$row) {
            return $settings;
        }

        $rules = self::settings_rules();
        foreach ($settings as $key => $default) {
            if (isset($row[$key]) && in_array($row[$key], $rules[$key])) {
                $settings[$key] = ($key === 'comments_per_page') ? (int)$row[$key] : $row[$key];
            }
        }

        return $settings;
    }

    /** Theme of the user: 'dark' (default), 'light' or 'auto'. */
    public function get_user_theme($id) {
        $settings = $this->get_user_settings($id);
        return $settings['theme'];
    }

    public function set_user_theme($id, $theme) {
        return $this->save_user_setting($id, 'theme', $theme);
    }

    /** Saves one setting. $field and $value are checked against settings_rules(). */
    public function save_user_setting($id, $field, $value) {
        $rules = self::settings_rules();

        if (!isset($rules[$field]) || !in_array($value, $rules[$field], true)) {
            return false;
        }

        try {
            if (!$this->ensure_user_settings_row($id)) {
                return false;
            }

            // $field is safe: it is one of the keys of settings_rules()
            $stmt = $this->db->prepare("UPDATE `user_settings` SET `$field` = :value WHERE `user_id` = :id");
            $stmt->bindValue(':value', $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);

            return (bool)$stmt->execute();
        } catch (Exception $e) {
            return false;
        }
    }

    /** Nothing creates the row of a user in user_settings, so it is created here when it is missing. */
    protected function ensure_user_settings_row($id) {
        $stmt = $this->db->prepare("INSERT INTO `user_settings` (`user_id`) SELECT :id FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `user_settings` WHERE `user_id` = :id2)");
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->bindValue(':id2', (int)$id, PDO::PARAM_INT);

        return (bool)$stmt->execute();
    }

    // ---- Passwords --------------------------------------------------------------------

    /** True if the stored value is a password_hash() hash (old accounts keep the password as plain text). */
    protected function password_is_hashed($stored) {
        $info = password_get_info((string)$stored);
        return !empty($info['algo']);
    }

    protected function password_matches($stored, $plain) {
        $stored = (string)$stored;
        $plain = (string)$plain;

        if ($stored === '') {
            return false;
        }

        if ($this->password_is_hashed($stored)) {
            return password_verify($plain, $stored);
        }

        return hash_equals($stored, $plain); // old account: the password is stored as plain text
    }

    public function verify_user_password($id, $plain) {
        try {
            $stmt = $this->db->prepare("SELECT `pass` FROM `users` WHERE `id` = :id");
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();

            return $this->password_matches($stmt->fetchColumn(), $plain);
        } catch (Exception $e) {
            return false;
        }
    }

    public function set_user_password($id, $plain) {
        try {
            $stmt = $this->db->prepare("UPDATE `users` SET `pass` = :pass WHERE `id` = :id");
            $stmt->bindValue(':pass', password_hash((string)$plain, PASSWORD_DEFAULT), PDO::PARAM_STR);
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);

            return (bool)$stmt->execute();
        } catch (Exception $e) {
            return false;
        }
    }

    /** True if the account was created through Google (it has no password the user knows). */
    public function user_has_google($id) {
        try {
            $stmt = $this->db->prepare("SELECT `google_id` FROM `users` WHERE `id` = :id");
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();
            $google_id = $stmt->fetchColumn();

            return $google_id !== false && $google_id !== null && $google_id !== '';
        } catch (Exception $e) {
            return false;
        }
    }

    // ---- Deleting an account ------------------------------------------------------------

    /**
     * Deletes the personal data of the account but keeps the row, because posts and comments
     * point to it (foreign keys). On the site the author is shown as "Deleted user".
     */
    public function anonymize_user($id) {
        $id = (int)$id;

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("UPDATE `users` SET `first_name` = '', `last_name` = '', `nickname` = 'Deleted user', `birthday` = '', `email` = :email, `pass` = :pass, `logo` = 'none', `status` = 'del', `google_id` = NULL WHERE `id` = :id");
            $stmt->bindValue(':email', 'deleted-' . $id . '@deleted.invalid', PDO::PARAM_STR);
            $stmt->bindValue(':pass', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), PDO::PARAM_STR);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            if (!$stmt->execute()) {
                throw new Exception('users update failed');
            }

            $stmt = $this->db->prepare("DELETE FROM `user_settings` WHERE `user_id` = :id");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            if (!$stmt->execute()) {
                throw new Exception('settings delete failed');
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }


    /**
     * Lower-cases a UTF-8 string. Uses the mbstring extension when it is enabled; otherwise falls back
     * to ASCII + Cyrillic (Russian and Ukrainian) letters, so the blacklist works without mbstring.
     */
    public static function lowerCase($str) {
        if (function_exists('mb_strtolower')) {
            return mb_strtolower($str, 'UTF-8');
        }

        static $map = null;
        if ($map === null) {
            $map = [];
            // Not strtolower(): before PHP 8.2 it depends on the locale and could damage UTF-8 bytes
            foreach (range('A', 'Z') as $letter) {
                $map[$letter] = strtolower($letter);
            }
            // U+0410..U+042F (cyrillic capital A..YA) -> U+0430..U+044F
            for ($cp = 0x0410; $cp <= 0x042F; $cp++) {
                $map[html_entity_decode('&#' . $cp . ';', ENT_NOQUOTES, 'UTF-8')] = html_entity_decode('&#' . ($cp + 0x20) . ';', ENT_NOQUOTES, 'UTF-8');
            }
            // U+0400..U+040F (cyrillic capital IE with grave, YO, ... DZHE) -> U+0450..U+045F
            for ($cp = 0x0400; $cp <= 0x040F; $cp++) {
                $map[html_entity_decode('&#' . $cp . ';', ENT_NOQUOTES, 'UTF-8')] = html_entity_decode('&#' . ($cp + 0x50) . ';', ENT_NOQUOTES, 'UTF-8');
            }
            // Ukrainian GHE WITH UPTURN: U+0490 -> U+0491
            $map[html_entity_decode('&#1168;', ENT_NOQUOTES, 'UTF-8')] = html_entity_decode('&#1169;', ENT_NOQUOTES, 'UTF-8');
        }

        return strtr($str, $map);
    }

    /**
     * Cuts a UTF-8 string to $length characters (works without the mbstring extension).
     */
    public static function cutString($str, $length) {
        return preg_match('/^.{0,' . (int)$length . '}/us', $str, $m) ? $m[0] : $str;
    }

    /**
     * Brings a category name to one form for comparison: lower case, "yo" = "e",
     * any whitespace collapsed to a single space, trimmed.
     * Must stay identical to normalizeName() in assets/js/category_blacklist.js
     */
    public static function normalizeCategoryName($name) {
        $name = self::lowerCase((string)$name);
        $name = str_replace("\u{0451}", "\u{0435}", $name); // cyrillic yo -> ye
        $name = (string)preg_replace('/[\s\p{Z}]+/u', ' ', $name);
        return trim($name);
    }

    /**
     * Turns the raw settings value (names separated by commas and/or new lines)
     * into a list of normalized unique names.
     */
    public static function parseCategoryBlacklist($raw) {
        $list = [];
        $lines = preg_split('/[,\r\n]+/u', (string)$raw);
        if ($lines === false) {
            return $list;
        }
        foreach ($lines as $line) {
            $line = self::normalizeCategoryName($line);
            if ($line !== '') {
                $list[] = $line;
            }
        }
        return array_values(array_unique($list));
    }

    /**
     * True if the name is in the category blacklist (Admin panel -> Settings).
     */
    public function isCategoryBlacklisted($name) {
        global $env;
        $raw = $env['settings_array']['category_blacklist'] ?? '';
        return in_array(self::normalizeCategoryName($name), self::parseCategoryBlacklist($raw), true);
    }

    public function has_conversation($a, $b) {
        $stmt = $this->db->prepare("SELECT 1 FROM messages
        WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) LIMIT 1");
        $stmt->execute([$a, $b, $b, $a]);
        return (bool)$stmt->fetchColumn();
    }

    public function notification_counts($to) {
        $stmt = $this->db->prepare("SELECT
        (SELECT COUNT(*) FROM friend_requests WHERE to_id = ?) AS friends,
        (SELECT COUNT(*) FROM message_requests WHERE to_id = ?)
        + (SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0) AS messages");
        $stmt->execute([$to, $to, $to]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

}