<main class="main">

    <div class="container-fluid wrapper bg-white">

        <div class="row px-4">

            <div class="user_image">
                <?php if ($pageData['is_owner']): ?>
                <form id="uploadForm" method="post" action="" enctype="multipart/form-data">
                    <label for="file-upload" id="uploadButton" class="user_image custom-upload-button header__profile d-flex align-items-center justify-content-center rounded-circle">
                        <?= $pageData['check'] ?>
                    </label>
                    <input id="file-upload" type="file" name="image" accept="image/*" onchange="previewImage(event)">
                </form>
                <?php else: ?>
                <label class="user_image header__profile d-flex align-items-center justify-content-center rounded-circle" style="min-height: 10rem">
                    <?= $pageData['profile_avatar'] ?>
                </label>
                <?php endif; ?>
                <?= $pageData['admin_panel_switch'] ?>
            </div>

            <div class="col d-flex flex-column">
                <div class="user_nickname col-2">
                    <h1><?= $pageData['profile_nickname'] ?></h1>
                </div>

                <ul class="user_profile col-4 list-group list-group-horizontal">
                    <li class="user-profile_li<?= $pageData['is_owner'] ? '' : ' hidden' ?>">
                        <input type="hidden" id="hiddenuser_settingsData" value="<?=htmlspecialchars($pageData['user_settings'], ENT_QUOTES, 'UTF-8')?>">
                        <button id="p.b.user_settings" class="list-group-item">SETTINGS</button>
                    </li>
                    <li class="user-profile_li<?= $pageData['is_owner'] ? '' : ' hidden' ?>">
                        <input type="hidden" id="hiddenmessagesData" value="<?=htmlspecialchars($pageData['user_messages_unread_inbox'], ENT_QUOTES, 'UTF-8')?>">
                        <button id="p.b.messages" class="list-group-item">MESSAGES</button>
                    </li>
                    <li class="user-profile_li">
                        <input type="hidden" id="hiddenblogData" value="<?=htmlspecialchars($pageData['user_blog_posts'], ENT_QUOTES, 'UTF-8')?>">
                        <button id="p.b.blog" class="list-group-item">BLOG</button>
                    </li>
                    <li class="user-profile_li">
                        <input type="hidden" id="hiddenforumData" value="<?=htmlspecialchars($pageData['user_forum_posts'], ENT_QUOTES, 'UTF-8')?>">
                        <button id="p.b.forum" class="list-group-item">FORUM</button>
                    </li>
                    <li class="user-profile_li">
                        <input type="hidden" id="hiddenfriendsData" value="<?=htmlspecialchars($pageData['user_friends_no_friends'], ENT_QUOTES, 'UTF-8')?>">
                        <button id="p.b.friends" class="list-group-item">FRIENDS
                            <?php if (!empty($pageData['friend_requests_count'])): ?>
                            <span style="background:#dc3545;color:#fff;border-radius:10px;padding:0 6px"><?= (int)$pageData['friend_requests_count'] ?></span>
                            <?php endif; ?>
                        </button>
                    </li>
                </ul>
            </div>
            <div id="infoContainer" class="info-container"></div>
        </div>

    </div>
</main>
