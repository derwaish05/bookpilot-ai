<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$db         = new BPAI_Database();
$categories = $db->get_categories();
?>
<div class="wrap bpai-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Categories', 'bookpilot-ai' ); ?></h1>
    <hr class="wp-header-end">

    <div class="bpai-two-col">
        <!-- Category List -->
        <div class="bpai-col-main">
            <div class="bpai-card">
                <div class="bpai-card-header">
                    <h2><?php esc_html_e( 'All Categories', 'bookpilot-ai' ); ?></h2>
                </div>
                <table class="widefat bpai-table">
                    <thead>
                        <tr>
                            <th style="width:14px;"><?php esc_html_e( 'Color', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Name', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Applies To', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Description', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Actions', 'bookpilot-ai' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $categories ) ) : ?>
                            <tr><td colspan="5" style="text-align:center;color:#999;padding:20px;">
                                <?php esc_html_e( 'No categories yet. Add one using the form →', 'bookpilot-ai' ); ?>
                            </td></tr>
                        <?php else : ?>
                            <?php foreach ( $categories as $cat ) :
                                $type_labels = array(
                                    'both'    => __( 'Staff & Services', 'bookpilot-ai' ),
                                    'service' => __( 'Services', 'bookpilot-ai' ),
                                    'staff'   => __( 'Staff', 'bookpilot-ai' ),
                                );
                                $cat_data = wp_json_encode( array(
                                    'id'          => $cat->id,
                                    'name'        => $cat->name,
                                    'type'        => $cat->type,
                                    'color'       => $cat->color,
                                    'description' => $cat->description,
                                ) );
                            ?>
                            <tr id="category-row-<?php echo esc_attr( $cat->id ); ?>">
                                <td>
                                    <span style="display:inline-block;width:16px;height:16px;border-radius:3px;background:<?php echo esc_attr( $cat->color ); ?>;vertical-align:middle;"></span>
                                </td>
                                <td><strong><?php echo esc_html( $cat->name ); ?></strong></td>
                                <td>
                                    <span class="bpai-badge" style="background:<?php echo esc_attr( $cat->color ); ?>20;color:<?php echo esc_attr( $cat->color ); ?>;border:1px solid <?php echo esc_attr( $cat->color ); ?>40;">
                                        <?php echo esc_html( $type_labels[ $cat->type ] ?? $cat->type ); ?>
                                    </span>
                                </td>
                                <td><small><?php echo esc_html( wp_trim_words( $cat->description, 10 ) ); ?></small></td>
                                <td>
                                    <button type="button" class="button button-small bpai-edit-category"
                                            data-category='<?php echo esc_attr( $cat_data ); ?>'>
                                        <?php esc_html_e( 'Edit', 'bookpilot-ai' ); ?>
                                    </button>
                                    <button type="button" class="button button-small bpai-delete-category"
                                            data-category-id="<?php echo esc_attr( $cat->id ); ?>">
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
            <div class="bpai-card" id="bpai-category-form-card">
                <div class="bpai-card-header">
                    <h2 id="bpai-category-form-title"><?php esc_html_e( 'Add New Category', 'bookpilot-ai' ); ?></h2>
                </div>
                <div style="padding:15px;">
                    <input type="hidden" id="bpai-category-id" value="0">

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Category Name *', 'bookpilot-ai' ); ?></label>
                        <input type="text" id="bpai-category-name" class="widefat" placeholder="<?php esc_attr_e( 'e.g. Wellness, Fitness...', 'bookpilot-ai' ); ?>">
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Applies To', 'bookpilot-ai' ); ?></label>
                        <select id="bpai-category-type" class="widefat">
                            <option value="both"><?php esc_html_e( 'Staff & Services', 'bookpilot-ai' ); ?></option>
                            <option value="service"><?php esc_html_e( 'Services only', 'bookpilot-ai' ); ?></option>
                            <option value="staff"><?php esc_html_e( 'Staff only', 'bookpilot-ai' ); ?></option>
                        </select>
                    </div>

                    <div class="bpai-form-row bpai-form-row-half">
                        <div>
                            <label><?php esc_html_e( 'Color', 'bookpilot-ai' ); ?></label>
                            <input type="text" id="bpai-category-color" class="bpai-color-picker" value="#6c757d">
                        </div>
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Description', 'bookpilot-ai' ); ?></label>
                        <textarea id="bpai-category-description" class="widefat" rows="2" placeholder="<?php esc_attr_e( 'Optional description...', 'bookpilot-ai' ); ?>"></textarea>
                    </div>

                    <div class="bpai-form-actions">
                        <button type="button" id="bpai-save-category-btn" class="button button-primary">
                            <?php esc_html_e( 'Save Category', 'bookpilot-ai' ); ?>
                        </button>
                        <button type="button" id="bpai-reset-category-btn" class="button">
                            <?php esc_html_e( 'Reset', 'bookpilot-ai' ); ?>
                        </button>
                    </div>
                    <div id="bpai-category-feedback" class="bpai-feedback" style="display:none;"></div>
                </div>
            </div>
        </div>
    </div>
</div>
