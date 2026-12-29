<?php

class User_profileModel extends Model {

    public function user_profile_logo($file_name, $id){

        $sql = "UPDATE `users` SET `logo`='/assets/uploads/$file_name' WHERE  `id`='$id'";

        $smtpt = $this->db->prepare($sql);
        $smtpt->execute();

        $sql = "SELECT `logo` FROM `users` WHERE `id` = '$id'";

        $smtpt = $this->db->prepare($sql);
        $smtpt->execute();

        $resr=$smtpt->fetch(PDO::FETCH_ASSOC);

        if(empty($resr)){
            echo "Crash in logo";
        }
        else{
            return $resr;
        }
    }

    public function user_forum_posts($id){

        $sql = "SELECT `forum`.`Category` AS `Category`,
                   `forum_category`.`Subcategory` AS `Subcategory`,
                   `forum_category`.`Description` AS `Description`,
                   'forum' AS `Part`
              FROM `forum_category`
              JOIN `forum` ON `forum_category`.`Category` = `forum`.`id`
             WHERE `forum_category`.`user_id` = :user_id
               AND `forum_category`.`Description` IS NOT NULL
               AND `forum_category`.`Description` <> ''
             ORDER BY `forum_category`.`id` DESC";

        $smtppage = $this->db->prepare($sql);
        $smtppage->bindValue(":user_id", $id, PDO::PARAM_INT);
        $smtppage->execute();

        return $smtppage->fetchAll(PDO::FETCH_ASSOC);
    }

    public function user_blog_posts($id){

        $sql = "SELECT `blog`.`Category` AS `Category`,
                   `blog_category`.`Subcategory` AS `Subcategory`,
                   `blog_category`.`Description` AS `Description`,
                   'blog' AS `Part`
              FROM `blog_category`
              JOIN `blog` ON `blog_category`.`Category` = `blog`.`id`
             WHERE `blog_category`.`user_id` = :user_id
               AND `blog_category`.`Description` IS NOT NULL
               AND `blog_category`.`Description` <> ''
             ORDER BY `blog_category`.`id` DESC";

        $smtppage = $this->db->prepare($sql);
        $smtppage->bindValue(":user_id", $id, PDO::PARAM_INT);
        $smtppage->execute();

        return $smtppage->fetchAll(PDO::FETCH_ASSOC);
    }

    public function users_inbox($userId){
        $sql = "SELECT m.sender_id, m.receiver_id, m.is_read, u.nickname
                    FROM messages m
                        /* Connect with NOT ME */
                        INNER JOIN users u ON u.id = IF(m.sender_id = :userId, m.receiver_id, m.sender_id)
                            INNER JOIN (
                                SELECT MAX(id) as max_id
                                    FROM messages
                                        WHERE receiver_id = :userId OR sender_id = :userId
                                            /* Group by ID */
                                            GROUP BY IF(sender_id = :userId, receiver_id, sender_id)
                                         ) last_msgs ON m.id = last_msgs.max_id
                                        ORDER BY m.created_at DESC, m.id DESC
                                        LIMIT 3";
        $smtpc = $this->db->prepare($sql);
        $smtpc->bindValue(":userId", $userId, PDO::PARAM_STR);
        $smtpc->execute();

        $result = $smtpc->fetchall(PDO::FETCH_ASSOC);

        if(empty($result)){
            return NULL;
        }
        else{
            return $result;
        }
    }

    public function users_friends($userId){
        // Nicknames of my 3 newest friends (the freshest friendship first)
        $sql = "SELECT f.friend1_id, f.friend2_id, u.nickname
                    FROM friends f
                        /* Connect with NOT ME */
                        INNER JOIN users u ON u.id = IF(f.friend1_id = :userId, f.friend2_id, f.friend1_id)
                            WHERE f.friend1_id = :userId OR f.friend2_id = :userId
                                ORDER BY f.friends_from DESC
                                    LIMIT 3";
        $smtpc = $this->db->prepare($sql);
        $smtpc->bindValue(":userId", $userId, PDO::PARAM_STR);
        $smtpc->execute();

        $result = $smtpc->fetchall(PDO::FETCH_ASSOC);

        if(empty($result)){
            return NULL;
        }
        else{
            return $result;
        }
    }

    public function get_user_by_nickname($nickname) {
        $stmt = $this->db->prepare("SELECT `id`, `nickname` FROM `users` WHERE `nickname` = :nickname");
        $stmt->execute([':nickname' => $nickname]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function are_friends($me, $other) {
        $stmt = $this->db->prepare("SELECT 1 FROM friends
        WHERE (friend1_id = ? AND friend2_id = ?) OR (friend1_id = ? AND friend2_id = ?) LIMIT 1");
        $stmt->execute([$me, $other, $other, $me]);
        return (bool)$stmt->fetchColumn();
    }

    public function add_friend($me, $other) {
        $stmt = $this->db->prepare("INSERT INTO friends (friend1_id, friend2_id, friends_from) VALUES (?, ?, NOW())");
        return $stmt->execute([$me, $other]);
    }

    public function request_exists($from, $to) {
        $stmt = $this->db->prepare("SELECT 1 FROM friend_requests WHERE from_id = ? AND to_id = ?");
        $stmt->execute([$from, $to]);
        return (bool)$stmt->fetchColumn();
    }

    public function send_request($from, $to) {
        $stmt = $this->db->prepare("INSERT IGNORE INTO friend_requests (from_id, to_id) VALUES (?, ?)");
        return $stmt->execute([$from, $to]);
    }

    public function delete_request($from, $to) {
        $stmt = $this->db->prepare("DELETE FROM friend_requests WHERE from_id = ? AND to_id = ?");
        $stmt->execute([$from, $to]);
        return $stmt->rowCount() > 0;
    }

    public function incoming_requests($to) {
        $stmt = $this->db->prepare("
        SELECT u.id, u.nickname, r.created_at, 'friend' AS type
        FROM friend_requests r
        INNER JOIN users u ON u.id = r.from_id
        WHERE r.to_id = ?

        UNION ALL

        SELECT u.id, u.nickname, r.created_at, 'message' AS type
        FROM message_requests r
        INNER JOIN users u ON u.id = r.from_id
        WHERE r.to_id = ?

        ORDER BY created_at DESC
    ");
        $stmt->execute([$to, $to]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function message_request_exists($from, $to) {
        $stmt = $this->db->prepare("SELECT 1 FROM message_requests WHERE from_id = ? AND to_id = ?");
        $stmt->execute([$from, $to]);
        return (bool)$stmt->fetchColumn();
    }

    public function send_message_request($from, $to) {
        $stmt = $this->db->prepare("INSERT IGNORE INTO message_requests (from_id, to_id) VALUES (?, ?)");
        return $stmt->execute([$from, $to]);
    }

    public function delete_message_request($from, $to) {
        $stmt = $this->db->prepare("DELETE FROM message_requests WHERE from_id = ? AND to_id = ?");
        $stmt->execute([$from, $to]);
        return $stmt->rowCount() > 0;
    }

    public function start_conversation($from, $to) {
        $stmt = $this->db->prepare("INSERT INTO messages (sender_id, receiver_id, content, is_read)
    VALUES (?, ?, '', 0)");
        return $stmt->execute([$from, $to]);
    }
}