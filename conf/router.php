<?php

class Routing {

    public static function buildRoute() {

        global $env;

        //try {
            /* Default controller and action */
            $controllerName = "IndexController";
            $modelName = "IndexModel";
            $action = "index";

            $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); // Path only, for example /google-callback
            $route = explode("/", $uri);

            if (isset($route[1])) {
                $route1 = strtok($route[1], '-');
                $env['route1'] = $route1;
            }

            if (isset($route[2])) {
                $route2 = urldecode(strtok($route[2], '-'));
                $env['route2'] = $route2;
                $env['route-2'] = urldecode($route[2]); // Need for translitreverse news in PageController
            }

            if (isset($route[3])) {
                $route3 = urldecode($route[3]);
                $env['route3'] = $route3;
            }

            if (isset($route[4])) {
                $route4 = urldecode($route[4]);
                $env['route4'] = $route4;
            }

            /* Define controller */

            if (empty($route[1]) || $route[1] == '') {
                // Main page
                $controllerName = "IndexController";
                $modelName = "IndexModel";
            }

            elseif (isset($route[1]) && $route[1] === 'user_profile' && isset($route[2]) && $route[2] === 'messages'){
                $controllerName = "MessagesController";
                $modelName = "MessagesModel";
            }
            elseif (isset($route[1]) && $route[1] === 'user_profile' && isset($route[2]) && $route[2] === 'friends'){
                $controllerName = "FriendsController";
                $modelName = "FriendsModel";
            }

            elseif ($route[1] === 'user_profile' && !empty($route[2])) {
                $controllerName = "User_profileController";
                $modelName = "User_profileModel";
            }

            elseif ($route[1] == 'user_profile') {
                throw new Exception("Page", 404);
            }

            elseif (isset($route[1]) && $route[1] === 'settings') {
                $controllerName = "SettingsController";
                $modelName = "SettingsModel";
            }

            elseif (isset($route[1]) && $route[1] == 'AddNews') {
                $controllerName = "AddNewsController";
                $modelName = "AddNewsModel";
            }
            elseif (isset($route[1]) && $route[1] == 'manage_users') {
                $controllerName = "AdminController";
                $modelName = "AdminModel";
                $action = "users";
            }
            elseif (isset($route[1]) && $route[1] == 'admin') {
                $controllerName = "AdminController";
                $modelName = "AdminModel";
                
                // Determine action for admin panel
                if (isset($route[2])) {
                    switch ($route[2]) {
                        case 'content':
                            $action = "content";
                            break;
                        case 'users':
                            $action = "users";
                            break;
                        case 'settings':
                            $action = "settings";
                            break;
                        case 'reports':
                            $action = "reports";
                            break;
                        case 'ajax':
                            $action = "ajax";
                            break;
                        default:
                            $action = "index";
                    }
                } else {
                    $action = "index";
                }
            }

            // Google OAuth routes
            elseif (isset($route[1]) && $route[1] == 'google-login') {
                $controllerName = "GoogleAuthController";
                $modelName = "GoogleAuthModel";
                $action = "glogin";
            }
            elseif (isset($route[1]) && $route[1] == 'google-callback') {
                $controllerName = "GoogleAuthController";
                $modelName = "GoogleAuthModel";
                $action = "callback";
            }
            elseif (isset($route[1]) && $route[1] == 'google-logout') {
                $controllerName = "GoogleAuthController";
                $modelName = "GoogleAuthModel";
                $action = "logout";
            }
            //

            elseif ($route[1] == 'news' && isset($route[2])) {
                $controllerName = "PageController";
                $modelName = "PageModel";
            }

            elseif (isset($route[1]) && ($route[1] == 'description' || $route[1] == 'help' ) ) {
                $controllerName = "Description_HelpController";
                $modelName = "Description_HelpModel";

                if ($route[1] == 'help') {
                    $action = "help";
                } else {
                    $action = "index";
                }
            }

            elseif (isset($route[1]) && $route[1] == 'all') {
                $controllerName = "Categories_allController";
                $modelName = "Categories_allModel";
            }

            elseif (isset($route[1]) && $route[1] === 'search') {
                $controllerName = "SearchController";
                $modelName = "SearchModel";
            }

            elseif ((isset($route[1]) && ($route[1] === 'blog' || $route[1] === 'forum') && empty($route[2])) ||
                     isset($route[1]) && ($route[1] != 'blog' || $route[1] != 'forum') && empty($route[2])) {
                $controllerName = "ForumBlogController";
                $modelName = "ForumBlogModel";
            }

            elseif ((isset($route[1]) && ($route[1] === 'blog' || $route[1] === 'forum')) && isset($route[4])) {
                $controllerName = "PageController";
                $modelName = "PageModel";
            }

            elseif (isset($route[2]) && !isset($route[3])) {
                $controllerName = "ForumBlogCategoryController";
                $modelName = "ForumBlogModel";
            }

            elseif (isset($route[1]) && ($route[1] === 'blog' || $route[1] === 'forum') && isset($route[2]) && isset($route[3]) && !isset($route[4])) {
                $controllerName = "ForumBlogSubcategoryController";
                $modelName = "ForumBlogModel";
            }

            elseif (isset($route[1]) && ($route[1] != 'blog' && $route[1] != 'forum') && isset($route[2]) && isset($route[3]) && !isset($route[4])) {
                $controllerName = "ForumBlogSertainSubcategoryController";
                $modelName = "ForumBlogModel";
            }
/*
            else{
                throw new Exception("Page", 404);
            }
*/
            /** @noinspection PhpIncludeInspection */
            include_once PATH_C . $controllerName . ".php";      //IndexController.php
            /** @noinspection PhpIncludeInspection */
            include_once PATH_M . $modelName . ".php";           //IndexModel.php

            $controller = new $controllerName();
            $controller->$action();
        }
/*
        catch (PDOException $e) {
            include_once PATH_C . "ErrorController.php";
            $controller = new ErrorController();
            $msg = $controller->handlePdoException($e);         // Receive message error
            $controller->index("Database error", $msg);         // push in controller
        }
        catch (Exception $e) {
            include_once PATH_C . "ErrorController.php";
            $controller = new ErrorController();
            $msg = $controller->handleGeneralException($e);     // Receive message error
            $controller->index("Unexpected error", $msg);       // push in controller
        }

    }
*/

}
