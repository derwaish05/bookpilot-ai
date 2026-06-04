<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template/partial file, variables are local scope only.

$db               = new BPAI_Database();
$services         = $db->get_services();
$currency_symbol  = get_option( 'bpai_currency_symbol', '$' );
$service_categories = $db->get_categories( 'service' );
?>
<div class="wrap bpai-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Services', 'bookpilot-ai' ); ?></h1>
    <hr class="wp-header-end">

    <div class="bpai-two-col">
        <!-- Service List -->
        <div class="bpai-col-main">
            <div class="bpai-card">
                <div class="bpai-card-header">
                    <h2><?php esc_html_e( 'All Services', 'bookpilot-ai' ); ?></h2>
                </div>
                <table class="widefat bpai-table">
                    <thead>
                        <tr>
                            <th style="width:50px;"><?php esc_html_e( 'Image', 'bookpilot-ai' ); ?></th>
                            <th style="width:12px;"><?php esc_html_e( 'Color', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Name', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Price', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Actions', 'bookpilot-ai' ); ?></th>
                        </tr>
                    </thead>
                    <tbody id="bpai-services-list">
                        <?php if ( empty( $services ) ) : ?>
                            <tr id="bpai-no-services"><td colspan="7" style="text-align:center; padding:30px;" colspan="7">
                                <?php esc_html_e( 'No services yet. Add your first service.', 'bookpilot-ai' ); ?>
                            </td></tr>
                        <?php else : ?>
                            <?php foreach ( $services as $service ) : ?>
                                <tr id="service-row-<?php echo esc_attr( $service->id ); ?>">
                                    <td>
                                        <?php if ( ! empty( $service->feature_image ) ) : ?>
                                            <img src="<?php echo esc_url( $service->feature_image ); ?>" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:4px;display:block;">
                                        <?php else : ?>
                                            <div style="width:48px;height:48px;background:#f0f0f0;border-radius:4px;display:flex;align-items:center;justify-content:center;">
                                                <span class="dashicons dashicons-format-image" style="color:#bbb;font-size:22px;width:22px;height:22px;"></span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="bpai-color-dot" style="background:<?php echo esc_attr( $service->color ); ?>; width:16px; height:16px; border-radius:50%; display:inline-block;"></span>
                                    </td>
                                    <td>
                                        <strong><?php echo esc_html( $service->name ); ?></strong>
                                        <?php if ( $service->description ) : ?>
                                            <br><small><?php echo esc_html( wp_trim_words( $service->description, 10 ) ); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html( $currency_symbol . number_format( $service->price, 2 ) ); ?></td>
                                    <td>
                                        <span class="bpai-badge bpai-badge-<?php echo esc_attr( $service->status ); ?>">
                                            <?php echo esc_html( ucfirst( $service->status ) ); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" class="button button-small bpai-edit-service"
                                                data-service='<?php echo esc_attr( wp_json_encode( $service ) ); ?>'>
                                            <?php esc_html_e( 'Edit', 'bookpilot-ai' ); ?>
                                        </button>
                                        <button type="button" class="button button-small bpai-delete-service"
                                                data-service-id="<?php echo esc_attr( $service->id ); ?>">
                                            <?php esc_html_e( 'Delete', 'bookpilot-ai' ); ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add/Edit Form -->
        <div class="bpai-col-sidebar">
            <div class="bpai-card" id="bpai-service-form-card">
                <div class="bpai-card-header">
                    <h2 id="bpai-service-form-title"><?php esc_html_e( 'Add New Service', 'bookpilot-ai' ); ?></h2>
                </div>
                <div style="padding:15px;">
                    <input type="hidden" id="bpai-service-id" value="0">

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Service Name *', 'bookpilot-ai' ); ?></label>
                        <input type="text" id="bpai-service-name" class="widefat" placeholder="<?php esc_attr_e( 'e.g. Deep Tissue Massage', 'bookpilot-ai' ); ?>">
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Description', 'bookpilot-ai' ); ?></label>
                        <textarea id="bpai-service-description" class="widefat" rows="3" placeholder="<?php esc_attr_e( 'Short description...', 'bookpilot-ai' ); ?>"></textarea>
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Feature Image', 'bookpilot-ai' ); ?></label>
                        <div id="bpai-service-image-wrap" style="margin-bottom:8px;display:none;">
                            <img id="bpai-service-image-preview" src="" alt="" style="max-width:100%;height:120px;object-fit:cover;border-radius:6px;display:block;margin-bottom:6px;">
                        </div>
                        <input type="hidden" id="bpai-service-feature-image" value="">
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <button type="button" id="bpai-service-image-btn" class="button">
                                <span class="dashicons dashicons-format-image" style="margin-top:3px;"></span>
                                <?php esc_html_e( 'Select Image', 'bookpilot-ai' ); ?>
                            </button>
                            <button type="button" id="bpai-service-image-remove" class="button" style="display:none;color:#b32d2e;">
                                <?php esc_html_e( 'Remove Image', 'bookpilot-ai' ); ?>
                            </button>
                        </div>
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Price', 'bookpilot-ai' ); ?></label>
                        <input type="number" id="bpai-service-price" class="widefat" value="0" min="0" step="0.01">
                    </div>

                    <div class="bpai-form-row bpai-form-row-half">
                        <div>
                            <label><?php esc_html_e( 'Capacity', 'bookpilot-ai' ); ?></label>
                            <input type="number" id="bpai-service-capacity" class="widefat" value="1" min="1">
                        </div>
                        <div>
                            <label><?php esc_html_e( 'Color', 'bookpilot-ai' ); ?></label>
                            <input type="text" id="bpai-service-color" class="bpai-color-picker" value="#3858e9">
                        </div>
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Category', 'bookpilot-ai' ); ?></label>
                        <select id="bpai-service-category" class="widefat">
                            <option value=""><?php esc_html_e( '— No category —', 'bookpilot-ai' ); ?></option>
                            <?php foreach ( $service_categories as $cat ) : ?>
                                <option value="<?php echo esc_attr( $cat->id ); ?>" data-color="<?php echo esc_attr( $cat->color ); ?>">
                                    <?php echo esc_html( $cat->name ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ( empty( $service_categories ) ) : ?>
                        <p class="description">
                            <?php printf(
                                /* translators: %s = URL of the Categories page */
                                wp_kses( __( 'No categories yet. <a href="%s">Create one</a> first.', 'bookpilot-ai' ), array( 'a' => array( 'href' => array() ) ) ),
                                esc_url( admin_url( 'admin.php?page=bpai-categories' ) )
                            ); ?>
                        </p>
                        <?php endif; ?>
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Status', 'bookpilot-ai' ); ?></label>
                        <select id="bpai-service-status" class="widefat">
                            <option value="active"><?php esc_html_e( 'Active', 'bookpilot-ai' ); ?></option>
                            <option value="inactive"><?php esc_html_e( 'Inactive', 'bookpilot-ai' ); ?></option>
                        </select>
                    </div>

                    <div class="bpai-form-actions">
                        <button type="button" id="bpai-save-service-btn" class="button button-primary">
                            <?php esc_html_e( 'Save Service', 'bookpilot-ai' ); ?>
                        </button>
                        <button type="button" id="bpai-reset-service-btn" class="button">
                            <?php esc_html_e( 'Reset', 'bookpilot-ai' ); ?>
                        </button>
                    </div>
                    <div id="bpai-service-feedback" class="bpai-feedback" style="display:none;"></div>
                </div>
            </div>
        </div>
    </div>
</div>
