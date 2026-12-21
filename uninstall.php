<?php
/**
 * Uninstall routine for Simple User Avatar.
 *
 * Removes the data stored by the plugin: the avatar attachment ID saved in the
 * user meta of every user.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
  exit;
}

// With $user_id = 0 and $delete_all = true the meta is removed for every user, in one query.
// The key is hardcoded because the constants of the main plugin file are not loaded during uninstall.
delete_metadata('user', 0, 'mm_sua_attachment_id', '', true);
