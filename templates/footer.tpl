        <div id="burger-menu" class="menu d-flex">

            <nav class="navbar navbar-light bg-white menu__navigation">

                <ul class="navbar-nav flex-column">

                    <li class="navbar-item py-2"><a href="/description" class="navbar-link">DESCRIPTION</a></li>

                    <li class="navbar-item py-2"><a href="/help" class="navbar-link">HELP</a></li>

                    <li class="navbar-item py-2" id="categories-btn"><a href="/all" class="navbar-link">CATEGORIES</a></li>

                </ul>

            </nav>

            <div class="menu__separator-wrapper d-flex bg-white">

                <div class="menu__separator my-auto">

                </div>

            </div>

            <ul class="navbar-nav menu__categories bg-white p-4">

                <?= $pageData['burger']?>

            </ul>

        </div> <!-- burger menu -->

        <div id="<?= $pageData['user_menu_window'] ?>" class="user-menu d-flex">

            <nav class="bg-white user-nav">

                <ul class="navbar-nav flex-column">

                    <li class="navbar-item py-2"><a href="/user_profile/<?=$pageData['nickname']?>" class="navbar-link">PROFILE</a><?=$pageData['group-notification'] ?? ''?></li>

                    <li class="navbar-item py-2"><a href="/user_profile/messages" class="navbar-link">MESSAGES</a></li>

                    <li class="navbar-item py-2"><a class="navbar-link" data-toggle="modal" data-target="#quickSettingsModal">SETTINGS</a></li>

                </ul>

                <form method="post" class="user-form">

                    <input type="submit" class="btn btn-primary btn-lg" name="act" value="Exit">
                </form>

            </nav>

            <div class="menu__separator-wrapper d-flex bg-white">

                <div class="menu__separator my-auto">

                </div>

            </div>

            <ul class="navbar-nav menu__categories bg-white p-4">

                <?= $pageData['burger']?>

            </ul>

        </div> <!-- User side menu -->

        <?php if (!empty($pageData['csrf'])): ?>
        <div class="modal fade" id="quickSettingsModal" tabindex="-1" aria-labelledby="quickSettingsModalLabel" aria-hidden="true">

            <div class="modal-dialog modal-sm modal-dialog-centered">

                <div class="modal-content">

                    <div class="modal-header">

                        <h5 class="modal-title" id="quickSettingsModalLabel">Quick settings</h5>

                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="mb-2">Theme</div>

                        <div class="btn-group btn-group-sm d-flex" role="group" aria-label="Theme">
                            <button type="button" class="btn btn-outline-secondary js-theme-btn" data-theme="dark">Dark</button>
                            <button type="button" class="btn btn-outline-secondary js-theme-btn" data-theme="light">Light</button>
                            <button type="button" class="btn btn-outline-secondary js-theme-btn" data-theme="auto">Auto</button>
                        </div>

                        <div class="small text-muted mt-2 js-settings-status" aria-live="polite"></div>

                    </div>

                    <div class="modal-footer">

                        <a href="/settings" class="btn btn-primary btn-sm">All settings</a>

                    </div>

                </div>

            </div>

        </div> <!-- Quick settings -->
        <?php endif; ?>

        <div class="modal fade" id="signinModal" tabindex="-1" aria-labelledby="signinModalLabel" aria-hidden="true">

            <div class="modal-dialog">

                <div class="modal-content">

                    <div class="modal-header">

                        <h5 class="modal-title" id="signinModalLabel">Log In</h5>

                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">

                            <span aria-hidden="true">&times;</span>

                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="container-fluid">

                            <form method="post">

                                <div class="form-group row">

                                    <label for="email" class="col-3 col-form-label">email</label>

                                    <div class="col-9">

                                        <input type="email" name="email" class="form-control" autocomplete="username">

                                    </div>

                                </div>

                                <div class="form-group row">

                                    <label for="password" class="col-3 col-form-label">password</label>

                                    <div class="col-9">

                                        <input type="password" name="password" class="form-control" autocomplete="current-password">

                                    </div>

                                </div>

                                <div class="d-flex justify-content-between">

                                    <input type="submit" class="btn btn-primary btn-lg" name="act" value="Forget password">

                                    <button type="button" data-toggle="modal" data-target="#registrationModal" data-dismiss="modal" class="btn btn-secondary">Registration</button>

                                    <input type="submit" class="btn btn-primary btn-lg" name="act" value="Log In">

                                </div>

                                <!-- Google OAuth Login Button -->
                                <div class="text-center mt-3">
                                    <hr>
                                    <p class="text-muted mb-2">Or sign in with</p>
                                    <a href="/google-login" class="btn btn-outline-danger btn-lg">
                                        <i class="fab fa-google"></i> Sign in with Google
                                    </a>
                                </div>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        </div>

        <div class="modal fade" id="registrationModal" tabindex="-1" aria-labelledby="registrationModalLabel" aria-hidden="true">

            <div class="modal-dialog">

                <div class="modal-content">

                    <div class="modal-header">

                        <h5 class="modal-title" id="registrationModalLabel">Registration</h5>

                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">

                            <span aria-hidden="true">&times;</span>

                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="container-fluid">

                            <form method="post">

                                <div class="form-group row">

                                    <label for="first-name" class="col-3 col-form-label">First name</label>

                                    <div class="col-9">

                                        <input type="text" id="first-name" name="first-name" class="form-control" required>

                                    </div>

                                </div>

                                <div class="form-group row">

                                    <label for="last-name" class="col-3 col-form-label">Last name</label>

                                    <div class="col-9">

                                        <input type="text" id="last-name" name="last-name" class="form-control" required>

                                    </div>

                                </div>

                                <div class="form-group row">

                                    <label for="birthday" class="col-3 col-form-label">birthday</label>

                                    <div class="col-9">

                                        <input type="date" id="birthday" name="birthday" class="form-control" required>

                                    </div>

                                </div>

                                <div class="form-group row">

                                    <label for="email" class="col-3 col-form-label">email</label>

                                    <div class="col-9">

                                        <input type="email" id="email" name="email" class="form-control"  autocomplete="username" required>

                                    </div>

                                </div>

                                <div class="form-group row">

                                    <label for="password" class="col-3 col-form-label">password</label>

                                    <div class="col-9">

                                        <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>

                                    </div>

                                </div>

                                <div class="d-flex justify-content-end">

                                    <input type="submit" class="btn btn-primary" name="act" value="Register"/> <!-- data-dismiss="modal" -->

                                </div>

                                <!-- Google OAuth Registration Button -->
                                <div class="text-center mt-3">
                                    <hr>
                                    <p class="text-muted mb-2">Or register with</p>
                                    <a href="/google-login" class="btn btn-outline-danger btn-lg">
                                        <i class="fab fa-google"></i> Sign up with Google
                                    </a>
                                </div>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        </div>

        <div class="modal fade" id="forum_blog_formModal" tabindex="-1" aria-labelledby="forum_blog_formModalLabel" aria-hidden="true">

            <div class="modal-dialog">

                <div class="modal-content">

                    <div class="modal-header">

                        <h5 class="modal-title" id="forum_blog_formModalLabel">
                            <span id="modal-type-text"></span>
                        </h5>

                        <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close">

                            <span aria-hidden="true">&times;</span>

                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="container-fluid">

                            <?php if (!empty($pageData['category_error'])): ?>
                                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($pageData['category_error']) ?></div>
                            <?php endif; ?>

                            <form method="post" id="category-form" data-category-blacklist="<?= htmlspecialchars(json_encode($pageData['category_blacklist'] ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">

                                <div class="form-group row">
                                    <label for="category-select" class="col-3 col-form-label">Category</label>
                                    <div class="col-9">
                                        <select id="category-select" class="form-control mb-2">
                                            <option value="" data-desc="">-- Create new category --</option>

                                            <?php if(!empty($pageData['blog_categories'])): ?>
                                            <?php foreach($pageData['blog_categories'] as $cat): ?>
                                            <option value="<?= htmlspecialchars($cat['Category']) ?>" data-type="blog" data-desc="<?= htmlspecialchars($cat['Category_Description']) ?>" class="cat-option">
                                                <?= htmlspecialchars($cat['Category']) ?>
                                            </option>
                                            <?php endforeach; ?>
                                            <?php endif; ?>

                                            <?php if(!empty($pageData['forum_categories'])): ?>
                                            <?php foreach($pageData['forum_categories'] as $cat): ?>
                                            <option value="<?= htmlspecialchars($cat['Category']) ?>" data-type="forum" data-desc="<?= htmlspecialchars($cat['Category_Description']) ?>" class="cat-option">
                                                <?= htmlspecialchars($cat['Category']) ?>
                                            </option>
                                            <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>

                                        <input type="text" autocomplete="off" name="Category" id="category-input" class="form-control" placeholder="Enter new category name...">

                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="category-desc-input" class="col-3 col-form-label">Category Description</label>
                                    <div class="col-9">
                                        <input type="text" autocomplete="off" id="category-desc-input" name="Category_Description" class="form-control">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="subcategory-input" class="col-3 col-form-label">Subcategory</label>
                                    <div class="col-9">
                                        <input type="text" autocomplete="off" id="subcategory-input" name="Subcategory" class="form-control">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="description-input" class="col-3 col-form-label">Description</label>
                                    <div class="col-9">
                                        <input type="text" autocomplete="off" id="description-input" name="Description" class="form-control description">
                                    </div>
                                </div>

                                <input type="hidden" name="target" id="modal-act-input" value="">

                                <div class="d-flex justify-content-end">
                                    <input type="submit" class="btn btn-primary" name="act" value="Post"/>
                                </div>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        </div> <!-- Form for adding content -->

        <aside class="add-article-menu flex-column p-3">
            <button class="add-article-menu__close-btn">
                <i class="bi bi-x"></i>
            </button>
            <h4 class="text-center pt-2">ADD AN ARTICLE</h4>

            <div class="add-article-menu__navigation flex-grow-1 d-flex align-items-center justify-content-around">
                <div class="d-flex w-100 align-items-center justify-content-around">
                    <button type="button"
                            class="custom-menu-btn text-dark font-weight-bold"
                            data-toggle="modal"
                            data-target="#forum_blog_formModal"
                            data-title="Form for adding content to BLOG"
                            data-type="Blog"
                            data-act="blog">
                        TO BLOG
                    </button>

                    <div class="add-article-menu__separator"></div>

                    <button type="button"
                            class="custom-menu-btn text-dark font-weight-bold"
                            data-toggle="modal"
                            data-target="#forum_blog_formModal"
                            data-title="Form for adding content to FORUM"
                            data-type="Forum"
                            data-act="forum">
                        TO FORUM
                    </button>
                </div>
            </div>
        </aside> <!-- Choose buttons popup window  -->

        <footer class="footer bg-secondary">

            <div class="container-fluid h-100">

                <div class="row px-4 py-2 h-100 align-items-center justify-content-between">

                    <h3>Footer</h3>

                    <div class="d-flex justify-content-end">
                        <h5>Admin email:<?= htmlspecialchars($pageData['publick_admin_email']['contact_email']) ?></h5>
                    </div>
                </div>

            </div>

            <script src="/assets/js/livesearch.js"></script>

            <script src="/assets/js/index.js"></script>

            <script src="/assets/js/settings.js"></script>

            <?php if (!empty($pageData['csrf'])): ?>
            <script src="/assets/js/notifications.js"></script>
            <?php endif; ?>

            <script src="/assets/js/category_blacklist.js"></script>

            <?= $pageData['script_page_all'] ?>
            <?= $pageData['script_category'] ?>
            <?= $pageData['script_profile'] ?>
            <?= $pageData['script_conversation'] ?>
            <?= $pageData['script_page_pagination'] ?>

            <?php if (!empty($pageData['category_error'])): ?>
            <script>
                // The server rejected the category name: reopen the form and put the typed values back.
                // Plain DOMContentLoaded (not $(fn)) so that it runs after the handlers registered in index.js
                document.addEventListener('DOMContentLoaded', function () {
                    var data = <?= json_encode($pageData['category_form_data'] ?? new stdClass(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                    var modal = $('#forum_blog_formModal');
                    var trigger = $('[data-act]').filter(function () {
                        return $(this).data('act') === data.target;
                    })[0];

                    if (!trigger) { return; }

                    modal.one('shown.bs.modal', function () {
                        var fields = {
                            'category-input': data.Category,
                            'category-desc-input': data.Category_Description,
                            'subcategory-input': data.Subcategory,
                            'description-input': data.Description
                        };
                        Object.keys(fields).forEach(function (id) {
                            var el = document.getElementById(id);
                            if (el) { el.value = fields[id] || ''; }
                        });
                        var nameInput = document.getElementById('category-input');
                        if (nameInput) { nameInput.dispatchEvent(new Event('input')); }
                    });

                    modal.modal('show', trigger);
                });
            </script>
            <?php endif; ?>

        </footer>
    </body>


</html>