<?php
if (!is_user_logged_in()) {
    echo '<div class="er-dashboard-login">' . __('Please log in to access your referral dashboard.', 'email-referral') . '</div>';
    return;
}

$current_user = wp_get_current_user();
$products = ER_DB::get_all_plugin_products();

// Load all referrals for this user, grouped by product and slot
$user_referrals = ER_DB::get_user_referral_slots_grouped($current_user->ID);

// Helper to check if product is in cart
if ( ! function_exists('er_is_product_in_cart') ) {
    function er_is_product_in_cart($wc_product_id) {
        if (!function_exists('WC') || !WC()->cart) return false;
        foreach (WC()->cart->get_cart() as $cart_item) {
            if ($cart_item['product_id'] == $wc_product_id) {
                return true;
            }
        }
        return false;
    }
}
?>
<style>
.er-referral-product-box {
    border: 1px solid #e2e2e2;
    border-radius: 10px;
    margin: 30px 0;
    padding: 28px 28px 20px 28px;
    background: #fff;
    box-shadow: 0 2px 12px #f0f0f0;
    max-width: 600px;
    position: relative;
}
.er-product-img {
    width: 90px;
    height: 90px;
    object-fit: cover;
    margin-bottom: 15px;
    border-radius: 9px;
    background: #f5f5f5;
}
.er-referral-slot-row {
    display: flex; align-items: center; gap: 12px; margin-bottom: 14px;
}
.er-referral-slot-row input[type=email] {
    min-width: 220px;
}
.er-status {
    font-size: 0.98em; font-weight: 600; padding: 3px 13px; border-radius: 13px;
    margin-left: 6px;
}
.verified { color: #237804; background: #d9f7be; border: 1px solid #b7eb8f; }
.pending { color: #ad8b00; background: #fffbe6; border: 1px solid #ffe58f; }
.failed { color: #cf1322; background: #fff1f0; border: 1px solid #ffa39e; }
.er-unlock-btn.unlocked { background: #389e0d; border-color: #b7eb8f; color: #fff; margin-top: 10px; }
.er-unlock-btn.locked { background: #eaeaea; border-color: #ddd; color: #aaa; margin-top: 10px; cursor: not-allowed; }
.er-change-email-btn {
    background: #e67e22;
    color: #fff;
    padding: 5px 13px;
    border-radius: 4px;
    border: none;
    font-size: 0.95em;
    cursor: pointer;
}
.er-change-email-btn:disabled {
    background: #ccc;
    cursor: not-allowed;
}
/* --- Add Styles for Share Button/Popup --- */
.er-share-btn {
    background: #c00;
    color: #fff;
    padding: 8px 18px;
    border-radius: 5px;
    border: none;
    cursor: pointer;
    font-weight: bold;
    margin-top: 14px;
    margin-left: 10px;
}
.er-share-popup {
    position: absolute;
    right: 20px;
    bottom: 60px;
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 18px 22px;
    box-shadow: 0 5px 18px #ddd;
    z-index: 10;
    min-width: 210px;
    display: none;
}
.er-share-popup h4 {
    margin-top: 0;
    margin-bottom: 12px;
    font-size: 1.1em;
}
.er-share-popup .er-share-link {
    display: flex;
    align-items: center;
    margin-bottom: 8px;
    color: #444;
    text-decoration: none;
    font-weight: 600;
    border-radius: 4px;
    padding: 6px 0;
    font-size: 1.07em;
    transition: background 0.2s;
}
.er-share-popup .er-share-link:hover {
    background: #f0f0f0;
}
.er-share-popup .er-share-icon {
    font-size: 1.25em;
    width: 28px;
    text-align: center;
    margin-right: 7px;
}
.er-share-popup .er-close-share {
    background: #eee;
    color: #333;
    border: none;
    border-radius: 3px;
    padding: 4px 10px;
    cursor: pointer;
    float: right;
    font-size: 0.95em;
    margin-top: -6px;
    margin-bottom: 5px;
}
</style>

<div class="er-dashboard-products">
<?php foreach ($products as $product):
    $slots = isset($user_referrals[$product->id]) ? $user_referrals[$product->id] : [];
    $verified_count = 0;
    $wc_product_id = isset($product->wc_product_id) ? intval($product->wc_product_id) : 0;
    $has_used_discount = ER_DB::has_used_referral_discount($current_user->ID, $product->id);
    $is_in_cart = er_is_product_in_cart($wc_product_id);

    // Unique referral link (customize as needed!)
    $site_url = get_site_url();
    $referral_token = isset($slots[0]->referral_token) ? $slots[0]->referral_token : '';
    $referral_url = $referral_token ? $site_url . '/?ref=' . $referral_token . '&product_id=' . $product->id : $site_url . '/?product_id=' . $product->id;
?>
    <div class="er-referral-product-box" data-product-id="<?php echo esc_attr($product->id); ?>" style="position:relative;">
        <?php if ($product->image_id): ?>
            <img src="<?php echo esc_url(wp_get_attachment_url($product->image_id)); ?>" class="er-product-img" alt="Product" />
        <?php endif; ?>
        <h3><?php echo esc_html($product->name); ?></h3>
        <p><?php echo esc_html($product->description); ?></p>
        <p>
            <del><?php echo wc_price($product->price); ?></del>
            <strong><?php echo wc_price($product->final_price); ?></strong>
        </p>
        <div class="er-referral-slots">
        <?php for ($i=0; $i<5; $i++):
            $ref = isset($slots[$i]) ? $slots[$i] : null;
            $email = $ref && $ref->email ? $ref->email : '';
            $verified = $ref && $ref->verified ? true : false;
            $status = '';
            $status_class = '';
            $referral_id = $ref && isset($ref->id) ? $ref->id : '';
            if ($email) {
                if ($verified) {
                    $status = __('Verified', 'email-referral');
                    $status_class = 'verified';
                    $verified_count++;
                } else {
                    $status = __('Pending', 'email-referral');
                    $status_class = 'pending';
                }
            }
        ?>
            <div class="er-referral-slot-row" data-slot="<?php echo $i; ?>" data-referral-id="<?php echo esc_attr($referral_id); ?>">
                <input type="email"
                       class="er-referral-slot-email"
                       value="<?php echo esc_attr($email); ?>"
                       placeholder="<?php esc_attr_e('Enter email', 'email-referral'); ?>"
                       <?php echo $email ? 'readonly' : ''; ?> />
                <span class="er-status <?php echo $status_class; ?>" style="<?php echo $email ? '' : 'display:none;'; ?>"><?php echo $status; ?></span>
                <?php if ($email && !$verified): ?>
                    <button class="er-change-email-btn"><?php _e('Change Email', 'email-referral'); ?></button>
                    <button class="button er-referral-slot-submit" style="display:none;"><?php _e('Send', 'email-referral'); ?></button>
                <?php elseif (!$email): ?>
                    <button class="button er-referral-slot-submit"><?php _e('Send', 'email-referral'); ?></button>
                <?php endif; ?>
            </div>
        <?php endfor; ?>
        </div>
        <?php if ($verified_count === 5): ?>
            <?php if ($has_used_discount): ?>
                <button class="button er-unlock-btn locked" disabled><?php _e('Discount Used', 'email-referral'); ?></button>
            <?php elseif ($is_in_cart): ?>
                <button class="button er-unlock-btn locked" disabled><?php _e('Already in Cart', 'email-referral'); ?></button>
            <?php elseif (class_exists('ER_WooCommerce') && method_exists('ER_WooCommerce', 'get_discount_checkout_url')): ?>
                <a href="<?php echo esc_url(ER_WooCommerce::get_discount_checkout_url($product)); ?>" class="button er-unlock-btn unlocked"><?php _e('Unlock Discount', 'email-referral'); ?></a>
            <?php else: ?>
                <button class="button er-unlock-btn locked" disabled><?php _e('Discount URL not available', 'email-referral'); ?></button>
            <?php endif; ?>
        <?php else: ?>
            <button class="button er-unlock-btn locked" disabled><?php _e('Unlock Discount', 'email-referral'); ?></button>
        <?php endif; ?>
        <!-- SHARE BUTTON -->
        <button class="er-share-btn" data-referral-url="<?php echo esc_url($referral_url); ?>"><?php _e('Share', 'email-referral'); ?></button>
       <div class="er-share-popup">
    <button class="er-close-share"><?php _e('Close', 'email-referral'); ?></button>
    <h4><?php _e('Share this referral', 'email-referral'); ?></h4>
    <a class="er-share-link er-share-instagram"
       href="https://www.instagram.com/?url=<?php echo urlencode($referral_url); ?>"
       target="_blank">
        <span class="er-share-icon"><i class="fab fa-instagram"></i></span><?php _e('Share on Instagram', 'email-referral'); ?>
    </a>
    <a class="er-share-link er-share-facebook"
       href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($referral_url); ?>"
       target="_blank">
        <span class="er-share-icon"><i class="fab fa-facebook"></i></span><?php _e('Share on Facebook', 'email-referral'); ?>
    </a>
    <a class="er-share-link er-share-twitter"
       href="https://twitter.com/intent/tweet?url=<?php echo urlencode($referral_url); ?>&text=<?php echo urlencode('Check out this offer!'); ?>"
       target="_blank">
        <span class="er-share-icon"><i class="fab fa-twitter"></i></span><?php _e('Share on Twitter', 'email-referral'); ?>
    </a>
    <a class="er-share-link er-share-tiktok"
       href="https://www.tiktok.com/share?url=<?php echo urlencode($referral_url); ?>"
       target="_blank">
        <span class="er-share-icon"><i class="fab fa-tiktok"></i></span><?php _e('Share on TikTok', 'email-referral'); ?>
    </a>
</div>
    </div>
<?php endforeach; ?>
</div>
<script>
jQuery(function($){
    // Normal send for new referrals
    $('.er-dashboard-products').on('click', '.er-referral-slot-submit', function(e){
        e.preventDefault();
        var btn = $(this);
        var row = btn.closest('.er-referral-slot-row');
        var card = btn.closest('.er-referral-product-box');
        var product_id = card.data('product-id');
        var slot = row.data('slot');
        var email_input = row.find('.er-referral-slot-email');
        var email = email_input.val().trim();
        var status_span = row.find('.er-status');
        var referral_id = row.data('referral-id');
        // If input is not readonly and referral_id exists, trigger change AJAX
        if (referral_id && !email_input.prop('readonly')) {
            if (!email || !/^\S+@\S+\.\S+$/.test(email)) {
                status_span.text('<?php echo esc_js(__('Please enter a valid email.', 'email-referral')); ?>')
                    .removeClass().addClass('er-status failed').show();
                return;
            }
            btn.prop('disabled', true);
            status_span.text('<?php echo esc_js(__('Updating...', 'email-referral')); ?>')
                .removeClass().addClass('er-status pending').show();
            $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                action: 'er_change_referral_email',
                referral_id: referral_id,
                product_id: product_id,
                email: email,
                nonce: '<?php echo wp_create_nonce('er_referral_nonce'); ?>'
            }, function(res){
                btn.prop('disabled', false);
                if (res.success) {
                    email_input.val(email).prop('readonly', true);
                    btn.hide();
                    row.find('.er-change-email-btn').show();
                    status_span.text('<?php echo esc_js(__('Pending', 'email-referral')); ?>')
                        .removeClass().addClass('er-status pending').show();
                } else {
                    status_span.text(res.data && res.data.message ? res.data.message : 'Error')
                        .removeClass().addClass('er-status failed').show();
                }
            });
            return;
        }
        // Otherwise, normal create AJAX for empty slot
        if (!email || !/^\S+@\S+\.\S+$/.test(email)) {
            status_span.text('<?php echo esc_js(__('Please enter a valid email.', 'email-referral')); ?>')
                .removeClass().addClass('er-status failed').show();
            return;
        }
        btn.prop('disabled', true);
        status_span.text('<?php echo esc_js(__('Sending...', 'email-referral')); ?>')
            .removeClass().addClass('er-status pending').show();
        $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
            action: 'er_submit_referral_email',
            product_id: product_id,
            slot: slot,
            email: email,
            nonce: '<?php echo wp_create_nonce('er_referral_nonce'); ?>'
        }, function(res){
            btn.prop('disabled', false);
            if (res.success) {
                email_input.val(email).prop('readonly', true);
                btn.hide();
                status_span.text('<?php echo esc_js(__('Pending', 'email-referral')); ?>')
                    .removeClass().addClass('er-status pending').show();
            } else {
                status_span.text(res.data && res.data.message ? res.data.message : 'Error')
                    .removeClass().addClass('er-status failed').show();
            }
        });
    });

    // Change email handler for pending referrals
    $('.er-dashboard-products').on('click', '.er-change-email-btn', function(e){
        e.preventDefault();
        var btn = $(this);
        var row = btn.closest('.er-referral-slot-row');
        var email_input = row.find('.er-referral-slot-email');
        var status_span = row.find('.er-status');
        email_input.prop('readonly', false).val('').focus();
        btn.hide();
        status_span.text('').hide();
        row.find('.er-referral-slot-submit').show();
    });

    // --- SHARE BUTTON LOGIC ---
    $('.er-dashboard-products').on('click', '.er-share-btn', function(e){
        e.preventDefault();
        var btn = $(this);
        var box = btn.closest('.er-referral-product-box');
        // Hide all other popups
        $('.er-share-popup').hide();
        // Show this popup
        box.find('.er-share-popup').show();
    });
    $('.er-dashboard-products').on('click', '.er-close-share', function(e){
        e.preventDefault();
        $(this).closest('.er-share-popup').hide();
    });
    // Hide popup if click outside
    $(document).on('mousedown', function(e){
        $('.er-share-popup').each(function(){
            var popup = $(this);
            if (popup.is(':visible') && !popup.is(e.target) && popup.has(e.target).length === 0 && !$(e.target).hasClass('er-share-btn')) {
                popup.hide();
            }
        });
    });
});
</script>