<?php
/**
 * School Admin News & Articles REST API + Public News Query Helper.
 *
 * Manages school news as standard WordPress `post` objects with strict role
 * authorization, sanitization, image MIME/content verification, and audit logging.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rowad_REST_News extends Rowad_REST_Base {

	const MAX_IMAGE_BYTES = 3145728; // 3 MB

	/**
	 * Register admin news REST endpoints under `rowad/v1`.
	 */
	public static function register() {
		$admin_perm = function () {
			return self::check_roles( array( Rowad_Roles::ROLE_ADMIN ) );
		};

		register_rest_route(
			self::NS,
			'/admin/news',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'list_news' ),
					'permission_callback' => $admin_perm,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'create_news' ),
					'permission_callback' => $admin_perm,
				),
			)
		);

		// POST is used for updates so PHP populates $_FILES on multipart/form-data requests.
		register_rest_route(
			self::NS,
			'/admin/news/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'update_news' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NS,
			'/admin/news/(?P<id>\d+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'delete_news' ),
				'permission_callback' => $admin_perm,
			)
		);
	}

	/**
	 * GET /admin/news — List portal-managed news posts with optional filters.
	 */
	public static function list_news( WP_REST_Request $request ) {
		$track  = sanitize_key( (string) $request->get_param( 'track' ) );
		$status = sanitize_key( (string) $request->get_param( 'status' ) );
		$search = sanitize_text_field( (string) $request->get_param( 'q' ) );

		$post_statuses = in_array( $status, array( 'publish', 'draft' ), true )
			? array( $status )
			: array( 'publish', 'draft' );

		$meta_query = array(
			array(
				'key'   => '_rowad_is_school_news',
				'value' => '1',
			),
		);

		if ( in_array( $track, array( 'national', 'international' ), true ) ) {
			$meta_query[] = array(
				'key'   => '_rowad_track',
				'value' => $track,
			);
		}

		$query_args = array(
			'post_type'      => 'post',
			'post_status'    => $post_statuses,
			'posts_per_page' => 100,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_query'     => $meta_query,
			'no_found_rows'  => true,
		);

		if ( '' !== $search ) {
			$query_args['s'] = $search;
		}

		$q     = new WP_Query( $query_args );
		$items = array();
		foreach ( $q->posts as $post ) {
			$items[] = self::format_post( $post );
		}

		return rest_ensure_response( array( 'items' => $items ) );
	}

	/**
	 * POST /admin/news — Create a new school news article.
	 */
	public static function create_news( WP_REST_Request $request ) {
		$validated = self::validate_payload( $request );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'post',
					'post_author'  => get_current_user_id(),
					'post_title'   => $validated['title'],
					'post_content' => $validated['content'],
					'post_excerpt' => $validated['excerpt'],
					'post_status'  => $validated['status'],
				)
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		update_post_meta( $post_id, '_rowad_is_school_news', '1' );
		update_post_meta( $post_id, '_rowad_track', $validated['track'] );
		update_post_meta( $post_id, '_rowad_news_category', $validated['category'] );

		$upload_res = self::handle_featured_image( $post_id );
		if ( is_wp_error( $upload_res ) ) {
			wp_delete_post( $post_id, true );
			return $upload_res;
		}

		Rowad_REST_Student_Affairs::log_audit(
			'news_created',
			'post',
			$post_id,
			null,
			array(
				'track'  => $validated['track'],
				'status' => $validated['status'],
				'title'  => $validated['title'],
			)
		);

		$post = get_post( $post_id );
		$res  = rest_ensure_response( array( 'item' => self::format_post( $post ) ) );
		$res->set_status( 201 );
		return $res;
	}

	/**
	 * POST /admin/news/{id} — Update an existing school news article.
	 */
	public static function update_news( WP_REST_Request $request ) {
		$post_id = (int) $request['id'];
		$post    = self::get_owned_news_post( $post_id );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$validated = self::validate_payload( $request );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		$updated = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post_id,
					'post_title'   => $validated['title'],
					'post_content' => $validated['content'],
					'post_excerpt' => $validated['excerpt'],
					'post_status'  => $validated['status'],
				)
			),
			true
		);

		if ( is_wp_error( $updated ) ) {
			return $updated;
		}

		update_post_meta( $post_id, '_rowad_track', $validated['track'] );
		update_post_meta( $post_id, '_rowad_news_category', $validated['category'] );

		if ( ! empty( $_FILES['image'] ) && isset( $_FILES['image']['error'] ) && UPLOAD_ERR_NO_FILE !== (int) $_FILES['image']['error'] ) {
			$upload_res = self::handle_featured_image( $post_id );
			if ( is_wp_error( $upload_res ) ) {
				return $upload_res;
			}
		} elseif ( '1' === sanitize_key( (string) $request->get_param( 'remove_image' ) ) ) {
			delete_post_thumbnail( $post_id );
		}

		Rowad_REST_Student_Affairs::log_audit(
			'news_updated',
			'post',
			$post_id,
			null,
			array(
				'track'  => $validated['track'],
				'status' => $validated['status'],
				'title'  => $validated['title'],
			)
		);

		return rest_ensure_response( array( 'item' => self::format_post( get_post( $post_id ) ) ) );
	}

	/**
	 * DELETE /admin/news/{id} — Move a school news article to trash (soft-delete).
	 */
	public static function delete_news( WP_REST_Request $request ) {
		$post_id = (int) $request['id'];
		$post    = self::get_owned_news_post( $post_id );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$trashed = wp_trash_post( $post_id );
		if ( ! $trashed ) {
			return new WP_Error( 'rowad_news_trash_failed', 'تعذر نقل المقال إلى سلة المحذوفات.', array( 'status' => 500 ) );
		}

		Rowad_REST_Student_Affairs::log_audit(
			'news_trashed',
			'post',
			$post_id,
			null,
			array(
				'title' => $post->post_title,
			)
		);

		return rest_ensure_response(
			array(
				'deleted' => true,
				'id'      => $post_id,
			)
		);
	}

	/**
	 * Fetch and verify a portal-managed news post exists and is not trashed.
	 */
	private static function get_owned_news_post( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || 'post' !== $post->post_type || 'trash' === $post->post_status ) {
			return new WP_Error( 'rowad_news_not_found', 'الخبر أو المقال غير موجود.', array( 'status' => 404 ) );
		}
		if ( '1' !== (string) get_post_meta( $post_id, '_rowad_is_school_news', true ) ) {
			return new WP_Error( 'rowad_news_not_found', 'هذا المنشور ليس ضمن أخبار البوابة.', array( 'status' => 404 ) );
		}
		return $post;
	}

	/**
	 * Validate and sanitize news form fields.
	 */
	private static function validate_payload( WP_REST_Request $request ) {
		$title    = sanitize_text_field( trim( (string) $request->get_param( 'title' ) ) );
		$track    = sanitize_key( (string) $request->get_param( 'track' ) );
		$category = sanitize_text_field( trim( (string) $request->get_param( 'category' ) ) );
		$status   = sanitize_key( (string) $request->get_param( 'status' ) );
		$content  = sanitize_textarea_field( trim( (string) $request->get_param( 'content' ) ) );
		$excerpt  = sanitize_textarea_field( trim( (string) $request->get_param( 'excerpt' ) ) );

		if ( '' === $title ) {
			return new WP_Error( 'rowad_invalid_title', 'عنوان الخبر أو المقال مطلوب.', array( 'status' => 400 ) );
		}
		if ( self::str_len( $title ) > 200 ) {
			return new WP_Error( 'rowad_title_too_long', 'العنوان يجب ألا يتجاوز 200 حرف.', array( 'status' => 400 ) );
		}

		if ( ! in_array( $track, array( 'national', 'international' ), true ) ) {
			$track = 'national';
		}

		if ( '' === $category ) {
			$category = ( 'international' === $track ) ? 'School News' : 'أخبار الأقسام';
		} elseif ( self::str_len( $category ) > 80 ) {
			$category = self::str_sub( $category, 0, 80 );
		}

		if ( ! in_array( $status, array( 'publish', 'draft' ), true ) ) {
			$status = 'publish';
		}

		if ( '' === $content ) {
			return new WP_Error( 'rowad_invalid_content', 'محتوى الخبر أو المقال مطلوب.', array( 'status' => 400 ) );
		}
		if ( self::str_len( $content ) > 15000 ) {
			return new WP_Error( 'rowad_content_too_long', 'محتوى المقال طويل جداً (الحد الأقصى 15,000 حرف).', array( 'status' => 400 ) );
		}

		if ( '' === $excerpt ) {
			$excerpt = wp_trim_words( $content, 28, '...' );
		} elseif ( self::str_len( $excerpt ) > 300 ) {
			$excerpt = self::str_sub( $excerpt, 0, 300 );
		}

		return array(
			'title'    => $title,
			'track'    => $track,
			'category' => $category,
			'status'   => $status,
			'content'  => $content,
			'excerpt'  => $excerpt,
		);
	}

	/**
	 * Strictly validate and attach an uploaded featured image (JPG/PNG/WebP, max 3 MB).
	 */
	private static function handle_featured_image( $post_id ) {
		if ( empty( $_FILES['image'] ) || ! isset( $_FILES['image']['error'] ) ) {
			return null;
		}

		$err_code = (int) $_FILES['image']['error'];
		if ( UPLOAD_ERR_NO_FILE === $err_code ) {
			return null;
		}
		if ( UPLOAD_ERR_OK !== $err_code ) {
			return new WP_Error( 'rowad_upload_error', 'فشل رفع الصورة. يرجى المحاولة بصورة أخرى.', array( 'status' => 400 ) );
		}

		$file_size = isset( $_FILES['image']['size'] ) ? (int) $_FILES['image']['size'] : 0;
		if ( $file_size <= 0 || $file_size > self::MAX_IMAGE_BYTES ) {
			return new WP_Error( 'rowad_image_too_large', 'حجم الصورة يجب ألا يتجاوز 3 ميجابايت.', array( 'status' => 400 ) );
		}

		$tmp_name  = isset( $_FILES['image']['tmp_name'] ) ? (string) $_FILES['image']['tmp_name'] : '';
		$orig_name = isset( $_FILES['image']['name'] ) ? sanitize_file_name( wp_unslash( (string) $_FILES['image']['name'] ) ) : '';

		if ( '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			return new WP_Error( 'rowad_upload_invalid', 'ملف الصورة المرفوع غير صالح.', array( 'status' => 400 ) );
		}

		$allowed_mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'webp'         => 'image/webp',
		);

		$checked = wp_check_filetype_and_ext( $tmp_name, $orig_name, $allowed_mimes );
		if ( empty( $checked['ext'] ) || empty( $checked['type'] ) || ! in_array( $checked['type'], array_values( $allowed_mimes ), true ) ) {
			return new WP_Error( 'rowad_image_type_rejected', 'يُسمح فقط برفع صور JPG أو PNG أو WebP.', array( 'status' => 400 ) );
		}

		$img_info = @getimagesize( $tmp_name ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! is_array( $img_info ) || empty( $img_info[0] ) || empty( $img_info[1] ) || empty( $img_info['mime'] ) || ! in_array( $img_info['mime'], array_values( $allowed_mimes ), true ) ) {
			return new WP_Error( 'rowad_image_corrupt', 'الملف المرفوع ليس صورة صالحة.', array( 'status' => 400 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$attachment_id = media_handle_upload(
			'image',
			$post_id,
			array(),
			array(
				'test_form' => false,
				'mimes'     => $allowed_mimes,
			)
		);

		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}

		set_post_thumbnail( $post_id, $attachment_id );
		return $attachment_id;
	}

	/**
	 * Format a WP_Post into the admin REST payload shape.
	 */
	public static function format_post( WP_Post $post ) {
		$track    = (string) get_post_meta( $post->ID, '_rowad_track', true );
		$track    = in_array( $track, array( 'national', 'international' ), true ) ? $track : 'national';
		$category = (string) get_post_meta( $post->ID, '_rowad_news_category', true );
		if ( '' === $category ) {
			$category = ( 'international' === $track ) ? 'School News' : 'أخبار الأقسام';
		}
		$thumb_id  = (int) get_post_thumbnail_id( $post->ID );
		$image_url = $thumb_id ? (string) wp_get_attachment_image_url( $thumb_id, 'large' ) : '';
		$author    = get_the_author_meta( 'display_name', $post->post_author );

		$public_url = ( 'international' === $track )
			? Rowad_Router::get_url( 'international' ) . '#news-' . $post->ID
			: Rowad_Router::get_url( 'national-news' ) . '#news-' . $post->ID;

		return array(
			'id'           => (int) $post->ID,
			'title'        => $post->post_title,
			'excerpt'      => $post->post_excerpt ? $post->post_excerpt : wp_trim_words( $post->post_content, 28, '...' ),
			'content'      => $post->post_content,
			'track'        => $track,
			'category'     => $category,
			'status'       => $post->post_status,
			'date'         => get_the_date( 'Y-m-d', $post ),
			'author_name'  => $author ? $author : 'الإدارة المدرسية',
			'thumbnail_id' => $thumb_id,
			'image_url'    => $image_url,
			'public_url'   => $public_url,
		);
	}

	private static function str_len( $s ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $s, 'UTF-8' ) : strlen( $s );
	}

	private static function str_sub( $s, $start, $len ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $s, $start, $len, 'UTF-8' ) : substr( $s, $start, $len );
	}
}

/**
 * Query published school news posts for public pages, falling back/merging with
 * static national seeded news items so pre-seeded school stories stay visible.
 */
function rowad_get_news_items( $track = 'national', $limit = 20 ) {
	$track = in_array( $track, array( 'national', 'international' ), true ) ? $track : 'national';
	$uri   = get_template_directory_uri();

	$q = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, (int) $limit ),
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
			'meta_query'     => array(
				array(
					'key'   => '_rowad_is_school_news',
					'value' => '1',
				),
				array(
					'key'   => '_rowad_track',
					'value' => $track,
				),
			),
		)
	);

	$items = array();
	foreach ( $q->posts as $post ) {
		$formatted = Rowad_REST_News::format_post( $post );
		$raw_lines = preg_split( '/\r\n|\r|\n/', trim( (string) $post->post_content ) );
		$body      = array_values(
			array_filter(
				array_map( 'trim', (array) $raw_lines ),
				function ( $line ) {
					return '' !== $line;
				}
			)
		);
		if ( empty( $body ) && '' !== $formatted['excerpt'] ) {
			$body = array( $formatted['excerpt'] );
		}

		$items[] = array(
			'id'        => 'news-' . $post->ID,
			'wp_id'     => (int) $post->ID,
			'title'     => $formatted['title'],
			'category'  => $formatted['category'],
			'date'      => $formatted['date'],
			'author'    => $formatted['author_name'],
			'image_url' => $formatted['image_url'] ? $formatted['image_url'] : $uri . '/assets/media/campus-exterior.jpeg',
			'excerpt'   => $formatted['excerpt'],
			'body'      => $body,
		);
	}

	if ( 'national' === $track && function_exists( 'rowad_get_national_content' ) ) {
		$static = rowad_get_national_content();
		if ( ! empty( $static['news'] ) && is_array( $static['news'] ) ) {
			foreach ( $static['news'] as $st ) {
				$items[] = array(
					'id'        => $st['id'],
					'wp_id'     => 0,
					'title'     => $st['title'],
					'category'  => $st['category'],
					'date'      => $st['date'],
					'author'    => $st['author'],
					'image_url' => $uri . '/assets/media/' . $st['image'],
					'excerpt'   => $st['excerpt'],
					'body'      => $st['body'],
				);
			}
		}
	}

	return array_slice( $items, 0, max( 1, (int) $limit ) );
}
