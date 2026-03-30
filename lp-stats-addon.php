<?php
/**
 * Plugin Name: LearnPress Stats Dashboard
 * Plugin URI:  https://github.com/hao1512005-ctrl/lp-stats-addon
 * Description: Plugin hiển thị bảng thống kê LearnPress ngoài Dashboard và qua Shortcode.
 * Version:     1.0.0
 * Author:      Sinh Viên
 * Text Domain: lp-stats-addon
 */

// Ngăn chặn truy cập trực tiếp vào file
if ( ! defined( 'ABSPATH' ) ) {
    exit; 
}

/**
 * Hàm truy vấn dữ liệu thống kê từ LearnPress
 */
function lpsa_get_learnpress_stats() {
    global $wpdb;

    // 1. Lấy tổng số khóa học hiện có (chỉ lấy các khóa học đã Publish)
    $total_courses = wp_count_posts( 'lp_course' )->publish;
    if ( empty( $total_courses ) ) {
        $total_courses = 0;
    }

    $table_user_items = $wpdb->prefix . 'learnpress_user_items';

    // Đảm bảo bảng LearnPress tồn tại để tránh lỗi SQL
    if ( $wpdb->get_var( "SHOW TABLES LIKE '$table_user_items'" ) != $table_user_items ) {
        return array( 'courses' => $total_courses, 'students' => 0, 'completed' => 0 );
    }

    // 2. Lấy tổng số học viên đã đăng ký (Đếm số user_id duy nhất có item_type là lp_course)
    $total_students = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(DISTINCT user_id) FROM $table_user_items WHERE item_type = %s",
        'lp_course'
    ) );

    // 3. Số lượng khóa học đã được hoàn thành (Đếm các record có status là completed)
    $completed_courses = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM $table_user_items WHERE item_type = %s AND status = %s",
        'lp_course',
        'completed'
    ) );

    return array(
        'courses'   => $total_courses,
        'students'  => $total_students ? $total_students : 0,
        'completed' => $completed_courses ? $completed_courses : 0,
    );
}

/**
 * Tạo Dashboard Widget trong trang quản trị Admin
 */
add_action( 'wp_dashboard_setup', 'lpsa_add_dashboard_widgets' );
function lpsa_add_dashboard_widgets() {
    wp_add_dashboard_widget(
        'lpsa_dashboard_widget',          // Widget ID
        'Thống kê LearnPress (Custom)',   // Tiêu đề Widget
        'lpsa_dashboard_widget_render'    // Hàm hiển thị nội dung
    );
}

function lpsa_dashboard_widget_render() {
    $stats = lpsa_get_learnpress_stats();
    echo '<ul style="font-size: 14px; line-height: 2;">';
    echo '<li><strong>Tổng số khóa học:</strong> <span style="color: blue;">' . esc_html( $stats['courses'] ) . '</span></li>';
    echo '<li><strong>Tổng số học viên đã đăng ký:</strong> <span style="color: green;">' . esc_html( $stats['students'] ) . '</span></li>';
    echo '<li><strong>Số lượng khóa học hoàn thành:</strong> <span style="color: red;">' . esc_html( $stats['completed'] ) . '</span></li>';
    echo '</ul>';
}

/**
 * Tạo Shortcode [lp_total_stats] hiển thị ngoài Frontend
 */
add_shortcode( 'lp_total_stats', 'lpsa_shortcode_render' );
function lpsa_shortcode_render() {
    $stats = lpsa_get_learnpress_stats();
    
    // Sử dụng ob_start() để bắt đầu bộ nhớ đệm output
    ob_start();
    ?>
    <div class="lp-stats-box" style="border: 1px solid #ccc; padding: 15px; border-radius: 5px; max-width: 300px;">
        <h3 style="margin-top: 0;">📊 Thống kê Khóa học</h3>
        <ul style="list-style-type: none; padding-left: 0;">
            <li style="margin-bottom: 10px;">📚 Tổng số khóa học: <strong><?php echo esc_html( $stats['courses'] ); ?></strong></li>
            <li style="margin-bottom: 10px;">👨‍🎓 Số học viên đăng ký: <strong><?php echo esc_html( $stats['students'] ); ?></strong></li>
            <li>🏆 Khóa học hoàn thành: <strong><?php echo esc_html( $stats['completed'] ); ?></strong></li>
        </ul>
    </div>
    <?php
    // Trả về nội dung đệm thay vì echo trực tiếp
    return ob_get_clean();
}