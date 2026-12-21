<?php
/**
 * Improved admin logic for Simple User Avatar.
 *
 * This is a cleaner and more robust version of the original admin class.
 * It keeps the same features but reduces fragile logic and improves security.
 */

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('SimpleUserAvatar_Admin')) {

  class SimpleUserAvatar_Admin {

    private $avatar_size = 96;

    public function __construct() {
      global $pagenow;

      add_action('show_user_profile', [$this, 'render_custom_user_profile_fields']);
      add_action('edit_user_profile', [$this, 'render_custom_user_profile_fields']);

      add_action('personal_options_update', [$this, 'update_custom_user_profile_fields']);
      add_action('edit_user_profile_update', [$this, 'update_custom_user_profile_fields']);

      add_action('delete_attachment', [$this, 'custom_delete_attachment']);

      if (in_array($pagenow, ['profile.php', 'user-edit.php'], true)) {
        add_action('admin_enqueue_scripts', [$this, 'custom_admin_enqueue_scripts']);
      }
    }

    public static function init() {
      new self();
    }

    /**
     * Enqueue JS and CSS used in admin screens.
     */
    public function custom_admin_enqueue_scripts() {
      wp_enqueue_media();
      wp_enqueue_style('sua', plugins_url('/css/style.min.css', __FILE__), [], SUA_PLUGIN_VERSION, 'all');
      wp_enqueue_script('sua', plugins_url('/js/scripts.min.js', __FILE__), ['jquery'], SUA_PLUGIN_VERSION, true);

      $profile_user_id = isset($_GET['user_id']) ? absint(wp_unslash($_GET['user_id'])) : get_current_user_id();
      $profile_user = get_userdata($profile_user_id);

      if ($profile_user && !empty($profile_user->user_email)) {
        $default_avatar_url = $this->get_default_avatar_url_by_email($profile_user->user_email, $this->avatar_size);
        $default_avatar_url_2x = $this->get_default_avatar_url_by_email($profile_user->user_email, $this->avatar_size * 2);

        wp_localize_script('sua', 'sua_obj', [
          'default_avatar_src' => $default_avatar_url,
          'default_avatar_srcset' => $default_avatar_url_2x ? $default_avatar_url_2x . ' 2x' : '',
          'input_name' => SUA_USER_META_KEY,
          'media_title' => __('Select profile picture', 'simple-user-avatar'),
          'media_button' => __('Use as profile picture', 'simple-user-avatar'),
        ]);
      }
    }

    /**
     * Build the default avatar URL for a given email.
     */
    private function get_default_avatar_url_by_email($user_email = '', $size = 96) {
      if (empty($user_email) || !is_email($user_email)) {
        return '';
      }

      $user_email = sanitize_email($user_email);
      $md5 = md5($user_email);

      $url = add_query_arg([
        's' => absint($size),
        'd' => 'mm',
        'r' => 'g',
      ], 'https://secure.gravatar.com/avatar/' . $md5);

      return esc_url($url);
    }

    /**
     * Render custom profile avatar field.
     */
    public function render_custom_user_profile_fields($user) {
      $attachment_id = absint(get_user_meta($user->ID, SUA_USER_META_KEY, true));
      ?>
      <table class="form-table">
        <tbody>
          <tr>
            <th scope="row">
              <label for="btn-media-add"><?php esc_html_e('Profile picture', 'simple-user-avatar'); ?></label>
            </th>
            <td>
              <?php echo get_avatar($user->ID, $this->avatar_size, '', $user->display_name, ['class' => 'sua-attachment-avatar']); ?>
              <p class="description <?php echo empty($attachment_id) ? '' : 'hidden'; ?>" id="sua-attachment-description"><?php esc_html_e("You're seeing the default profile picture.", 'simple-user-avatar'); ?></p>
              <div class="sua-btn-container">
                <button type="button" class="button" id="btn-media-add"><?php esc_html_e('Select', 'simple-user-avatar'); ?></button>
                <button type="button" class="button <?php echo empty($attachment_id) ? 'hidden' : ''; ?>" id="btn-media-remove"><?php esc_html_e('Remove', 'simple-user-avatar'); ?></button>
              </div>
              <input type="hidden" name="<?php echo esc_attr(SUA_USER_META_KEY); ?>" value="<?php echo esc_attr($attachment_id); ?>" />
            </td>
          </tr>
        </tbody>
      </table>
      <?php
    }

    /**
     * Store the attachment ID for the current profile.
     */
    public function update_custom_user_profile_fields($user_id) {
      $user_id = absint($user_id);

      if (!$user_id) {
        return false;
      }

      if (!current_user_can('manage_options') && get_current_user_id() !== $user_id) {
        return false;
      }

      $posted_id = isset($_POST[SUA_USER_META_KEY]) ? absint(wp_unslash($_POST[SUA_USER_META_KEY])) : 0;

      // No attachment submitted: the user removed the custom avatar.
      if (!$posted_id) {
        delete_user_meta($user_id, SUA_USER_META_KEY);

        return true;
      }

      // Validate the attachment before touching the meta, so an invalid ID does not delete the existing avatar.
      $attachment = get_post($posted_id);

      if (!$attachment || 'attachment' !== $attachment->post_type || 'inherit' !== $attachment->post_status && 'publish' !== $attachment->post_status) {
        return false;
      }

      // The attachment must be an image (excludes PDF, video, etc.).
      if (!wp_attachment_is_image($attachment)) {
        return false;
      }

      update_user_meta($user_id, SUA_USER_META_KEY, $posted_id);

      return true;
    }

    /**
     * Remove the custom avatar reference when the attachment is deleted.
     */
    public function custom_delete_attachment($post_id) {
      $post_id = absint($post_id);

      if (!$post_id) {
        return;
      }

      // With $user_id = 0 and $delete_all = true it removes the meta of every user using this attachment, in one query.
      delete_metadata('user', 0, SUA_USER_META_KEY, $post_id, true);
    }
  }

  add_action('plugins_loaded', ['SimpleUserAvatar_Admin', 'init']);
}
