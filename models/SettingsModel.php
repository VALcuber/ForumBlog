<?php

/**
 * The router needs a model class for every controller.
 * The queries of the settings (get_user_settings, save_user_setting, verify_user_password,
 * set_user_password, anonymize_user ...) live in Model because every page uses some of them.
 */
class SettingsModel extends Model {

}
