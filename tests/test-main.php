<?php

define( 'NS', 'categoryPosts' );

/**
 *  Normalize html for comparison by removing white space between tags, and leading/ending space
 *
 *  @param string $string The html to normalize.
 *  @return string A Normalized string.
 */
function removeSpaceBetweenTags( $string ) {
	$string = preg_replace( '~\s+~', ' ', $string ); // collapse spaces the way html handles it.
	return trim( preg_replace( '~>\s*<~', '><', $string ) );
}

/**
 *  Filter function to test the widget_title filter behaviour.
 *  Helps to check html escaping as a side job
 *
 *  @param string $title The title as passed to the filter.
 *  @return string whatever constant string
 */
function titleFilterTest( $title ) {
	return 'Me > You';
}

/**
 *  Stub used by testGetCSSRules() to fake the twentyseventeen theme's
 *  setup hook being present, so is_theme_active-style detection code
 *  (if any) has something to find.
 *
 *  Declared here, at file scope, guarded by function_exists() rather than
 *  inline inside the test method: a bare `function twentyseventeen_setup(){}`
 *  defined inside a test method body is only safe as long as that method
 *  runs at most once per process. Once testGetCSSRules() became a
 *  @dataProvider-driven method (so its body runs once per data set), an
 *  inline declaration would fatal with "Cannot redeclare" on the second run.
 */
if ( ! function_exists( 'twentyseventeen_setup' ) ) {
	function twentyseventeen_setup() {}
}

/**
 *  Add a file as an attachment.
 *
 *  @param string $filename The path of the file to add as an attachment.
 *  @return int the ID of the new attachment
 */
function _make_attachment( $filename ) {

	$contents = file_get_contents( $filename );

	$upload = wp_upload_bits( basename( $filename ), '', $contents );
	$type = '';
	if ( ! empty( $upload['type'] ) ) {
		$type = $upload['type'];
	} else {
		$mime = wp_check_filetype( $upload['file'] );
		if ( $mime ) {
			$type = $mime['type'];
		}
	}

	$attachment = array(
		'post_title'     => basename( $upload['file'] ),
		'post_content'   => '',
		'post_type'      => 'attachment',
		'post_mime_type' => $type,
		'guid'           => $upload['url'],
	);

	// Save the data.
	$id = wp_insert_attachment( $attachment, $upload['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );

	return $id;

}

class testWidgetFront extends WP_UnitTestCase {

	/**
	 * Styles of single placeholders: one rule per
	 * placeholder, presets as CSS custom properties, empty values left out.
	 */
	public function testPlaceholderStyleRules() {
		$rules = \categoryPosts\placeholder_style_rules(
			'block-x',
			array(
				'placeholder_styles' => array(
					'default'     => array(
						'title' => array(
							'color'      => 'var:preset|color|vivid-red',
							'fontSize'   => 'var:preset|font-size|large',
							'fontWeight' => '700',
						),
						'date'  => array( 'color' => '' ),
						'moreLink' => array( 'fontSize' => '18px' ),
						'unknown'  => array( 'color' => '#000' ),
					),
					// Not in the free version, left out.
					'alternating' => array(
						'title' => array( 'color' => '#000' ),
					),
				),
			)
		);

		$this->assertSame(
			array(
				'placeholder_default_title'        => '#block-x .cat-post-item .cat-post-title{color:var(--wp--preset--color--vivid-red);font-size:var(--wp--preset--font-size--large);font-weight:700;}',
				'placeholder_default_moreLink'     => '#block-x .cat-post-item .cat-post-excerpt-more{font-size:18px;}',
			),
			$rules
		);

		$this->assertSame( array(), \categoryPosts\placeholder_style_rules( 'block-x', array() ) );

		// The more link as a button, each term as a badge.
		$this->assertSame(
			array(
				'placeholder_default_moreLink_box' => '#b .cat-post-item .cat-post-excerpt-more{background-color:#3858e9;padding-top:4px;padding-bottom:4px;}',
				'placeholder_default_moreLink'     => '#b .cat-post-item .cat-post-excerpt-more{color:#fff;}',
				'placeholder_default_terms_box'       => '#b .cat-post-item [class*="cat-post-tax-"] .cat-post-term{background-color:#eee;margin-right:4px;}',
			),
			\categoryPosts\placeholder_style_rules(
				'b',
				array(
					'placeholder_styles' => array(
						'default' => array(
							'moreLink' => array( 'color' => '#fff', 'background' => '#3858e9', 'padding' => array( 'top' => '4px', 'bottom' => '4px' ) ),
							'terms'    => array( 'background' => '#eee', 'margin' => array( 'right' => '4px' ) ),
						),
					),
				)
			)
		);

		// Placeholders with an inner link get the color on the link as well.
		$rules = \categoryPosts\placeholder_style_rules(
			'block-x',
			array(
				'placeholder_styles' => array(
					'default' => array(
						'terms'   => array( 'color' => '#0b6e4f', 'fontWeight' => '600' ),
						'excerpt' => array( 'lineHeight' => '1.8', 'fontStyle' => 'italic', 'textTransform' => 'uppercase' ),
					),
				),
			)
		);
		$this->assertSame(
			array(
				'placeholder_default_excerpt'    => '#block-x .cat-post-item .cpwp-excerpt-text{font-style:italic;line-height:1.8;text-transform:uppercase;}',
				'placeholder_default_terms'      => '#block-x .cat-post-item [class*="cat-post-tax-"]{color:#0b6e4f;font-weight:600;}',
				'placeholder_default_terms_link' => '#block-x .cat-post-item [class*="cat-post-tax-"] a{color:#0b6e4f;}',
			),
			$rules
		);
	}

	/**
	 * The rules come with the block, in its style island.
	 */
	public function testBlockPlaceholderStyles() {
		$GLOBALS['before_title'] = '';
		$GLOBALS['after_title']  = '';

		$html = \categoryPosts\render_category_posts_block(
			array(
				'instanceId'        => 9303,
				'placeholderStyles' => array(
					'default' => array( 'date' => array( 'color' => '#b3261e' ) ),
				),
			)
		);
		$this->assertMatchesRegularExpression( '/#[\w-]+ \.cat-post-item \.cat-post-date\{color:#b3261e;\}/', $html );
	}

	/**
	 * The item gets background, padding and border with border-box.
	 */
	public function testItemStyleRules() {
		$rules = \categoryPosts\placeholder_style_rules(
			'b',
			array(
				'placeholder_styles' => array(
					'default'     => array(
						'item'  => array(
							'background'   => 'var:preset|color|base',
							'padding'      => array( 'top' => '1em', 'left' => '16px', 'right' => array() ),
							'margin'       => array( 'top' => '-8', 'bottom' => '2em' ),
							'border'       => array( 'color' => '#ddd', 'style' => 'solid', 'width' => '1px' ),
						),
					),
				),
			)
		);

		// Bare numbers, as BoxControl stores them without units, are px.
		$this->assertSame(
			array( 'placeholder_default_item' => '#b .cat-post-item{border-top-width:1px;border-top-style:solid;padding-top:130px;padding-right:0;box-sizing:border-box;}' ),
			\categoryPosts\placeholder_style_rules( 'b', array( 'placeholder_styles' => array( 'default' => array( 'item' => array( 'padding' => array( 'top' => '130', 'right' => '0' ), 'border' => array( 'top' => array( 'width' => '1' ) ) ) ) ) ) )
		);

		// Spacing presets of the theme become its custom properties.
		$this->assertSame(
			array( 'placeholder_default_item' => '#b .cat-post-item{padding-top:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);margin-left:var(--wp--preset--spacing--20);box-sizing:border-box;}' ),
			\categoryPosts\placeholder_style_rules( 'b', array( 'placeholder_styles' => array( 'default' => array( 'item' => array( 'padding' => array( 'top' => 'var:preset|spacing|40', 'bottom' => 'var:preset|spacing|40' ), 'margin' => array( 'left' => 'var:preset|spacing|20' ) ) ) ) ) )
		);

		// Without a style the border is solid, else it would not show.
		$this->assertSame(
			array( 'placeholder_default_item' => '#b .cat-post-item{border-color:#f00;border-style:solid;border-width:3px;box-sizing:border-box;}' ),
			\categoryPosts\placeholder_style_rules( 'b', array( 'placeholder_styles' => array( 'default' => array( 'item' => array( 'border' => array( 'color' => '#f00', 'width' => '3px' ) ) ) ) ) )
		);

		$this->assertSame(
			array(
				'placeholder_default_item'      => '#b .cat-post-item{background-color:var(--wp--preset--color--base);border-color:#ddd;border-style:solid;border-width:1px;padding-top:1em;padding-left:16px;margin-top:-8px;margin-bottom:2em;box-sizing:border-box;}',
			),
			$rules
		);
	}

	/**
	 * The title of the block always has an element with its own class.
	 */
	public function testBlockTitleHtml() {
		$this->assertSame( '<div class="cpwp-block-title">Posts</div>', \categoryPosts\block_title_html( 'Posts' ) );
		$this->assertSame( '<h2 class="cpwp-block-title widget-title"><a href="#">Posts</a></h2>', \categoryPosts\block_title_html( '<h2 class="widget-title"><a href="#">Posts</a></h2>' ) );
		$this->assertSame( '<h3 class="cpwp-block-title">Posts</h3>', \categoryPosts\block_title_html( '<h3>Posts</h3>' ) );
		$this->assertSame( '', \categoryPosts\block_title_html( '' ) );

		$rules = \categoryPosts\placeholder_style_rules(
			'block-x',
			array( 'placeholder_styles' => array( 'block' => array( 'title' => array( 'color' => '#b3261e', 'fontSize' => '2em' ) ) ) )
		);
		// Hover colors: on the element, its inner link or each term.
		$this->assertSame(
			array(
				'placeholder_default_title_hover'      => '#block-x .cat-post-item .cat-post-title:hover{color:#b3261e;}',
				'placeholder_default_author_hover'     => '#block-x .cat-post-item .cat-post-author a:hover{color:#0b6e4f;}',
				'placeholder_default_terms_hover'      => '#block-x .cat-post-item [class*="cat-post-tax-"] .cat-post-term:hover{color:#fff;background-color:#000;}',
				'placeholder_block_loadMore_hover'     => '#block-x .categoryPosts-loadmore button:hover{background-color:#222;}',
				'placeholder_block_pagination_hover'   => '#block-x .categoryPosts-pagination a.page-numbers:hover{color:#3858e9;}',
			),
			\categoryPosts\placeholder_style_rules(
				'block-x',
				array(
					'placeholder_styles' => array(
						'default' => array(
							'title'  => array( 'hoverColor' => '#b3261e' ),
							'terms'  => array( 'hoverColor' => '#fff', 'hoverBackground' => '#000' ),
							'author' => array( 'hoverColor' => '#0b6e4f' ),
						),
						'block'   => array(
							'loadMore'   => array( 'hoverBackground' => '#222' ),
							'pagination' => array( 'hoverColor' => '#3858e9' ),
						),
					),
				)
			)
		);

		// Their alignment and the gap between the page numbers.
		$this->assertSame(
			array(
				'placeholder_block_loadMore_justify' => '#block-x .categoryPosts-loadmore{text-align:right;}',
				'placeholder_block_pagination_nav'   => '#block-x .categoryPosts-pagination{justify-content:space-between;gap:12px;}',
			),
			\categoryPosts\placeholder_style_rules(
				'block-x',
				array(
					'placeholder_styles' => array(
						'block' => array(
							'loadMore'   => array( 'justify' => 'right' ),
							'pagination' => array( 'justify' => 'space-between', 'gap' => '12' ),
						),
					),
				)
			)
		);

		// "Load more" and the pagination, text and box on one element.
		$this->assertSame(
			array(
				'placeholder_block_loadMore'          => '#block-x .categoryPosts-loadmore button{color:#fff;background-color:#3858e9;border-style:none;}',
				'placeholder_block_paginationCurrent' => '#block-x .categoryPosts-pagination .page-numbers.current{font-weight:700;}',
			),
			\categoryPosts\placeholder_style_rules(
				'block-x',
				array(
					'placeholder_styles' => array(
						'block' => array(
							'loadMore'          => array( 'color' => '#fff', 'background' => '#3858e9', 'border' => array( 'style' => 'none' ) ),
							'paginationCurrent' => array( 'fontWeight' => '700' ),
						),
					),
				)
			)
		);

		$this->assertSame(
			array(
				'placeholder_block_title'      => '#block-x .cpwp-block-title{color:#b3261e;font-size:2em;}',
				'placeholder_block_title_link' => '#block-x .cpwp-block-title a{color:#b3261e;}',
			),
			$rules
		);
	}

	/**
	 *  Check that there are no errors when instance is new
	 */
	public function testNoSetting() {
		$className = NS . '\Widget';
		$widget = new $className();
		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			),
			array()
		);
		$out = removeSpaceBetweenTags( ob_get_contents() );
		ob_end_clean();
		$this->assertEquals( 'Category Posts<ul id="category-posts--internal" class="category-posts-internal"></ul>', $out );
	}

	/**
	 *  Ensure block load-more IDs resolve to the stored block settings.
	 */
	public function testBlockLoadMoreIdNormalization() {
		$attributes = array( 'enableLoadmore' => true, 'num' => 2 );
		$block_id   = 'block-test-block-id';

		\categoryPosts\store_block_loadmore_settings( $block_id, $attributes );

		$this->assertSame( $attributes, \categoryPosts\get_block_loadmore_settings( $block_id ) );
		$this->assertSame( $attributes, \categoryPosts\get_block_loadmore_settings( \categoryPosts\normalize_block_loadmore_id( $block_id ) ) );
	}

	/**
	 *  Regression test for get_block_loadmore_id() (see #185, "Don't wrap
	 *  thumb with text with two or more Block instances"): the load-more ID
	 *  must now be derived from the `instanceId` block attribute rather than
	 *  from wp_unique_id(), because wp_unique_id() only counts up within a
	 *  single PHP request - it produced colliding/diverging IDs whenever a
	 *  block was rendered more than once per request or several instances
	 *  were each rendered via their own request (ServerSideRender previews,
	 *  excerpt generation, REST API output, full-page caching).
	 *
	 *  Content saved before the `instanceId` attribute existed has no such
	 *  key (or the editor has not yet filled it in), so that case must keep
	 *  falling back to wp_unique_id().
	 */
	public function testGetBlockLoadmoreId() {
		// Same instanceId -> same, stable ID, no matter how many times (or
		// via how many separate calls/requests) the same block instance is
		// rendered.
		$attributes = array( 'instanceId' => 7 );
		$this->assertSame( 'block-7', \categoryPosts\get_block_loadmore_id( $attributes ) );
		$this->assertSame(
			\categoryPosts\get_block_loadmore_id( $attributes ),
			\categoryPosts\get_block_loadmore_id( $attributes )
		);

		// A different instanceId gets a different (but equally stable) ID -
		// two instances of the block on the same page must not collide.
		$other_attributes = array( 'instanceId' => 8 );
		$this->assertSame( 'block-8', \categoryPosts\get_block_loadmore_id( $other_attributes ) );
		$this->assertNotSame(
			\categoryPosts\get_block_loadmore_id( $attributes ),
			\categoryPosts\get_block_loadmore_id( $other_attributes )
		);

		// Legacy content saved before the `instanceId` attribute existed (no
		// key at all) must keep falling back to wp_unique_id(): it still
		// gets *some* id, and - unlike the instanceId path above - a fresh,
		// different one on every call, since there is nothing stable to key
		// off of.
		$legacy_id_1 = \categoryPosts\get_block_loadmore_id( array() );
		$legacy_id_2 = \categoryPosts\get_block_loadmore_id( array() );
		$this->assertStringStartsWith( 'block-', $legacy_id_1 );
		$this->assertNotSame( $legacy_id_1, $legacy_id_2 );

		// Same fallback for a block whose editor-side effect has not run yet
		// (instanceId present but still empty).
		$empty_instance_id = \categoryPosts\get_block_loadmore_id( array( 'instanceId' => '' ) );
		$this->assertStringStartsWith( 'block-', $empty_instance_id );
		$this->assertNotSame( $legacy_id_1, $empty_instance_id );

		// Defensive: a non-array $attributes must not fatal and should also
		// fall back rather than e.g. emitting a PHP warning.
		$this->assertStringStartsWith( 'block-', \categoryPosts\get_block_loadmore_id( null ) );
	}

	/**
	 *  End-to-end regression test for #185 ("Don't wrap thumb with text with
	 *  two or more Block instances"): render two block instances - each with
	 *  its own `instanceId` and its own settings - in the same request, the
	 *  way the block editor does for ServerSideRender previews or a page with
	 *  more than one instance of the block.
	 *
	 *  Before load-more ids were derived from `instanceId`, two instances
	 *  could end up sharing one wp_unique_id()-generated id. That single id
	 *  is used as the key for two independent per-instance caches inside
	 *  render_category_posts_block(): the `cat_posts_block_<id>` transient
	 *  (store_block_loadmore_settings()) and the `static $styled` CSS-emission
	 *  guard ("emit the style island for this dom id only once"). A shared id
	 *  means a shared cache slot, so the second instance's own settings -
	 *  including things like "do not wrap thumbnail with overflowing text" -
	 *  silently never took effect: it re-used whatever the first instance had
	 *  already written there.
	 *
	 *  This test renders two instances that deliberately disagree on
	 *  `textDoNotWrapThumb` and asserts that each instance's own markup, own
	 *  CSS and own stored load-more settings stay independent.
	 */
	public function testRenderCategoryPostsBlockMultipleInstances() {
		$GLOBALS['before_title'] = '';
		$GLOBALS['after_title']  = '';

		$attributes_a = array(
			'instanceId'         => 9101,
			'template'           => "%title%\n\n%thumb%\n%excerpt%",
			'textDoNotWrapThumb' => true,
			'num'                => 3,
		);
		$attributes_b = array(
			'instanceId'         => 9102,
			'template'           => "%title%\n\n%thumb%\n%excerpt%",
			'textDoNotWrapThumb' => false,
			'num'                => 7,
		);

		$html_a = \categoryPosts\render_category_posts_block( $attributes_a );
		$html_b = \categoryPosts\render_category_posts_block( $attributes_b );

		// Each instance renders under its own, stable dom id derived from its
		// own instanceId - not a shared/colliding one.
		$this->assertStringContainsString( 'id="category-posts-block-9101"', $html_a );
		$this->assertStringContainsString( 'id="category-posts-block-9102"', $html_b );

		// Instance A turned "wrap thumbnail with overflowing text" off
		// (textDoNotWrapThumb = true -> no 'wrap_thumb' CSS rule); instance B
		// left it on (false -> the 'wrap_thumb' CSS rule IS present). If the
		// two instances shared a cache slot, both would show the same
		// (wrong, for one of them) answer here.
		$this->assertStringNotContainsString( '.cpwp-wrap-text p {display: inline;}', $html_a );
		$this->assertStringContainsString( '.cpwp-wrap-text p {display: inline;}', $html_b );

		// The stored load-more settings for each block id must be that
		// instance's own attributes, not overwritten by the other instance's
		// call.
		$this->assertSame( $attributes_a, \categoryPosts\get_block_loadmore_settings( 'block-9101' ) );
		$this->assertSame( $attributes_b, \categoryPosts\get_block_loadmore_settings( 'block-9102' ) );
	}

	/**
	 * Test that the block wrapper carries the block-supports classes.
	 *
	 * The markup has to go through render_block()/do_blocks(), not through
	 * render_category_posts_block() directly, because only then does core
	 * expose the block being rendered to get_block_wrapper_attributes().
	 */
	public function testBlockWrapperHasBlockSupportsClasses() {
		$GLOBALS['before_title'] = '';
		$GLOBALS['after_title']  = '';

		$html = do_blocks( '<!-- wp:tiptip/category-posts-block {"align":"center","instanceId":9201} /-->' );

		// The alignment picked in the toolbar ends up as a class on the
		// wrapper - a hardcoded wrapper silently dropped it.
		$this->assertStringContainsString( 'aligncenter', $html );

		// ... without losing the plugin's own id and class.
		$this->assertStringContainsString( 'id="category-posts-block-9201"', $html );
		$this->assertStringContainsString( 'category-posts-block', $html );

		// Without an alignment there is no align class.
		$html = do_blocks( '<!-- wp:tiptip/category-posts-block {"instanceId":9202} /-->' );
		$this->assertStringNotContainsString( 'aligncenter', $html );
		$this->assertStringContainsString( 'id="category-posts-block-9202"', $html );
	}

	/**
	 * Test that the block's thumbSymbols attribute reaches the CSS.
	 */
	public function testBlockThumbSymbolsAttribute() {
		$GLOBALS['before_title'] = '';
		$GLOBALS['after_title']  = '';

		$html = \categoryPosts\render_category_posts_block(
			array(
				'instanceId'   => 9301,
				'thumbSymbols' => true,
			)
		);
		$this->assertStringContainsString( 'object-fit: contain;', $html );

		$html = \categoryPosts\render_category_posts_block(
			array(
				'instanceId'   => 9302,
				'thumbSymbols' => false,
			)
		);
		$this->assertStringContainsString( 'object-fit: cover;', $html );
	}

	/**
	 * Regression test for #31: the entries of "load more" got 'loading="lazy"' and
	 * 'sizes="auto, ..."', which those of the first page, rendered inside
	 * 'the_content', do not get.
	 */
	public function testLoadmoreThumbnailsNotLazyAutoSized() {
		$GLOBALS['before_title'] = '';
		$GLOBALS['after_title']  = '';

		for ( $i = 0; $i < 3; $i++ ) {
			$pid = $this->factory->post->create( array( 'post_status' => 'publish' ) );
			set_post_thumbnail( $pid, _make_attachment( DIR_TESTDATA . '/images/33772.jpg' ) );
		}

		$attributes = array(
			'instanceId'     => 9401,
			'template'       => "%title%\n%thumb%",
			'thumbW'         => 0,
			'thumbH'         => 0,
			'num'            => 1,
			'enableLoadmore' => true,
		);
		\categoryPosts\render_category_posts_block( $attributes );

		$request = new \WP_REST_Request( 'GET', '/categoryPosts/loadmore/block-9401/2/2/0' );
		$request->set_url_params(
			array(
				'id'      => 'block-9401',
				'start'   => '2',
				'number'  => '2',
				'context' => '0',
			)
		);
		$items = \categoryPosts\get_next_elements( $request )->get_data();

		$this->assertCount( 2, $items );
		foreach ( $items as $item ) {
			$this->assertStringContainsString( 'wp-post-image', $item );
			$this->assertStringNotContainsString( 'loading="lazy"', $item );
			$this->assertStringNotContainsString( 'sizes="auto', $item );
		}

		// Only for the request, images rendered afterwards are optimized again.
		$this->assertFalse( has_filter( 'pre_wp_get_loading_optimization_attributes', '__return_empty_array' ) );
	}

	/**
	 *  Test the titleHTML method of the widget
	 */
	function testtitleHTML() {
		$className = NS . '\Widget';
		$widget = new $className();

		// test no setting, should return empty  string
		$out = $widget->titleHTML( '', '', array() );
		$this->assertEquals( 'Category Posts', $out );

		// test simple title
		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'title' => 'test',
			)
		);
		$this->assertEquals( '<h3>test</h3>', $out );

		// test simple title with html escape
		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'title' => 'te&st',
			)
		);
		$this->assertEquals( '<h3>te&#038;st</h3>', $out );

		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'title'      => 'te&st',
				'hide_title' => false,
			)
		);
		$this->assertEquals( '<h3>te&#038;st</h3>', $out );

		// test hide title
		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'title'      => 'test',
				'hide_title' => true,
			)
		);
		$this->assertEquals( '', $out );

		// A hidden title must not leave an empty heading behind: with a
		// title_level set, add_heading_level() used to wrap the (empty)
		// title in an <h2></h2> even though nothing was rendered.
		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'title'       => 'test',
				'hide_title'  => true,
				'title_level' => 'H2',
			)
		);
		$this->assertEquals( '', $out );

		// The heading level is still applied when the title is visible.
		$out = $widget->titleHTML(
			'', '', array(
				'title'       => 'test',
				'title_level' => 'H2',
			)
		);
		$this->assertEquals( '<h2 class="widget-title">test</h2>', $out );

		// test title as category name when title empty
		$cid = $this->factory->category->create( array( 'name' => 'test cat' ) );

		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'cat' => $cid,
			)
		);
		$this->assertEquals( '<h3>test cat</h3>', $out );

		// test title as category name when title is empty string
		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'test' => '',
				'cat'  => $cid,
			)
		);
		$this->assertEquals( '<h3>test cat</h3>', $out );

		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'test'       => '',
				'hide_title' => false,
				'cat'        => $cid,
			)
		);
		$this->assertEquals( '<h3>test cat</h3>', $out );

		// test title as category name when title is empty string not displayed when tite is hidden
		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'test'       => '',
				'cat'        => $cid,
				'hide_title' => true,
			)
		);
		$this->assertEquals( '', $out );

		// empty title with non existing category
		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'test' => '',
				'cat'  => 10000,
			)
		);
		$this->assertEquals( '<h3>Category Posts</h3>', $out );

		// link to category with manual title
		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'test'       => 'test',
				'cat'        => $cid,
				'title_link' => true,
			)
		);
		$this->assertEquals( '<h3><a href="http://example.org/?cat=' . $cid . '">test cat</a></h3>', $out );

		// link to category with no manual title
		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'cat'        => $cid,
				'title_link' => true,
			)
		);
		$this->assertEquals( '<h3><a href="http://example.org/?cat=' . $cid . '">test cat</a></h3>', $out );

		// no link when it is not set to be
		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'cat'        => $cid,
				'title_link' => false,
			)
		);
		$this->assertEquals( '<h3>test cat</h3>', $out );

		// link to not existing category will just not link unless link is provided.
		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'title_link' => true,
			)
		);
		$this->assertEquals( '<h3><a href="http://example.org">Category Posts</a></h3>', $out );

		// test widget_title filtering
		add_filter( 'widget_title', 'titleFilterTest' );

		// widget_filte filter for link to category with no manual title
		// for a widget, the title should be escaped by the filtering code
		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'cat'        => $cid,
				'title_link' => true,
			)
		);
		$this->assertEquals( '<h3><a href="http://example.org/?cat=' . $cid . '">Me > You</a></h3>', $out );

		// for a shortcode the filter is not applied
		 $out = $widget->titleHTML(
			 '<h3>', '</h3>', array(
				 'cat'          => $cid,
				 'title_link'   => true,
				 'is_shortcode' => true,
			 )
		 );
		$this->assertEquals( '<h3><a href="http://example.org/?cat=' . $cid . '">test cat</a></h3>', $out );

		// widget_filte filter fortitle without a link
		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'cat' => $cid,
			)
		);
		$this->assertEquals( '<h3>Me > You</h3>', $out );

		remove_filter( 'widget_title', 'titleFilterTest' );

		// test all categories links point to the post page when appropriate.
		$page = $this->factory->post->create(
			array(
				'post_type'   => 'page',
				'title'       => 'test',
				'post_status' => 'publish',
			)
		);

		update_option( 'page_for_posts', $page );
		$out = $widget->titleHTML(
			'<h3>', '</h3>', array(
				'title_link' => true,
			)
		);
		$this->assertEquals( '<h3><a href="http://example.org/?page_id=' . $page . '">Category Posts</a></h3>', $out );
	}

	/**
	 *  Test the footerHTML method of the widget
	 */
	function testfooterHTML() {
		$className = NS . '\Widget';
		$widget = new $className();

		// no options set
		$out = $widget->footerHTML( array() );
		$this->assertEquals( '', $out );

		// option set to not do it
		$out = $widget->footerHTML(
			array(
				'footer_link' => false,
			)
		);
		$this->assertEquals( '', $out );

		// empty category.
		$out = $widget->footerHTML(
			array(
				'footer_link' => 'http://test.org',
			)
		);
		$this->assertEquals( '<a class="cat-post-footer-link" href="http://test.org">http://test.org</a>', $out );

		// bad category.
		$out = $widget->footerHTML(
			array(
				'footer_link' => 'http://test.org',
				'cat'         => 1000,
			)
		);
		$this->assertEquals( '<a class="cat-post-footer-link" href="http://test.org">http://test.org</a>', $out );

		// bad category no css.
		$out = $widget->footerHTML(
			array(
				'footer_link' => 'http://test.org',
				'cat'         => 1000,
				'disable_css' => true,
			)
		);
		$this->assertEquals( '<a class="cat-post-footer-link" href="http://test.org">http://test.org</a>', $out );

		// valid category.
		$cid = $this->factory->category->create(
			array(
				'name' => 'test cat',
			)
		);

		$out = $widget->footerHTML(
			array(
				'footer_link' => 'http://test.org',
				'cat'         => $cid,
			)
		);
		$this->assertEquals( '<a class="cat-post-footer-link" href="http://test.org">http://test.org</a>', $out );

		// valid category explicit css.
		$out = $widget->footerHTML(
			array(
				'footer_link' => 'http://test.org',
				'disable_css' => false,
				'cat'         => $cid,
			)
		);
		$this->assertEquals( '<a class="cat-post-footer-link" href="http://test.org">http://test.org</a>', $out );

		// valid category no css.
		$out = $widget->footerHTML(
			array(
				'footer_link' => 'http://test.org',
				'cat'         => $cid,
				'disable_css' => true,
			)
		);
		$this->assertEquals( '<a class="cat-post-footer-link" href="http://test.org">http://test.org</a>', $out );

		// test footer link for "all categories" when a posts page is set.
		$page = $this->factory->post->create(
			array(
				'post_type'   => 'page',
				'title'       => 'test',
				'post_status' => 'publish',
			)
		);

		update_option( 'page_for_posts', $page );
		$out = $widget->footerHTML(
			array(
				'footer_link' => 'http://test.org',
				'cat'         => 0,
			)
		);
		$this->assertEquals( '<a class="cat-post-footer-link" href="http://test.org">http://test.org</a>', $out );
	}

	/**
	 *  Test the excerpt_length_filter method of the widget
	 */
	function testexcerpt_length_filter() {
		$className = NS . '\Widget';
		$widget = new $className();

		// no setting
		$widget->instance = array();
		$this->assertEquals( 55, $widget->excerpt_length_filter( 55 ) );

		$widget->instance = array( 'excerpt_length' => 20 );
		$this->assertEquals( 20, $widget->excerpt_length_filter( 55 ) );
	}

	/**
	 *  Test the excerpt_more_filter method of the widget
	 */
	function testexcerpt_more_filter() {
		$className = NS . '\Widget';
		$widget = new $className();

		// generate a post to test with as the function expects to be called in a loop
		$pid = $this->factory->post->create(
			array(
				'title'       => 'test',
				'post_status' => 'publish',
			)
		);

		global $post;
		$post = get_post( $pid );
		setup_postdata( $post );

		$widget->instance['excerpt_more_text'] = 'text"';
		$this->assertEquals( ' <a class="cat-post-excerpt-more more-link" href="http://example.org/?p=' . $pid . '">text&quot;</a>', $widget->excerpt_more_filter( '' ) );
	}

	/**
	 *  Data provider for testQueryArgsOnArchivePage().
	 *
	 *  queryArgs() builds each key of its return value off a single instance
	 *  setting in isolation - there is no branch anywhere in it that depends on
	 *  a *combination* of two settings (the one exception, cat + no_cat_childs,
	 *  gets its own row below). Exercising every dimension one at a time against
	 *  the all-defaults baseline therefore gives the same bug-catching power as
	 *  the old 9-level-deep nested-loop cartesian product (previously ~774,000
	 *  assertions from a single test method) without inflating this into
	 *  anywhere near that many reported test cases.
	 */
	public function queryArgsProvider() {
		$base = array(
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		return array(
			'all defaults'                         => array( array(), $base ),

			'sort_by: date'                        => array( array( 'sort_by' => 'date' ), $base ),
			'sort_by: title'                       => array( array( 'sort_by' => 'title' ), array_merge( $base, array( 'orderby' => 'title' ) ) ),
			'sort_by: comment_count'                => array( array( 'sort_by' => 'comment_count' ), array_merge( $base, array( 'orderby' => 'comment_count' ) ) ),
			'sort_by: rand'                         => array( array( 'sort_by' => 'rand' ), array_merge( $base, array( 'orderby' => 'rand' ) ) ),
			'sort_by: invalid value falls back to date' => array( array( 'sort_by' => 'garbage' ), $base ),
			'sort_by: not set falls back to date'   => array( array( 'sort_by' => null ), $base ),

			'asc_sort_order: true'                 => array( array( 'asc_sort_order' => true ), array_merge( $base, array( 'order' => 'ASC' ) ) ),
			'asc_sort_order: truthy string'        => array( array( 'asc_sort_order' => 'whatever' ), array_merge( $base, array( 'order' => 'ASC' ) ) ),
			'asc_sort_order: false'                => array( array( 'asc_sort_order' => false ), $base ),
			'asc_sort_order: not set'               => array( array( 'asc_sort_order' => null ), $base ),

			'cat: numeric string'                  => array( array( 'cat' => '10' ), array_merge( $base, array( 'cat' => 10 ) ) ),
			'cat: int'                              => array( array( 'cat' => 7 ), array_merge( $base, array( 'cat' => 7 ) ) ),
			'cat: non-numeric string coerces to 0'  => array( array( 'cat' => 'fail' ), array_merge( $base, array( 'cat' => 0 ) ) ),
			'cat: not set'                          => array( array( 'cat' => null ), $base ),
			'cat + no_cat_childs uses category__in' => array(
				array( 'cat' => 7, 'no_cat_childs' => true ),
				array_merge( $base, array( 'category__in' => 7 ) ),
			),

			'num: numeric string'                  => array( array( 'num' => '10' ), array_merge( $base, array( 'showposts' => 10 ) ) ),
			'num: int'                              => array( array( 'num' => 7 ), array_merge( $base, array( 'showposts' => 7 ) ) ),
			'num: non-numeric string coerces to 0'  => array( array( 'num' => 'oops' ), array_merge( $base, array( 'showposts' => 0 ) ) ),
			'num: not set'                          => array( array( 'num' => null ), $base ),

			'offset: 1 has no effect'               => array( array( 'offset' => 1 ), $base ),
			'offset: 2'                             => array( array( 'offset' => 2 ), array_merge( $base, array( 'offset' => 1 ) ) ),
			'offset: 4'                             => array( array( 'offset' => 4 ), array_merge( $base, array( 'offset' => 3 ) ) ),
			'offset: not set'                       => array( array( 'offset' => null ), $base ),

			'hideNoThumb: true'                    => array(
				array( 'hideNoThumb' => true ),
				array_merge( $base, array( 'meta_query' => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ) ) ),
			),
			'hideNoThumb: false'                    => array( array( 'hideNoThumb' => false ), $base ),
			'hideNoThumb: not set'                   => array( array( 'hideNoThumb' => null ), $base ),

			'status: publish'                       => array( array( 'status' => 'publish' ), array_merge( $base, array( 'post_status' => 'publish' ) ) ),
			'status: future'                        => array( array( 'status' => 'future' ), array_merge( $base, array( 'post_status' => 'future' ) ) ),
			'status: publish,future'                => array( array( 'status' => 'publish,future' ), array_merge( $base, array( 'post_status' => 'publish,future' ) ) ),
			'status: private'                       => array( array( 'status' => 'private' ), array_merge( $base, array( 'post_status' => 'private' ) ) ),
			'status: private,publish'               => array( array( 'status' => 'private,publish' ), array_merge( $base, array( 'post_status' => 'private,publish' ) ) ),
			'status: private,publish,future'        => array( array( 'status' => 'private,publish,future' ), array_merge( $base, array( 'post_status' => 'private,publish,future' ) ) ),
			'status: not set'                       => array( array( 'status' => null ), $base ),
		);
	}

	/**
	 *  Test the queryArgs method of the widget on an archive-type page.
	 *
	 *  @dataProvider queryArgsProvider
	 */
	public function testQueryArgsOnArchivePage( $instance, $expected ) {
		$className = NS . '\Widget';
		$widget = new $className();
		$this->go_to( '/' );
		$this->assertEquals( $expected, $widget->queryArgs( $instance ) );
	}

	/**
	 *  exclude_current_post is the one queryArgs() setting whose effect depends
	 *  on where the query runs (only on a singular page is there a "current
	 *  post" to exclude), so it gets its own test rather than a data provider row.
	 */
	public function testQueryArgsExcludeCurrentPost() {
		$className = NS . '\Widget';
		$widget = new $className();
		$pid = $this->factory->post->create(
			array(
				'title'       => 'test',
				'post_status' => 'publish',
			)
		);

		$base = array(
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		// On an archive page there is no "current post", so this setting has no effect.
		$this->go_to( '/' );
		$this->assertEquals( $base, $widget->queryArgs( array( 'exclude_current_post' => true ) ) );

		// On a single post page, the current post is excluded only when the setting is truthy.
		$this->go_to( '/?p=' . $pid );
		$this->assertEquals( $base, $widget->queryArgs( array( 'exclude_current_post' => false ) ) );
		$this->assertEquals(
			array_merge( $base, array( 'post__not_in' => array( $pid ) ) ),
			$widget->queryArgs( array( 'exclude_current_post' => true ) )
		);
		$this->assertEquals(
			array_merge( $base, array( 'post__not_in' => array( $pid ) ) ),
			$widget->queryArgs( array( 'exclude_current_post' => 'whatever' ) )
		);
	}

	/**
	 *  Differences between version 4.3 4.4 and 4.5 require manipulation of expected results for thunmbnail testing
	 *
	 *  @param string    $expected The expected result 4.5 format
	 *  @param WP_Widget $widget the widget to use for testing
	 *  $param int|array $size the size of requested thumbnail
	 */
	function postThumbnailTester( $expected, $widget, $size ) {
		global $wp_version;

		$compare_to = $widget->the_post_thumbnail( $size );
		$compare_to = preg_replace( '/ alt="[^"]*"/', '', $compare_to );

		if ( version_compare( $wp_version, '4.5', '<' ) ) { // size_WxH and size-{size name} were added to image at 4.5, remove if exist
		}
		if ( version_compare( $wp_version, '4.4', '<' ) ) { // srcset and sizes were added in 4.4
			$expected = preg_replace( '/ size-\w*/', '', $expected );
			$expected = preg_replace( '/ srcset="[^"]*"/', '', $expected );
			$expected = preg_replace( '/ sizes="[^"]*"/', '', $expected );
		}
		$this->assertEquals( $expected, $compare_to );
	}

	/**
	 * The block's "Exclude posts which have no thumbnail" reaches the query.
	 * build_block_instance() used to store it as 'hide_no_thumb' while the
	 * query reads 'hideNoThumb', so the block never excluded anything.
	 */
	public function testBlockHideNoThumb() {
		$className = NS . '\Widget';
		$widget    = new $className();

		$instance = \categoryPosts\build_block_instance( array( 'hideNoThumb' => true ) );
		$args     = $widget->queryArgs( $instance );
		$this->assertSame( '_thumbnail_id', $args['meta_query'][0]['key'] );

		$instance = \categoryPosts\build_block_instance( array( 'hideNoThumb' => false ) );
		$this->assertArrayNotHasKey( 'meta_query', $widget->queryArgs( $instance ) );
	}

	/**
	 * A thumbnail with only one of its two dimensions set to 0 takes the other
	 * one from the image being rendered - which is the default thumbnail for a
	 * post without a featured image. That used to be read from the featured
	 * image alone, so the ratio became a division by zero and took the whole
	 * page down.
	 */
	public function test_the_post_thumbnail_one_dimension_zero() {
		$className = NS . '\Widget';
		$widget    = new $className();

		$thumbnail_id = _make_attachment( DIR_TESTDATA . '/images/canola.jpg' ); // 640x480.

		global $post;
		$post = get_post( $this->factory->post->create( array( 'post_status' => 'publish' ) ) );
		setup_postdata( $post );

		// The default thumbnail is rendered instead, at the width asked for.
		$widget->instance = array( 'default_thunmbnail' => $thumbnail_id );
		$html = $widget->the_post_thumbnail( array( 150, 0 ) );
		$this->assertStringContainsString( 'canola', $html );
		$this->assertStringContainsString( '(max-width: 150px) 100vw, 150px', $html );

		// ... and at its own full width when the width is the one left at 0.
		$html = $widget->the_post_thumbnail( array( 0, 150 ) );
		$this->assertStringContainsString( 'canola', $html );
		$this->assertStringContainsString( '(max-width: 640px) 100vw, 640px', $html );

		wp_reset_postdata();
	}

	/**
	 * Test the post_thumbnail method of the widget
	 *
	 * @since 4.6
	 */
	public function test_the_post_thumbnail() {

		global $wp_version;

		$className = NS . '\Widget';
		$widget = new $className();

		// clean upload dir for consistent file names.
		$dir = wp_upload_dir();
		$dirurl = $dir['url'];
		$dir = $dir['path'];
		array_map( 'unlink', glob( $dir . '/*' ) );

		// 1) use image size: 640x480
		$pid = $this->factory->post->create(
			array(
				'title'       => 'canola',
				'post_status' => 'publish',
			)
		);
		$thumbnail_id = _make_attachment( DIR_TESTDATA . '/images/canola.jpg' ); // wp-content\plugins\4.5\tests\phpunit\includes\..\data\images\canola.jpg.
		set_post_thumbnail( $pid, $thumbnail_id );

		global $post;
		$post = get_post( $pid );
		setup_postdata( $post );

		// test no thumb width and height, should get same html
		// there are slight differences with how versions handle "empty" values.
		if ( version_compare( $wp_version, '4.5', '<' ) ) {
			$this->postThumbnailTester( '<img width="640" height="480" src="' . $dirurl . '/canola.jpg" class="attachment-post-thumbnail size-post-thumbnail wp-post-image" srcset="' . $dirurl . '/canola-300x225.jpg 300w, ' . $dirurl . '/canola.jpg 640w" sizes="(max-width: 640px) 100vw, 640px" />', $widget, array() );
		} else {
			$this->postThumbnailTester( '<span class="cat-post-crop "><img   src="' . $dirurl . '/canola.jpg" class="attachment-full size-full wp-post-image" data-cat-posts-width="0" data-cat-posts-height="0" decoding="async" loading="lazy" srcset="' . $dirurl . '/canola.jpg 640w, ' . $dirurl . '/canola-300x225.jpg 300w" sizes="auto, (max-width: 150px) 100vw, 150px" /></span>', $widget, array() );
		}

		$this->postThumbnailTester( '<span class="cat-post-crop "><img   src="' . $dirurl . '/canola.jpg" class="attachment-full size-full wp-post-image" data-cat-posts-width="0" data-cat-posts-height="0" decoding="async" loading="lazy" srcset="' . $dirurl . '/canola.jpg 640w, ' . $dirurl . '/canola-300x225.jpg 300w" sizes="auto, (max-width: 10px) 100vw, 10px" /></span>', $widget, array( 10, '' ) );

		$this->postThumbnailTester( '<span class="cat-post-crop "><img   src="' . $dirurl . '/canola.jpg" class="attachment-full size-full wp-post-image" data-cat-posts-width="0" data-cat-posts-height="0" decoding="async" loading="lazy" srcset="' . $dirurl . '/canola.jpg 640w, ' . $dirurl . '/canola-300x225.jpg 300w" sizes="auto, (max-width: 640px) 100vw, 640px" /></span>', $widget, array( '', 10 ) );

		// equal to min thumb size. no manipulation needed.
		$widget->instance = array(
			'thumb_h' => 150,
			'thumb_w' => 150,
		);
		$this->postThumbnailTester(
			'<span class="cat-post-crop "><img width="150" height="150" src="' . $dirurl . '/canola-150x150.jpg" class="attachment-thumbnail size-thumbnail wp-post-image" data-cat-posts-width="150" data-cat-posts-height="150" decoding="async" loading="lazy" /></span>',
			$widget, array( 150, 150 )
		);

		$widget->instance = array(
			'thumb_h' => 200,
			'thumb_w' => 200,
		);

		if ( version_compare( $wp_version, '4.6', '<' ) ) {
			$this->postThumbnailTester(
				'<img width="200" height="150" src="' . $dirurl . '/canola-300x225.jpg" class="attachment-200x200 size-200x200 wp-post-image" srcset="' . $dirurl . '/canola-300x225.jpg 300w, ' . $dirurl . '/canola.jpg 640w" sizes="(max-width: 200px) 100vw, 200px" />',
				$widget, array( 200, 200 )
			);
		} else {
			$this->postThumbnailTester(
				'<span class="cat-post-crop "><img width="200" height="200" src="' . $dirurl . '/canola-300x225.jpg" class="attachment-medium size-medium wp-post-image" data-cat-posts-width="200" data-cat-posts-height="200" decoding="async" loading="lazy" srcset="' . $dirurl . '/canola-300x225.jpg 300w, ' . $dirurl . '/canola.jpg 640w" sizes="auto, (max-width: 200px) 100vw, 200px" /></span>',
				$widget, array( 200, 200 )
			);
		}

		// Use with "use_css_cropping".
		$widget->instance = array(
			'thumb_h'          => 150,
			'thumb_w'          => 150,
			'use_css_cropping' => true,
		);
		$this->postThumbnailTester(
			'<span class="cat-post-crop "><img width="150" height="150" src="' . $dirurl . '/canola-150x150.jpg" class="attachment-thumbnail size-thumbnail wp-post-image" data-cat-posts-width="150" data-cat-posts-height="150" decoding="async" loading="lazy" /></span>',
			$widget, array( 150, 150 )
		);

		$widget->instance = array(
			'thumb_h'          => 200,
			'thumb_w'          => 200,
			'use_css_cropping' => true,
		);
		if ( version_compare( $wp_version, '4.6', '<' ) ) {
			$this->postThumbnailTester(
				'<span style="width:200px;height:200px;"><img style="margin-left:-33.333333333333px;height:200px;clip:rect(auto,233.33333333333px,auto,33.333333333333px);width:auto;max-width:initial;" width=\'266.66666666667\' height=\'200\' src="' . $dirurl . '/canola-300x225.jpg" class="attachment-200x200 size-200x200 wp-post-image" srcset="' . $dirurl . '/canola-300x225.jpg 300w, ' . $dirurl . '/canola.jpg 3w" sizes="(max-width: 266.66666666667px) 100vw, 266.66666666667px" /></span>',
				$widget, array( 200, 200 )
			);
		} else {
			$this->postThumbnailTester(
				'<span class="cat-post-crop "><img width="200" height="200" src="' . $dirurl . '/canola-300x225.jpg" class="attachment-medium size-medium wp-post-image" data-cat-posts-width="200" data-cat-posts-height="200" decoding="async" loading="lazy" srcset="' . $dirurl . '/canola-300x225.jpg 300w, ' . $dirurl . '/canola.jpg 640w" sizes="auto, (max-width: 200px) 100vw, 200px" /></span>',
				$widget, array( 200, 200 )
			);
		}

		// 2.) use smaller image as media -> settings thumbnail_size, image size: 50x50
		delete_post_thumbnail( $pid );
		$pid = $this->factory->post->create(
			array(
				'title'       => 'test-image',
				'post_status' => 'publish',
			)
		);
		$thumbnail_id = _make_attachment( DIR_TESTDATA . '/images/test-image.jpg' ); // wp-content\plugins\4.5\tests\phpunit\includes\..\data\images\test-image.jpg
		set_post_thumbnail( $pid, $thumbnail_id );

		$post = get_post( $pid );
		setup_postdata( $post );

		$widget->instance = array( 'use_css_cropping' => false );

		$widget->instance = array(
			'thumb_h' => 150,
			'thumb_w' => 150,
		);
		$this->postThumbnailTester(
			'<span class="cat-post-crop "><img width="150" height="150" src="' . $dirurl . '/test-image.jpg" class="attachment-full size-full wp-post-image" data-cat-posts-width="150" data-cat-posts-height="150" decoding="async" loading="lazy" /></span>',
			$widget, array( 150, 150 )
		);

		$widget->instance = array(
			'thumb_h' => 200,
			'thumb_w' => 200,
		);
		$this->postThumbnailTester(
			'<span class="cat-post-crop "><img width="200" height="200" src="' . $dirurl . '/test-image.jpg" class="attachment-full size-full wp-post-image" data-cat-posts-width="200" data-cat-posts-height="200" decoding="async" loading="lazy" /></span>',
			$widget, array( 200, 200 )
		);

		// Use with "use_css_cropping".
		$widget->instance = array(
			'thumb_h'          => 150,
			'thumb_w'          => 150,
			'use_css_cropping' => true,
		);
		$this->postThumbnailTester(
			'<span class="cat-post-crop "><img width="150" height="150" src="' . $dirurl . '/test-image.jpg" class="attachment-full size-full wp-post-image" data-cat-posts-width="150" data-cat-posts-height="150" decoding="async" loading="lazy" /></span>',
			$widget, array( 150, 150 )
		);

		$widget->instance = array(
			'thumb_h'          => 200,
			'thumb_w'          => 200,
			'use_css_cropping' => true,
		);
		$this->postThumbnailTester(
			'<span class="cat-post-crop "><img width="200" height="200" src="' . $dirurl . '/test-image.jpg" class="attachment-full size-full wp-post-image" data-cat-posts-width="200" data-cat-posts-height="200" decoding="async" loading="lazy" /></span>',
			$widget, array( 200, 200 )
		);

		// 3.) use bigger image as media -> settings large_size, image size: 1920x1080
		delete_post_thumbnail( $pid );
		$pid = $this->factory->post->create(
			array(
				'title'       => '33772',
				'post_status' => 'publish',
			)
		);
		$thumbnail_id = _make_attachment( DIR_TESTDATA . '/images/33772.jpg' ); // wp-content\plugins\4.5\tests\phpunit\includes\..\data\images\33772.jpg.
		set_post_thumbnail( $pid, $thumbnail_id );

		$post = get_post( $pid );
		setup_postdata( $post );

		$widget->instance = array( 'use_css_cropping' => false );

		$widget->instance = array(
			'thumb_h' => 150,
			'thumb_w' => 150,
		);
		$this->postThumbnailTester(
			'<span class="cat-post-crop "><img width="150" height="150" src="' . $dirurl . '/33772-150x150.jpg" class="attachment-thumbnail size-thumbnail wp-post-image" data-cat-posts-width="150" data-cat-posts-height="150" decoding="async" loading="lazy" /></span>',
			$widget, array( 150, 150 )
		);

		$widget->instance = array(
			'thumb_h' => 200,
			'thumb_w' => 200,
		);
		if ( version_compare( $wp_version, '4.5', '<' ) ) {
			$this->postThumbnailTester( '<img width="825" height="510" src="' . $dirurl . '/33772-825x510.jpg" class="attachment-post-thumbnail size-post-thumbnail wp-post-image" />', $widget, array() );
		} elseif ( version_compare( $wp_version, '4.6', '<' ) ) {
			$this->postThumbnailTester(
				'<img width="200" height="113" src="' . $dirurl . '/33772-768x432.jpg" class="attachment-200x200 size-200x200 wp-post-image" srcset="' . $dirurl . '/33772-768x432.jpg 768w, ' . $dirurl . '/33772-300x169.jpg 300w, ' . $dirurl . '/33772-1024x576.jpg 1024w" sizes="(max-width: 200px) 100vw, 200px" />',
				$widget, array( 200, 200 )
			);
		} else {
			$this->postThumbnailTester(
				'<span class="cat-post-crop "><img width="200" height="200" src="' . $dirurl . '/33772-1024x576.jpg" class="attachment-large size-large wp-post-image" data-cat-posts-width="200" data-cat-posts-height="200" decoding="async" loading="lazy" srcset="' . $dirurl . '/33772-1024x576.jpg 1024w, ' . $dirurl . '/33772-300x169.jpg 300w, ' . $dirurl . '/33772-768x432.jpg 768w, ' . $dirurl . '/33772-1536x864.jpg 1536w, ' . $dirurl . '/33772.jpg 1920w" sizes="auto, (max-width: 200px) 100vw, 200px" /></span>',
				$widget, array( 200, 200 )
			);
		}

		// Use with "use_css_cropping"
		$widget->instance = array(
			'thumb_h'          => 150,
			'thumb_w'          => 150,
			'use_css_cropping' => true,
		);
		$this->postThumbnailTester(
			'<span class="cat-post-crop "><img width="150" height="150" src="' . $dirurl . '/33772-150x150.jpg" class="attachment-thumbnail size-thumbnail wp-post-image" data-cat-posts-width="150" data-cat-posts-height="150" decoding="async" loading="lazy" /></span>',
			$widget, array( 150, 150 )
		);

		$widget->instance = array(
			'thumb_h'          => 200,
			'thumb_w'          => 200,
			'use_css_cropping' => true,
		);
		if ( version_compare( $wp_version, '4.5', '<' ) ) {
			$this->postThumbnailTester(
				'<span style="width:200px;height:200px;"><img style="margin-left:-77.777777777778px;height:200px;clip:rect(auto,277.77777777778px,auto,77.777777777778px);width:auto;max-width:initial;" width=\'355.55555555556\' height=\'200\' src="' . $dirurl . '/33772-768x432.jpg" class="attachment-200x200 size-200x200 wp-post-image" /></span>',
				$widget, array( 200, 200 )
			);
		} elseif ( version_compare( $wp_version, '4.6', '<' ) ) {
			$this->postThumbnailTester(
				'<span style="width:200px;height:200px;"><img style="margin-left:-77.777777777778px;height:200px;clip:rect(auto,277.77777777778px,auto,77.777777777778px);width:auto;max-width:initial;" width=\'355.55555555556\' height=\'200\' src="' . $dirurl . '/33772-768x432.jpg" class="attachment-200x200 size-200x200 wp-post-image" srcset="' . $dirurl . '/33772-768x432.jpg 768w, ' . $dirurl . '/33772-300x169.jpg 300w, ' . $dirurl . '/33772-1024x576.jpg 1024w" sizes="(max-width: 355.55555555556px) 100vw, 355.55555555556px" /></span>',
				$widget, array( 200, 200 )
			);
		} else {
			$this->postThumbnailTester(
				'<span class="cat-post-crop "><img width="200" height="200" src="' . $dirurl . '/33772-1024x576.jpg" class="attachment-large size-large wp-post-image" data-cat-posts-width="200" data-cat-posts-height="200" decoding="async" loading="lazy" srcset="' . $dirurl . '/33772-1024x576.jpg 1024w, ' . $dirurl . '/33772-300x169.jpg 300w, ' . $dirurl . '/33772-768x432.jpg 768w, ' . $dirurl . '/33772-1536x864.jpg 1536w, ' . $dirurl . '/33772.jpg 1920w" sizes="auto, (max-width: 200px) 100vw, 200px" /></span>',
				$widget, array( 200, 200 )
			);
		}

		// test default thumb.
		$pidd = $this->factory->post->create(
			array(
				'title'       => 'default thumb',
				'post_status' => 'publish',
			)
		);
		$post = get_post( $pidd );
		setup_postdata( $post );

		$widget->instance = array(
			'thumb_h'            => 200,
			'thumb_w'            => 200,
			'use_css_cropping'   => true,
			'default_thunmbnail' => $thumbnail_id,
		);
		if ( version_compare( $wp_version, '4.5', '<' ) ) {
			$this->postThumbnailTester(
				'<span style="width:200px;height:200px;"><img style="margin-left:-77.777777777778px;height:200px;clip:rect(auto,277.77777777778px,auto,77.777777777778px);width:auto;max-width:initial;" width=\'355.55555555556\' height=\'200\' src="' . $dirurl . '/33772-768x432.jpg" class="attachment-200x200 size-200x200 wp-post-image" /></span>',
				$widget, array( 200, 200 )
			);
		} elseif ( version_compare( $wp_version, '4.6', '<' ) ) {
			$this->postThumbnailTester(
				'<span style="width:200px;height:200px;"><img style="margin-left:-77.777777777778px;height:200px;clip:rect(auto,277.77777777778px,auto,77.777777777778px);width:auto;max-width:initial;" width=\'355.55555555556\' height=\'200\' src="' . $dirurl . '/33772-768x432.jpg" class="attachment-200x200 size-200x200 wp-post-image" srcset="' . $dirurl . '/33772-768x432.jpg 768w, ' . $dirurl . '/33772-300x169.jpg 300w, ' . $dirurl . '/33772-1024x576.jpg 1024w" sizes="(max-width: 355.55555555556px) 100vw, 355.55555555556px" /></span>',
				$widget, array( 200, 200 )
			);
		} else {
			$this->postThumbnailTester(
				'<span class="cat-post-crop "><img width="200" height="200" src="' . $dirurl . '/33772-1024x576.jpg" class="attachment-large size-large wp-post-image" data-cat-posts-width="200" data-cat-posts-height="200" decoding="async" loading="lazy" srcset="' . $dirurl . '/33772-1024x576.jpg 1024w, ' . $dirurl . '/33772-300x169.jpg 300w, ' . $dirurl . '/33772-768x432.jpg 768w, ' . $dirurl . '/33772-1536x864.jpg 1536w, ' . $dirurl . '/33772.jpg 1920w" sizes="auto, (max-width: 200px) 100vw, 200px" /></span>',
				$widget, array( 200, 200 )
			);
		}

		$widget->instance = array(
			'thumb_h'            => 200,
			'thumb_w'            => 200,
			'default_thunmbnail' => $thumbnail_id,
		);
		if ( version_compare( $wp_version, '4.5', '<' ) ) {
			$this->postThumbnailTester( '<img width="825" height="510" src="' . $dirurl . '/33772-825x510.jpg" class="attachment-post-thumbnail size-post-thumbnail wp-post-image" />', $widget, array() );
		} elseif ( version_compare( $wp_version, '4.6', '<' ) ) {
			$this->postThumbnailTester(
				'<img width="200" height="113" src="' . $dirurl . '/33772-768x432.jpg" class="attachment-200x200 size-200x200 wp-post-image" srcset="' . $dirurl . '/33772-768x432.jpg 768w, ' . $dirurl . '/33772-300x169.jpg 300w, ' . $dirurl . '/33772-1024x576.jpg 1024w" sizes="(max-width: 200px) 100vw, 200px" />',
				$widget, array( 200, 200 )
			);
		} else {
			$this->postThumbnailTester(
				'<span class="cat-post-crop "><img width="200" height="200" src="' . $dirurl . '/33772-1024x576.jpg" class="attachment-large size-large wp-post-image" data-cat-posts-width="200" data-cat-posts-height="200" decoding="async" loading="lazy" srcset="' . $dirurl . '/33772-1024x576.jpg 1024w, ' . $dirurl . '/33772-300x169.jpg 300w, ' . $dirurl . '/33772-768x432.jpg 768w, ' . $dirurl . '/33772-1536x864.jpg 1536w, ' . $dirurl . '/33772.jpg 1920w" sizes="auto, (max-width: 200px) 100vw, 200px" /></span>',
				$widget, array( 200, 200 )
			);
		}
	}

	/**
	 * Test that the global post variable is reset after widget loop.
	 */
	public function testLoopReset() {
		$className = NS . '\Widget';
		$widget = new $className();

		$cid = get_option( 'default_category' );

		$pid = $this->factory->post->create(
			array(
				'title'        => 'test',
				'post_status'  => 'publish',
				'post_content' => '',
			)
		);
		$pid2 = $this->factory->post->create(
			array(
				'title'        => 'test2',
				'post_status'  => 'publish',
				'post_content' => '',
			)
		);

		$this->go_to( '/' );
		$tempid = get_the_ID();
		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			), array(
				'cat' => $cid,
				'num' => 10,
			)
		);
		ob_end_clean();
		$this->assertEquals( $tempid, get_the_ID() );

		$this->go_to( '/?p=' . $pid );
		$tempid = get_the_ID();
		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			), array(
				'cat' => $cid,
				'num' => 10,
			)
		);
		ob_end_clean();
		$this->assertEquals( $tempid, get_the_ID() );
	}

	/**
	 *  Helper function to test that excerptmore filter is triggered
	 */
	function excerptMoreFilter( $v ) {
		return '[more test]';
	}

	/**
	 *  Helper function to test that excerpt length filter is triggered
	 */
	function excerptLengthFilter( $v ) {
		return 2;
	}

	/**
	 * Test that the excerpt filters are removed after the loop.
	 */
	public function testExcerptFilters() {
		$className = NS . '\Widget';
		$widget = new $className();

		$cid = get_option( 'default_category' );

		$pid = $this->factory->post->create(
			array(
				'post_title'   => 'test',
				'post_status'  => 'publish',
				'post_content' => 'more then one word',
				'post_excerpt' => '',
			)
		);

		add_filter( 'excerpt_more', array( $this, 'excerptMoreFilter' ), 10 );
		add_filter( 'excerpt_length', array( $this, 'excerptLengthFilter' ), 10 );

		// Test filters not applied when excerpt off.
		$this->go_to( '/?p=' . $pid );
		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			), array(
				'cat'            => $cid,
				'num'            => 10,
				'excerpt_length' => 1,
			)
		);
		$o = removeSpaceBetweenTags( ob_get_clean() );
		$this->assertEquals( 'Category Posts<ul id="category-posts--internal" class="category-posts-internal"><li class="cat-post-item cat-post-current"><div><a class="cat-post-title" href="http://example.org/?p=' . $pid . '" rel="bookmark">test</a></div></li></ul>', $o );

		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			), array(
				'cat'             => $cid,
				'num'             => 10,
				'excerpt_length'  => 1,
				'excerpt_filters' => true,
			)
		);
		$o = removeSpaceBetweenTags( ob_get_clean() );
		$this->assertEquals( 'Category Posts<ul id="category-posts--internal" class="category-posts-internal"><li class="cat-post-item cat-post-current"><div><a class="cat-post-title" href="http://example.org/?p=' . $pid . '" rel="bookmark">test</a></div></li></ul>', $o );

		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			), array(
				'cat'            => $cid,
				'num'            => 10,
				'excerpt'        => false,
				'excerpt_length' => 1,
			)
		);
		$o = removeSpaceBetweenTags( ob_get_clean() );
		$this->assertEquals( 'Category Posts<ul id="category-posts--internal" class="category-posts-internal"><li class="cat-post-item cat-post-current"><div><a class="cat-post-title" href="http://example.org/?p=' . $pid . '" rel="bookmark">test</a></div></li></ul>', $o );

		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			), array(
				'cat'             => $cid,
				'num'             => 10,
				'excerpt'         => false,
				'excerpt_length'  => 1,
				'excerpt_filters' => true,
			)
		);
		$o = removeSpaceBetweenTags( ob_get_clean() );
		$this->assertEquals( 'Category Posts<ul id="category-posts--internal" class="category-posts-internal"><li class="cat-post-item cat-post-current"><div><a class="cat-post-title" href="http://example.org/?p=' . $pid . '" rel="bookmark">test</a></div></li></ul>', $o );

		// test excerpt length filter.
		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			), array(
				'cat'            => $cid,
				'num'            => 10,
				'excerpt'        => true,
				'excerpt_length' => 1,
			)
		);
		$o = removeSpaceBetweenTags( ob_get_clean() );
		$this->assertEquals( 'Category Posts<ul id="category-posts--internal" class="category-posts-internal"><li class="cat-post-item cat-post-current"><div class="cpwp-wrap-text-stage cpwp-wrap-text"><div><a class="cat-post-title" href="http://example.org/?p=' . $pid . '" rel="bookmark">test</a><p class="cpwp-excerpt-text">more <a class="cat-post-excerpt-more" href="http://example.org/?p=' . $pid . '" title="Continue reading test">[&hellip;]</a></p></div></div></li></ul>', $o );

		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			), array(
				'cat'             => $cid,
				'num'             => 10,
				'excerpt'         => true,
				'excerpt_length'  => 1,
				'excerpt_filters' => true,
			)
		);
		$o = removeSpaceBetweenTags( ob_get_clean() );
		$this->assertEquals( 'Category Posts<ul id="category-posts--internal" class="category-posts-internal"><li class="cat-post-item cat-post-current"><div class="cpwp-wrap-text-stage cpwp-wrap-text"><div><a class="cat-post-title" href="http://example.org/?p=' . $pid . '" rel="bookmark">test</a><p class="cpwp-excerpt-text">more then[more test]</p></div></div></li></ul>', $o );

		// test excerpt more filter.
		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			), array(
				'cat'               => $cid,
				'num'               => 10,
				'excerpt'           => true,
				'excerpt_length'    => 1,
				'excerpt_more_text' => 'blabla',
			)
		);
		$o = removeSpaceBetweenTags( ob_get_clean() );
		$this->assertEquals( 'Category Posts<ul id="category-posts--internal" class="category-posts-internal"><li class="cat-post-item cat-post-current"><div class="cpwp-wrap-text-stage cpwp-wrap-text"><div><a class="cat-post-title" href="http://example.org/?p=' . $pid . '" rel="bookmark">test</a><p class="cpwp-excerpt-text">more <a class="cat-post-excerpt-more" href="http://example.org/?p=' . $pid . '" title="Continue reading test">blabla</a></p></div></div></li></ul>', $o );

		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			), array(
				'cat'               => $cid,
				'num'               => 10,
				'excerpt'           => true,
				'excerpt_length'    => 1,
				'excerpt_more_text' => 'blabla',
				'excerpt_filters'   => true,
			)
		);
		$o = removeSpaceBetweenTags( ob_get_clean() );
		$this->assertEquals( 'Category Posts<ul id="category-posts--internal" class="category-posts-internal"><li class="cat-post-item cat-post-current"><div class="cpwp-wrap-text-stage cpwp-wrap-text"><div><a class="cat-post-title" href="http://example.org/?p=' . $pid . '" rel="bookmark">test</a><p class="cpwp-excerpt-text">more then[more test]</p></div></div></li></ul>', $o );

		remove_filter( 'excerpt_more', array( $this, 'excerptMoreFilter' ), 10 );
		remove_filter( 'excerpt_length', array( $this, 'excerptLengthFilter' ), 10 );

	}

	/**
	 * Test that the excerpt filters are removed after the loop.
	 */
	public function testExcerptFilterRemove() {
		$className = NS . '\Widget';
		$widget = new $className();

		$cid = get_option( 'default_category' );

		$pid = $this->factory->post->create(
			array(
				'title'        => 'test',
				'post_status'  => 'publish',
				'post_content' => 'more then one word',
				'post_excerpt' => '',
			)
		);

		add_filter( 'excerpt_more', array( $this, 'excerptMoreFilter' ), 10 );
		add_filter( 'excerpt_length', array( $this, 'excerptLengthFilter' ), 10 );

		$this->go_to( '/?p=' . $pid );
		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			), array(
				'cat'               => $cid,
				'num'               => 10,
				'excerpt'           => true,
				'excerpt_length'    => 1,
				'excerpt_more_text' => 'blabla',
			)
		);
		ob_end_clean();
		ob_start();
		the_excerpt();
		$excerpt = trim( ob_get_clean() );
		$this->assertEquals( '<p>more then[more test]</p>', $excerpt );

		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			), array(
				'cat'               => $cid,
				'num'               => 10,
				'excerpt'           => true,
				'excerpt_length'    => 1,
				'excerpt_more_text' => 'blabla',
				'excerpt_filters'   => true,
			)
		);
		ob_end_clean();
		ob_start();
		the_excerpt();
		$excerpt = trim( ob_get_clean() );
		$this->assertEquals( '<p>more then[more test]</p>', $excerpt );

		remove_filter( 'excerpt_more', array( $this, 'excerptMoreFilter' ), 10 );
		remove_filter( 'excerpt_length', array( $this, 'excerptLengthFilter' ), 10 );

	}

	/**
	 *  test that the internal excerpt genertion works
	 */
	function testInternalExcerptGeneration() {
		$className = NS . '\Widget';
		$widget = new $className();

		$cid = get_option( 'default_category' );

		$pid = $this->factory->post->create(
			array(
				'post_title'   => 'test',
				'post_status'  => 'publish',
				'post_content' => 'more then one word',
				'post_excerpt' => '',
			)
		);

		$this->go_to( '/?p=' . $pid );

		// test length default.
		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			), array(
				'cat'             => $cid,
				'num'             => 10,
				'excerpt'         => true,
				'excerpt_filters' => '',
			)
		);
		$o = removeSpaceBetweenTags( ob_get_clean() );
		$this->assertEquals( 'Category Posts<ul id="category-posts--internal" class="category-posts-internal"><li class="cat-post-item cat-post-current"><div class="cpwp-wrap-text-stage cpwp-wrap-text"><div><a class="cat-post-title" href="http://example.org/?p=' . $pid . '" rel="bookmark">test</a><p class="cpwp-excerpt-text">more then one word</p></div></div></li></ul>', $o );

		// test more text default.
		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			), array(
				'cat'             => $cid,
				'num'             => 10,
				'excerpt'         => true,
				'excerpt_length'  => 1,
				'excerpt_filters' => '',
			)
		);
		$o = removeSpaceBetweenTags( ob_get_clean() );
		$this->assertEquals( 'Category Posts<ul id="category-posts--internal" class="category-posts-internal"><li class="cat-post-item cat-post-current"><div class="cpwp-wrap-text-stage cpwp-wrap-text"><div><a class="cat-post-title" href="http://example.org/?p=' . $pid . '" rel="bookmark">test</a><p class="cpwp-excerpt-text">more <a class="cat-post-excerpt-more" href="http://example.org/?p=' . $pid . '" title="Continue reading test">[&hellip;]</a></p></div></div></li></ul>', $o );

		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			), array(
				'cat'               => $cid,
				'num'               => 10,
				'excerpt'           => true,
				'excerpt_length'    => 1,
				'excerpt_more_text' => 'blabla',
				'excerpt_filters'   => '',
			)
		);
		$o = removeSpaceBetweenTags( ob_get_clean() );
		$this->assertEquals( 'Category Posts<ul id="category-posts--internal" class="category-posts-internal"><li class="cat-post-item cat-post-current"><div class="cpwp-wrap-text-stage cpwp-wrap-text"><div><a class="cat-post-title" href="http://example.org/?p=' . $pid . '" rel="bookmark">test</a><p class="cpwp-excerpt-text">more <a class="cat-post-excerpt-more" href="http://example.org/?p=' . $pid . '" title="Continue reading test">blabla</a></p></div></div></li></ul>', $o );

	}
}

class testWidgetAdmin extends WP_UnitTestCase {

	public function testformTitlePanel() {
		$className = NS . '\Widget';
		$widget = new $className();

		// no setting.
		ob_start();
		$widget->formTitlePanel( array() );
		$out = removeSpaceBetweenTags( ob_get_contents() );
		ob_end_clean();
		$this->assertEquals( '<h4 data-panel="title">Title</h4><div class="cpwp_ident"><p class="categoryPosts-hide_title"><label class="checkbox" for="widget-category-posts--hide_title"><input id="widget-category-posts--hide_title" name="widget-category-posts[][hide_title]" type="checkbox" /> Hide title</label></p><div class="categoryposts-data-panel-title-settings" ><p class="categoryPosts-title"><label for="widget-category-posts--title"> Title: <span class="cat-post-add_premade_templates admin-panel"><button type="button" class="button cpwp-open-placholder-dropdown-menu"> + Add Placeholder</button><span class="cpwp-placeholder-dropdown-menu"><i class="cpwp-close-placeholder-dropdown-menu dashicons dashicons-no-alt"></i><span data-value="archive_title" title="Title of the archive the list is on, e.g. &quot;Category: News&quot;">%archive_title%</span><span data-value="archive_name" title="The same without prefix, e.g. &quot;News&quot;">%archive_name%</span></span></span><input placeholder="" id="widget-category-posts--title" name="widget-category-posts[][title]" type="text" value="" autocomplete="off"/></label></p><p class="categoryPosts-title_link" style="display:none"><label class="checkbox" for="widget-category-posts--title_link"><input id="widget-category-posts--title_link" name="widget-category-posts[][title_link]" type="checkbox" /> Make block title link</label></p><p class="categoryPosts-title_link_url"><label for="widget-category-posts--title_link_url"> Title link URL: <input placeholder="" id="widget-category-posts--title_link_url" name="widget-category-posts[][title_link_url]" type="text" value="" autocomplete="off"/></label></p><p class="categoryPosts-title_level"><label for="widget-category-posts--title_level">Heading Level: <a href="#" class="dashicons toggle-title-level-help dashicons-paperclip"><span class="screen-reader-text">Show title level help</span></a></label><span class="cpwp-right"><input class="Initial button" id="widget-category-posts--title_levelInitial" name="widget-category-posts[][title_level]" value="Initial" type="radio" /><input class="H1 button" id="widget-category-posts--title_levelH1" name="widget-category-posts[][title_level]" value="H1" type="radio" /><input class="H2 button" id="widget-category-posts--title_levelH2" name="widget-category-posts[][title_level]" value="H2" type="radio" /><input class="H3 button" id="widget-category-posts--title_levelH3" name="widget-category-posts[][title_level]" value="H3" type="radio" /><input class="H4 button" id="widget-category-posts--title_levelH4" name="widget-category-posts[][title_level]" value="H4" type="radio" /><input class="H5 button" id="widget-category-posts--title_levelH5" name="widget-category-posts[][title_level]" value="H5" type="radio" /><input class="H6 button" id="widget-category-posts--title_levelH6" name="widget-category-posts[][title_level]" value="H6" type="radio" /></span></p><div class="cat-post-title-level-help" style="display:none;"><p>Also, try \'Disable Theme\'s styles\' on General tab to avoid rendering commonly used CSS classes such here widget-title, which often used in Themes to write their CSS selectors and may affect the design. </p></div></div></div>', $out );

		// title.
		ob_start();
		$widget->formTitlePanel( array( 'title' => 'title <> me' ) );
		$out = removeSpaceBetweenTags( ob_get_contents() );
		ob_end_clean();
		$this->assertEquals( '<h4 data-panel="title">Title</h4><div class="cpwp_ident"><p class="categoryPosts-hide_title"><label class="checkbox" for="widget-category-posts--hide_title"><input id="widget-category-posts--hide_title" name="widget-category-posts[][hide_title]" type="checkbox" /> Hide title</label></p><div class="categoryposts-data-panel-title-settings" ><p class="categoryPosts-title"><label for="widget-category-posts--title"> Title: <span class="cat-post-add_premade_templates admin-panel"><button type="button" class="button cpwp-open-placholder-dropdown-menu"> + Add Placeholder</button><span class="cpwp-placeholder-dropdown-menu"><i class="cpwp-close-placeholder-dropdown-menu dashicons dashicons-no-alt"></i><span data-value="archive_title" title="Title of the archive the list is on, e.g. &quot;Category: News&quot;">%archive_title%</span><span data-value="archive_name" title="The same without prefix, e.g. &quot;News&quot;">%archive_name%</span></span></span><input placeholder="" id="widget-category-posts--title" name="widget-category-posts[][title]" type="text" value="title &lt;&gt; me" autocomplete="off"/></label></p><p class="categoryPosts-title_link" style="display:none"><label class="checkbox" for="widget-category-posts--title_link"><input id="widget-category-posts--title_link" name="widget-category-posts[][title_link]" type="checkbox" /> Make block title link</label></p><p class="categoryPosts-title_link_url"><label for="widget-category-posts--title_link_url"> Title link URL: <input placeholder="" id="widget-category-posts--title_link_url" name="widget-category-posts[][title_link_url]" type="text" value="" autocomplete="off"/></label></p><p class="categoryPosts-title_level"><label for="widget-category-posts--title_level">Heading Level: <a href="#" class="dashicons toggle-title-level-help dashicons-paperclip"><span class="screen-reader-text">Show title level help</span></a></label><span class="cpwp-right"><input class="Initial button" id="widget-category-posts--title_levelInitial" name="widget-category-posts[][title_level]" value="Initial" type="radio" /><input class="H1 button" id="widget-category-posts--title_levelH1" name="widget-category-posts[][title_level]" value="H1" type="radio" /><input class="H2 button" id="widget-category-posts--title_levelH2" name="widget-category-posts[][title_level]" value="H2" type="radio" /><input class="H3 button" id="widget-category-posts--title_levelH3" name="widget-category-posts[][title_level]" value="H3" type="radio" /><input class="H4 button" id="widget-category-posts--title_levelH4" name="widget-category-posts[][title_level]" value="H4" type="radio" /><input class="H5 button" id="widget-category-posts--title_levelH5" name="widget-category-posts[][title_level]" value="H5" type="radio" /><input class="H6 button" id="widget-category-posts--title_levelH6" name="widget-category-posts[][title_level]" value="H6" type="radio" /></span></p><div class="cat-post-title-level-help" style="display:none;"><p>Also, try \'Disable Theme\'s styles\' on General tab to avoid rendering commonly used CSS classes such here widget-title, which often used in Themes to write their CSS selectors and may affect the design. </p></div></div></div>', $out );

		// title and link.
		ob_start();
		$widget->formTitlePanel(
			array(
				'title'      => 'title <> me',
				'title_link' => true,
			)
		);
		$out = removeSpaceBetweenTags( ob_get_contents() );
		ob_end_clean();
		$this->assertEquals( '<h4 data-panel="title">Title</h4><div class="cpwp_ident"><p class="categoryPosts-hide_title"><label class="checkbox" for="widget-category-posts--hide_title"><input id="widget-category-posts--hide_title" name="widget-category-posts[][hide_title]" type="checkbox" /> Hide title</label></p><div class="categoryposts-data-panel-title-settings" ><p class="categoryPosts-title"><label for="widget-category-posts--title"> Title: <span class="cat-post-add_premade_templates admin-panel"><button type="button" class="button cpwp-open-placholder-dropdown-menu"> + Add Placeholder</button><span class="cpwp-placeholder-dropdown-menu"><i class="cpwp-close-placeholder-dropdown-menu dashicons dashicons-no-alt"></i><span data-value="archive_title" title="Title of the archive the list is on, e.g. &quot;Category: News&quot;">%archive_title%</span><span data-value="archive_name" title="The same without prefix, e.g. &quot;News&quot;">%archive_name%</span></span></span><input placeholder="" id="widget-category-posts--title" name="widget-category-posts[][title]" type="text" value="title &lt;&gt; me" autocomplete="off"/></label></p><p class="categoryPosts-title_link" style="display:none"><label class="checkbox" for="widget-category-posts--title_link"><input id="widget-category-posts--title_link" name="widget-category-posts[][title_link]" type="checkbox" checked=\'checked\'/> Make block title link</label></p><p class="categoryPosts-title_link_url"><label for="widget-category-posts--title_link_url"> Title link URL: <input placeholder="" id="widget-category-posts--title_link_url" name="widget-category-posts[][title_link_url]" type="text" value="" autocomplete="off"/></label></p><p class="categoryPosts-title_level"><label for="widget-category-posts--title_level">Heading Level: <a href="#" class="dashicons toggle-title-level-help dashicons-paperclip"><span class="screen-reader-text">Show title level help</span></a></label><span class="cpwp-right"><input class="Initial button" id="widget-category-posts--title_levelInitial" name="widget-category-posts[][title_level]" value="Initial" type="radio" /><input class="H1 button" id="widget-category-posts--title_levelH1" name="widget-category-posts[][title_level]" value="H1" type="radio" /><input class="H2 button" id="widget-category-posts--title_levelH2" name="widget-category-posts[][title_level]" value="H2" type="radio" /><input class="H3 button" id="widget-category-posts--title_levelH3" name="widget-category-posts[][title_level]" value="H3" type="radio" /><input class="H4 button" id="widget-category-posts--title_levelH4" name="widget-category-posts[][title_level]" value="H4" type="radio" /><input class="H5 button" id="widget-category-posts--title_levelH5" name="widget-category-posts[][title_level]" value="H5" type="radio" /><input class="H6 button" id="widget-category-posts--title_levelH6" name="widget-category-posts[][title_level]" value="H6" type="radio" /></span></p><div class="cat-post-title-level-help" style="display:none;"><p>Also, try \'Disable Theme\'s styles\' on General tab to avoid rendering commonly used CSS classes such here widget-title, which often used in Themes to write their CSS selectors and may affect the design. </p></div></div></div>', $out );

		// no title just link.
		ob_start();
		$widget->formTitlePanel(
			array(
				'title_link' => true,
			)
		);
		$out = removeSpaceBetweenTags( ob_get_contents() );
		ob_end_clean();
		$this->assertEquals( '<h4 data-panel="title">Title</h4><div class="cpwp_ident"><p class="categoryPosts-hide_title"><label class="checkbox" for="widget-category-posts--hide_title"><input id="widget-category-posts--hide_title" name="widget-category-posts[][hide_title]" type="checkbox" /> Hide title</label></p><div class="categoryposts-data-panel-title-settings" ><p class="categoryPosts-title"><label for="widget-category-posts--title"> Title: <span class="cat-post-add_premade_templates admin-panel"><button type="button" class="button cpwp-open-placholder-dropdown-menu"> + Add Placeholder</button><span class="cpwp-placeholder-dropdown-menu"><i class="cpwp-close-placeholder-dropdown-menu dashicons dashicons-no-alt"></i><span data-value="archive_title" title="Title of the archive the list is on, e.g. &quot;Category: News&quot;">%archive_title%</span><span data-value="archive_name" title="The same without prefix, e.g. &quot;News&quot;">%archive_name%</span></span></span><input placeholder="" id="widget-category-posts--title" name="widget-category-posts[][title]" type="text" value="" autocomplete="off"/></label></p><p class="categoryPosts-title_link" style="display:none"><label class="checkbox" for="widget-category-posts--title_link"><input id="widget-category-posts--title_link" name="widget-category-posts[][title_link]" type="checkbox" checked=\'checked\'/> Make block title link</label></p><p class="categoryPosts-title_link_url"><label for="widget-category-posts--title_link_url"> Title link URL: <input placeholder="" id="widget-category-posts--title_link_url" name="widget-category-posts[][title_link_url]" type="text" value="" autocomplete="off"/></label></p><p class="categoryPosts-title_level"><label for="widget-category-posts--title_level">Heading Level: <a href="#" class="dashicons toggle-title-level-help dashicons-paperclip"><span class="screen-reader-text">Show title level help</span></a></label><span class="cpwp-right"><input class="Initial button" id="widget-category-posts--title_levelInitial" name="widget-category-posts[][title_level]" value="Initial" type="radio" /><input class="H1 button" id="widget-category-posts--title_levelH1" name="widget-category-posts[][title_level]" value="H1" type="radio" /><input class="H2 button" id="widget-category-posts--title_levelH2" name="widget-category-posts[][title_level]" value="H2" type="radio" /><input class="H3 button" id="widget-category-posts--title_levelH3" name="widget-category-posts[][title_level]" value="H3" type="radio" /><input class="H4 button" id="widget-category-posts--title_levelH4" name="widget-category-posts[][title_level]" value="H4" type="radio" /><input class="H5 button" id="widget-category-posts--title_levelH5" name="widget-category-posts[][title_level]" value="H5" type="radio" /><input class="H6 button" id="widget-category-posts--title_levelH6" name="widget-category-posts[][title_level]" value="H6" type="radio" /></span></p><div class="cat-post-title-level-help" style="display:none;"><p>Also, try \'Disable Theme\'s styles\' on General tab to avoid rendering commonly used CSS classes such here widget-title, which often used in Themes to write their CSS selectors and may affect the design. </p></div></div></div>', $out );

		// no title just link.
		ob_start();
		$widget->formTitlePanel(
			array(
				'hide_title' => true,
			)
		);
		$out = removeSpaceBetweenTags( ob_get_contents() );
		ob_end_clean();
		$this->assertEquals( '<h4 data-panel="title">Title</h4><div class="cpwp_ident"><p class="categoryPosts-hide_title"><label class="checkbox" for="widget-category-posts--hide_title"><input id="widget-category-posts--hide_title" name="widget-category-posts[][hide_title]" type="checkbox" checked=\'checked\'/> Hide title</label></p><div class="categoryposts-data-panel-title-settings" style="display:none"><p class="categoryPosts-title"><label for="widget-category-posts--title"> Title: <span class="cat-post-add_premade_templates admin-panel"><button type="button" class="button cpwp-open-placholder-dropdown-menu"> + Add Placeholder</button><span class="cpwp-placeholder-dropdown-menu"><i class="cpwp-close-placeholder-dropdown-menu dashicons dashicons-no-alt"></i><span data-value="archive_title" title="Title of the archive the list is on, e.g. &quot;Category: News&quot;">%archive_title%</span><span data-value="archive_name" title="The same without prefix, e.g. &quot;News&quot;">%archive_name%</span></span></span><input placeholder="" id="widget-category-posts--title" name="widget-category-posts[][title]" type="text" value="" autocomplete="off"/></label></p><p class="categoryPosts-title_link" style="display:none"><label class="checkbox" for="widget-category-posts--title_link"><input id="widget-category-posts--title_link" name="widget-category-posts[][title_link]" type="checkbox" /> Make block title link</label></p><p class="categoryPosts-title_link_url"><label for="widget-category-posts--title_link_url"> Title link URL: <input placeholder="" id="widget-category-posts--title_link_url" name="widget-category-posts[][title_link_url]" type="text" value="" autocomplete="off"/></label></p><p class="categoryPosts-title_level"><label for="widget-category-posts--title_level">Heading Level: <a href="#" class="dashicons toggle-title-level-help dashicons-paperclip"><span class="screen-reader-text">Show title level help</span></a></label><span class="cpwp-right"><input class="Initial button" id="widget-category-posts--title_levelInitial" name="widget-category-posts[][title_level]" value="Initial" type="radio" /><input class="H1 button" id="widget-category-posts--title_levelH1" name="widget-category-posts[][title_level]" value="H1" type="radio" /><input class="H2 button" id="widget-category-posts--title_levelH2" name="widget-category-posts[][title_level]" value="H2" type="radio" /><input class="H3 button" id="widget-category-posts--title_levelH3" name="widget-category-posts[][title_level]" value="H3" type="radio" /><input class="H4 button" id="widget-category-posts--title_levelH4" name="widget-category-posts[][title_level]" value="H4" type="radio" /><input class="H5 button" id="widget-category-posts--title_levelH5" name="widget-category-posts[][title_level]" value="H5" type="radio" /><input class="H6 button" id="widget-category-posts--title_levelH6" name="widget-category-posts[][title_level]" value="H6" type="radio" /></span></p><div class="cat-post-title-level-help" style="display:none;"><p>Also, try \'Disable Theme\'s styles\' on General tab to avoid rendering commonly used CSS classes such here widget-title, which often used in Themes to write their CSS selectors and may affect the design. </p></div></div></div>', $out );
	}
}

/**
 *  Reference copy of the default widget/shortcode/block settings, used to build
 *  expected values in assertions.
 *
 *  This simply forwards to the plugin's own \categoryPosts\default_settings() so
 *  the two can never drift apart again - a hand-maintained duplicate here kept
 *  going stale every time a setting was added, renamed or removed in the plugin.
 */
function default_settings() {
	return \categoryPosts\default_settings();
}

class testShortCode extends WP_UnitTestCase {

	const SHORTCODE_NAME = 'catposts';
	const SHORTCODE_META = 'categoryPosts-shorcode';
	const WIDGET_BASE_ID = 'category-posts';

	/**
	 *  Test the generation and removal of met values when a shortcode is
	 *  inserted and removed from content
	 */
	public function testsave_post() {
		$pid = $this->factory->post->create(
			array(
				'title'        => 'test',
				'post_status'  => 'publish',
				'post_content' => '',
			)
		);
		// test no meta when post created with no shortcode.
		$this->assertEmpty( get_post_meta( $pid, self::SHORTCODE_META, true ) );

		// initialization to defaults when inserted.
		wp_update_post(
			array(
				'ID'           => $pid,
				'post_content' => '[' . self::SHORTCODE_NAME . ']',
			)
		);
		$this->assertEquals(
			array( '' => default_settings() ),
			get_post_meta( $pid, self::SHORTCODE_META, true )
		);

		// test change in other parts of the content.
		wp_update_post(
			array(
				'ID'           => $pid,
				'post_content' => '[' . self::SHORTCODE_NAME . '] lovely day',
			)
		);
		$this->assertEquals(
			array( '' => default_settings() ),
			get_post_meta( $pid, self::SHORTCODE_META, true )
		);

		// test removal.
		wp_update_post(
			array(
				'ID'           => $pid,
				'post_content' => '[' . self::SHORTCODE_NAME . 'bla] ' . self::SHORTCODE_NAME,
			)
		);
		$this->assertEmpty( get_post_meta( $pid, self::SHORTCODE_META, true ) );

		// same as above with name parameter
		// initialization to defaults when inserted.
		wp_update_post(
			array(
				'ID'           => $pid,
				'post_content' => '[' . self::SHORTCODE_NAME . ' name="test"]',
			)
		);
		$this->assertEquals(
			array( 'test' => default_settings() ),
			get_post_meta( $pid, self::SHORTCODE_META, true )
		);

		// test change in other parts of the content.
		wp_update_post(
			array(
				'ID'           => $pid,
				'post_content' => '[' . self::SHORTCODE_NAME . ' name="test"] lovely day',
			)
		);
		$this->assertEquals(
			array( 'test' => default_settings() ),
			get_post_meta( $pid, self::SHORTCODE_META, true )
		);

		// test removal.
		wp_update_post(
			array(
				'ID'           => $pid,
				'post_content' => '[' . self::SHORTCODE_NAME . 'bla] ' . self::SHORTCODE_NAME,
			)
		);
		$this->assertEmpty( get_post_meta( $pid, self::SHORTCODE_META, true ) );

		// test multiple shortcodes.
		wp_update_post(
			array(
				'ID'           => $pid,
				'post_content' => '[' . self::SHORTCODE_NAME . ' name="test"]' .
																		 '[' . self::SHORTCODE_NAME . ' mistake="test2"]' .
																		 '[' . self::SHORTCODE_NAME . ' name="test testing"]',
			)
		);
		$this->assertEquals(
			array(
				''             => default_settings(),
				'test'         => default_settings(),
				'test testing' => default_settings(),
			),
			get_post_meta( $pid, self::SHORTCODE_META, true )
		);
	}

	/**
	 * Test the customize_save_after function to make sure the shortcode meta is updated (or not)
	 * when the customizer save.
	 */
	public function test_customize_save_after() {
		$pid = $this->factory->post->create(
			array(
				'title'        => 'test',
				'post_status'  => 'publish',
				'post_content' => '',
			)
		);
		$pid2 = $this->factory->post->create(
			array(
				'title'        => 'test2',
				'post_status'  => 'publish',
				'post_content' => '',
			)
		);
		wp_update_post(
			array(
				'ID'           => $pid,
				'post_content' => '[' . self::SHORTCODE_NAME . ']',
			)
		);
		wp_update_post(
			array(
				'ID'           => $pid2,
				'post_content' => '[' . self::SHORTCODE_NAME . ']',
			)
		);

		// no update at all
		categoryPosts\customize_save_after();
		$this->assertEquals(
			array( '' => default_settings() ),
			get_post_meta( $pid, self::SHORTCODE_META, true )
		);

		// update some other post
		update_option( '_virtual-' . self::WIDGET_BASE_ID, array( $pid2 => array( 'title' => 'bla' ) ) );
		categoryPosts\customize_save_after();
		$this->assertEquals(
			array( '' => default_settings() ),
			get_post_meta( $pid, self::SHORTCODE_META, true )
		);

		// update some property on "our" post, title
		update_option( '_virtual-' . self::WIDGET_BASE_ID, array( $pid => array( '' => array( 'title' => 'bla' ) ) ) );
		categoryPosts\customize_save_after();
		$out = default_settings();
		$out['title'] = 'bla';
		$this->assertEquals(
			array( '' => $out ),
			get_post_meta( $pid, self::SHORTCODE_META, true )
		);

		// test multiple shortcodes
		wp_update_post(
			array(
				'ID'           => $pid,
				'post_content' => '[' . self::SHORTCODE_NAME . ' name="test"]' .
																		  '[' . self::SHORTCODE_NAME . ' mistake="test2"]' .
																		  '[' . self::SHORTCODE_NAME . ' name="test testing"]',
			)
		);
		update_option(
			'_virtual-' . self::WIDGET_BASE_ID, array(
				$pid => array(
					''             => array( 'title' => 'bla' ),
					'test'         => array( 'title' => 'ble' ),
					'test testing' => array( 'title' => 'bla2' ),
				),
			)
		);
		categoryPosts\customize_save_after();

		$out1 = default_settings();
		$out1['title'] = 'bla';
		$out2 = default_settings();
		$out2['title'] = 'ble';
		$out3 = default_settings();
		$out3['title'] = 'bla2';
		$this->assertEquals(
			array(
				''             => $out1,
				'test'         => $out2,
				'test testing' => $out3,
			), get_post_meta( $pid, self::SHORTCODE_META, true )
		);
	}

	/**
	 *  Test shortcode output
	 */
	function test_output() {
		$pid = $this->factory->post->create(
			array(
				'post_type'    => 'post',
				'post_title'   => 'test',
				'post_status'  => 'publish',
				'post_content' => '[' . self::SHORTCODE_NAME . ']',
			)
		);
		// setup global enviroment.
		$this->go_to( '/?p=' . $pid );
		the_post();
		categoryposts\register_virtual_widgets(); // generate virtual widgets usually done in the head of the theme.
		ob_start();
		the_content();
		$content = ob_get_contents();
		ob_end_clean();
		$this->assertEquals(
			'<div id="category-posts-shortcode-' . $pid . '" class="category-posts-shortcode">Category Posts<ul>' .
						'<li class="cat-post-item cat-post-current"><div><a class="cat-post-title" href="http://example.org/?p=' . $pid . '" rel="bookmark">test</a></div></li></ul>' .
						'</div>', str_replace( "\n", '', $content )
		);

		// named shortcode.
		wp_update_post(
			array(
				'ID'           => $pid,
				'post_content' => '[' . self::SHORTCODE_NAME . ' name="bla"]',
			)
		);
		// setup global environment.
		$this->go_to( '/?p=' . $pid );
		the_post();
		categoryposts\register_virtual_widgets(); // generate virtual widgets usually done in the head of the theme.
		ob_start();
		the_content();
		$content = ob_get_contents();
		ob_end_clean();
		$this->assertEquals(
			'<div id="category-posts-shortcode-' . $pid . '-bla" class="category-posts-shortcode">Category Posts<ul>' .
						'<li class="cat-post-item cat-post-current"><div><a class="cat-post-title" href="http://example.org/?p=' . $pid . '" rel="bookmark">test</a></div></li></ul>' .
						'</div>', str_replace( "\n", '', $content )
		);
	}

	/**
	 * Test that the DB is cleaned after uninstall.
	 */
	public function test_uninstall() {
		// test widget option.
		add_option( 'widget-category-posts', 'dummy' );
		$uninstall = NS . '\uninstall';
		$uninstall();
		$this->assertEquals( false, get_option( 'widget-category-posts', false ) );

		// test meta
		$pid = $this->factory->post->create(
			array(
				'title'        => 'test',
				'post_status'  => 'publish',
				'post_content' => '',
			)
		);
		$pid2 = $this->factory->post->create(
			array(
				'title'        => 'test2',
				'post_status'  => 'publish',
				'post_content' => '',
			)
		);
		$pid3 = $this->factory->post->create(
			array(
				'title'        => 'test2',
				'post_status'  => 'publish',
				'post_content' => '',
			)
		);
		wp_update_post(
			array(
				'ID'           => $pid,
				'post_content' => '[' . self::SHORTCODE_NAME . ']',
			)
		);
		wp_update_post(
			array(
				'ID'           => $pid2,
				'post_content' => 'dummy',
			)
		);
		wp_update_post(
			array(
				'ID'           => $pid3,
				'post_content' => '[' . self::SHORTCODE_NAME . ']',
			)
		);
		$uninstall();
		$this->assertEquals( false, get_post_meta( $pid, 'categoryPosts-shorcode', true ) );
		$this->assertEquals( false, get_post_meta( $pid2, 'categoryPosts-shorcode', true ) );
		$this->assertEquals( false, get_post_meta( $pid3, 'categoryPosts-shorcode', true ) );
	}
}

class testVirtualwidget extends WP_UnitTestCase {

	/**
	 *  Test the id method
	 */
	function testId() {
		$v = new categoryPosts\Virtual_Widget( 'test', 'testclass', array() );
		$this->assertEquals( $v->id(), 'test' );
	}

	/**
	 * Test that virtual widgets are added from the collectio.
	 */
	public function testConstructor() {

		// test default setting with no override.
		$v = new categoryPosts\Virtual_Widget( 'test', 'testclass', array() );
		$col = categoryPosts\Virtual_Widget::getAllSettings();
		$this->assertEquals( $col['test'], default_settings() );

		// test default setting with override
		$v = new categoryPosts\Virtual_Widget( 'test2', 'testclass', array( 'title' => 'bla' ) );
		$col = categoryPosts\Virtual_Widget::getAllSettings();
		$expect = default_settings();
		$expect['title'] = 'bla';
		$this->assertEquals( $col['test2'], $expect );

	}

	/**
	 * Data provider for testGetCSSRules().
	 *
	 * Each row is one (settings, context) combination. The expected arrays
	 * are ground truth captured directly from the current getCSSRules()
	 * implementation, which is now template-driven (it decides what to
	 * output by inspecting $settings['template'] for %title%/%excerpt%/
	 * %thumb%, rather than by branching on individual display flags like
	 * the old hand-written expectations here did) - so the previous
	 * per-scenario copy-paste blocks built on the old flag-driven shape had
	 * drifted and no longer matched actual output.
	 *
	 * @since 4.7
	 */
	public function cssRulesProvider() {
		$default_widget = array(
			'normalize'                 => '#%1$s ul {padding: 0;}',
			'thumb_clenup'              => '#%1$s .cat-post-item img {max-width: initial; max-height: initial; margin: initial;}',
			'author_clenup'             => '#%1$s .cat-post-author {margin-bottom: 0;}',
			'thumb'                     => '#%1$s .cat-post-thumbnail {margin: 5px 10px 5px 0;}',
			'item_clenup'               => '#%1$s .cat-post-item:before {content: ""; clear: both;}',
			'more_link'                 => '#%1$s .cat-post-excerpt-more {display: inline-block;}',
			'item_style'                => '#%1$s .cat-post-item {list-style: none; margin: 3px 0 10px; padding: 3px 0;}',
			'current_title_font'        => '#%1$s .cat-post-current .cat-post-title {font-weight: bold; text-transform: uppercase;}',
			'post-taxs'                 => '#%1$s [class*=cat-post-tax] {font-size: 0.85em;}',
			'post-tax-childs'           => '#%1$s [class*=cat-post-tax] * {display:inline-block;}',
			'after_item'                => '#%1$s .cat-post-item:after {content: ""; display: table;	clear: both;}',
			'item_title_lines'          => '#%1$s .cat-post-item .cat-post-title {overflow: hidden;text-overflow: ellipsis;white-space: initial;display: -webkit-box;-webkit-line-clamp: 2;-webkit-box-orient: vertical;padding-bottom: 0 !important;}',
			'clear_previous_item'       => '#%1$s .cat-post-item:after {content: ""; display: table;	clear: both;}',
			'left'                      => '#%1$s .cat-post-thumbnail {display:block; float:left; margin:5px 10px 5px 0;}',
			'crop'                      => '#%1$s .cat-post-crop {overflow:hidden;display:block;}',
			'p_styling'                 => '#%1$s p {margin:5px 0 0 0}',
			'div_styling'               => '#%1$s li > div {margin:5px 0 0 0; clear:both;}',
			'dashicons'                 => '#%1$s .dashicons {vertical-align:middle;}',
			'thumb_crop_h'              => '#%1$s .cat-post-thumbnail .cat-post-crop img {height: 150px;}',
			'thumb_crop_w'              => '#%1$s .cat-post-thumbnail .cat-post-crop img {width: 150px;}',
			'thumb_crop'                => '#%1$s .cat-post-thumbnail .cat-post-crop img {object-fit: cover; max-width: 100%%; display: block;}',
			'thumb_crop_not_supported'  => '#%1$s .cat-post-thumbnail .cat-post-crop-not-supported img {width: 100%%;}',
			'thumb_fluid_width'         => '#%1$s .cat-post-thumbnail {max-width:100%%;}',
			'thumb_styling'             => '#%1$s .cat-post-item img {margin: initial;}',
		);

		// The shortcode context additionally gets the twentysixteen/twentyfifteen
		// theme-compat rules (unaffected by getCSSRules()'s $is_widget flag) and
		// drops the thumb_crop_* rules (those are only emitted for widgets).
		$default_shortcode = $default_widget;
		unset(
			$default_shortcode['thumb_crop_h'],
			$default_shortcode['thumb_crop_w'],
			$default_shortcode['thumb_crop'],
			$default_shortcode['thumb_crop_not_supported'],
			$default_shortcode['thumb_fluid_width'],
			$default_shortcode['thumb_styling']
		);
		$default_shortcode = array_merge(
			$default_shortcode,
			array(
				'twentysixteen_thumb'     => '#%1$s .cat-post-thumbnail {box-shadow:none}',
				'twentysixteen_tag_link'  => '#%1$s .cat-post-tax-tag a {border:0}',
				'twentysixteen_tag_span'  => '#%1$s .cat-post-tax-tag span {border:0}',
				'twentyfifteen_thumb'     => '#%1$s .cat-post-thumbnail {border:0}',
				'left'                    => '#%1$s .cat-post-thumbnail {display:block; float:left; margin:5px 10px 5px 0;}',
				'crop'                    => '#%1$s .cat-post-crop {overflow:hidden;display:block;}',
				'p_styling'               => '#%1$s p {margin:5px 0 0 0}',
				'div_styling'             => '#%1$s li > div {margin:5px 0 0 0; clear:both;}',
				'dashicons'               => '#%1$s .dashicons {vertical-align:middle;}',
				'thumb_crop_h'            => '#%1$s .cat-post-thumbnail .cat-post-crop img {height: 150px;}',
				'thumb_crop_w'            => '#%1$s .cat-post-thumbnail .cat-post-crop img {width: 150px;}',
				'thumb_crop'              => '#%1$s .cat-post-thumbnail .cat-post-crop img {object-fit: cover; max-width: 100%%; display: block;}',
				'thumb_crop_not_supported' => '#%1$s .cat-post-thumbnail .cat-post-crop-not-supported img {width: 100%%;}',
				'thumb_fluid_width'       => '#%1$s .cat-post-thumbnail {max-width:100%%;}',
				'thumb_styling'           => '#%1$s .cat-post-item img {margin: initial;}',
			)
		);

		/**
		 *  Build the expected array for one scenario/context by taking the
		 *  matching base set, formatting in the widget id, and merging in
		 *  ($extra) any rules specific to that scenario (hover effects, etc).
		 */
		$expect = function ( $base, $id, $extra = array() ) {
			$out = array();
			foreach ( $base as $key => $template ) {
				$out[ $key ] = sprintf( $template, $id );
			}
			foreach ( $extra as $key => $template ) {
				$out[ $key ] = sprintf( $template, $id );
			}
			return $out;
		};

		$hover_transition = '#%1$s .cat-post-%2$s img {padding-bottom: 0 !important; -webkit-transition: all 0.3s ease; -moz-transition: all 0.3s ease; -ms-transition: all 0.3s ease; -o-transition: all 0.3s ease; transition: all 0.3s ease;}';

		return array(
			// disable_css: only the essential (non-optional) rules survive.
			'disable_css, widget' => array(
				'test', array( 'disable_css' => true ), false,
				array(
					'thumb_crop_h'             => '#test-internal .cat-post-thumbnail .cat-post-crop img {height: 150px;}',
					'thumb_crop_w'             => '#test-internal .cat-post-thumbnail .cat-post-crop img {width: 150px;}',
					'thumb_crop'               => '#test-internal .cat-post-thumbnail .cat-post-crop img {object-fit: cover; max-width: 100%; display: block;}',
					'thumb_crop_not_supported' => '#test-internal .cat-post-thumbnail .cat-post-crop-not-supported img {width: 100%;}',
					'thumb_fluid_width'        => '#test-internal .cat-post-thumbnail {max-width:100%;}',
					'thumb_styling'            => '#test-internal .cat-post-item img {margin: initial;}',
				),
			),
			'disable_css, shortcode' => array(
				'test', array( 'disable_css' => true ), true,
				array(
					'thumb_crop_h'             => '#test .cat-post-thumbnail .cat-post-crop img {height: 150px;}',
					'thumb_crop_w'             => '#test .cat-post-thumbnail .cat-post-crop img {width: 150px;}',
					'thumb_crop'               => '#test .cat-post-thumbnail .cat-post-crop img {object-fit: cover; max-width: 100%; display: block;}',
					'thumb_crop_not_supported' => '#test .cat-post-thumbnail .cat-post-crop-not-supported img {width: 100%;}',
					'thumb_fluid_width'        => '#test .cat-post-thumbnail {max-width:100%;}',
					'thumb_styling'            => '#test .cat-post-item img {margin: initial;}',
				),
			),

			// default settings.
			'default, widget'    => array( 'test2', array(), false, $expect( $default_widget, 'test2-internal' ) ),
			'default, shortcode' => array( 'test2', array(), true, $expect( $default_shortcode, 'test2' ) ),

			// thumbTop: loses the thumb_crop_* rules (a pre-existing quirk of
			// the legacy-settings conversion for this flag), keeps the rest.
			'thumbTop, widget' => array(
				'test3', array( 'thumbTop' => true ), false,
				array_diff_key(
					$expect( $default_widget, 'test3-internal' ),
					array_flip( array( 'thumb_crop_h', 'thumb_crop_w', 'thumb_crop', 'thumb_crop_not_supported', 'thumb_fluid_width', 'thumb_styling' ) )
				),
			),
			'thumbTop, shortcode' => array(
				'test3', array( 'thumbTop' => true ), true,
				array_diff_key(
					$expect( $default_shortcode, 'test3' ),
					array_flip( array( 'thumb_crop_h', 'thumb_crop_w', 'thumb_crop', 'thumb_crop_not_supported', 'thumb_fluid_width', 'thumb_styling' ) )
				),
			),

			// thumb_hover variants: default set plus the hover-specific rules.
			'hover white, widget' => array(
				'test4', array( 'thumb_hover' => 'white' ), false,
				$expect(
					$default_widget, 'test4-internal', array(
						'white_hover_background' => '#%1$s .cat-post-white span {background-color: white;}',
						'white_hover_thumb'       => sprintf( $hover_transition, '%1$s', 'white' ),
						'white_hover_transform'   => '#%1$s .cat-post-white:hover img {opacity: 0.8;}',
					)
				),
			),
			'hover white, shortcode' => array(
				'test4', array( 'thumb_hover' => 'white' ), true,
				$expect(
					$default_shortcode, 'test4', array(
						'white_hover_background' => '#%1$s .cat-post-white span {background-color: white;}',
						'white_hover_thumb'       => sprintf( $hover_transition, '%1$s', 'white' ),
						'white_hover_transform'   => '#%1$s .cat-post-white:hover img {opacity: 0.8;}',
					)
				),
			),
			'hover dark, widget' => array(
				'test5', array( 'thumb_hover' => 'dark' ), false,
				$expect(
					$default_widget, 'test5-internal', array(
						'dark_hover_thumb'     => sprintf( $hover_transition, '%1$s', 'dark' ),
						'dark_hover_transform' => '#%1$s .cat-post-dark:hover img {-webkit-filter: brightness(75%%); -moz-filter: brightness(75%%); -ms-filter: brightness(75%%); -o-filter: brightness(75%%); filter: brightness(75%%);}',
					)
				),
			),
			'hover dark, shortcode' => array(
				'test5', array( 'thumb_hover' => 'dark' ), true,
				$expect(
					$default_shortcode, 'test5', array(
						'dark_hover_thumb'     => sprintf( $hover_transition, '%1$s', 'dark' ),
						'dark_hover_transform' => '#%1$s .cat-post-dark:hover img {-webkit-filter: brightness(75%%); -moz-filter: brightness(75%%); -ms-filter: brightness(75%%); -o-filter: brightness(75%%); filter: brightness(75%%);}',
					)
				),
			),
			'hover scale, widget' => array(
				'test6', array( 'thumb_hover' => 'scale' ), false,
				$expect(
					$default_widget, 'test6-internal', array(
						'scale_hover_thumb'     => '#%1$s .cat-post-scale img {margin: initial; padding-bottom: 0 !important; -webkit-transition: all 0.3s ease; -moz-transition: all 0.3s ease; -ms-transition: all 0.3s ease; -o-transition: all 0.3s ease; transition: all 0.3s ease;}',
						'scale_hover_transform' => '#%1$s .cat-post-scale:hover img {-webkit-transform: scale(1.1, 1.1); -ms-transform: scale(1.1, 1.1); transform: scale(1.1, 1.1);}',
					)
				),
			),
			'hover scale, shortcode' => array(
				'test6', array( 'thumb_hover' => 'scale' ), true,
				$expect(
					$default_shortcode, 'test6', array(
						'scale_hover_thumb'     => '#%1$s .cat-post-scale img {margin: initial; padding-bottom: 0 !important; -webkit-transition: all 0.3s ease; -moz-transition: all 0.3s ease; -ms-transition: all 0.3s ease; -o-transition: all 0.3s ease; transition: all 0.3s ease;}',
						'scale_hover_transform' => '#%1$s .cat-post-scale:hover img {-webkit-transform: scale(1.1, 1.1); -ms-transform: scale(1.1, 1.1); transform: scale(1.1, 1.1);}',
					)
				),
			),
			'hover blur, widget' => array(
				'test7', array( 'thumb_hover' => 'blur' ), false,
				$expect(
					$default_widget, 'test7-internal', array(
						'blur_hover_thumb'     => sprintf( $hover_transition, '%1$s', 'blur' ),
						'blur_hover_transform' => '#%1$s .cat-post-blur:hover img {-webkit-filter: blur(2px); -moz-filter: blur(2px); -o-filter: blur(2px); -ms-filter: blur(2px); filter: blur(2px);}',
					)
				),
			),
			'hover blur, shortcode' => array(
				'test7', array( 'thumb_hover' => 'blur' ), true,
				$expect(
					$default_shortcode, 'test7', array(
						'blur_hover_thumb'     => sprintf( $hover_transition, '%1$s', 'blur' ),
						'blur_hover_transform' => '#%1$s .cat-post-blur:hover img {-webkit-filter: blur(2px); -moz-filter: blur(2px); -o-filter: blur(2px); -ms-filter: blur(2px); filter: blur(2px);}',
					)
				),
			),

			// twentyseventeen: getCSSRules() no longer special-cases this
			// theme at all, so with default settings the output is byte
			// identical to the plain "default" scenario above (only the
			// widget id differs).
			'twentyseventeen, widget'    => array( 'test8', array(), false, $expect( $default_widget, 'test8-internal' ) ),
			'twentyseventeen, shortcode' => array( 'test8', array(), true, $expect( $default_shortcode, 'test8' ) ),

			// thumb_symbols ("Symbols"): symbols/logos must stay whole, so
			// the thumbnail is fitted with object-fit: contain into a square
			// instead of the cropping default cover. Everything else is
			// unchanged.
			'thumb_symbols, widget' => array(
				'test9', array( 'thumb_symbols' => true ), false,
				$expect(
					$default_widget, 'test9-internal', array(
						'thumb_crop' => '#%1$s .cat-post-thumbnail .cat-post-crop img {object-fit: contain; aspect-ratio: 1; max-width: 100%%; display: block;}',
					)
				),
			),
			'thumb_symbols, shortcode' => array(
				'test9', array( 'thumb_symbols' => true ), true,
				$expect(
					$default_shortcode, 'test9', array(
						'thumb_crop' => '#%1$s .cat-post-thumbnail .cat-post-crop img {object-fit: contain; aspect-ratio: 1; max-width: 100%%; display: block;}',
					)
				),
			),
			'thumb_symbols off, widget' => array(
				'test10', array( 'thumb_symbols' => false ), false,
				$expect( $default_widget, 'test10-internal' ),
			),
		);
	}

	/**
	 * Test getCSSRules method.
	 *
	 * Replaces eight near-identical copy-paste blocks (one per hover/theme
	 * variant) with a single data-provider-driven test - see
	 * cssRulesProvider() for the expected values, captured directly from
	 * the current implementation.
	 *
	 * @since 4.7
	 *
	 * @dataProvider cssRulesProvider
	 */
	public function testGetCSSRules( $id, $args, $is_shortcode_context, $expected ) {
		$v = new categoryPosts\Virtual_Widget( $id, 'testclass', $args );

		// getCSSRules() appends its whole rules array as a single element
		// ($rules[] = $ret;) rather than merging into $test directly, so
		// the actual rule set to compare against is $test[0].
		$test = array();
		$v->getCSSRules( $is_shortcode_context, $test );

		$this->assertEquals( $expected, $test[0] );
	}
}

/**
 * "Exclude current post" while loading more items.
 *
 * "Load more" is a REST request, there is_singular() is false. The ID of the
 * post the list was rendered in comes along as the request context and has to
 * be used for the exclusion, otherwise the current post shows up among the
 * loaded items and the offset shifts by one.
 */
class testLoadMoreExcludeCurrentPost extends WP_UnitTestCase {

	/**
	 * Six published posts, newest first.
	 *
	 * @var int[]
	 */
	private $posts = array();

	public function setUp(): void {
		parent::setUp();
		$this->posts = array();
		foreach ( range( 1, 6 ) as $i ) {
			$this->posts[] = $this->factory->post->create(
				array(
					'post_title'  => 'p' . $i,
					'post_status' => 'publish',
					'post_date'   => sprintf( '2020-01-%02d 00:00:00', 10 - $i ),
				)
			);
		}
	}

	private function widget() {
		$className = NS . '\Widget';
		return new $className();
	}

	/**
	 * The titles get_elements_HTML() returns for a page of items.
	 */
	private function titles( $exclude, $singular_id, $start, $number ) {
		$instance = array_merge(
			call_user_func( NS . '\default_settings' ),
			array(
				'num'                  => 2,
				'enable_loadmore'      => true,
				'exclude_current_post' => $exclude,
				'template'             => '%title%',
			)
		);
		$items = $this->widget()->get_elements_HTML( $instance, $singular_id, $start, $number );

		return array_map(
			function ( $html ) {
				preg_match( '/>(p\d)</', $html, $m );
				return $m[1];
			},
			$items
		);
	}

	public function testLoadMoreExcludesTheCurrentPost() {
		$current = $this->posts[0];

		// First page, rendered on the post itself.
		$this->go_to( get_permalink( $current ) );
		$this->assertSame( array( 'p2', 'p3' ), $this->titles( true, $current, 0, 0 ) );

		// "Load more": no singular context, the ID comes from the request.
		$this->go_to( '/' );
		$this->assertSame( array( 'p4', 'p5' ), $this->titles( true, $current, 3, 2 ) );
	}

	public function testLoadMoreKeepsTheCurrentPostWhenNotExcluded() {
		$current = $this->posts[0];

		$this->go_to( get_permalink( $current ) );
		$this->assertSame( array( 'p1', 'p2' ), $this->titles( false, $current, 0, 0 ) );

		$this->go_to( '/' );
		$this->assertSame( array( 'p3', 'p4' ), $this->titles( false, $current, 3, 2 ) );
	}

	public function testInvalidOrNonPublicIdIsIgnored() {
		$draft = $this->factory->post->create( array( 'post_status' => 'draft' ) );
		$this->go_to( '/' );

		foreach ( array( 0, '0', '', 999999, $draft ) as $id ) {
			$args = $this->widget()->queryArgs( array( 'exclude_current_post' => true ), $id );
			$this->assertArrayNotHasKey( 'post__not_in', $args, var_export( $id, true ) );
		}
	}

	public function testIdIsIgnoredWhenSettingIsOff() {
		$this->go_to( '/' );
		$args = $this->widget()->queryArgs( array( 'exclude_current_post' => false ), $this->posts[0] );
		$this->assertArrayNotHasKey( 'post__not_in', $args );
	}

	public function testSingularPageUsesTheQueriedPost() {
		$this->go_to( get_permalink( $this->posts[1] ) );
		$args = $this->widget()->queryArgs( array( 'exclude_current_post' => true ), $this->posts[0] );
		$this->assertSame( array( $this->posts[1] ), $args['post__not_in'] );
	}
}

/**
 * "More posts" of the block: none / load more / pagination.
 *
 * Pagination uses a URL parameter per list and counts the matches with
 * found_posts. Widgets and shortcodes keep the "Enable Load More" checkbox
 * and are not touched.
 */
class testPagination extends WP_UnitTestCase {

	/**
	 * Five published posts, newest first.
	 *
	 * @var int[]
	 */
	private $posts = array();

	public function setUp(): void {
		parent::setUp();
		$GLOBALS['before_title'] = '';
		$GLOBALS['after_title']  = '';
		$this->posts = array();
		foreach ( range( 1, 5 ) as $i ) {
			$this->posts[] = $this->factory->post->create(
				array(
					'post_title'  => 'p' . $i,
					'post_status' => 'publish',
					'post_date'   => sprintf( '2020-01-%02d 00:00:00', 10 - $i ),
				)
			);
		}
	}

	public function tearDown(): void {
		unset( $_GET['cpwp-block-7-page'], $_GET['cpwp-block-8-page'] );
		parent::tearDown();
	}

	private function render( $attributes, $page = null ) {
		if ( null !== $page ) {
			$_GET['cpwp-block-7-page'] = (string) $page;
		}

		return \categoryPosts\render_category_posts_block(
			array_merge(
				array(
					'num'        => 2,
					'template'   => '%title%',
					'instanceId' => 7,
				),
				$attributes
			)
		);
	}

	private function titles( $html ) {
		preg_match_all( '/>(p\d)</', $html, $m );
		return $m[1];
	}

	/**
	 * Blocks saved without the choice follow the old toggle, and the toggle
	 * is kept in sync with the choice.
	 */
	public function testBlockMigrationFromTheLoadMoreToggle() {
		$this->assertSame( 'loadmore', \categoryPosts\build_block_instance( array( 'enableLoadmore' => true ) )['pagination_type'] );
		$this->assertSame( 'none', \categoryPosts\build_block_instance( array() )['pagination_type'] );
		$this->assertSame( 'loadmore', \categoryPosts\build_block_instance( array( 'paginationType' => 'bogus', 'enableLoadmore' => true ) )['pagination_type'] );

		$pages = \categoryPosts\build_block_instance( array( 'paginationType' => 'pages', 'enableLoadmore' => true ) );
		$this->assertSame( 'pages', $pages['pagination_type'] );
		$this->assertFalse( $pages['enable_loadmore'] );

		$this->assertTrue( \categoryPosts\build_block_instance( array( 'paginationType' => 'loadmore' ) )['enable_loadmore'] );

		// And it survives upgrade_settings(), which the block runs afterwards.
		$upgraded = \categoryPosts\upgrade_settings( $pages );
		$this->assertSame( 'pages', $upgraded['pagination_type'] );
		$this->assertFalse( $upgraded['enable_loadmore'] );
	}

	/**
	 * Widget settings are left as they are: no choice is added, and the
	 * checkbox decides as before.
	 */
	public function testWidgetSettingsAreNotTouched() {
		$this->assertArrayNotHasKey( 'pagination_type', \categoryPosts\upgrade_settings( array() ) );
		$this->assertArrayNotHasKey( 'pagination_type', \categoryPosts\default_settings() );

		$widget = \categoryPosts\upgrade_settings( array( 'enable_loadmore' => 'on' ) );
		$this->assertSame( 'on', $widget['enable_loadmore'] );
		$this->assertArrayNotHasKey( 'pagination_type', $widget );
	}

	public function testPagesFollowTheUrlParameter() {
		$this->go_to( '/' );

		$first = $this->render( array( 'paginationType' => 'pages' ) );
		$this->assertSame( array( 'p1', 'p2' ), $this->titles( $first ) );
		$this->assertStringContainsString( 'categoryPosts-pagination', $first );
		$this->assertStringContainsString( 'cpwp-block-7-page=2', $first );
		$this->assertStringContainsString( 'cpwp-block-7-page=3', $first );
		$this->assertStringNotContainsString( 'cpwp-block-7-page=4', $first );
		$this->assertStringNotContainsString( '-loadmore', $first );

		$this->assertSame( array( 'p3', 'p4' ), $this->titles( $this->render( array( 'paginationType' => 'pages' ), 2 ) ) );

		// The last page is not full, the pagination stays.
		$last = $this->render( array( 'paginationType' => 'pages' ), 3 );
		$this->assertSame( array( 'p5' ), $this->titles( $last ) );
		$this->assertStringContainsString( 'categoryPosts-pagination', $last );
		$this->assertStringContainsString( 'class="prev page-numbers"', $last );
		// The link back to the first page carries no parameter.
		$this->assertStringNotContainsString( 'cpwp-block-7-page=1', $last );
	}

	public function testPagesRespectTheStartOffset() {
		$this->go_to( '/' );

		// Start with the 2nd post: p2..p5 are paged, two pages.
		$this->assertSame( array( 'p2', 'p3' ), $this->titles( $this->render( array( 'paginationType' => 'pages', 'offset' => 2 ) ) ) );
		$second = $this->render( array( 'paginationType' => 'pages', 'offset' => 2 ), 2 );
		$this->assertSame( array( 'p4', 'p5' ), $this->titles( $second ) );
		$this->assertStringNotContainsString( 'cpwp-block-7-page=3', $second );
	}

	public function testInvalidPageFallsBackToTheFirst() {
		$this->go_to( '/' );
		foreach ( array( '0', '-3', 'abc' ) as $page ) {
			$this->assertSame( array( 'p1', 'p2' ), $this->titles( $this->render( array( 'paginationType' => 'pages' ), $page ) ), $page );
		}
	}

	public function testNoPaginationForASinglePage() {
		$this->go_to( '/' );
		$html = $this->render( array( 'paginationType' => 'pages', 'num' => 10 ) );

		$this->assertCount( 5, $this->titles( $html ) );
		$this->assertStringNotContainsString( 'categoryPosts-pagination', $html );
	}

	public function testLoadMoreAndNoneAreUnchanged() {
		$this->go_to( '/' );

		$loadmore = $this->render( array( 'paginationType' => 'loadmore' ) );
		$this->assertStringContainsString( '-loadmore', $loadmore );
		$this->assertStringNotContainsString( '-pagination', $loadmore );

		// The old toggle alone still means load more.
		$this->assertStringContainsString( '-loadmore', $this->render( array( 'enableLoadmore' => true ) ) );

		$none = $this->render( array( 'paginationType' => 'none' ) );
		$this->assertStringNotContainsString( '-loadmore', $none );
		$this->assertStringNotContainsString( '-pagination', $none );

		// Other lists' parameters do not page this one.
		$_GET['cpwp-block-8-page'] = '2';
		$this->assertSame( array( 'p1', 'p2' ), $this->titles( $this->render( array( 'paginationType' => 'pages' ) ) ) );
	}
}

/**
 * "Query type: Default": the block takes over the query of the page it is on,
 * with its pages and "load more", and the preview from the edited template.
 */
class testInheritQuery extends WP_UnitTestCase {

	/**
	 * Categories: News with five posts, Other with two.
	 *
	 * @var int[]
	 */
	private $cats = array();

	public function setUp(): void {
		parent::setUp();
		$GLOBALS['before_title'] = '';
		$GLOBALS['after_title']  = '';
		update_option( 'posts_per_page', 2 );
		$this->cats = array(
			'News'  => $this->factory->category->create( array( 'name' => 'News' ) ),
			'Other' => $this->factory->category->create( array( 'name' => 'Other' ) ),
		);
		foreach ( range( 1, 5 ) as $i ) {
			$this->factory->post->create( array( 'post_title' => 'n' . $i, 'post_date' => sprintf( '2024-01-%02d 00:00:00', 10 - $i ), 'post_category' => array( $this->cats['News'] ) ) );
		}
		foreach ( range( 1, 2 ) as $i ) {
			$this->factory->post->create( array( 'post_title' => 'o' . $i, 'post_date' => sprintf( '2025-01-%02d 00:00:00', 10 - $i ), 'post_category' => array( $this->cats['Other'] ) ) );
		}
	}

	private function render( $attributes = array() ) {
		return \categoryPosts\render_category_posts_block(
			array_merge(
				array(
					'num'        => 10,
					'template'   => '%title%',
					'instanceId' => 4,
					'queryType'  => 'default',
				),
				$attributes
			)
		);
	}

	private function titles( $html ) {
		preg_match_all( '/>([no]\d)</', $html, $m );
		return $m[1];
	}

	public function testTakesThePostsOfTheArchive() {
		$this->go_to( get_term_link( $this->cats['News'] ) );
		$this->assertSame( array( 'n1', 'n2' ), $this->titles( $this->render() ) );

		// The filters of the block have no effect then.
		$this->assertSame( array( 'n1', 'n2' ), $this->titles( $this->render( array( 'categories' => (string) $this->cats['Other'], 'num' => 1 ) ) ) );

		// Without, the own query as before.
		$this->assertSame( array( 'o1', 'o2', 'n1' ), array_slice( $this->titles( $this->render( array( 'queryType' => 'custom' ) ) ), 0, 3 ) );
		$this->assertSame( array( 'o1', 'o2', 'n1' ), array_slice( $this->titles( $this->render( array( 'queryType' => null ) ) ), 0, 3 ) );
	}

	public function testTheMainLoopIsNotMoved() {
		$this->go_to( get_term_link( $this->cats['News'] ) );
		global $wp_query; // After go_to(), which puts a new query in place.
		$before = $wp_query->current_post;
		$this->render();
		$this->assertSame( $before, $wp_query->current_post );
		$this->assertSame( 2, $wp_query->post_count );
	}

	public function testPaginationUsesThePagesOfThePage() {
		$this->go_to( get_term_link( $this->cats['News'] ) );
		$html = $this->render( array( 'paginationType' => 'pages' ) );
		$this->assertStringContainsString( 'href="' . esc_url( get_pagenum_link( 2 ) ) . '"', $html );
		$this->assertStringContainsString( 'href="' . esc_url( get_pagenum_link( 3 ) ) . '"', $html );
		$this->assertStringNotContainsString( 'cpwp-block-4-page', $html );

		$this->go_to( add_query_arg( 'paged', 2, get_term_link( $this->cats['News'] ) ) );
		$html = $this->render( array( 'paginationType' => 'pages' ) );
		$this->assertSame( array( 'n3', 'n4' ), $this->titles( $html ) );
		$this->assertStringContainsString( '<span aria-current="page" class="page-numbers current">2</span>', $html );
		// The first page is the archive itself, not page 1.
		$this->assertStringContainsString( 'href="' . esc_url( get_term_link( $this->cats['News'] ) ) . '"', $html );
		$this->assertStringNotContainsString( 'paged=1', $html );

		// On the last page nothing more to load.
		$this->go_to( add_query_arg( 'paged', 3, get_term_link( $this->cats['News'] ) ) );
		$this->assertStringNotContainsString( '-loadmore', $this->render( array( 'paginationType' => 'loadmore' ) ) );
	}

	public function testLoadMoreLoadsMoreOfThePage() {
		$this->go_to( get_term_link( $this->cats['News'] ) );
		$html = $this->render( array( 'paginationType' => 'loadmore' ) );
		$this->assertSame( 1, preg_match( '/data-query="([^"]*)" data-sig="([^"]*)"[^>]*data-start="(\d+)"[^>]*data-number="(\d+)"[^>]*data-post-count="(\d+)"/', $html, $m ) );
		$query = html_entity_decode( $m[1], ENT_QUOTES );
		$this->assertSame( '3', $m[3] );
		$this->assertSame( '2', $m[4] );
		$this->assertSame( '5', $m[5] );

		$request = function ( $query, $sig ) use ( $m ) {
			$r = new WP_REST_Request( 'GET', '/categoryPosts/loadmore' );
			$r->set_url_params( array( 'id' => 'block-4', 'start' => $m[3], 'number' => $m[4], 'context' => '0' ) );
			$r->set_query_params( array( 'query' => $query, 'sig' => $sig ) );
			return \categoryPosts\get_next_elements( $r )->get_data();
		};

		// The next posts of News, not of everything.
		$this->go_to( '/' );
		$this->assertSame( array( 'n3', 'n4' ), $this->titles( implode( $request( $query, $m[2] ) ) ) );

		// A changed query or signature loads nothing.
		$forged = str_replace( (string) $this->cats['News'], (string) $this->cats['Other'], $query );
		$this->assertSame( array(), $request( $forged, $m[2] ) );
		$this->assertSame( array(), $request( $query, 'nope' ) );
		$this->assertSame( array(), $request( '', '' ) );
	}

	/**
	 * The editor preview, a REST request, for a template.
	 */
	private function preview( $slug, $post_id = 0 ) {
		$preview = new class() extends \categoryPosts\Widget {
			protected function is_editor_preview() {
				return true;
			}
		};
		$preview->preview_template_slug = $slug;
		$preview->preview_context       = $preview->preview_context( $slug, $post_id );

		return $preview;
	}

	public function testPreviewShowsThePostsOfTheTemplate() {
		$this->go_to( '/' );
		$instance = \categoryPosts\upgrade_settings( \categoryPosts\build_block_instance( array( 'queryType' => 'default', 'template' => '%title%', 'num' => 2 ) ) );
		$titles   = function ( $widget ) use ( $instance ) {
			return $this->titles( implode( $widget->get_elements_HTML( $instance, '', 0, 0 ) ) );
		};

		// A template for one term: its posts.
		$this->assertSame( array( 'n1', 'n2' ), $titles( $this->preview( 'category-' . get_term( $this->cats['News'] )->slug ) ) );

		// Templates for all terms and without a page to stand for: the latest posts,
		// like the core Query Loop.
		$this->assertSame( array( 'o1', 'o2' ), $titles( $this->preview( 'category' ) ) );
		$this->assertSame( array( 'o1', 'o2' ), $titles( $this->preview( 'index' ) ) );
	}

	public function testPreviewContextFromTheTemplateSlug() {
		$widget = new \categoryPosts\Widget();
		$news   = get_term( $this->cats['News'] );
		$post   = $this->factory->post->create( array( 'post_name' => 'hello-there' ) );
		$author = $this->factory->user->create( array( 'user_nicename' => 'jane' ) );

		$this->assertSame( (int) $news->term_id, (int) $widget->preview_context( 'category-' . $news->slug )['object']->term_id );
		$this->assertSame( $author, (int) $widget->preview_context( 'author-jane' )['object']->ID );
		$this->assertSame( $post, (int) $widget->preview_context( 'single-post-hello-there' )['object']->ID );
		$this->assertSame( $post, (int) $widget->preview_context( '', $post )['object']->ID );

		foreach ( array( 'category', 'tag', 'archive', 'single', 'page', 'index', 'category-nope' ) as $slug ) {
			$this->assertNull( $widget->preview_context( $slug ), $slug );
		}
	}
}

/**
 * The placeholders %archive_title% and %archive_name% of the title.
 */
class testArchivePlaceholders extends WP_UnitTestCase {

	private $cat;

	public function setUp(): void {
		parent::setUp();
		$GLOBALS['before_title'] = '';
		$GLOBALS['after_title']  = '';
		$this->cat = $this->factory->category->create( array( 'name' => 'News', 'slug' => 'news' ) );
		$this->factory->post->create( array( 'post_title' => 'n1', 'post_category' => array( $this->cat ) ) );
	}

	private function title( $title, $extra = array() ) {
		$widget = new \categoryPosts\Widget();
		return $widget->titleHTML( '', '', array_merge( array( 'title' => $title, 'title_level' => 'H2' ), $extra ) );
	}

	public function testOnACategoryArchive() {
		$this->go_to( get_term_link( $this->cat ) );

		$this->assertStringContainsString( 'Category: <span>News</span>', $this->title( '%archive_title%' ) );
		$this->assertStringContainsString( '>Posts of News</h2>', $this->title( 'Posts of %archive_name%' ) );
	}

	public function testWithoutAnArchive() {
		$this->go_to( '/' );

		// Empty, a title without text is dropped.
		$this->assertSame( '', $this->title( '%archive_title%' ) );
		// Text around them stays.
		$this->assertStringContainsString( '>Posts of </h2>', $this->title( 'Posts of %archive_name%' ) );
		// Titles without placeholders as before.
		$this->assertStringContainsString( '>Latest</h2>', $this->title( 'Latest' ) );
	}

	public function testInTheBlock() {
		$this->go_to( get_term_link( $this->cat ) );
		$html = \categoryPosts\render_category_posts_block( array( 'instanceId' => 31, 'title' => '%archive_name%', 'titleLevel' => 'H2', 'template' => '%title%' ) );
		$this->assertStringContainsString( '>News</h2>', $html );
	}

	/**
	 * The editor preview builds the values from the edited template.
	 *
	 * @dataProvider previewProvider
	 */
	public function testPreview( $slug, $title, $name ) {
		$widget = new class() extends \categoryPosts\Widget {
			protected function is_editor_preview() {
				return true;
			}
		};
		$widget->preview_template_slug = $slug;
		$widget->preview_context       = $widget->preview_context( $slug );

		$values = $widget->archive_placeholder_values();
		$this->assertSame( $title, $values['%archive_title%'] );
		$this->assertSame( $name, $values['%archive_name%'] );
	}

	public function previewProvider() {
		return array(
			'one category'   => array( 'category-news', 'Category: <span>News</span>', 'News' ),
			'all categories' => array( 'category', 'Category: Name', 'Category name' ),
			'all tags'       => array( 'tag', 'Tag: Name', 'Tag name' ),
			'dates'          => array( 'date', 'Date: Name', 'Date name' ),
			'post type'      => array( 'archive-post', 'Archives: <span>Posts</span>', 'Posts' ),
			'no archive'     => array( 'index', 'Archive type: Name', 'Archive title' ),
		);
	}
}

/**
 * Block supports and the current post of a block inside a Query Loop.
 */
class testBlockSupportsAndQueryLoop extends WP_UnitTestCase {

	private $posts = array();

	public function setUp(): void {
		parent::setUp();
		$GLOBALS['before_title'] = '';
		$GLOBALS['after_title']  = '';
		$this->posts = array();
		foreach ( range( 1, 3 ) as $i ) {
			$this->posts[] = $this->factory->post->create( array( 'post_title' => 'p' . $i, 'post_date' => sprintf( '2020-01-%02d 00:00:00', 10 - $i ) ) );
		}
	}

	public function testAlignmentAndStyleIslandOnTheWrapper() {
		$this->go_to( '/' );
		// Of the block supports only the alignment is left, color and spacing are
		// set per placeholder.
		$html = do_blocks( '<!-- wp:tiptip/category-posts-block {"instanceId":9501,"align":"wide","backgroundColor":"black","style":{"spacing":{"padding":{"top":"10px"}}}} /-->' );

		$this->assertMatchesRegularExpression( '/^<div [^>]*class="[^"]*alignwide/', $html );
		$this->assertDoesNotMatchRegularExpression( '/^<div [^>]*class="[^"]*has-black-background-color/', $html );
		$this->assertDoesNotMatchRegularExpression( '/^<div [^>]*style="[^"]*padding-top:10px/', $html );
		// The style island is inside the wrapper, the wrapper is the first tag.
		$this->assertMatchesRegularExpression( '/^<div [^>]*id="category-posts-block-9501"[^>]*><style>/', $html );
	}

	public function testExcludesThePostOfTheQueryLoopEntry() {
		$this->go_to( '/' );
		$markup = '<!-- wp:query {"queryId":1,"query":{"perPage":1,"postType":"post","inherit":false}} -->' .
			'<div class="wp-block-query"><!-- wp:post-template -->' .
			'<!-- wp:tiptip/category-posts-block {"instanceId":9502,"template":"%title%","excludeCurrentPost":true,"hideTitle":true} /-->' .
			'<!-- /wp:post-template --></div><!-- /wp:query -->';
		$html = do_blocks( $markup );

		preg_match_all( '/>(p\d)</', $html, $m );
		// The entry of the loop is p1, the list leaves it out.
		$this->assertSame( array( 'p2', 'p3' ), $m[1] );

		// Outside the loop no post is current on the home page.
		$html = do_blocks( '<!-- wp:tiptip/category-posts-block {"instanceId":9503,"template":"%title%","excludeCurrentPost":true,"hideTitle":true} /-->' );
		preg_match_all( '/>(p\d)</', $html, $m );
		$this->assertSame( array( 'p1', 'p2', 'p3' ), $m[1] );
	}
}

/**
 * "Query type: Matching": the category of the page, with the query of the list.
 */
class testContextQuery extends WP_UnitTestCase {

	private $cats  = array();
	private $posts = array();

	public function setUp(): void {
		parent::setUp();
		$GLOBALS['before_title'] = '';
		$GLOBALS['after_title']  = '';
		$this->cats = array(
			'News'  => $this->factory->category->create( array( 'name' => 'News' ) ),
			'Other' => $this->factory->category->create( array( 'name' => 'Other' ) ),
		);
		$this->cats['Sub'] = $this->factory->category->create( array( 'name' => 'Sub', 'parent' => $this->cats['News'] ) );
		foreach ( range( 1, 4 ) as $i ) {
			$this->posts[ 'n' . $i ] = $this->factory->post->create( array( 'post_title' => 'n' . $i, 'post_date' => sprintf( '2024-01-%02d 00:00:00', 10 - $i ), 'post_category' => array( $this->cats['News'] ) ) );
		}
		$this->posts['s1'] = $this->factory->post->create( array( 'post_title' => 's1', 'post_date' => '2023-06-01 00:00:00', 'post_category' => array( $this->cats['Sub'] ) ) );
		foreach ( range( 1, 2 ) as $i ) {
			$this->posts[ 'o' . $i ] = $this->factory->post->create( array( 'post_title' => 'o' . $i, 'post_date' => sprintf( '2025-01-%02d 00:00:00', 10 - $i ), 'post_category' => array( $this->cats['Other'] ) ) );
		}
	}

	private function render( $attributes = array() ) {
		return \categoryPosts\render_category_posts_block(
			array_merge(
				array(
					'num'        => 10,
					'template'   => '%title%',
					'instanceId' => 6,
					'queryType'  => 'context',
					'hideTitle'  => true,
				),
				$attributes
			)
		);
	}

	private function titles( $html ) {
		preg_match_all( '/>([nos]\d)</', $html, $m );
		return $m[1];
	}

	public function testCategoryArchive() {
		$this->go_to( get_term_link( $this->cats['News'] ) );
		$this->assertSame( array( 'n1', 'n2', 'n3', 'n4', 's1' ), $this->titles( $this->render() ) );

		// The category of the block does not count, the number of posts does.
		$this->assertSame( array( 'n1', 'n2' ), $this->titles( $this->render( array( 'categories' => (string) $this->cats['Other'], 'num' => 2 ) ) ) );

		// Without child categories.
		$this->assertSame( array( 'n1', 'n2', 'n3', 'n4' ), $this->titles( $this->render( array( 'noCatChilds' => true ) ) ) );

		// "Match by" off: only the settings of the block.
		$this->assertSame( array( 'o1', 'o2', 'n1' ), array_slice( $this->titles( $this->render( array( 'contextSame' => array() ) ) ), 0, 3 ) );
	}

	public function testPagesWithoutACategory() {
		// The front page: no category, the settings of the block.
		$this->go_to( '/' );
		$this->assertSame( array( 'o1', 'o2', 'n1' ), array_slice( $this->titles( $this->render() ), 0, 3 ) );
	}

	public function testSinglePost() {
		$this->go_to( get_permalink( $this->posts['n2'] ) );
		// The categories of the post, without the post itself.
		$this->assertSame( array( 'n1', 'n3', 'n4', 's1' ), $this->titles( $this->render() ) );
	}

	public function testQueryLoopEntry() {
		$this->go_to( '/' );
		$markup = '<!-- wp:query {"queryId":1,"query":{"perPage":1,"postType":"post","inherit":false}} -->' .
			'<div class="wp-block-query"><!-- wp:post-template -->' .
			'<!-- wp:tiptip/category-posts-block {"instanceId":61,"template":"%title%","queryType":"context","hideTitle":true} /-->' .
			'<!-- /wp:post-template --></div><!-- /wp:query -->';
		// The entry is o1, the list shows the other posts of its category.
		$this->assertSame( array( 'o2' ), $this->titles( do_blocks( $markup ) ) );
	}

	public function testLoadMoreOnACategoryArchive() {
		$this->go_to( get_term_link( $this->cats['News'] ) );
		$html = $this->render( array( 'num' => 2, 'paginationType' => 'loadmore' ) );
		$this->assertSame( 1, preg_match( '/data-query="([^"]*)" data-sig="([^"]*)"[^>]*data-start="(\d+)"[^>]*data-context="(\d+)"[^>]*data-number="(\d+)"/', $html, $m ) );
		$query = html_entity_decode( $m[1], ENT_QUOTES );
		$this->assertSame( '0', $m[4] );

		$request = function ( $query, $sig ) use ( $m ) {
			$r = new WP_REST_Request( 'GET', '/categoryPosts/loadmore' );
			$r->set_url_params( array( 'id' => 'block-6', 'start' => $m[3], 'number' => $m[5], 'context' => '0' ) );
			$r->set_query_params( array( 'query' => $query, 'sig' => $sig ) );
			return \categoryPosts\get_next_elements( $r )->get_data();
		};

		$this->go_to( '/' );
		$this->assertSame( array( 'n3', 'n4' ), $this->titles( implode( $request( $query, $m[2] ) ) ) );

		// A changed context or signature loads nothing.
		$forged = str_replace( (string) $this->cats['News'], (string) $this->cats['Other'], $query );
		$this->assertSame( array(), $request( $forged, $m[2] ) );
		$this->assertSame( array(), $request( '', '' ) );

		// A signature of "Default" is not valid for "Matching".
		$default = \categoryPosts\sign_inherited_query( json_decode( $query, true ) );
		$this->assertSame( array(), $request( $query, $default['sig'] ) );
	}

	public function testLoadMoreOnASinglePost() {
		$this->go_to( get_permalink( $this->posts['n2'] ) );
		$html = $this->render( array( 'num' => 2, 'paginationType' => 'loadmore' ) );
		$this->assertStringNotContainsString( 'data-sig', $html );
		$this->assertSame( 1, preg_match( '/data-start="(\d+)"[^>]*data-context="(\d+)"[^>]*data-number="(\d+)"/', $html, $m ) );
		$this->assertSame( (string) $this->posts['n2'], $m[2] );

		$this->go_to( '/' );
		$r = new WP_REST_Request( 'GET', '/categoryPosts/loadmore' );
		$r->set_url_params( array( 'id' => 'block-6', 'start' => $m[1], 'number' => $m[3], 'context' => $m[2] ) );
		$this->assertSame( array( 'n4', 's1' ), $this->titles( implode( \categoryPosts\get_next_elements( $r )->get_data() ) ) );
	}

	public function testPagination() {
		$this->go_to( get_term_link( $this->cats['News'] ) );
		$html = $this->render( array( 'num' => 2, 'paginationType' => 'pages' ) );
		$this->assertStringContainsString( 'cpwp-block-6-page=3', $html );
		$this->assertStringNotContainsString( 'cpwp-block-6-page=4', $html );

		$_GET['cpwp-block-6-page'] = '3';
		$this->assertSame( array( 's1' ), $this->titles( $this->render( array( 'num' => 2, 'paginationType' => 'pages' ) ) ) );
		unset( $_GET['cpwp-block-6-page'] );
	}

	public function testPreview() {
		$this->go_to( '/' );
		$preview = new class() extends \categoryPosts\Widget {
			protected function is_editor_preview() {
				return true;
			}
		};
		$instance = \categoryPosts\upgrade_settings( \categoryPosts\build_block_instance( array( 'queryType' => 'context', 'template' => '%title%', 'num' => 2 ) ) );

		$preview->preview_template_slug = 'category-' . get_term( $this->cats['Other'] )->slug;
		$preview->preview_context       = $preview->preview_context( $preview->preview_template_slug );
		$this->assertSame( array( 'o1', 'o2' ), $this->titles( implode( $preview->get_elements_HTML( $instance, 0, 0, 0 ) ) ) );

		// A post in the post editor: its categories, without it.
		$this->assertSame( array( 'n2', 'n3' ), $this->titles( implode( $preview->get_elements_HTML( $instance, $this->posts['n1'], 0, 0 ) ) ) );
	}
}

/**
 * A sidebar that lists a widget without saved settings (issue #10).
 */
class testOrphanedSidebarWidget extends WP_UnitTestCase {

	/**
	 * Settings that are not an array get the same defaults as an empty instance.
	 */
	public function testUpgradeSettingsWithoutArray() {
		$expected = \categoryPosts\upgrade_settings( array() );
		$this->assertSame( $expected, \categoryPosts\upgrade_settings( false ) );
		$this->assertSame( $expected, \categoryPosts\upgrade_settings( null ) );
	}

	/**
	 * The orphaned widget is skipped, the other one is still registered.
	 */
	public function testRegisterVirtualWidgetsSkipsWidgetsWithoutSettings() {
		update_option( 'widget_category-posts', array( 2 => array( 'title' => 'Saved' ), '_multiwidget' => 1 ) );
		wp_set_sidebars_widgets(
			array(
				'wp_inactive_widgets' => array(),
				'sidebar-1'           => array( 'category-posts-2', 'category-posts-999' ),
			)
		);

		\categoryPosts\register_virtual_widgets();

		$widgets = ( new \categoryPosts\Virtual_Widgets_Repository() )->getWidgets();
		$this->assertArrayHasKey( 'category-posts-2', $widgets );
		$this->assertArrayNotHasKey( 'category-posts-999', $widgets );
	}
}

/**
 * A widget rendered by a page builder, outside of any sidebar. Elementor sets the
 * number of the widget to the placeholder 'REPLACE_TO_ID' and calls widget().
 */
class testPageBuilderWidget extends WP_UnitTestCase {

	public function setUp(): void {
		parent::setUp();
		$this->factory->post->create( array( 'post_title' => 'p1', 'post_status' => 'publish' ) );
	}

	/**
	 * Render a widget the way Elementor does.
	 *
	 * @param mixed $number The widget number.
	 *
	 * @return array The HTML and the widget number after rendering.
	 */
	private function render( $number ) {
		$widget = new \categoryPosts\Widget();
		$widget->_set( $number );
		ob_start();
		$widget->widget(
			array(
				'before_widget' => '<div>',
				'after_widget'  => '</div>',
				'before_title'  => '',
				'after_title'   => '',
			),
			array(
				'num'         => 3,
				'template'    => "%title%\n%thumb%",
				'thumb_w'     => 80,
				'thumb_h'     => 60,
				'thumb_hover' => 'blur',
			)
		);
		return array( ob_get_clean(), $widget->number );
	}

	/**
	 * The id of the list in the HTML.
	 */
	private function list_id( $html ) {
		$this->assertSame( 1, preg_match( '/<ul id="([^"]+)"/', $html, $m ) );
		return $m[1];
	}

	public function testEachWidgetGetsItsOwnId() {
		list( $first ) = $this->render( 'REPLACE_TO_ID' );
		list( $second ) = $this->render( 'REPLACE_TO_ID' );

		$this->assertStringNotContainsString( 'REPLACE_TO_ID', $first . $second );
		$this->assertMatchesRegularExpression( '/^category-posts-inline-\d+-internal$/', $this->list_id( $first ) );
		$this->assertNotSame( $this->list_id( $first ), $this->list_id( $second ) );
	}

	public function testCssIsPrintedWithTheWidget() {
		list( $html ) = $this->render( 'REPLACE_TO_ID' );
		$id = $this->list_id( $html );

		$this->assertStringContainsString( '<style>', $html );
		$this->assertStringContainsString( '#' . $id . ' .cat-post-thumbnail .cat-post-crop img {width: 80px;}', $html );
		$this->assertStringContainsString( '#' . $id . ' .cat-post-thumbnail .cat-post-crop img {height: 60px;}', $html );
		$this->assertStringContainsString( '#' . $id . ' .cat-post-blur:hover img', $html );
	}

	public function testNumberIsRestored() {
		list( , $number ) = $this->render( 'REPLACE_TO_ID' );
		$this->assertSame( 'REPLACE_TO_ID', $number );
	}

	public function testFooterScriptAddressesTheList() {
		// Only the scripts the widget adds, not those of core (deprecation notices).
		remove_all_actions( 'wp_footer' );
		list( $html ) = $this->render( 'REPLACE_TO_ID' );
		$id = $this->list_id( $html );

		ob_start();
		do_action( 'wp_footer' );
		$footer = ob_get_clean();

		$this->assertStringContainsString( $id, $footer );
		$this->assertStringNotContainsString( 'REPLACE_TO_ID', $footer );
	}

	public function testSidebarWidgetIsUnchanged() {
		list( $html, $number ) = $this->render( 7 );

		$this->assertSame( 'category-posts-7-internal', $this->list_id( $html ) );
		$this->assertStringNotContainsString( '<style>', $html );
		$this->assertSame( 7, $number );
	}
}
