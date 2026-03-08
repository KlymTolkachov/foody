<?php
/*
Plugin Name:  Foody Ads.txt Manager
Description:  Dynamic ads.txt content per site in WordPress Multisite
Version:      1.0.0
Author:       Foody Team
*/

// Intercept ads.txt requests
add_action('init', function() {
    if ($_SERVER['REQUEST_URI'] === '/ads.txt' || $_SERVER['REQUEST_URI'] === '/ads.txt/') {
        $blog_id = get_current_blog_id();
        $custom_content = get_site_option('foody_ads_txt_content_' . $blog_id);
        
        // If no custom content, try to load from default file
        if (empty($custom_content)) {
            $default_file = ABSPATH . 'ads.txt';
            if (file_exists($default_file)) {
                $custom_content = file_get_contents($default_file);
            }
        }
        
        // Send content as plain text
        header('Content-Type: text/plain; charset=utf-8');
        echo $custom_content;
        exit;
    }
}, 0);

// Add admin menu for main site only
add_action('admin_menu', function() {
    if (is_main_site()) {
        add_options_page(
            'Ads.txt Manager',
            'Ads.txt Manager',
            'manage_options',
            'foody-ads-txt-manager',
            'foody_ads_txt_admin_page'
        );
    }
});

// Admin page content
function foody_ads_txt_admin_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    
    // Handle form submission
    if (isset($_POST['foody_ads_txt_save']) && check_admin_referer('foody_ads_txt_save', 'foody_ads_txt_nonce')) {
        $blog_id = intval($_POST['blog_id']);
        $content = wp_unslash($_POST['ads_txt_content']);
        update_site_option('foody_ads_txt_content_' . $blog_id, $content);
        echo '<div class="notice notice-success"><p>Ads.txt saved for site ID: ' . $blog_id . '</p></div>';
    }
    
    // Get all sites
    $sites = get_sites(['number' => 100]);
    $current_blog_id = isset($_GET['site']) ? intval($_GET['site']) : get_current_blog_id();
    
    ?>
    <div class="wrap">
        <h1>Ads.txt Manager</h1>
        <p>Manage ads.txt content for each site in the network.</p>
        
        <h2>Select Site</h2>
        <form method="get">
            <input type="hidden" name="page" value="foody-ads-txt-manager">
            <select name="site" onchange="this.form.submit()">
                <?php foreach ($sites as $site): ?>
                    <option value="<?php echo $site->blog_id; ?>" <?php selected($current_blog_id, $site->blog_id); ?>>
                        <?php 
                        switch_to_blog($site->blog_id);
                        echo get_bloginfo('name') . ' (' . $site->domain . $site->path . ')';
                        restore_current_blog();
                        ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        
        <h2>Edit Ads.txt for Site ID: <?php echo $current_blog_id; ?></h2>
        <?php
        switch_to_blog($current_blog_id);
        $site_url = home_url('/ads.txt');
        restore_current_blog();
        ?>
        <p>Preview: <a href="<?php echo esc_url($site_url); ?>" target="_blank"><?php echo esc_html($site_url); ?></a></p>
        
        <form method="post">
            <?php wp_nonce_field('foody_ads_txt_save', 'foody_ads_txt_nonce'); ?>
            <input type="hidden" name="blog_id" value="<?php echo $current_blog_id; ?>">
            <textarea name="ads_txt_content" rows="20" style="width: 100%; font-family: monospace;"><?php 
                echo esc_textarea(get_site_option('foody_ads_txt_content_' . $current_blog_id));
            ?></textarea>
            <p>
                <button type="submit" name="foody_ads_txt_save" class="button button-primary">Save Ads.txt</button>
            </p>
        </form>
        
        <h3>Instructions</h3>
        <ul>
            <li>Each site can have its own ads.txt content</li>
            <li>If no custom content is set, the default /web/ads.txt file will be used</li>
            <li>Changes take effect immediately</li>
            <li>Format: <code>domain.com, publisher_id, RELATIONSHIP, certification_authority_id</code></li>
        </ul>
    </div>
    <?php
}
