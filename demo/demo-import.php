<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName -- a single-file WP-CLI script run with wp eval-file, named demo-import.php by the demo procedure.
/**
 * ISO Blog demo content importer (WP-CLI).
 *
 * Fills an empty site with the Cubefold demo: an isometric design and CSS blog
 * that uses every feature the theme displays. Run from the WordPress root:
 *
 *   wp eval-file wp-content/themes/iso-blog/demo/demo-import.php [reset|purge|verify] [count=N] [seed=N] [no-comments]
 *
 * Everything it creates is flagged with "_iso_blog_demo" and every setting it
 * changes is backed up first, so "purge" removes the demo and restores the site.
 *
 * @package ISO_Blog
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

/**
 * Demo content importer for the ISO Blog theme.
 *
 * @since 1.0.0
 */
final class Iso_Blog_Demo_Import {

	/**
	 * Meta key that flags every item the importer created.
	 */
	const FLAG = '_iso_blog_demo';

	/**
	 * Option that holds the settings backup.
	 */
	const BACKUP = '_iso_blog_demo_settings_backup';

	/**
	 * Option that holds the import state (seed, count, anchor, cron snapshot).
	 */
	const STATE = '_iso_blog_demo_state';

	/**
	 * Default number of posts.
	 */
	const DEFAULT_COUNT = 100;

	/**
	 * Options backed up before the import and restored exactly by reset and purge.
	 */
	const BACKED_UP_OPTIONS = [
		'theme_mods_iso-blog',
		'site_logo',
		'sidebars_widgets',
		'sticky_posts',
		'blogname',
		'blogdescription',
		'site_icon',
		'show_on_front',
		'page_on_front',
		'page_for_posts',
	];

	/**
	 * Content kinds the templates render differently, in rotation order.
	 */
	const KINDS = [ 'article', 'tutorial', 'gallery', 'video', 'quick', 'reference' ];

	/**
	 * Parsed arguments.
	 *
	 * @var array{reset: bool, purge: bool, verify: bool, comments: bool, count: int, seed: int}
	 */
	private $opts;

	/**
	 * Anchor timestamp: today at 00:00 UTC. Every date is at or before it.
	 *
	 * @var int
	 */
	private $anchor = 0;

	/**
	 * Progress bar.
	 *
	 * @var \cli\progress\Bar|\WP_CLI\NoOp|null
	 */
	private $progress = null;

	/**
	 * Demo users by login.
	 *
	 * @var array<string, int>
	 */
	private $users = [];

	/**
	 * Category IDs by slug.
	 *
	 * @var array<string, int>
	 */
	private $categories = [];

	/**
	 * Tag IDs by slug.
	 *
	 * @var array<string, int>
	 */
	private $tags = [];

	/**
	 * Page IDs by slug.
	 *
	 * @var array<string, int>
	 */
	private $pages = [];

	/**
	 * Created posts: index => [ id, plan ].
	 *
	 * @var array<int, array{id: int, plan: array}>
	 */
	private $posts = [];

	/**
	 * Comment plans for pages, by page ID.
	 *
	 * @var array<int, array{comments: int, date: int}>
	 */
	private $posts_extra = [];

	/**
	 * Sideloaded pool attachments by pool key.
	 *
	 * @var array<string, int>
	 */
	private $pool = [];

	/**
	 * Picsum photo IDs already used in this run, by photo ID => seed.
	 *
	 * @var array<string, string>
	 */
	private $photo_ids = [];

	/**
	 * Picsum photo ID of the last HTTP response.
	 *
	 * @var string
	 */
	private $last_photo_id = '';

	/**
	 * Images sideloaded in this run.
	 *
	 * @var int
	 */
	private $images = 0;

	/**
	 * Failed downloads in this run.
	 *
	 * @var int
	 */
	private $failed = 0;

	/**
	 * Parse the positional arguments.
	 *
	 * @param string[] $args Positional arguments from wp eval-file.
	 */
	public function __construct( array $args ) {
		$this->opts = [
			'reset'    => false,
			'purge'    => false,
			'verify'   => false,
			'comments' => true,
			'count'    => self::DEFAULT_COUNT,
			'seed'     => 1,
		];
		foreach ( $args as $arg ) {
			$arg = (string) $arg;
			if ( in_array( $arg, [ 'reset', 'purge', 'verify' ], true ) ) {
				$this->opts[ $arg ] = true;
			} elseif ( 'no-comments' === $arg ) {
				$this->opts['comments'] = false;
			} elseif ( preg_match( '/^count=(\d+)$/', $arg, $m ) ) {
				$this->opts['count'] = max( 1, (int) $m[1] );
			} elseif ( preg_match( '/^seed=(\d+)$/', $arg, $m ) ) {
				$this->opts['seed'] = (int) $m[1];
			} else {
				WP_CLI::error( "Unknown argument \"{$arg}\". Use: reset, purge, verify, count=N, seed=N, no-comments." );
			}
		}
	}

	/**
	 * Run the requested action.
	 */
	public function run() {
		if ( is_multisite() ) {
			WP_CLI::error( 'Multisite is not supported: demo users are network-wide and would not be removed by purge.' );
		}
		if ( ! function_exists( 'iso_blog_card_styles' ) ) {
			WP_CLI::error( 'Activate the ISO Blog theme first.' );
		}
		if ( ! defined( 'WP_IMPORTING' ) ) {
			define( 'WP_IMPORTING', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- core constant that stops pings and enclosure checks.
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/user.php';
		require_once ABSPATH . 'wp-admin/includes/post.php';
		$this->switch_to_admin();

		if ( $this->opts['verify'] ) {
			$this->verify();
			return;
		}
		if ( $this->opts['purge'] ) {
			$this->purge();
			WP_CLI::success( 'Demo content removed and settings restored.' );
			return;
		}
		if ( $this->has_demo_content() ) {
			if ( ! $this->opts['reset'] ) {
				WP_CLI::error( 'Demo content already exists. Run with "reset" to replace it, or "purge" to remove it and restore the settings.' );
			}
			$this->purge();
		}

		$this->anchor = (int) strtotime( gmdate( 'Y-m-d 00:00:00' ) . ' UTC' );
		add_action( 'http_api_debug', [ $this, 'capture_photo_id' ], 10, 5 );
		add_filter( 'pre_wp_mail', '__return_false' );
		wp_defer_term_counting( true );
		wp_defer_comment_counting( true );

		$total          = 6 + 12 + 50 + 6 + $this->opts['count'] * 2 + 20;
		$this->progress = \WP_CLI\Utils\make_progress_bar( 'Importing the Cubefold demo', $total );

		$this->backup_settings();
		$this->remove_default_content();
		$this->create_users();
		$this->create_terms();
		$this->create_pages();
		$this->create_posts();
		$this->create_media();
		$this->fill_meta();
		if ( $this->opts['comments'] ) {
			$this->create_comments();
		}
		$this->create_menus();
		$this->set_site_options();
		$this->seed_views();
		$this->clear_caches();

		wp_defer_term_counting( false );
		wp_defer_comment_counting( false );
		remove_filter( 'pre_wp_mail', '__return_false' );
		$this->progress->finish();

		WP_CLI::success(
			sprintf(
				'Imported %d posts, %d pages and %d images (%d failed downloads) with seed=%d.',
				count( $this->posts ),
				count( $this->pages ),
				$this->images,
				$this->failed,
				$this->opts['seed']
			)
		);
	}

	/*
	 * ---------------------------------------------------------------------
	 * Brand profile and copy.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * The fake business the demo is written around.
	 *
	 * @return array<string, mixed> Brand profile.
	 */
	private function brand() {
		return [
			'name'    => 'Cubefold',
			'tagline' => 'Isometric CSS, block by block',
			'email'   => 'hello@example.com',
			'press'   => 'press@example.com',
			'phone'   => '555-0142',
			'address' => '12 Fictional Grid Lane, Unit 3B, Axonome, ZZ 00000',
			'hours'   => 'Monday to Thursday, 9:00 to 17:00 UTC',
			'reply'   => 'Replies within 2 working days',
			'topics'  => [
				'A question about a tutorial',
				'Pitch a guest post',
				'Report a broken demo',
				'Workshops and talks',
				'Something else',
			],
			'social'  => [
				'Mastodon' => 'https://mastodon.social/@cubefold',
				'GitHub'   => 'https://github.com/cubefold',
				'YouTube'  => 'https://www.youtube.com/@cubefold',
				'X'        => 'https://x.com/cubefold',
			],
		];
	}

	/**
	 * Demo authors (the last one has no bio, so the author box's empty state shows).
	 *
	 * @return array<string, array{name: string, first: string, last: string, bio: string, url: string}> Users by login.
	 */
	private function user_data() {
		return [
			'mara'  => [
				'name'  => 'Mara Lindqvist',
				'first' => 'Mara',
				'last'  => 'Lindqvist',
				'bio'   => 'Mara draws isometric city blocks in CSS and edits the Isometric Basics column. She once rebuilt a subway map using nothing but borders.',
				'url'   => 'https://mastodon.social/@maralindqvist',
			],
			'theo'  => [
				'name'  => 'Theo Okafor',
				'first' => 'Theo',
				'last'  => 'Okafor',
				'bio'   => 'Theo writes about 3D transforms and rendering performance. He keeps a spreadsheet of every browser bug he has hit with preserve-3d.',
				'url'   => 'https://github.com/theo-okafor',
			],
			'ines'  => [
				'name'  => 'Inês Duarte',
				'first' => 'Inês',
				'last'  => 'Duarte',
				'bio'   => 'Inês is Cubefold\'s colour and type lead. She believes every isometric scene needs exactly one warm accent, and not two.',
				'url'   => '',
			],
			'sam'   => [
				'name'  => 'Sam Whitfield',
				'first' => 'Sam',
				'last'  => 'Whitfield',
				'bio'   => 'Sam makes tile-based games in the evenings and brings the sorting tricks back to the blog. Currently building a very small harbour.',
				'url'   => 'https://www.youtube.com/@samwhitfield',
			],
			'priya' => [
				'name'  => 'Priya Raman',
				'first' => 'Priya',
				'last'  => 'Raman',
				'bio'   => 'Priya covers accessibility and tooling. She reviews every illustration on the site with a screen reader before it ships.',
				'url'   => '',
			],
			'jonah' => [
				'name'  => 'Jonah Berg',
				'first' => 'Jonah',
				'last'  => 'Berg',
				'bio'   => '',
				'url'   => '',
			],
		];
	}

	/**
	 * Categories: slug => [ name, icon, description ].
	 *
	 * @return array<string, array{0: string, 1: string, 2: string}> Categories.
	 */
	private function category_data() {
		return [
			'isometric-basics' => [ 'Isometric Basics', 'cube', 'Angles, grids and the rules of parallel projection, explained from the first line you draw.' ],
			'css-transforms'   => [ 'CSS Transforms', 'layer-group', 'rotateX, rotateZ, preserve-3d and everything else that turns flat boxes into blocks.' ],
			'tutorials'        => [ 'Tutorials', 'graduation-cap', 'Step-by-step builds with code you can copy, from a single cube to a full isometric room.' ],
			'color-light'      => [ 'Color & Light', 'palette', 'Three-face shading, palettes and light direction for scenes that read at a glance.' ],
			'typography'       => [ 'Typography', 'font', 'Setting type on tilted planes, and knowing when to keep it flat.' ],
			'grid-systems'     => [ 'Grid Systems', 'table-cells', 'Isometric grids, CSS grid and the single unit that keeps a scene consistent.' ],
			'illustration'     => [ 'Illustration', 'pen-nib', 'Drawing isometric art by hand and in SVG, from sketches to finished icons.' ],
			'performance'      => [ 'Performance', 'bolt', 'Layers, paint and compositing: what 3D transforms really cost the browser.' ],
			'accessibility'    => [ 'Accessibility', 'heart', 'Decorative art, reduced motion and contrast, so the illustrations never get in the way.' ],
			'tools-workflow'   => [ 'Tools & Workflow', 'puzzle-piece', 'Editors, tokens and review habits we use to ship isometric work as a small team.' ],
			'game-art'         => [ 'Game Art', 'gamepad', 'Tile maps, sprite sorting and the tricks isometric games solved decades ago.' ],
			'experiments'      => [ 'Experiments', 'flask', 'Half-finished ideas, reader showcases and things we built just to see if they work.' ],
		];
	}

	/**
	 * Tags: slug => [ name, category affinity, description (optional) ].
	 *
	 * @return array<string, array{0: string, 1: string, 2: string}> Tags.
	 */
	private function tag_data() {
		return [
			'isometric'         => [ 'isometric', '', 'Everything drawn with parallel projection and 120-degree axes.' ],
			'css'               => [ 'css', '', 'Posts with CSS you can copy into your own project.' ],
			'axonometric'       => [ 'axonometric', 'isometric-basics', 'The wider family of projections isometric belongs to.' ],
			'projection'        => [ 'projection', 'isometric-basics', '' ],
			'drawing'           => [ 'drawing', 'isometric-basics', '' ],
			'angles'            => [ 'angles', 'isometric-basics', '' ],
			'transforms'        => [ 'transforms', 'css-transforms', 'rotate, skew and matrix functions, and how they combine.' ],
			'preserve-3d'       => [ 'preserve-3d', 'css-transforms', '' ],
			'rotate'            => [ 'rotate', 'css-transforms', '' ],
			'perspective'       => [ 'perspective', 'css-transforms', '' ],
			'3d'                => [ '3d', 'css-transforms', '' ],
			'palette'           => [ 'palette', 'color-light', 'Colour sets we use for tops, lefts and rights.' ],
			'shading'           => [ 'shading', 'color-light', '' ],
			'color-theory'      => [ 'color theory', 'color-light', '' ],
			'lighting'          => [ 'lighting', 'color-light', '' ],
			'type'              => [ 'type', 'typography', '' ],
			'lettering'         => [ 'lettering', 'typography', '' ],
			'fonts'             => [ 'fonts', 'typography', '' ],
			'css-grid'          => [ 'css grid', 'grid-systems', 'Layouts built with display: grid, tilted or not.' ],
			'layout'            => [ 'layout', 'grid-systems', '' ],
			'grid-units'        => [ 'grid units', 'grid-systems', '' ],
			'beginner'          => [ 'beginner', 'tutorials', 'Start here if you have never drawn a cube in CSS.' ],
			'step-by-step'      => [ 'step by step', 'tutorials', '' ],
			'components'        => [ 'components', 'tutorials', '' ],
			'svg'               => [ 'svg', 'illustration', 'Scalable vector art, hand-written and exported.' ],
			'icons'             => [ 'icons', 'illustration', '' ],
			'sketching'         => [ 'sketching', 'illustration', '' ],
			'line-art'          => [ 'line art', 'illustration', '' ],
			'rendering'         => [ 'rendering', 'performance', '' ],
			'layers'            => [ 'layers', 'performance', '' ],
			'devtools'          => [ 'devtools', 'performance', '' ],
			'paint'             => [ 'paint', 'performance', '' ],
			'a11y'              => [ 'a11y', 'accessibility', 'Accessibility notes for decorative and informative art.' ],
			'reduced-motion'    => [ 'reduced motion', 'accessibility', '' ],
			'screen-readers'    => [ 'screen readers', 'accessibility', '' ],
			'contrast'          => [ 'contrast', 'accessibility', '' ],
			'workflow'          => [ 'workflow', 'tools-workflow', '' ],
			'figma'             => [ 'figma', 'tools-workflow', '' ],
			'tokens'            => [ 'tokens', 'tools-workflow', '' ],
			'custom-properties' => [ 'custom properties', 'tools-workflow', '' ],
			'tiles'             => [ 'tiles', 'game-art', 'Tile maps, tile sets and the maths of placing them.' ],
			'sprites'           => [ 'sprites', 'game-art', '' ],
			'pixel-art'         => [ 'pixel art', 'game-art', '' ],
			'game-dev'          => [ 'game dev', 'game-art', '' ],
			'showcase'          => [ 'showcase', 'experiments', '' ],
			'community'         => [ 'community', 'experiments', '' ],
			'inspiration'       => [ 'inspiration', 'experiments', '' ],
			'animation'         => [ 'animation', '', '' ],
			'html'              => [ 'html', '', '' ],
			'tips'              => [ 'tips', '', '' ],
		];
	}

	/**
	 * Hand-written titles, categories and blurbs, 17 per content kind.
	 *
	 * @return array<string, array<int, array{0: string, 1: string, 2: string}>> Kind => list of [ title, category, excerpt ].
	 */
	private function titles() {
		return [
			'article'   => [
				[ 'Why isometric drawings never use vanishing points', 'isometric-basics', 'Parallel lines stay parallel, and that single rule explains most of the style.' ],
				[ 'The 30-degree myth: what isometric angles really are', 'isometric-basics', 'Pixel art cheats with 2:1 lines. Here is why that is fine, and when it is not.' ],
				[ 'Designing depth with three flat colours', 'color-light', 'A top, a left and a right face are all you need to fake a light source.' ],
				[ 'How we pick palettes for isometric scenes', 'color-light', 'Start from one hue, shift the lightness, and keep the shadows cool.' ],
				[ 'Letting type sit on an isometric plane', 'typography', 'Skewed headings can work, as long as you respect the grid they sit on.' ],
				[ 'What rotateX(60deg) actually does to a square', 'css-transforms', 'A walk through the matrix behind the classic isometric transform.' ],
				[ 'Stacking contexts and the isometric z-order problem', 'css-transforms', 'When a cube at the back draws over one at the front, blame stacking contexts.' ],
				[ 'Grids that tilt: planning an isometric layout', 'grid-systems', 'Plan the floor first. Everything else snaps to it.' ],
				[ 'Accessible illustrations: when to hide decoration', 'accessibility', 'Most isometric art is decorative. Tell assistive technology so.' ],
				[ 'Reduced motion and spinning cubes', 'accessibility', 'Respect prefers-reduced-motion without losing the sense of depth.' ],
				[ 'The case for SVG over CSS for complex scenes', 'tools-workflow', 'CSS cubes are fun. A city block of them is a maintenance problem.' ],
				[ 'Isometric game maps: lessons from tile engines', 'game-art', 'Old tile engines solved sorting and picking long before CSS existed.' ],
				[ 'Drawing light: highlights and edge lines', 'illustration', 'A thin highlight on the top edge does more than any gradient.' ],
				[ 'Browser support for 3D transforms in 2026', 'css-transforms', 'Where preserve-3d still trips people up, and where it no longer does.' ],
				[ 'Measuring the paint cost of transformed layers', 'performance', 'Every rotated element can become a layer. Count them before they count you.' ],
				[ 'An isometric style guide for a small team', 'tools-workflow', 'Shared tokens, one grid unit and a review checklist kept our art consistent.' ],
				[ 'Isometric icons at 16 pixels', 'illustration', 'At tiny sizes you lose a face. Decide which one early.' ],
			],
			'tutorial'  => [
				[ 'Build a CSS cube from plain divs', 'tutorials', 'The smallest isometric cube you can make, one face at a time.' ],
				[ 'Animate an isometric cube on hover', 'tutorials', 'Lift the cube, deepen the shadow, and keep it smooth on slow phones.' ],
				[ 'Create an isometric grid background with gradients', 'grid-systems', 'Repeating linear gradients draw the whole floor with no images.' ],
				[ 'Make an isometric card component', 'tutorials', 'A reusable card with a tilted illustration and a flat, readable body.' ],
				[ 'Draw an isometric staircase in pure CSS', 'css-transforms', 'Stack blocks with custom properties and let the browser do the maths.' ],
				[ 'Build an isometric bar chart from data attributes', 'tutorials', 'Turn a plain list of numbers into columns of blocks.' ],
				[ 'Turn a flat logo into an isometric badge', 'illustration', 'Wrap an existing mark onto the top face of a block.' ],
				[ 'Style an isometric button that presses in', 'tutorials', 'A button with real depth that sinks when you click it.' ],
				[ 'Lay out an isometric room with CSS grid', 'grid-systems', 'Walls, floor and furniture placed on a single tilted grid.' ],
				[ 'Create isometric shadows with pseudo-elements', 'css-transforms', 'Soft floor shadows that follow the block without extra markup.' ],
				[ 'Build a tile map with custom properties', 'game-art', 'Place tiles by column and row and let calc() position them.' ],
				[ 'Make a rotating isometric loader', 'tutorials', 'A loading indicator that spins a cube and stops for reduced motion.' ],
				[ 'Draw isometric text with transforms', 'typography', 'Set a word on the side of a block and keep it selectable.' ],
				[ 'Set up design tokens for isometric colours', 'color-light', 'Name faces, not hues, and switch themes in one place.' ],
				[ 'Build an isometric timeline', 'tutorials', 'Events as blocks along a tilted path, readable without the art.' ],
				[ 'Make an isometric toggle switch', 'tutorials', 'A checkbox that slides a block across a tiny track.' ],
				[ 'Create a responsive isometric hero', 'css-transforms', 'Scale the scene with clamp() so it fits a phone and a wide screen.' ],
			],
			'gallery'   => [
				[ 'Sketchbook: isometric city blocks', 'illustration', 'Pages from a sketchbook of streets drawn on a triangle grid.' ],
				[ 'Colour studies for a winter palette', 'color-light', 'Cold light, long shadows and one warm window.' ],
				[ 'Reader submissions: desk setups', 'experiments', 'Your desks, photographed and redrawn as isometric scenes.' ],
				[ 'From wireframe to finished tile', 'game-art', 'Every stage of a single game tile, from outline to texture.' ],
				[ 'Isometric type specimens', 'typography', 'Letterforms set on the three faces of a block.' ],
				[ 'Photo references for lighting isometric scenes', 'illustration', 'Real-world light we keep coming back to when shading blocks.' ],
				[ 'Grid experiments in the margins', 'grid-systems', 'Doodles from meeting notes that turned into layouts.' ],
				[ 'Behind the scenes of our cube workshop', 'isometric-basics', 'Photos from a morning of paper, glue and CSS.' ],
				[ 'Textures that survive the isometric skew', 'illustration', 'Patterns that still read after a rotateX and a rotateZ.' ],
				[ 'Workshop photos: building with paper cubes', 'isometric-basics', 'We folded cubes first and coded them second.' ],
				[ 'Moodboard: architecture that looks isometric', 'experiments', 'Buildings that seem to have been drawn with parallel lines.' ],
				[ 'Palette swaps on one scene', 'color-light', 'The same room under different palettes, side by side.' ],
				[ 'Studio shelf, drawn and photographed', 'experiments', 'Objects from the studio next to their isometric twins.' ],
				[ 'Tile set in progress', 'game-art', 'Work-in-progress tiles for a harbour map.' ],
				[ 'Sketches from the transforms talk', 'css-transforms', 'Whiteboard drawings from our talk on 3D transforms.' ],
				[ 'Light and shadow reference board', 'color-light', 'Reference photos sorted by light direction.' ],
				[ 'Collected isometric UI mockups', 'experiments', 'Dashboards, cards and menus with a little depth.' ],
			],
			'video'     => [
				[ 'Watch: a CSS cube built in real time', 'tutorials', 'A cube from an empty file to a finished block, without cuts.' ],
				[ 'Screencast: debugging preserve-3d', 'css-transforms', 'Why a face disappears, and how DevTools shows you the culprit.' ],
				[ 'Video: sketching an isometric grid by hand', 'isometric-basics', 'Pencil, ruler and a 30-60-90 set square.' ],
				[ 'Talk recording: depth without WebGL', 'css-transforms', 'Our conference talk on how far plain CSS can go.' ],
				[ 'Watch: animating a tile map', 'game-art', 'Water tiles, a moving boat and a camera that follows it.' ],
				[ 'Video tour of our isometric toolkit', 'tools-workflow', 'The editors, plugins and scripts behind every post.' ],
				[ 'Screencast: colour-grading an isometric scene', 'color-light', 'Shifting a finished scene from noon to dusk.' ],
				[ 'Watch: accessible motion in practice', 'accessibility', 'The same animation with and without reduced motion.' ],
				[ 'Video: measuring layer counts in DevTools', 'performance', 'Find the transformed elements that became layers.' ],
				[ 'Open movie night: what Blender films teach about depth', 'isometric-basics', 'Camera angles from open movies, and what they mean for flat art.' ],
				[ 'Watch: isometric lettering speedrun', 'typography', 'A word on each face of a block, set as fast as we could.' ],
				[ 'Screencast: CSS grid for tile layouts', 'grid-systems', 'Placing tiles with grid areas instead of absolute positions.' ],
				[ 'Video: from sketch to SVG', 'illustration', 'Tracing a pencil sketch into a clean vector drawing.' ],
				[ 'Watch: tuning transition timing', 'performance', 'Why 180ms felt right and 300ms felt slow.' ],
				[ 'Short: stacking cubes with custom properties', 'tutorials', 'A short clip on building towers with a single variable.' ],
				[ 'Livestream highlights: reader questions', 'isometric-basics', 'The best questions from our monthly stream.' ],
				[ 'Watch: sorting sprites in a tile engine', 'game-art', 'Draw order, explained with a camera that tilts.' ],
			],
			'quick'     => [
				[ 'Quick tip: use aspect-ratio for cube faces', 'css-transforms', 'One property keeps every face square, whatever its width.' ],
				[ 'Quick tip: transform-origin for tilted planes', 'css-transforms', 'Rotate around the right corner and half the maths goes away.' ],
				[ 'Snap to half-pixels less often', 'performance', 'Blurry edges on rotated blocks usually come from sub-pixel sizes.' ],
				[ 'Name your faces, not your colours', 'color-light', 'Call it --face-top, not --light-blue, and palettes get easy.' ],
				[ 'One grid unit to rule the scene', 'grid-systems', 'Pick a single unit and derive every size from it.' ],
				[ 'Hide decorative cubes from screen readers', 'accessibility', 'aria-hidden on the wrapper, not on every face.' ],
				[ 'Use currentColor for edge lines', 'illustration', 'Let the text colour drive the outlines of your blocks.' ],
				[ 'Keep isometric text short', 'typography', 'Tilted words are hard to read. Use them for labels, not sentences.' ],
				[ 'Clamp your cube sizes', 'css-transforms', 'clamp() stops a hero cube from swallowing a phone screen.' ],
				[ 'A checklist before you ship an isometric hero', 'isometric-basics', 'What we check on every hero illustration before it goes live.' ],
				[ 'Quick tip: will-change is not free', 'performance', 'Promote layers on purpose, not by habit.' ],
				[ 'Export SVG with the right viewBox', 'tools-workflow', 'Crop to the drawing, not the artboard.' ],
				[ 'Test your scene in forced colours mode', 'accessibility', 'Some faces vanish. Borders bring them back.' ],
				[ 'Quick tip: layered box-shadow for depth', 'css-transforms', 'Stack shadows to fake thickness on a flat element.' ],
				[ 'Sort tiles by x plus y', 'game-art', 'The one-line draw order that works for most isometric maps.' ],
				[ 'Pick a light direction and write it down', 'isometric-basics', 'Decide where the sun is before you shade anything.' ],
				[ 'Quick tip: inspect 3D layers in the browser', 'tools-workflow', 'The Layers panel shows what your transforms really did.' ],
			],
			'reference' => [
				[ 'Isometric angle cheat sheet', 'isometric-basics', 'Every angle, ratio and transform we reach for, on one page.' ],
				[ '3D transform functions compared', 'css-transforms', 'rotate3d, matrix3d and friends, side by side.' ],
				[ 'Colour ratios for three-face shading', 'color-light', 'Lightness steps for tops, lefts and rights that always read.' ],
				[ 'Browser support table for preserve-3d', 'css-transforms', 'Where each engine flattens, clips or behaves.' ],
				[ 'Isometric grid sizes reference', 'grid-systems', 'Tile widths and heights that line up at common breakpoints.' ],
				[ 'Keyboard shortcuts for our isometric editor', 'tools-workflow', 'Every shortcut in the Cubefold editor, grouped by task.' ],
				[ 'Glossary of isometric and axonometric terms', 'isometric-basics', 'Dimetric, trimetric, oblique: the words, briefly.' ],
				[ 'Accessibility checklist for illustrations', 'accessibility', 'What to check before any illustration ships.' ],
				[ 'Tile engine sorting rules', 'game-art', 'Draw-order rules for tiles, sprites and tall objects.' ],
				[ 'Font pairing notes for technical blogs', 'typography', 'Pairs that stay readable next to code blocks.' ],
				[ 'Performance budget for decorative layers', 'performance', 'How many transformed elements a page can afford.' ],
				[ 'Starter kit: the Cubefold CSS library', 'tools-workflow', 'Our cube, grid and shadow utilities in one download.' ],
				[ 'FAQ: using isometric art in product UI', 'experiments', 'Answers to the questions product teams ask us most.' ],
				[ 'Reference: CSS custom properties we use', 'tutorials', 'Every variable in our tutorials and what it controls.' ],
				[ 'Export settings for isometric SVGs', 'illustration', 'The export options that keep files small and crisp.' ],
				[ 'Tutorial index: every cube we have built', 'tutorials', 'All our cube tutorials, grouped by difficulty.' ],
				[ 'Downloadable grid templates', 'grid-systems', 'Printable and CSS grid templates for sketching.' ],
			],
		];
	}

	/**
	 * Body paragraphs (each 55-80 words).
	 *
	 * @return string[] Paragraph texts.
	 */
	private function paragraphs() {
		return [
			'Isometric drawing keeps every parallel line parallel. There is no horizon and no vanishing point, so a block at the back of the scene is exactly as large as one at the front. That sounds like a limitation, but it is the reason the style works so well for diagrams: you can measure anything, compare anything, and line things up without fighting perspective.',
			'The classic CSS recipe is rotateX(60deg) followed by rotateZ(-45deg). The first rotation tips the square away from you; the second turns it so its corners point up and down. Together they give the familiar diamond. Swap the order and you get something else entirely, because transforms apply from right to left, which catches almost everyone at least once.',
			'Three colours carry the whole illusion. The top face is the lightest because it faces the sky, the left face sits in the middle, and the right face is the darkest. Keep those three roles consistent across the page and readers stop seeing flat shapes. Break the rule once, with a dark top on a single block, and the entire scene looks wrong.',
			'We prototype every scene on paper first. A sheet of triangle-grid paper, a soft pencil and ten minutes are enough to find out whether a composition works. It is far cheaper to erase a pencil line than to rewrite a dozen nested transforms, and the sketch doubles as documentation when someone asks why a block sits where it does.',
			'Custom properties make isometric CSS far easier to maintain. Instead of hard-coding sizes, we define a single unit on the scene wrapper and multiply it everywhere else. Changing the unit rescales the whole illustration, keeps the proportions intact and means a phone layout needs one media query instead of twenty.',
			'Stacking order is the part that trips people up. In a flat layout, later elements paint on top. In a tilted scene, a block that is further back must paint first, even if it appears later in the markup. Either sort your markup by depth or give each block a z-index derived from its row and column.',
			'Performance is rarely a problem for one hero cube, but a scene with fifty transformed blocks is a different story. Each block may become its own compositing layer, and every layer costs memory. Open the Layers panel before you ship and count them. If the number surprises you, flatten the static parts into a single SVG.',
			'Accessibility for decorative art is mostly about getting out of the way. If an illustration adds no information, hide it from assistive technology with aria-hidden on its wrapper. If it does carry meaning, such as a chart, give it a text alternative that says what the picture shows, not how it was built.',
			'Motion adds a lot to isometric scenes, and it is also the fastest way to make someone feel unwell. Wrap every animation in a prefers-reduced-motion query. For readers who ask for less motion we keep the scene still and use a small colour change on hover instead, which keeps the interface responsive without any movement.',
			'Typography on a tilted plane is readable only in small doses. A single word on the side of a block looks great; a paragraph set at an angle is exhausting. Keep running text flat and upright, and save the skewed type for labels, numbers and the occasional headline where the shape of the word matters more than speed.',
			'Tile engines figured out draw order decades ago. Sort by the sum of the column and row, draw from the smallest sum to the largest, and most scenes just work. Tall objects that span several tiles need special care, but the simple rule covers floors, walls and small props, which is most of what a blog illustration needs.',
			'Palettes for isometric work start from one hue. Pick it, then shift only the lightness for the three faces, and cool the shadow slightly towards blue. Adding a second hue for accents is fine, but keep it to small elements such as windows or buttons, or the scene starts to look like a patchwork.',
			'Grids are the backbone of every scene we draw. A single grid unit decides tile width, block height and spacing, which is why our illustrations line up even when three different people made them. When something looks off, the first thing we check is whether one element quietly ignored the grid.',
			'SVG is often the better choice for complex scenes. CSS cubes are fun to build and easy to animate, but a city block made of hundreds of divs is hard to change and heavy to render. We draw the static parts in SVG, keep the interactive blocks in CSS, and layer the two together.',
			'Edge lines deserve more attention than they usually get. A thin, slightly darker line along the bottom edges grounds each block, and a lighter line on the top edge suggests a highlight. Using currentColor for those lines means a single colour change on the wrapper restyles every outline in the scene.',
			'Browser support for 3D transforms is excellent today, with a few sharp edges. The main one is that certain properties, such as overflow hidden or some filters, quietly flatten a preserve-3d context. If a face disappears or a block turns flat, look for one of those on an ancestor before you start rewriting your transforms.',
			'Reading isometric art is a learned skill, and most readers have learned it from games and instruction manuals. That shared vocabulary is what makes the style so friendly. It also means readers notice immediately when something is off, even if they cannot say why, so consistency matters more than detail.',
			'Before we publish any illustration we run it through a short review. Is the light direction consistent? Does every block sit on the grid? Is the art hidden from screen readers where it is decorative? Does it survive forced colours mode? It takes five minutes and catches most of the problems we used to fix after launch.',
			'Hover effects on isometric blocks work best when they follow the same rules as the static scene. Lift a block along its vertical axis, deepen its shadow on the floor, and leave the other blocks alone. Moving a block sideways, or changing its angle, breaks the projection and makes the scene feel unstable.',
			'Icons are the hardest isometric art to get right because there is so little room. At small sizes one of the three faces usually has to go, so we pick the two that best describe the object. A book keeps its cover and spine; a box keeps its top and front. Deciding early saves a lot of redrawing.',
			'Design tokens keep the whole team in step. We name colours by their role, such as face-top, face-left and face-right, rather than by hue. When we switched the site to a violet accent for a campaign, only the token values changed. Every illustration, button and chart followed without anyone opening a single component.',
			'The best way to learn isometric CSS is to rebuild something you see every day. A mug, a keyboard key or a stack of books all make good first projects. They are simple enough to finish in an evening, and each one teaches a different trick, from rounded tops to repeating elements.',
			'Responsive isometric scenes need a plan for narrow screens. Sometimes the answer is to scale everything down with clamp(), and sometimes it is to hide secondary blocks entirely. What rarely works is letting the scene overflow sideways, which makes the page scroll horizontally and feels broken on a phone.',
			'We keep every demo in a small repository with one folder per post. Each folder has the HTML, the CSS and a short note on what we tried and dropped. Months later, when a reader asks why a tutorial does something a certain way, the note usually has the answer and saves us a long investigation.',
			'Shadows on the floor sell the idea that a block has weight. A blurred ellipse, skewed to match the grid and placed slightly offset from the light, is usually enough. Real shadows would change with the height of the block, and adding that detail makes towers and stairs look much more convincing.',
			'Colour contrast still applies to illustrations that carry meaning. A bar chart drawn as blocks needs enough contrast between the bars and the floor, and labels on the faces need the same contrast as body text. Decorative scenes have more freedom, but we still avoid pale blocks on a pale background.',
			'Game artists have a name for the pixel-art version of isometric: two-to-one. Lines climb one pixel for every two across, which gives clean, stair-stepped edges instead of jagged ones. The angle is about 26.6 degrees rather than 30, and almost nobody notices, which is a nice reminder that looking right beats being exact.',
			'Workshops taught us more than any tutorial. Watching people fold paper cubes and then rebuild them in CSS showed exactly where the mental model breaks: the order of rotations, the origin of each face, and the moment a block turns inside out. Most of our tutorials now start with the paper version for that reason.',
			'Readers often ask whether isometric art is still a trend or already a cliché. Our answer is that the style is a tool, like a chart type. It is excellent for explaining structure and relationships, and it is a poor choice for emotion or narrative. Used for the right job, it never really goes out of date.',
			'Testing on real devices matters for 3D transforms. Emulators get the layout right but not always the rendering, and older phones sometimes draw faces in the wrong order or with visible seams. We keep a drawer of old handsets for exactly this reason, and every tutorial gets a quick check on each of them.',
		];
	}

	/**
	 * Section headings for longer posts.
	 *
	 * @return string[] Headings.
	 */
	private function headings() {
		return [
			'Start with the floor',
			'Why the order of rotations matters',
			'Choosing the three face colours',
			'Keeping everything on the grid',
			'Sorting blocks by depth',
			'What it costs the browser',
			'Making it accessible',
			'Handling motion',
			'Where type fits in',
			'Scaling for small screens',
			'Common mistakes',
			'A quick review before shipping',
			'Edges and highlights',
			'When to switch to SVG',
			'Tokens that survive a redesign',
			'Testing on real devices',
			'What games already solved',
			'Putting it together',
			'Shadows that sell the weight',
			'Lessons from the workshop',
		];
	}

	/**
	 * Bullet lists for articles.
	 *
	 * @return array<int, string[]> Lists of items.
	 */
	private function lists() {
		return [
			[ 'Keep every parallel line parallel', 'Use one grid unit for every size', 'Shade tops lightest and rights darkest' ],
			[ 'Hide decorative art with <code>aria-hidden</code>', 'Wrap animations in a reduced-motion query', 'Check the scene in forced colours mode', 'Describe informative art in plain text' ],
			[ 'Count layers in DevTools before shipping', 'Flatten static parts into SVG', 'Avoid animating <code>box-shadow</code> on many blocks' ],
			[ 'Name colours by role, not hue', 'Keep one accent colour for small details', 'Cool the shadows slightly towards blue', 'Test the palette on a dark background' ],
			[ 'Sort tiles by column plus row', 'Draw tall objects last in their row', 'Keep the camera angle fixed' ],
			[ 'Sketch on triangle-grid paper first', 'Build the floor before the blocks', 'Add motion only after the static scene works', 'Write down what you tried and dropped' ],
		];
	}

	/**
	 * Quotes for articles: [ text, cite ].
	 *
	 * @return array<int, array{0: string, 1: string}> Quotes.
	 */
	private function quotes() {
		return [
			[ 'Depth is a decision about colour long before it is a decision about geometry.', 'Inês Duarte' ],
			[ 'If you cannot sketch it on grid paper in five minutes, it is too complicated for CSS.', 'Mara Lindqvist' ],
			[ 'Every transformed element is a promise to the compositor. Keep your promises small.', 'Theo Okafor' ],
			[ 'Decorative art should be invisible to a screen reader and obvious to everyone else.', 'Priya Raman' ],
			[ 'Games taught me that draw order is a design problem, not a maths problem.', 'Sam Whitfield' ],
			[ 'The grid is the only rule. Everything else is a suggestion.', 'Jonah Berg' ],
		];
	}

	/**
	 * Callouts: [ type, title, text ].
	 *
	 * @return array<int, array{0: string, 1: string, 2: string}> Notes.
	 */
	private function notes() {
		return [
			[ 'info', 'Before you start', 'Every example in this post uses the same <code>--unit</code> custom property. Change it once and the whole scene rescales.' ],
			[ 'tip', 'Pro tip', 'Hold <kbd>Shift</kbd> while dragging in the Layers panel to rotate the 3D view and spot faces that are drawn in the wrong order.' ],
			[ 'warning', 'Watch out', '<code>overflow: hidden</code> on any ancestor flattens a preserve-3d context. If a face disappears, look there first.' ],
			[ 'danger', 'Avoid this', 'Do not animate <code>width</code> or <code>height</code> on transformed blocks. Animate <code>transform</code> instead so the browser can skip layout.' ],
			[ 'info', 'Browser support', 'Everything here works in current versions of Chrome, Edge, Firefox and Safari. Older Safari versions need the prefixed <code>-webkit-transform-style</code>.' ],
			[ 'tip', 'Save time', 'Keep a copy of the finished scene in your snippets. Most new illustrations start as a small change to an old one.' ],
		];
	}

	/**
	 * Checklists: [ title, items ].
	 *
	 * @return array<int, array{0: string, 1: string[]}> Checklists.
	 */
	private function checklists() {
		return [
			[ 'Before you ship', [ 'Light direction is consistent', 'Every block sits on the grid', 'Decorative art is hidden from screen readers', 'The scene works with reduced motion' ] ],
			[ 'What you built', [ 'A cube with three shaded faces', 'A floor grid from gradients', 'A hover state that lifts the block' ] ],
			[ 'Quick checks', [ 'No horizontal scroll on a phone', 'Faces survive forced colours mode', 'Layer count is under budget', 'Text on faces meets contrast' ] ],
			[ 'Your toolkit', [ 'Triangle-grid paper and a soft pencil', 'A browser with a Layers panel', 'A snippets file of finished scenes' ] ],
		];
	}

	/**
	 * Step sets for tutorials: list of [ title, text ].
	 *
	 * @return array<int, array<int, array{0: string, 1: string}>> Step sets.
	 */
	private function step_sets() {
		return [
			[
				[ 'Draw the floor', 'Create a wrapper with <code>transform: rotateX(60deg) rotateZ(-45deg)</code>. This tilts the whole scene into isometric space.' ],
				[ 'Place a cube', 'Add a square child and give it three faces with pseudo-elements. Each face gets one of the three shading colours.' ],
				[ 'Lift it on hover', 'Translate the cube along its Z axis on hover and deepen the floor shadow at the same time.' ],
			],
			[
				[ 'Set the unit', 'Define <code>--unit: 2rem</code> on the scene so every size derives from one value.' ],
				[ 'Build the columns', 'Read each value from a <code>data-value</code> attribute and set the block height with <code>calc()</code>.' ],
				[ 'Label the bars', 'Keep labels flat and upright below the chart so they stay readable.' ],
				[ 'Describe the chart', 'Add a visually hidden table with the same numbers for screen readers.' ],
			],
			[
				[ 'Sketch the layout', 'Draw the room on triangle-grid paper and number the tiles by column and row.' ],
				[ 'Create the grid', 'Use <code>display: grid</code> with equal columns and rows on the tilted floor.' ],
				[ 'Place the furniture', 'Position each block with <code>grid-area</code> and sort the markup by depth.' ],
				[ 'Add the walls', 'Two extra planes, rotated upright, close the room at the back.' ],
				[ 'Check it on a phone', 'Scale the scene with <code>clamp()</code> so it never overflows the viewport.' ],
			],
			[
				[ 'Start with a checkbox', 'Use a real <code>input type="checkbox"</code> so the control works with a keyboard and screen readers.' ],
				[ 'Draw the track', 'Style the label as a tilted track with a darker right face.' ],
				[ 'Slide the block', 'Move the block with <code>translate</code> when the input is checked, and skip the transition for reduced motion.' ],
			],
		];
	}

	/**
	 * Code samples: [ lang, file, code ].
	 *
	 * @return array<int, array{0: string, 1: string, 2: string}> Code samples.
	 */
	private function code_samples() {
		return [
			[ 'css', 'cube.css', ".scene {\n\t--unit: 2rem;\n\ttransform: rotateX(60deg) rotateZ(-45deg);\n\ttransform-style: preserve-3d;\n}\n\n.cube {\n\twidth: calc(var(--unit) * 3);\n\taspect-ratio: 1;\n\tbackground: var(--face-top);\n}" ],
			[ 'css', 'grid.css', ".floor {\n\tbackground-image:\n\t\trepeating-linear-gradient(30deg, var(--line) 0 1px, transparent 1px 40px),\n\t\trepeating-linear-gradient(150deg, var(--line) 0 1px, transparent 1px 40px);\n}" ],
			[ 'js', 'sort-tiles.js', "const sorted = tiles.toSorted((a, b) => (a.x + a.y) - (b.x + b.y));\nfor (const tile of sorted) {\n\tscene.append(tile.element);\n}" ],
			[ 'css', 'motion.css', "@media (prefers-reduced-motion: no-preference) {\n\t.cube:hover {\n\t\ttransform: translateZ(calc(var(--unit) / 2));\n\t\ttransition: transform 180ms ease-out;\n\t}\n}" ],
			[ 'php', 'functions.php', "<?php\nadd_filter( 'iso_blog_words_per_minute', function () {\n\treturn 180;\n} );" ],
		];
	}

	/**
	 * Tabbed code sets: [ label, [ [ title, lang, code ], ... ] ].
	 *
	 * @return array<int, array{0: string, 1: array}> Tab sets.
	 */
	private function tab_sets() {
		return [
			[
				'Cube source',
				[
					[ 'HTML', 'html', "<div class=\"scene\" aria-hidden=\"true\">\n\t<div class=\"cube\"></div>\n</div>" ],
					[ 'CSS', 'css', ".cube {\n\tposition: relative;\n\twidth: 6rem;\n\taspect-ratio: 1;\n\tbackground: var(--face-top);\n}" ],
				],
			],
			[
				'Toggle source',
				[
					[ 'HTML', 'html', "<label class=\"toggle\">\n\t<input type=\"checkbox\">\n\t<span class=\"block\"></span>\n\tDark mode\n</label>" ],
					[ 'CSS', 'css', ".toggle input:checked + .block {\n\ttranslate: 2rem 0;\n}" ],
					[ 'JS', 'js', "toggle.addEventListener('change', (event) => {\n\tdocument.body.classList.toggle('dark', event.target.checked);\n});" ],
				],
			],
		];
	}

	/**
	 * Swatch sets: list of [ hex, name ].
	 *
	 * @return array<int, array<int, array{0: string, 1: string}>> Swatch sets.
	 */
	private function swatch_sets() {
		return [
			[ [ '#7C9DFF', 'Top' ], [ '#4A6FE8', 'Left' ], [ '#2A4DB5', 'Right' ] ],
			[ [ '#A78BFA', 'Top' ], [ '#7C3AED', 'Left' ], [ '#5B21B6', 'Right' ], [ '#F0F4FF', 'Paper' ] ],
			[ [ '#CBD4F2', 'Hairline' ], [ '#1E2A5A', 'Code' ], [ '#E4DBFE', 'Highlight' ] ],
		];
	}

	/**
	 * Tables: [ caption, rows (first is the header) ].
	 *
	 * @return array<int, array{0: string, 1: string[]}> Tables.
	 */
	private function tables() {
		return [
			[ 'Isometric angles', [ 'Projection | Angle | Line ratio', 'True isometric | 30° | 1 : 1.732', 'Pixel art | 26.57° | 1 : 2', 'Dimetric | 15° / 45° | varies' ] ],
			[ 'Engine support', [ 'Feature | Chrome | Firefox | Safari', 'preserve-3d | Yes | Yes | Yes', 'backface-visibility | Yes | Yes | Prefixed in old versions', 'individual transform properties | Yes | Yes | Yes' ] ],
			[ 'Shading steps', [ 'Face | Lightness | Example', 'Top | 72% | #7C9DFF', 'Left | 60% | #4A6FE8', 'Right | 44% | #2A4DB5' ] ],
			[ 'Layer budget', [ 'Page type | Transformed elements | Notes', 'Article | Up to 12 | Hero and inline figures', 'Landing page | Up to 40 | Flatten static scenery', 'Dashboard | Up to 8 | Charts only' ] ],
		];
	}

	/**
	 * FAQ sets: list of [ question, answer ].
	 *
	 * @return array<int, array<int, array{0: string, 1: string}>> FAQ sets.
	 */
	private function faq_sets() {
		return [
			[
				[ 'Can I use this without JavaScript?', 'Yes. Every scene in our tutorials is pure HTML and CSS; JavaScript only adds optional interactions.' ],
				[ 'Does it work on phones?', 'It does, as long as the scene is scaled with <code>clamp()</code> and never wider than the viewport.' ],
				[ 'Can I use the code in client work?', 'Yes. All tutorial code is MIT licensed, so you can use it anywhere with attribution in the source.' ],
			],
			[
				[ 'Is isometric art accessible?', 'Decorative art is fine when hidden from assistive technology. Informative art needs a text alternative.' ],
				[ 'How many cubes are too many?', 'Once the Layers panel shows more than about forty layers, flatten the static parts into SVG.' ],
				[ 'Why does my cube look flat?', 'Something on an ancestor, such as <code>overflow: hidden</code> or a filter, is flattening the 3D context.' ],
				[ 'Which angle should I use?', 'Use true isometric for CSS and the 2:1 ratio for pixel art. Readers will not notice the difference.' ],
			],
		];
	}

	/**
	 * Comment texts.
	 *
	 * @return string[] Comments.
	 */
	private function comment_texts() {
		return [
			'This finally made the order of rotations click for me. I had them the wrong way round for weeks.',
			'Great write-up. Would love a follow-up on doing the same thing with SVG.',
			'I tried this on an old iPad and one of the faces flickers on hover. Any idea why?',
			'The tip about naming faces instead of colours saved our design system a lot of pain.',
			'Bookmarked. The table alone is worth it.',
			'Is there a way to do the shadow without a pseudo-element? Our CMS strips empty spans.',
			'We used the grid background on our docs site and it looks great with a dark theme too.',
			'Thanks for covering reduced motion. It is so often an afterthought.',
			'How would you handle text that needs to wrap on one of the faces?',
			'The paper cube exercise sounds fun. Are the templates available somewhere?',
			'I teach an intro CSS class and I am going to use this as the final project.',
			'Tiny typo in the second code block: the unit is missing on the translate value.',
			'Has anyone tried this with container queries? Feels like a good fit.',
			'The part about layer counts was eye-opening. Our landing page had over a hundred.',
			'Love the palette. Could you share the exact lightness values?',
			'This is the clearest explanation of draw order I have read.',
			'Works nicely in Firefox. Safari needed the prefixed transform-style for us.',
			'Any plans for a video version of this one?',
			'Our designer drew the scene in Figma and I rebuilt it with your approach in an afternoon.',
			'Short and useful. More quick tips like this, please.',
		];
	}

	/**
	 * Replies (used for threaded comments).
	 *
	 * @return string[] Replies.
	 */
	private function reply_texts() {
		return [
			'Good question. Usually that means something is flattening the 3D context; check for overflow hidden on a parent.',
			'Thanks! A follow-up is already in the drafts.',
			'Same here. Adding will-change on the wrapper fixed it for me.',
			'Fixed now, thanks for spotting it.',
			'The templates are in the downloads section of the reference post.',
			'Yes, container queries work well; we will cover them soon.',
			'Glad it helped. The values are in the colour ratios reference.',
			'Agreed, this is the part most tutorials skip.',
		];
	}

	/**
	 * Reader names for comments (emails are generated on example.com).
	 *
	 * @return string[] Names.
	 */
	private function reader_names() {
		return [ 'Alex Moreau', 'Bea Kowalski', 'Chen Wei', 'Dana Ortiz', 'Eli Novak', 'Farah Aziz', 'Gus Lindgren', 'Hana Sato', 'Ivo Petrov', 'June Park', 'Kofi Mensah', 'Lena Vogel', 'Mateo Rossi', 'Nina Ahlberg', 'Omar Haddad', 'Pia Jensen', 'Quinn Adler', 'Rosa Medina', 'Soren Dahl', 'Tess Walsh' ];
	}

	/**
	 * Direct video sources (all under 10 MB, freely licensed) and YouTube embeds.
	 *
	 * @return array{files: array<int, array{mp4: string, webm: string, caption: string}>, embeds: string[]} Sources.
	 */
	private function videos() {
		return [
			'files'  => [
				[
					'mp4'     => 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4',
					'webm'    => 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.webm',
					'caption' => 'Clip: "Flower", CC0, from the MDN example media.',
				],
				[
					'mp4'     => 'https://test-videos.co.uk/vids/bigbuckbunny/mp4/h264/360/Big_Buck_Bunny_360_10s_1MB.mp4',
					'webm'    => 'https://test-videos.co.uk/vids/bigbuckbunny/webm/vp9/360/Big_Buck_Bunny_360_10s_1MB.webm',
					'caption' => 'Clip: Big Buck Bunny, (c) Blender Foundation, CC BY 3.0.',
				],
				[
					'mp4'     => 'https://download.blender.org/durian/trailer/sintel_trailer-480p.mp4',
					'webm'    => '',
					'caption' => 'Clip: Sintel trailer, (c) Blender Foundation, CC BY 3.0.',
				],
				[
					'mp4'     => 'https://test-videos.co.uk/vids/sintel/mp4/h264/360/Sintel_360_10s_1MB.mp4',
					'webm'    => '',
					'caption' => 'Clip: Sintel, (c) Blender Foundation, CC BY 3.0.',
				],
				[
					'mp4'     => 'https://test-videos.co.uk/vids/jellyfish/mp4/h264/360/Jellyfish_360_10s_1MB.mp4',
					'webm'    => '',
					'caption' => 'Clip: jellyfish test footage from test-videos.co.uk.',
				],
			],
			'embeds' => [
				'https://www.youtube.com/watch?v=eRsGyueVLvQ',
				'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
				'https://www.youtube.com/watch?v=R6MlUcmOul8',
				'https://www.youtube.com/watch?v=WhWc3b3KhnY',
			],
		];
	}

	/*
	 * ---------------------------------------------------------------------
	 * Import steps.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Back up every setting the import changes (never overwrites an existing backup).
	 */
	private function backup_settings() {
		if ( false === get_option( self::BACKUP ) ) {
			$backup = [];
			foreach ( self::BACKED_UP_OPTIONS as $name ) {
				$value           = get_option( $name, null );
				$backup[ $name ] = [
					'exists' => null !== $value,
					'value'  => $value,
				];
			}
			add_option( self::BACKUP, $backup, '', false );
		}

		$crons = [];
		foreach ( (array) _get_cron_array() as $events ) {
			foreach ( (array) $events as $hook => $instances ) {
				if ( 0 === strpos( (string) $hook, 'iso_blog_' ) ) {
					foreach ( array_keys( (array) $instances ) as $key ) {
						$crons[] = $hook . '|' . $key;
					}
				}
			}
		}
		$zip_dir = trailingslashit( wp_upload_dir()['basedir'] ) . 'iso-blog-zips';
		update_option(
			self::STATE,
			[
				'seed'           => $this->opts['seed'],
				'count'          => $this->opts['count'],
				'anchor'         => $this->anchor,
				'comments'       => $this->opts['comments'],
				'crons'          => $crons,
				'zip_dir_exists' => is_dir( $zip_dir ),
			],
			false
		);
	}

	/**
	 * Permanently delete core's default content when it is still untouched.
	 */
	private function remove_default_content() {
		foreach ( [ [ 'hello-world', 'post', 'Hello world!' ], [ 'sample-page', 'page', 'Sample Page' ] ] as $default ) {
			$post = get_page_by_path( $default[0], OBJECT, $default[1] );
			if ( $post instanceof WP_Post && $default[2] === $post->post_title && $post->post_modified === $post->post_date ) {
				wp_delete_post( $post->ID, true );
			}
		}
		$comments = get_comments(
			[
				'author_email' => 'wapuu@wordpress.example',
				'number'       => 5,
			]
		);
		foreach ( $comments as $comment ) {
			if ( 'A WordPress Commenter' === $comment->comment_author && 0 === strpos( $comment->comment_content, 'Hi, this is a comment.' ) ) {
				wp_delete_comment( $comment->comment_ID, true );
			}
		}
	}

	/**
	 * Create the demo authors.
	 */
	private function create_users() {
		foreach ( $this->user_data() as $login => $data ) {
			$this->seed( 'user', crc32( $login ) );
			$user_id = wp_insert_user(
				[
					'user_login'   => 'cubefold-' . $login,
					'user_email'   => $login . '@example.com',
					'user_pass'    => wp_generate_password( 24 ),
					'display_name' => $data['name'],
					'nickname'     => $data['first'],
					'first_name'   => $data['first'],
					'last_name'    => $data['last'],
					'description'  => $data['bio'],
					'user_url'     => $data['url'],
					'role'         => 'author',
				]
			);
			if ( is_wp_error( $user_id ) ) {
				WP_CLI::warning( "User {$login}: " . $user_id->get_error_message() );
				continue;
			}
			update_user_meta( $user_id, self::FLAG, 1 );
			$this->users[ $login ] = (int) $user_id;
			$this->tick();
		}
	}

	/**
	 * Create categories (with the theme's icon field) and tags.
	 */
	private function create_terms() {
		foreach ( $this->category_data() as $slug => $data ) {
			$term = wp_insert_term(
				$data[0],
				'category',
				[
					'slug'        => $slug,
					'description' => $data[2],
				]
			);
			if ( is_wp_error( $term ) ) {
				WP_CLI::warning( "Category {$slug}: " . $term->get_error_message() );
				continue;
			}
			$term_id = (int) $term['term_id'];
			update_term_meta( $term_id, self::FLAG, 1 );
			$this->categories[ $slug ] = $term_id;
			$this->tick();
		}
		foreach ( $this->tag_data() as $slug => $data ) {
			$term = wp_insert_term(
				$data[0],
				'post_tag',
				[
					'slug'        => $slug,
					'description' => $data[2],
				]
			);
			if ( is_wp_error( $term ) ) {
				WP_CLI::warning( "Tag {$slug}: " . $term->get_error_message() );
				continue;
			}
			update_term_meta( (int) $term['term_id'], self::FLAG, 1 );
			$this->tags[ $slug ] = (int) $term['term_id'];
			$this->tick();
		}
	}

	/**
	 * Create the pages (About with a child page, Contact on the Contact template, Privacy, Write for us).
	 */
	private function create_pages() {
		$brand  = $this->brand();
		$social = '';
		foreach ( $brand['social'] as $label => $url ) {
			$social .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
		}
		$contact_url = '{{contact}}';
		$pages       = [
			'about'        => [
				'title'    => 'About Cubefold',
				'excerpt'  => 'A small studio blog about isometric design and the CSS that draws it.',
				'template' => '',
				'parent'   => '',
				'comments' => 3,
				'content'  => '<p>Cubefold is a small, independent blog about isometric design and the CSS that draws it. We started it in a shared studio, after one too many whiteboard sessions that ended with somebody asking whether that drawing could be a real component.</p>'
					. "\n\n<h2>What we write about</h2>\n\n<p>Tutorials you can copy, references you can keep open in a tab, and the occasional experiment that did not quite work. Every post is written by someone who builds this kind of art for a living.</p>"
					. "\n\n<ul><li>Step-by-step tutorials, from a single cube to a full room</li><li>References and cheat sheets</li><li>Galleries and videos from our workshops</li></ul>"
					. "\n\n<h2>Find us elsewhere</h2>\n\n<ul>{$social}</ul>"
					. "\n\n<p>Write to us at <a href=\"mailto:{$brand['email']}\">{$brand['email']}</a>, or use the <a href=\"{$contact_url}\">contact form</a>.</p>",
			],
			'colophon'     => [
				'title'    => 'Colophon',
				'excerpt'  => 'The fonts, tools and grid behind this site.',
				'template' => '',
				'parent'   => 'about',
				'comments' => 0,
				'content'  => '<p>This site is set in IBM Plex Sans and JetBrains Mono, both self-hosted. The illustrations are plain HTML and CSS, drawn on a single grid unit.</p>'
					. "\n\n<h2>Tools</h2>\n\n<p>We sketch on triangle-grid paper, prototype in the browser and keep every demo in one repository with a folder per post.</p>"
					. "\n\n<blockquote><p>The grid is the only rule. Everything else is a suggestion.</p></blockquote>",
			],
			'contact'      => [
				'title'    => 'Contact',
				'excerpt'  => 'Questions, corrections, guest post pitches and workshop requests.',
				'template' => 'template-pages/template-contact.php',
				'parent'   => '',
				'comments' => 0,
				'content'  => "<p>We read every message. For corrections, include the link to the post so we can fix it quickly.</p>\n\n<ul><li><strong>Phone:</strong> {$brand['phone']}</li><li><strong>Studio:</strong> {$brand['address']}</li><li><strong>Hours:</strong> {$brand['hours']}</li><li><strong>Press:</strong> <a href=\"mailto:{$brand['press']}\">{$brand['press']}</a></li></ul>",
			],
			'privacy'      => [
				'title'    => 'Privacy',
				'excerpt'  => 'What we collect, why, and how long we keep it.',
				'template' => '',
				'parent'   => '',
				'comments' => 0,
				'content'  => '<p>Cubefold collects as little as it can. We count page views without cookies and store only the post and the day, never who viewed it.</p>'
					. "\n\n<h2>Comments</h2>\n\n<p>When you comment we store your name, email and the text of your comment. Your email is never shown publicly.</p>"
					. "\n\n<h2>Contact form</h2>\n\n<p>Messages sent through the contact form go to our inbox and are deleted after a year.</p>"
					. "\n\n<p>Questions about your data? Write to <a href=\"mailto:{$brand['email']}\">{$brand['email']}</a>.</p>",
			],
			'write-for-us' => [
				'title'    => 'Write for us',
				'excerpt'  => 'We pay for guest tutorials about isometric design and CSS.',
				'template' => '',
				'parent'   => '',
				'comments' => 4,
				'content'  => '<p>We publish one guest post a month and pay a flat fee for each one. The best pitches solve a real problem you hit while building something.</p>'
					. "\n\n<h2>How it works</h2>\n\n[steps][step title=\"Send a pitch\"]A title, three sentences and a link to something you have built.[/step][step title=\"Draft together\"]We edit with you in a shared document until the post is ready.[/step][step title=\"Publish and get paid\"]We publish, promote the post and pay within two weeks.[/step][/steps]"
					. "\n\n[checklist title=\"What we look for\"]\nWorking code the reader can copy\nOne clear idea per post\nAccessible examples\n[/checklist]"
					. "\n\n[buttons][button url=\"{$contact_url}\" icon=\"paper-plane\"]Send a pitch[/button][/buttons]",
			],
		];

		$order = 0;
		foreach ( $pages as $slug => $page ) {
			$this->seed( 'page', crc32( $slug ) );
			$date    = $this->anchor - ( 400 - $order * 30 ) * DAY_IN_SECONDS;
			$page_id = wp_insert_post(
				[
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'post_title'     => $page['title'],
					'post_name'      => $slug,
					'post_excerpt'   => $page['excerpt'],
					'post_content'   => $page['content'],
					'post_author'    => $this->users['mara'] ?? get_current_user_id(),
					'post_parent'    => $page['parent'] ? ( $this->pages[ $page['parent'] ] ?? 0 ) : 0,
					'menu_order'     => $order,
					'comment_status' => 'contact' === $slug ? 'closed' : 'open',
					'ping_status'    => 'closed',
					'post_date'      => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $date ) ),
					'post_date_gmt'  => gmdate( 'Y-m-d H:i:s', $date ),
				],
				true
			);
			if ( is_wp_error( $page_id ) ) {
				WP_CLI::warning( "Page {$slug}: " . $page_id->get_error_message() );
				continue;
			}
			update_post_meta( $page_id, self::FLAG, 1 );
			if ( $page['template'] ) {
				update_post_meta( $page_id, '_wp_page_template', $page['template'] );
			}
			$this->pages[ $slug ]          = (int) $page_id;
			$this->posts_extra[ $page_id ] = [
				'comments' => $page['comments'],
				'date'     => $date,
			];
			++$order;
			$this->tick();
		}
	}

	/**
	 * Plan one post: kind, copy, category, tags, author, dates and flags.
	 *
	 * @param  int $index Zero-based post index.
	 * @return array      Plan.
	 */
	private function plan_post( $index ) {
		$this->seed( 'post', $index );
		$kind   = self::KINDS[ $index % count( self::KINDS ) ];
		$titles = $this->titles()[ $kind ];
		$round  = intdiv( $index, count( self::KINDS ) );
		$entry  = $titles[ $round % count( $titles ) ];
		$title  = $entry[0] . ( $round >= count( $titles ) ? ' (revisited)' : '' );

		// Dates: the first third in the last 7 days, the next third within 120 days,
		// the rest over three years. Monotonic by index, so index 0 is the newest.
		$count = max( 1, $this->opts['count'] );
		$third = max( 1, (int) ceil( $count / 3 ) );
		if ( $index < $third ) {
			$span  = 7 * DAY_IN_SECONDS;
			$start = HOUR_IN_SECONDS;
			$pos   = $index;
		} elseif ( $index < 2 * $third ) {
			$span  = 112 * DAY_IN_SECONDS;
			$start = 8 * DAY_IN_SECONDS;
			$pos   = $index - $third;
		} else {
			$span  = 980 * DAY_IN_SECONDS;
			$start = 121 * DAY_IN_SECONDS;
			$pos   = $index - 2 * $third;
		}
		$step   = (int) floor( $span / $third );
		$offset = $start + $pos * $step + mt_rand( 0, max( 0, $step - HOUR_IN_SECONDS ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seeded for repeatable output.
		$date   = $this->anchor - $offset;

		// Card style: about 1 in 4 posts get a Featured or Banner card.
		$style = '';
		if ( 0 === $index % 20 ) {
			$style = 'featured';
		} elseif ( 1 === $index % 10 ) {
			$style = 'banner-blue';
		} elseif ( 2 === $index % 10 ) {
			$style = 'banner-violet';
		}

		// "Updated" label on about 1 in 5 posts.
		$modified = 0;
		if ( 3 === $index % 5 ) {
			$modified = min( $this->anchor - HOUR_IN_SECONDS, $date + mt_rand( 2, 40 ) * DAY_IN_SECONDS ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seeded for repeatable output.
			if ( $modified - $date <= DAY_IN_SECONDS ) {
				$modified = 0;
			}
		}

		// Tags: 2-5 per post, from the category's own tags plus the two busiest.
		$tags = [];
		if ( mt_rand( 1, 100 ) <= 60 ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seeded for repeatable output.
			$tags[] = 'isometric';
		}
		if ( mt_rand( 1, 100 ) <= 45 ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seeded for repeatable output.
			$tags[] = 'css';
		}
		$own = [];
		foreach ( $this->tag_data() as $slug => $tag ) {
			if ( $tag[1] === $entry[1] ) {
				$own[] = $slug;
			}
		}
		$extra = [
			'article'  => 'html',
			'tutorial' => 'animation',
			'quick'    => 'tips',
		];
		$pool  = array_merge( $own, isset( $extra[ $kind ] ) ? [ $extra[ $kind ] ] : [] );
		$want  = mt_rand( 2, 5 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seeded for repeatable output.
		$pool  = $this->shuffle( $pool );
		$tags  = array_slice( array_values( array_unique( array_merge( $tags, $pool ) ) ), 0, min( 5, max( $want, count( $tags ) ) ) );

		$authors = array_keys( $this->user_data() );
		return [
			'index'    => $index,
			'kind'     => $kind,
			'round'    => $round,
			'title'    => $title,
			'slug'     => sanitize_title( $title ),
			'category' => $entry[1],
			'excerpt'  => $entry[2],
			'author'   => $authors[ mt_rand( 0, count( $authors ) - 1 ) ], // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seeded for repeatable output.
			'date'     => $date,
			'modified' => $modified,
			'style'    => $style,
			'sticky'   => in_array( $index, [ 0, 13 ], true ),
			'closed'   => 7 === $index % 25,
			'tags'     => $tags,
			'paras'    => mt_rand( 0, 1000 ), // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seeded for repeatable output.
		];
	}

	/**
	 * Create the posts (bodies get their media shortcodes in create_media()).
	 */
	private function create_posts() {
		for ( $i = 0; $i < $this->opts['count']; $i++ ) {
			$plan    = $this->plan_post( $i );
			$content = $this->build_body( $plan );
			$gmt     = gmdate( 'Y-m-d H:i:s', $plan['date'] );
			$post_id = wp_insert_post(
				[
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'post_title'     => $plan['title'],
					'post_name'      => $plan['slug'],
					'post_excerpt'   => $plan['excerpt'],
					'post_content'   => $content,
					'post_author'    => $this->users[ $plan['author'] ] ?? get_current_user_id(),
					'post_category'  => isset( $this->categories[ $plan['category'] ] ) ? [ $this->categories[ $plan['category'] ] ] : [],
					'comment_status' => 'open',
					'ping_status'    => 'closed',
					'post_date'      => get_date_from_gmt( $gmt ),
					'post_date_gmt'  => $gmt,
				],
				true
			);
			if ( is_wp_error( $post_id ) ) {
				WP_CLI::warning( "Post {$i}: " . $post_id->get_error_message() );
				continue;
			}
			update_post_meta( $post_id, self::FLAG, 1 );
			$tag_ids = [];
			foreach ( $plan['tags'] as $slug ) {
				if ( isset( $this->tags[ $slug ] ) ) {
					$tag_ids[] = $this->tags[ $slug ];
				}
			}
			wp_set_post_terms( $post_id, $tag_ids, 'post_tag' );
			$this->posts[ $i ] = [
				'id'   => (int) $post_id,
				'plan' => $plan,
			];
			$this->tick();
		}
	}

	/**
	 * Build a post body in classic-editor HTML (media shortcodes are placeholders until create_media()).
	 *
	 * @param  array $plan Post plan.
	 * @return string      Body HTML.
	 */
	private function build_body( array $plan ) {
		$this->seed( 'body', $plan['index'] );
		$paragraphs = $this->shuffle( $this->paragraphs() );
		$headings   = $this->shuffle( $this->headings() );
		$round      = $plan['round'];
		$next_p     = static function () use ( &$paragraphs ) {
			$text = array_shift( $paragraphs );
			return '<p>' . $text . '</p>';
		};
		$parts      = [];

		switch ( $plan['kind'] ) {
			case 'article':
				// 6 to 18 paragraphs, so reading times spread from about 2 to 7 minutes;
				// three long articles are split into pages (wp_link_pages).
				$split   = in_array( $round, [ 2, 9, 14 ], true );
				$total   = $split ? 18 : 6 + $plan['paras'] % 13;
				$parts[] = $next_p();
				$parts[] = $next_p();
				$list    = $this->lists()[ $round % count( $this->lists() ) ];
				$quote   = $this->quotes()[ $round % count( $this->quotes() ) ];
				$note    = $this->notes()[ ( $round + 2 ) % count( $this->notes() ) ];
				$used    = 2;
				$section = 0;
				while ( $used < $total && $paragraphs ) {
					$parts[] = '<h2>' . array_shift( $headings ) . '</h2>';
					$parts[] = $next_p();
					++$used;
					if ( 0 === $section ) {
						$parts[] = '<ul>' . implode( '', array_map( static fn( $item ) => '<li>' . $item . '</li>', $list ) ) . '</ul>';
					} elseif ( 1 === $section ) {
						$parts[] = '<blockquote><p>' . esc_html( $quote[0] ) . '</p><cite>' . esc_html( $quote[1] ) . '</cite></blockquote>';
					} elseif ( 2 === $section ) {
						$parts[] = sprintf( '[note type="%1$s" title="%2$s"]%3$s[/note]', $note[0], $note[1], $note[2] );
					} elseif ( 3 === $section ) {
						$parts[] = sprintf( '[pullquote cite="%2$s"]%1$s[/pullquote]', esc_html( $quote[0] ), esc_html( $quote[1] ) );
					}
					if ( $used < $total ) {
						$parts[] = $next_p();
						++$used;
					}
					++$section;
					// Long articles are split into pages (wp_link_pages).
					if ( 2 === $section && $split ) {
						$parts[] = '<!--nextpage-->';
					}
				}
				break;

			case 'tutorial':
				$steps   = $this->step_sets()[ $round % count( $this->step_sets() ) ];
				$code    = $this->code_samples()[ $round % count( $this->code_samples() ) ];
				$swatch  = $this->swatch_sets()[ $round % count( $this->swatch_sets() ) ];
				$parts[] = $next_p();
				$parts[] = sprintf( '[note type="info" title="%1$s"]%2$s[/note]', 'What you need', 'A code editor, a modern browser and about twenty minutes. No libraries or build step.' );
				$parts[] = '<h2>' . array_shift( $headings ) . '</h2>';
				$parts[] = $next_p();
				$parts[] = '[steps]' . implode( '', array_map( static fn( $s ) => '[step title="' . esc_attr( $s[0] ) . '"]' . $s[1] . '[/step]', $steps ) ) . '[/steps]';
				$parts[] = '<h2>The code</h2>';
				$parts[] = $next_p();
				for ( $k = 0; $k < ( $round % 4 ) * 2; $k++ ) {
					$parts[] = $next_p();
				}
				$parts[] = sprintf( "[code lang=\"%1\$s\" file=\"%2\$s\"]\n%3\$s\n[/code]", $code[0], $code[1], $code[2] );
				if ( 0 === $round % 2 ) {
					$tabs  = $this->tab_sets()[ intdiv( $round, 2 ) % count( $this->tab_sets() ) ];
					$inner = '';
					foreach ( $tabs[1] as $tab ) {
						$inner .= sprintf( "[tab title=\"%1\$s\" lang=\"%2\$s\"]\n%3\$s\n[/tab]", $tab[0], $tab[1], $tab[2] );
					}
					$parts[] = sprintf( '[tabs label="%1$s"]%2$s[/tabs]', $tabs[0], $inner );
				}
				$parts[] = '<h2>Colours used</h2>';
				$parts[] = '[swatches]' . implode( '', array_map( static fn( $s ) => '[swatch color="' . $s[0] . '" name="' . $s[1] . '"]', $swatch ) ) . '[/swatches]';
				$parts[] = '<h2>' . array_shift( $headings ) . '</h2>';
				$parts[] = $next_p();
				if ( 1 === $round % 3 ) {
					$parts[] = $next_p();
					$parts[] = $next_p();
				}
				$checklist = $this->checklists()[1];
				$parts[]   = "[checklist title=\"{$checklist[0]}\"]\n" . implode( "\n", $checklist[1] ) . "\n[/checklist]";
				break;

			case 'gallery':
				$parts[] = $next_p();
				$parts[] = '{{gallery}}';
				$parts[] = $next_p();
				if ( 0 === $round % 3 ) {
					$parts[] = '<h2>' . array_shift( $headings ) . '</h2>';
					$parts[] = $next_p();
				}
				break;

			case 'video':
				$parts[] = $next_p();
				$parts[] = '{{video}}';
				$parts[] = '<h2>' . array_shift( $headings ) . '</h2>';
				$parts[] = $next_p();
				for ( $k = 0; $k < ( $round % 3 ) * 2; $k++ ) {
					$parts[] = $next_p();
				}
				if ( 0 === $round % 2 ) {
					$parts[] = '<h2>' . array_shift( $headings ) . '</h2>';
					$parts[] = $next_p();
				}
				break;

			case 'quick':
				$checklist = $this->checklists()[ $round % count( $this->checklists() ) ];
				$note      = $this->notes()[ ( $round + 1 ) % count( $this->notes() ) ];
				$parts[]   = $next_p();
				if ( 0 === $round % 2 ) {
					$parts[] = sprintf( '[note type="%1$s" title="%2$s"]%3$s[/note]', $note[0], $note[1], $note[2] );
				} else {
					$parts[] = "[checklist title=\"{$checklist[0]}\"]\n" . implode( "\n", $checklist[1] ) . "\n[/checklist]";
				}
				if ( 0 === $round % 4 ) {
					$code    = $this->code_samples()[ ( $round + 3 ) % count( $this->code_samples() ) ];
					$parts[] = sprintf( "[code lang=\"%1\$s\"]\n%2\$s\n[/code]", $code[0], $code[2] );
				}
				break;

			case 'reference':
				$table   = $this->tables()[ $round % count( $this->tables() ) ];
				$faq     = $this->faq_sets()[ $round % count( $this->faq_sets() ) ];
				$parts[] = $next_p();
				$parts[] = '<h2>At a glance</h2>';
				$parts[] = "[table caption=\"{$table[0]}\"]\n" . implode( "\n", $table[1] ) . "\n[/table]";
				$parts[] = '<h2>' . array_shift( $headings ) . '</h2>';
				$parts[] = $next_p();
				for ( $k = 0; $k < $round % 3; $k++ ) {
					$parts[] = $next_p();
				}
				$parts[] = '<h2>Download</h2>';
				$parts[] = '{{download}}';
				$parts[] = '<h2>Questions</h2>';
				$parts[] = '[faq]' . implode(
					'',
					array_map(
						static fn( $item, $n ) => '[faq_item question="' . esc_attr( $item[0] ) . '"' . ( 0 === $n ? ' open="yes"' : '' ) . ']' . $item[1] . '[/faq_item]',
						$faq,
						array_keys( $faq )
					)
				) . '[/faq]';
				$parts[] = '[buttons][button url="{{contact}}" icon="envelope"]Ask a question[/button][button url="{{home}}" style="secondary"]More references[/button][button url="https://example.com/cubefold-kit" style="ghost" new_tab="yes"]Kit changelog[/button][/buttons]';
				break;
		}

		return implode( "\n\n", $parts );
	}

	/**
	 * Sideload the media (image pools, per-post video covers, site icon, download files)
	 * and fill the media placeholders in the post bodies.
	 */
	private function create_media() {
		$videos     = $this->videos();
		$file_count = 0;
		$embed_n    = 0;
		$download_n = 0;
		$gallery_n  = 0;

		foreach ( $this->posts as $i => $item ) {
			$post_id = $item['id'];
			$plan    = $item['plan'];
			$date    = $plan['date'];

			// Featured image (read by the JSON-LD): unique 16:9 covers for video
			// posts (also the player poster), a shared pool for the rest.
			if ( 'video' === $plan['kind'] ) {
				$cover = $this->sideload_image( "cubefold-video-{$plan['round']}", 1600, 900, $post_id, $plan['title'], $date, "Cover image for {$plan['title']}" );
			} else {
				$cover = $this->pool_image( 'cover', $i % 40, 1600, 840, $post_id, $date );
			}
			if ( $cover ) {
				set_post_thumbnail( $post_id, $cover );
			}

			$replace = [];
			if ( 'gallery' === $plan['kind'] ) {
				$layouts = [ [ 3, 6 ], [ 4, 8 ], [ 3, 3 ], [ 2, 4 ], [ 3, 9 ], [ 4, 4 ] ];
				$layout  = $layouts[ $gallery_n % count( $layouts ) ];
				$ids     = [];
				for ( $k = 0; $k < $layout[1]; $k++ ) {
					$id = $this->pool_image( 'gallery', ( $gallery_n * 5 + $k ) % 12, 1200, 1200, $post_id, $date );
					if ( $id ) {
						$ids[] = $id;
					}
				}
				// One gallery in six has no Download ZIP, and one in six is the plain grid without the shell.
				$extra_attrs            = [
					1 => ' shell="no"',
					4 => ' zip="no"',
				];
				$zip                    = $extra_attrs[ $gallery_n % 6 ] ?? '';
				$replace['{{gallery}}'] = $ids ? sprintf( '[gallery ids="%1$s" columns="%2$d" title="%3$s"%4$s]', implode( ',', $ids ), $layout[0], esc_attr( $plan['title'] ), $zip ) : '';
				++$gallery_n;
			}
			if ( 'video' === $plan['kind'] ) {
				if ( 5 === $plan['round'] % 6 || 16 === $plan['round'] ) {
					$replace['{{video}}'] = $videos['embeds'][ $embed_n % count( $videos['embeds'] ) ];
					++$embed_n;
				} else {
					$file   = $videos['files'][ $file_count % count( $videos['files'] ) ];
					$poster = $cover ? (string) wp_get_attachment_image_url( $cover, 'large' ) : '';
					$attrs  = 'mp4="' . esc_url( $file['mp4'] ) . '"';
					if ( $file['webm'] ) {
						$attrs .= ' webm="' . esc_url( $file['webm'] ) . '"';
					}
					if ( $poster ) {
						$attrs .= ' poster="' . esc_url( $poster ) . '"';
					}
					$attrs               .= ' caption="' . esc_attr( $file['caption'] ) . '"';
					$replace['{{video}}'] = '[video ' . $attrs . '][/video]';
					++$file_count;
				}
			}
			if ( 'reference' === $plan['kind'] ) {
				$file_id                 = $this->download_file( $download_n % 3, $post_id, $date );
				$replace['{{download}}'] = $file_id ? '[download id="' . $file_id . '"]' : '';
				++$download_n;
			}
			$replace['{{contact}}'] = (string) get_permalink( $this->pages['contact'] ?? 0 );
			$replace['{{home}}']    = (string) get_category_link( $this->categories['isometric-basics'] ?? 0 );
			$this->update_content( $post_id, $replace );
			$this->tick();
		}

		foreach ( $this->pages as $slug => $page_id ) {
			$date  = $this->posts_extra[ $page_id ]['date'] ?? $this->anchor;
			$cover = $this->pool_image( 'cover', ( 20 + crc32( $slug ) ) % 40, 1600, 840, $page_id, $date );
			if ( $cover ) {
				set_post_thumbnail( $page_id, $cover );
			}
			$this->update_content( $page_id, [ '{{contact}}' => (string) get_permalink( $this->pages['contact'] ?? 0 ) ] );
		}

		$icon = $this->site_icon();
		if ( $icon ) {
			$this->pool['site-icon'] = $icon;
		}
	}

	/**
	 * Replace placeholders in a post body without stamping a new modified date.
	 *
	 * @param int                   $post_id Post ID.
	 * @param array<string, string> $replace Placeholder => value.
	 */
	private function update_content( $post_id, array $replace ) {
		global $wpdb;
		$post = get_post( $post_id );
		if ( ! $post ) {
			return;
		}
		$content = strtr( $post->post_content, $replace );
		if ( $content === $post->post_content ) {
			return;
		}
		$wpdb->update( $wpdb->posts, [ 'post_content' => $content ], [ 'ID' => $post_id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- keeps post_modified at its intended value; wp_update_post() would stamp the current time.
		clean_post_cache( $post_id );
	}

	/**
	 * Fill the theme's fields through its own save handlers, set post_modified,
	 * stickies and the reading time.
	 */
	private function fill_meta() {
		global $wpdb;
		$original_post = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- saved to restore after calling the theme's save handlers.

		// Category icons, through the theme's term save handler.
		foreach ( $this->category_data() as $slug => $data ) {
			if ( ! isset( $this->categories[ $slug ] ) ) {
				continue;
			}
			$_POST = [
				'iso_blog_category_icon_nonce' => wp_create_nonce( 'iso_blog_category_icon' ),
				'iso_blog_icon'                => $data[1],
			];
			iso_blog_save_category_icon( $this->categories[ $slug ] );
		}

		// Card styles, through the theme's post save handler (compact stays unset: the theme's default).
		foreach ( $this->posts as $item ) {
			if ( '' === $item['plan']['style'] ) {
				continue;
			}
			$_POST = [
				'iso_blog_card_style_nonce' => wp_create_nonce( 'iso_blog_card_style' ),
				'iso_blog_card_style'       => $item['plan']['style'],
			];
			iso_blog_save_post_meta( $item['id'] );
		}

		// Contact details on the Contact page.
		if ( isset( $this->pages['contact'] ) ) {
			$brand = $this->brand();
			$_POST = [
				'iso_blog_contact_nonce'  => wp_create_nonce( 'iso_blog_contact_details' ),
				'iso_blog_contact_email'  => $brand['email'],
				'iso_blog_contact_reply'  => $brand['reply'],
				'iso_blog_contact_topics' => implode( "\n", $brand['topics'] ),
			];
			iso_blog_save_post_meta( $this->pages['contact'] );
		}
		$_POST = $original_post;

		// "Updated" dates, comment status and the reading time the theme stores.
		$sticky = [];
		foreach ( $this->posts as $item ) {
			$plan = $item['plan'];
			$data = [];
			if ( $plan['modified'] ) {
				$data['post_modified_gmt'] = gmdate( 'Y-m-d H:i:s', $plan['modified'] );
				$data['post_modified']     = get_date_from_gmt( $data['post_modified_gmt'] );
			}
			if ( $plan['closed'] ) {
				$data['comment_status'] = 'closed';
			}
			if ( $data ) {
				$wpdb->update( $wpdb->posts, $data, [ 'ID' => $item['id'] ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- sets post_modified, which wp_update_post() always overwrites.
				clean_post_cache( $item['id'] );
			}
			iso_blog_store_reading_time( $item['id'] );
			if ( $plan['sticky'] ) {
				$sticky[] = $item['id'];
			}
		}
		if ( $sticky ) {
			update_option( 'sticky_posts', array_values( array_unique( array_merge( (array) get_option( 'sticky_posts', [] ), $sticky ) ) ) );
		}
	}

	/**
	 * Create threaded comments on posts and on the pages whose template shows them.
	 */
	private function create_comments() {
		$targets = [];
		foreach ( $this->posts as $i => $item ) {
			$this->seed( 'comments', $i );
			$number = 0 === $i % 6 && $i > 0 ? 0 : mt_rand( 0, 12 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seeded for repeatable output.
			if ( 4 === $i ) {
				$number = 12;
			}
			$targets[] = [ $item['id'], $number, $item['plan']['date'], $i, $this->users[ $item['plan']['author'] ] ?? 0 ];
		}
		foreach ( $this->posts_extra as $page_id => $extra ) {
			if ( $extra['comments'] ) {
				$targets[] = [ $page_id, $extra['comments'], $extra['date'], 1000 + $page_id % 1000, $this->users['mara'] ?? 0 ];
			}
		}

		$texts   = $this->comment_texts();
		$replies = $this->reply_texts();
		$names   = $this->reader_names();
		foreach ( $targets as $target ) {
			list( $post_id, $number, $post_date, $key, $author_id ) = $target;
			$this->seed( 'comment-set', $key );
			$window = $this->anchor - $post_date;
			if ( $number < 1 || $window < 2 * HOUR_IN_SECONDS ) {
				continue;
			}
			// Each post draws texts and names from its own shuffled lists, so none repeat on a page.
			$post_texts   = $this->shuffle( $texts );
			$post_replies = $this->shuffle( $replies );
			$post_names   = $this->shuffle( $names );
			$created      = [];
			for ( $c = 0; $c < $number; $c++ ) {
				$is_reply = $created && 2 === $c % 3;
				$parent   = $is_reply ? $created[ mt_rand( 0, count( $created ) - 1 ) ] : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seeded for repeatable output.
				$after    = $parent ? $parent['time'] : $post_date;
				$time     = min( $this->anchor - 60, $after + mt_rand( 600, max( 601, (int) ( ( $this->anchor - $after ) * 0.6 ) ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seeded for repeatable output.
				$by_staff = $is_reply && $author_id && 0 === mt_rand( 0, 2 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seeded for repeatable output.
				$name     = $post_names[ $c % count( $post_names ) ];
				$user     = $by_staff ? get_userdata( $author_id ) : null;
				$data     = [
					'comment_post_ID'      => $post_id,
					'comment_author'       => $user ? $user->display_name : $name,
					'comment_author_email' => $user ? $user->user_email : sanitize_title( $name ) . '@example.com',
					'comment_author_url'   => ! $user && 0 === mt_rand( 0, 3 ) ? 'https://example.com/' . sanitize_title( $name ) : '', // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seeded for repeatable output.
					'comment_content'      => $is_reply ? $post_replies[ $c % count( $post_replies ) ] : $post_texts[ $c % count( $post_texts ) ],
					'comment_date'         => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $time ) ),
					'comment_date_gmt'     => gmdate( 'Y-m-d H:i:s', $time ),
					'comment_approved'     => 1,
					'comment_type'         => 'comment',
					'comment_parent'       => $parent ? $parent['id'] : 0,
					'user_id'              => $user ? $user->ID : 0,
					'comment_agent'        => 'Cubefold demo importer',
					'comment_author_IP'    => '127.0.0.1',
				];
				$id       = wp_insert_comment( $data );
				if ( ! $id ) {
					continue;
				}
				add_comment_meta( $id, self::FLAG, 1 );
				$created[] = [
					'id'   => (int) $id,
					'time' => $time,
				];
				$this->tick();
			}
		}
	}

	/**
	 * Create and assign the Primary and Footer menus (only to empty locations).
	 */
	private function create_menus() {
		$locations = (array) get_theme_mod( 'nav_menu_locations', [] );
		$menus     = [
			'primary' => [
				'Cubefold main menu',
				[
					[ 'custom', home_url( '/' ), 'Home' ],
					[ 'category', 'tutorials', '' ],
					[ 'category', 'css-transforms', '' ],
					[ 'category', 'isometric-basics', '' ],
					[ 'page', 'write-for-us', '' ],
					[ 'page', 'about', 'About' ],
				],
			],
			'footer'  => [
				'Cubefold footer menu',
				[
					[ 'page', 'about', 'About' ],
					[ 'page', 'colophon', '' ],
					[ 'page', 'privacy', '' ],
					[ 'page', 'contact', '' ],
				],
			],
		];
		foreach ( $menus as $location => $menu ) {
			if ( ! empty( $locations[ $location ] ) && is_nav_menu( $locations[ $location ] ) ) {
				continue;
			}
			$menu_id = wp_create_nav_menu( $menu[0] );
			if ( is_wp_error( $menu_id ) ) {
				WP_CLI::warning( "Menu {$location}: " . $menu_id->get_error_message() );
				continue;
			}
			update_term_meta( $menu_id, self::FLAG, 1 );
			$position = 1;
			foreach ( $menu[1] as $entry ) {
				$args = [
					'menu-item-status'   => 'publish',
					'menu-item-position' => $position,
					'menu-item-title'    => $entry[2],
				];
				if ( 'custom' === $entry[0] ) {
					$args['menu-item-type'] = 'custom';
					$args['menu-item-url']  = $entry[1];
				} elseif ( 'category' === $entry[0] && isset( $this->categories[ $entry[1] ] ) ) {
					$args['menu-item-type']      = 'taxonomy';
					$args['menu-item-object']    = 'category';
					$args['menu-item-object-id'] = $this->categories[ $entry[1] ];
				} elseif ( 'page' === $entry[0] && isset( $this->pages[ $entry[1] ] ) ) {
					$args['menu-item-type']      = 'post_type';
					$args['menu-item-object']    = 'page';
					$args['menu-item-object-id'] = $this->pages[ $entry[1] ];
				} else {
					continue;
				}
				$item_id = wp_update_nav_menu_item( $menu_id, 0, $args );
				if ( ! is_wp_error( $item_id ) ) {
					update_post_meta( $item_id, self::FLAG, 1 );
				}
				++$position;
			}
			$locations[ $location ] = $menu_id;
			$this->tick();
		}
		set_theme_mod( 'nav_menu_locations', $locations );
	}

	/**
	 * Site identity through the Customizer (the theme registers no settings of its own),
	 * and the homepage setting.
	 */
	private function set_site_options() {
		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
		$GLOBALS['wp_customize'] = new WP_Customize_Manager(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the Customizer route the demo procedure uses to run core's own setting sanitizers.
		$manager                 = $GLOBALS['wp_customize'];
		do_action( 'customize_register', $manager ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.

		$brand  = $this->brand();
		$values = [
			'blogname'        => $brand['name'],
			'blogdescription' => $brand['tagline'],
			'show_on_front'   => 'posts',
		];
		if ( ! empty( $this->pool['site-icon'] ) ) {
			$values['site_icon'] = $this->pool['site-icon'];
		}
		foreach ( $values as $id => $value ) {
			$setting = $manager->get_setting( $id );
			if ( ! $setting ) {
				WP_CLI::warning( "Customizer setting {$id} is not registered." );
				continue;
			}
			$manager->set_post_value( $id, $value );
			$setting->save();
		}
		do_action( 'customize_save_after', $manager ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.
		unset( $GLOBALS['wp_customize'] );
	}

	/**
	 * Seed the theme's view counter (drives the Trending widget) with a realistic skew.
	 */
	private function seed_views() {
		global $wpdb;
		if ( ! function_exists( 'iso_blog_views_table' ) ) {
			return;
		}
		iso_blog_views_maybe_install();
		$table = iso_blog_views_table();
		foreach ( $this->posts as $i => $item ) {
			$this->seed( 'views', $i );
			// A few posts are hits; most get a trickle.
			$roll = mt_rand( 1, 1000 ) / 1000; // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seeded for repeatable output.
			$base = (int) round( 2 + 400 * $roll ** 6 );
			$rows = [];
			for ( $d = 0; $d < 30; $d++ ) {
				$day_start = $this->anchor - $d * DAY_IN_SECONDS;
				if ( $item['plan']['date'] > $day_start + DAY_IN_SECONDS ) {
					continue;
				}
				$views = max( 0, (int) round( $base * ( 0.5 + mt_rand( 0, 100 ) / 100 ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seeded for repeatable output.
				if ( $views > 0 ) {
					$rows[] = $wpdb->prepare( '(%d, %d, %d)', $item['id'], iso_blog_views_day( $day_start ), $views );
				}
			}
			if ( $rows ) {
				$wpdb->query( "INSERT INTO {$table} (post_id, day, views) VALUES " . implode( ', ', $rows ) . ' ON DUPLICATE KEY UPDATE views = VALUES(views)' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- rows prepared above; the theme's own counter table.
			}
		}
	}

	/**
	 * Build the gallery ZIPs, recount terms, refresh Trending and bump the theme's cache generations.
	 */
	private function clear_caches() {
		foreach ( $this->posts as $item ) {
			if ( 'gallery' === $item['plan']['kind'] ) {
				iso_blog_build_gallery_zips( $item['id'] );
				wp_clear_scheduled_hook( 'iso_blog_build_gallery_zips', [ $item['id'] ] );
			}
		}
		wp_defer_term_counting( false );
		wp_defer_comment_counting( false );
		iso_blog_refresh_trending();
		iso_blog_cache_bump( 'content' );
		iso_blog_cache_bump( 'dates' );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Media helpers.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Sideload one image from a pool (downloaded once, attached to the first post that uses it).
	 *
	 * @param  string $pool   Pool name.
	 * @param  int    $slot   Slot in the pool.
	 * @param  int    $width  Width.
	 * @param  int    $height Height.
	 * @param  int    $parent_id Parent post ID for the first use.
	 * @param  int    $date   Parent post date (timestamp).
	 * @return int            Attachment ID, or 0.
	 */
	private function pool_image( $pool, $slot, $width, $height, $parent_id, $date ) {
		$key = $pool . '-' . $slot;
		if ( isset( $this->pool[ $key ] ) ) {
			return $this->pool[ $key ];
		}
		$labels             = [
			'cover'   => [ 'Cubefold cover', 'Photo used as the social sharing image' ],
			'gallery' => [ 'Studio reference', 'Reference photo from the Cubefold studio wall' ],
		];
		$label              = $labels[ $pool ] ?? [ 'Cubefold image', 'Photo' ];
		$number             = $slot + 1;
		$id                 = $this->sideload_image(
			"cubefold-{$pool}-{$slot}",
			$width,
			$height,
			$parent_id,
			"{$label[0]} {$number}",
			$date,
			"{$label[1]}, number {$number}",
			'gallery' === $pool && 0 === $slot % 3 ? "Reference {$number}: light from the upper left" : '',
			$slot
		);
		$this->pool[ $key ] = $id;
		return $id;
	}

	/**
	 * Download (or reuse from the cache) a picsum photo and sideload it.
	 *
	 * @param  string $seed       Picsum seed.
	 * @param  int    $width      Width.
	 * @param  int    $height     Height.
	 * @param  int    $parent_id     Parent post ID.
	 * @param  string $title      Attachment title.
	 * @param  int    $date       Parent post date (timestamp).
	 * @param  string $alt        Alt text.
	 * @param  string $caption    Caption.
	 * @param  int    $menu_order Menu order.
	 * @return int                Attachment ID, or 0 on failure.
	 */
	private function sideload_image( $seed, $width, $height, $parent_id, $title, $date, $alt, $caption = '', $menu_order = 0 ) {
		$photo = $this->download_photo( $seed, $width, $height );
		if ( ! $photo ) {
			return 0;
		}
		$id = $this->sideload_file(
			$photo[0],
			$photo[1] . '.jpg',
			$parent_id,
			[
				'post_title'    => $title,
				'post_excerpt'  => $caption,
				'menu_order'    => $menu_order,
				'post_date'     => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $date ) ),
				'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $date ),
			]
		);
		if ( $id ) {
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
			++$this->images;
		}
		return $id;
	}

	/**
	 * Download a unique picsum photo into the cache (re-seeding duplicates).
	 *
	 * @param  string $seed   Base seed.
	 * @param  int    $width  Width.
	 * @param  int    $height Height.
	 * @return array{0: string, 1: string}|null Cached file path and the seed used, or null on failure.
	 */
	private function download_photo( $seed, $width, $height ) {
		$dir = $this->cache_dir();
		for ( $attempt = 0; $attempt < 6; $attempt++ ) {
			$name     = $attempt ? "{$seed}-r{$attempt}" : $seed;
			$file     = "{$dir}/{$name}-{$width}x{$height}.jpg";
			$sidecar  = $file . '.id';
			$photo_id = '';
			if ( file_exists( $file ) && filesize( $file ) > 0 ) {
				$photo_id = file_exists( $sidecar ) ? trim( (string) file_get_contents( $sidecar ) ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local cache sidecar.
			} else {
				$tmp = '';
				for ( $try = 0; $try < 3 && ! $tmp; $try++ ) {
					$this->last_photo_id = '';
					$result              = download_url( "https://picsum.photos/seed/{$name}/{$width}/{$height}.jpg", 60 );
					if ( is_wp_error( $result ) ) {
						WP_CLI::debug( "Download {$name} failed: " . $result->get_error_message(), 'iso-blog-demo' );
						continue;
					}
					$tmp = $result;
				}
				if ( ! $tmp ) {
					WP_CLI::warning( "Could not download the photo {$name} after 3 attempts; continuing without it." );
					++$this->failed;
					return null;
				}
				copy( $tmp, $file );
				wp_delete_file( $tmp );
				$photo_id = $this->last_photo_id ? $this->last_photo_id : 'md5:' . md5_file( $file );
				file_put_contents( $sidecar, $photo_id ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- local cache sidecar outside WordPress.
			}
			if ( '' === $photo_id ) {
				$photo_id = 'md5:' . md5_file( $file );
			}
			if ( isset( $this->photo_ids[ $photo_id ] ) && $this->photo_ids[ $photo_id ] !== $name ) {
				continue;
			}
			$this->photo_ids[ $photo_id ] = $name;
			return [ $file, $name ];
		}
		WP_CLI::warning( "No unique photo found for {$seed}; continuing without it." );
		++$this->failed;
		return null;
	}

	/**
	 * Record the picsum photo ID from a response header (http_api_debug).
	 *
	 * @param array|WP_Error $response HTTP response.
	 * @param string         $context  Context.
	 * @param string         $transport Transport class.
	 * @param array          $args     Request arguments.
	 * @param string         $url      Request URL.
	 */
	public function capture_photo_id( $response, $context, $transport, $args, $url ) {
		unset( $context, $transport, $args );
		if ( is_array( $response ) && false !== strpos( (string) $url, 'picsum.photos' ) ) {
			$id = wp_remote_retrieve_header( $response, 'picsum-id' );
			if ( is_array( $id ) ) {
				$id = reset( $id );
			}
			if ( '' !== (string) $id ) {
				$this->last_photo_id = 'picsum:' . $id;
			}
		}
	}

	/**
	 * Sideload a local file (a copy of it, since media_handle_sideload() deletes tmp_name).
	 *
	 * @param  string $path      Local file.
	 * @param  string $name      File name to upload as.
	 * @param  int    $parent_id    Parent post ID (0 for none).
	 * @param  array  $post_data Attachment post data.
	 * @return int               Attachment ID, or 0.
	 */
	private function sideload_file( $path, $name, $parent_id, array $post_data ) {
		$tmp = wp_tempnam( $name );
		if ( ! $tmp || ! copy( $path, $tmp ) ) {
			WP_CLI::warning( "Could not copy {$name} for upload." );
			return 0;
		}
		$id = media_handle_sideload(
			[
				'name'     => $name,
				'tmp_name' => $tmp,
			],
			$parent_id,
			null,
			$post_data
		);
		if ( is_wp_error( $id ) ) {
			if ( file_exists( $tmp ) ) {
				wp_delete_file( $tmp );
			}
			WP_CLI::warning( "Upload of {$name} failed: " . $id->get_error_message() );
			return 0;
		}
		update_post_meta( $id, self::FLAG, 1 );
		$this->tick();
		return (int) $id;
	}

	/**
	 * The download cache directory (ISO_BLOG_DEMO_CACHE overrides it).
	 *
	 * @return string Directory path.
	 */
	private function cache_dir() {
		$dir = getenv( 'ISO_BLOG_DEMO_CACHE' );
		$dir = $dir ? untrailingslashit( $dir ) : untrailingslashit( sys_get_temp_dir() ) . '/iso-blog-demo-cache';
		wp_mkdir_p( $dir );
		return $dir;
	}

	/**
	 * Generate (once) and sideload one of the three downloadable files, handed out in turn.
	 *
	 * @param  int $slot   0, 1 or 2.
	 * @param  int $parent_id Parent post for the first use.
	 * @param  int $date   Parent post date (timestamp).
	 * @return int         Attachment ID, or 0.
	 */
	private function download_file( $slot, $parent_id, $date ) {
		$key = 'file-' . $slot;
		if ( isset( $this->pool[ $key ] ) ) {
			return $this->pool[ $key ];
		}
		$files = [
			[ 'cubefold-cube-starter.zip', 'Cube starter kit', 'HTML and CSS for a shaded cube, with a hover state.' ],
			[ 'cubefold-grid-templates.zip', 'Grid templates', 'Isometric grid backgrounds in CSS and SVG.' ],
			[ 'cubefold-angle-cheatsheet.pdf', 'Angle cheat sheet', 'One printable page of isometric angles and ratios.' ],
		];
		$file  = $files[ $slot ];
		$path  = $this->cache_dir() . '/' . $file[0];
		if ( ! file_exists( $path ) ) {
			if ( 2 === $slot ) {
				$this->write_pdf( $path, [ 'Cubefold angle cheat sheet', 'True isometric: 30 degrees, lines 1 : 1.732', 'Pixel art: 26.57 degrees, lines 1 : 2', 'CSS: rotateX(60deg) rotateZ(-45deg)' ] );
			} elseif ( class_exists( 'ZipArchive' ) ) {
				$zip = new ZipArchive();
				if ( true === $zip->open( $path, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
					$zip->addFromString( 'README.txt', "{$file[1]} by Cubefold.\n{$file[2]}\nMIT licensed.\n" );
					$zip->addFromString( 0 === $slot ? 'cube.css' : 'grid.css', $this->code_samples()[ $slot ][2] . "\n" );
					$zip->addFromString( 0 === $slot ? 'cube.html' : 'grid.svg', 0 === $slot ? "<div class=\"scene\"><div class=\"cube\"></div></div>\n" : "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 80 46\"><path d=\"M0 23 40 0 80 23 40 46z\" fill=\"none\" stroke=\"#4A6FE8\"/></svg>\n" );
					$zip->close();
				}
			}
		}
		if ( ! file_exists( $path ) ) {
			WP_CLI::warning( "Could not create {$file[0]}." );
			return 0;
		}
		$id                 = $this->sideload_file(
			$path,
			$file[0],
			$parent_id,
			[
				'post_title'    => $file[1],
				'post_excerpt'  => $file[2],
				'post_date'     => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $date ) ),
				'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $date ),
			]
		);
		$this->pool[ $key ] = $id;
		return $id;
	}

	/**
	 * Write a one-page PDF with a few lines of text.
	 *
	 * @param string   $path  Target file.
	 * @param string[] $lines Text lines (ASCII).
	 */
	private function write_pdf( $path, array $lines ) {
		$text = "BT /F1 20 Tf 60 780 Td ({$lines[0]}) Tj ET\n";
		$y    = 740;
		foreach ( array_slice( $lines, 1 ) as $line ) {
			$text .= "BT /F1 13 Tf 60 {$y} Td ({$line}) Tj ET\n";
			$y    -= 24;
		}
		$objects = [
			'<< /Type /Catalog /Pages 2 0 R >>',
			'<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
			'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
			'<< /Length ' . strlen( $text ) . " >>\nstream\n{$text}endstream",
			'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
		];
		$pdf     = "%PDF-1.4\n";
		$offsets = [];
		foreach ( $objects as $n => $object ) {
			$offsets[] = strlen( $pdf );
			$pdf      .= ( $n + 1 ) . " 0 obj\n{$object}\nendobj\n";
		}
		$xref = strlen( $pdf );
		$pdf .= 'xref' . "\n0 " . ( count( $objects ) + 1 ) . "\n0000000000 65535 f \n";
		foreach ( $offsets as $offset ) {
			$pdf .= sprintf( "%010d 00000 n \n", $offset );
		}
		$pdf .= 'trailer << /Size ' . ( count( $objects ) + 1 ) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
		file_put_contents( $path, $pdf ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- generated demo file in the local cache.
	}

	/**
	 * Draw the site icon with GD: an isometric cube in the theme palette with the brand's initial.
	 *
	 * @return int Attachment ID, or 0.
	 */
	private function site_icon() {
		if ( ! function_exists( 'imagecreatetruecolor' ) ) {
			WP_CLI::warning( 'GD is not available; the site icon was not created.' );
			return 0;
		}
		$size  = 512;
		$image = imagecreatetruecolor( $size, $size );
		$paper = imagecolorallocate( $image, 0xf0, 0xf4, 0xff );
		$top   = imagecolorallocate( $image, 0x7c, 0x9d, 0xff );
		$left  = imagecolorallocate( $image, 0x4a, 0x6f, 0xe8 );
		$right = imagecolorallocate( $image, 0x2a, 0x4d, 0xb5 );
		$white = imagecolorallocate( $image, 0xff, 0xff, 0xff );
		imagefilledrectangle( $image, 0, 0, $size, $size, $paper );
		$cx = 256;
		$s  = 180;
		$h  = (int) round( $s * 0.5 );
		imagefilledpolygon( $image, [ $cx, 76, $cx + $s, 76 + $h, $cx, 76 + 2 * $h, $cx - $s, 76 + $h ], $top );
		imagefilledpolygon( $image, [ $cx - $s, 76 + $h, $cx, 76 + 2 * $h, $cx, 436, $cx - $s, 436 - $h ], $left );
		imagefilledpolygon( $image, [ $cx + $s, 76 + $h, $cx, 76 + 2 * $h, $cx, 436, $cx + $s, 436 - $h ], $right );

		$letter = strtoupper( substr( $this->brand()['name'], 0, 1 ) );
		$font   = '';
		foreach ( [ '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf', '/Library/Fonts/Arial Bold.ttf', 'C:/Windows/Fonts/arialbd.ttf' ] as $candidate ) {
			if ( file_exists( $candidate ) ) {
				$font = $candidate;
				break;
			}
		}
		if ( $font && function_exists( 'imagettftext' ) ) {
			imagettftext( $image, 110, 0, $cx - 48 - 90, 330 + 30, $white, $font, $letter );
		} else {
			$glyph = imagecreatetruecolor( 10, 16 );
			imagefilledrectangle( $glyph, 0, 0, 10, 16, $left );
			imagestring( $glyph, 5, 1, 0, $letter, $white );
			imagecopyresized( $image, $glyph, $cx - 160, 250, 0, 0, 100, 160, 10, 16 );
		}

		$path = $this->cache_dir() . '/cubefold-site-icon.png';
		imagepng( $image, $path );
		return $this->sideload_file(
			$path,
			'cubefold-site-icon.png',
			0,
			[
				'post_title'    => 'Cubefold site icon',
				'post_date'     => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $this->anchor - 400 * DAY_IN_SECONDS ) ),
				'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $this->anchor - 400 * DAY_IN_SECONDS ),
			]
		);
	}

	/*
	 * ---------------------------------------------------------------------
	 * Purge and restore.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Whether any demo content or a backup exists.
	 *
	 * @return bool True when there is something to purge.
	 */
	private function has_demo_content() {
		return (bool) $this->flagged_posts( 1 ) || (bool) $this->flagged_terms() || (bool) $this->flagged_users() || false !== get_option( self::BACKUP );
	}

	/**
	 * IDs of flagged posts of every type (attachments and menu items included).
	 *
	 * @param  int $limit Maximum number (-1 for all).
	 * @return int[]      Post IDs.
	 */
	private function flagged_posts( $limit = -1 ) {
		return $this->flagged_posts_by_type( array_values( get_post_types() ), $limit );
	}

	/**
	 * Flagged terms of the taxonomies the importer writes to.
	 *
	 * @return WP_Term[] Terms.
	 */
	private function flagged_terms() {
		$terms = get_terms(
			[
				'taxonomy'   => [ 'category', 'post_tag', 'nav_menu' ],
				'hide_empty' => false,
				'meta_key'   => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- flag lookup for reset and purge.
			]
		);
		return is_wp_error( $terms ) ? [] : $terms;
	}

	/**
	 * IDs of flagged users.
	 *
	 * @return int[] User IDs.
	 */
	private function flagged_users() {
		return array_map(
			'intval',
			get_users(
				[
					'meta_key' => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- flag lookup for reset and purge.
					'fields'   => 'ID',
				]
			)
		);
	}

	/**
	 * Delete everything flagged and restore the backed-up settings.
	 */
	private function purge() {
		global $wpdb;
		$state = (array) get_option( self::STATE, [] );
		$posts = $this->flagged_posts();

		// ZIP files the theme built for demo galleries, and the demo view counts.
		$zips = [];
		foreach ( $posts as $id ) {
			$meta = get_post_meta( $id, '_iso_blog_gallery_zips', true );
			if ( is_array( $meta ) ) {
				foreach ( $meta as $entry ) {
					if ( is_array( $entry ) && ! empty( $entry['url'] ) ) {
						$zips[] = wp_basename( (string) $entry['url'] );
					}
				}
			}
		}
		if ( $posts && function_exists( 'iso_blog_views_table' ) ) {
			$table = iso_blog_views_table();
			foreach ( array_chunk( $posts, 200 ) as $chunk ) {
				$wpdb->query( "DELETE FROM {$table} WHERE post_id IN (" . implode( ',', array_map( 'intval', $chunk ) ) . ')' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- integer IDs; the theme's own counter table.
			}
		}

		// Comments, then posts and attachments (files included).
		$comments = get_comments(
			[
				'meta_key' => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- flag lookup for reset and purge.
				'fields'   => 'ids',
				'status'   => 'all',
			]
		);
		foreach ( $comments as $comment_id ) {
			wp_delete_comment( (int) $comment_id, true );
		}
		$touched = [];
		foreach ( $posts as $id ) {
			if ( 'attachment' === get_post_type( $id ) ) {
				wp_delete_attachment( $id, true );
			} else {
				foreach ( [ 'category', 'post_tag' ] as $taxonomy ) {
					foreach ( wp_get_object_terms( $id, $taxonomy, [ 'fields' => 'tt_ids' ] ) as $tt_id ) {
						$touched[ $taxonomy ][] = (int) $tt_id;
					}
				}
				wp_delete_post( $id, true );
			}
		}

		// Terms (menus through the nav menu API), then users.
		foreach ( $this->flagged_terms() as $term ) {
			if ( 'nav_menu' === $term->taxonomy ) {
				wp_delete_nav_menu( $term->term_id );
			} else {
				wp_delete_term( $term->term_id, $term->taxonomy );
			}
		}
		foreach ( $this->flagged_users() as $user_id ) {
			wp_delete_user( $user_id );
		}

		// Recount the terms demo posts used (the default category, for one).
		foreach ( $touched as $taxonomy => $tt_ids ) {
			$existing = array_filter( array_unique( $tt_ids ), static fn( $tt ) => (bool) get_term_by( 'term_taxonomy_id', $tt, $taxonomy ) );
			if ( $existing ) {
				wp_update_term_count_now( $existing, $taxonomy );
			}
		}

		// ZIP files no remaining post uses.
		$zip_dir = trailingslashit( wp_upload_dir()['basedir'] ) . 'iso-blog-zips/';
		foreach ( array_unique( $zips ) as $file ) {
			if ( '.zip' === substr( $file, -4 ) && file_exists( $zip_dir . $file ) ) {
				wp_delete_file( $zip_dir . $file );
			}
		}
		// The folder (and the blank index.html the theme puts in it) exists only because of the demo galleries.
		$left = is_dir( $zip_dir ) ? (array) glob( $zip_dir . '*' ) : [];
		if ( isset( $state['zip_dir_exists'] ) && ! $state['zip_dir_exists'] && 1 === count( $left ) && $zip_dir . 'index.html' === $left[0] ) {
			wp_delete_file( $zip_dir . 'index.html' );
			rmdir( $zip_dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- removes the empty folder the demo galleries caused.
		}

		// Cron events that name demo items, and theme events the import added.
		$before = isset( $state['crons'] ) ? (array) $state['crons'] : [];
		foreach ( (array) _get_cron_array() as $timestamp => $events ) {
			foreach ( (array) $events as $hook => $instances ) {
				if ( 0 !== strpos( (string) $hook, 'iso_blog_' ) ) {
					continue;
				}
				foreach ( (array) $instances as $key => $event ) {
					$names_demo = array_intersect( array_map( 'intval', (array) ( $event['args'] ?? [] ) ), $posts );
					if ( $names_demo || ( $state && ! in_array( $hook . '|' . $key, $before, true ) && empty( $event['schedule'] ) ) ) {
						wp_unschedule_event( $timestamp, $hook, (array) ( $event['args'] ?? [] ) );
					}
				}
			}
		}

		$this->restore_settings();
		delete_option( self::STATE );

		if ( function_exists( 'iso_blog_refresh_trending' ) ) {
			iso_blog_refresh_trending();
			iso_blog_cache_bump( 'content' );
			iso_blog_cache_bump( 'dates' );
		}
	}

	/**
	 * Flagged posts of specific types (attachments and menu items are not in "any").
	 *
	 * @param  string[] $types Post types.
	 * @param  int      $limit Maximum number (-1 for all).
	 * @return int[]           Post IDs.
	 */
	private function flagged_posts_by_type( array $types, $limit = -1 ) {
		return array_map(
			'intval',
			get_posts(
				[
					'post_type'        => $types,
					'post_status'      => 'any',
					'posts_per_page'   => $limit, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- purge must find every flagged item.
					'fields'           => 'ids',
					'meta_key'         => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- flag lookup for reset and purge.
					'suppress_filters' => true,
					'no_found_rows'    => true,
					'orderby'          => 'ID',
				]
			)
		);
	}

	/**
	 * Restore the backed-up settings exactly and delete the backup.
	 */
	private function restore_settings() {
		$backup = get_option( self::BACKUP );
		if ( ! is_array( $backup ) ) {
			return;
		}
		$mods_key = 'theme_mods_' . get_option( 'stylesheet' );
		$apply    = static function ( $name ) use ( $backup ) {
			if ( ! isset( $backup[ $name ] ) ) {
				return;
			}
			if ( $backup[ $name ]['exists'] ) {
				update_option( $name, $backup[ $name ]['value'] );
			} else {
				delete_option( $name );
			}
		};
		// Theme mods first, then site_logo (core mirrors custom_logo into it), then the theme mods again.
		$apply( $mods_key );
		$apply( 'site_logo' );
		$apply( $mods_key );
		foreach ( self::BACKED_UP_OPTIONS as $name ) {
			if ( ! in_array( $name, [ $mods_key, 'site_logo' ], true ) ) {
				$apply( $name );
			}
		}
		delete_option( self::BACKUP );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Verify.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Check every demo item against the theme's data model; change nothing.
	 */
	private function verify() {
		global $wpdb;
		$problems = [];
		$state    = get_option( self::STATE );
		if ( ! is_array( $state ) ) {
			WP_CLI::error( 'No demo import found (the state option is missing).' );
		}
		$ids    = $this->flagged_posts_by_type( [ 'post' ] );
		$styles = iso_blog_card_styles();
		if ( count( $ids ) !== (int) $state['count'] ) {
			$problems[] = sprintf( 'Expected %d demo posts, found %d.', (int) $state['count'], count( $ids ) );
		}
		$now = time();
		foreach ( $ids as $id ) {
			$post  = get_post( $id );
			$label = "Post {$id} ({$post->post_name})";
			if ( '' === trim( $post->post_excerpt ) ) {
				$problems[] = "{$label}: empty excerpt.";
			}
			if ( ! get_the_category( $id ) ) {
				$problems[] = "{$label}: no category.";
			}
			$tags = wp_get_post_tags( $id, [ 'fields' => 'ids' ] );
			if ( count( $tags ) < 2 || count( $tags ) > 5 ) {
				$problems[] = "{$label}: " . count( $tags ) . ' tags (expected 2-5).';
			}
			if ( ! get_user_meta( (int) $post->post_author, self::FLAG, true ) ) {
				$problems[] = "{$label}: author is not a demo author.";
			}
			if ( strtotime( $post->post_date_gmt . ' UTC' ) > $now || $post->post_modified_gmt < $post->post_date_gmt ) {
				$problems[] = "{$label}: date in the future or modified before published.";
			}
			$style = get_post_meta( $id, '_iso_blog_card_style', true );
			if ( '' !== $style && ! isset( $styles[ $style ] ) ) {
				$problems[] = "{$label}: invalid card style \"{$style}\".";
			}
			$reading = get_post_meta( $id, '_iso_blog_reading_time', true );
			if ( ! is_array( $reading ) || ! isset( $reading['m'], $reading['w'], $reading['t'] ) || (string) get_post_modified_time( 'U', true, $id ) !== (string) $reading['t'] ) {
				$problems[] = "{$label}: reading time missing or stale.";
			}
			$thumb = (int) get_post_thumbnail_id( $id );
			if ( ! $thumb || ! wp_attachment_is_image( $thumb ) ) {
				$problems[] = "{$label}: no featured image.";
			}
			if ( preg_match( '/\{\{[a-z]+\}\}/', $post->post_content ) ) {
				$problems[] = "{$label}: unfilled media placeholder.";
			}
			if ( preg_match_all( '/\[gallery ids="([\d,]+)"/', $post->post_content, $m ) ) {
				foreach ( wp_parse_id_list( implode( ',', $m[1] ) ) as $att ) {
					if ( ! wp_attachment_is_image( $att ) ) {
						$problems[] = "{$label}: gallery image {$att} missing.";
					}
				}
			}
			if ( preg_match_all( '/\b(?:mp4|webm|poster)="([^"]+)"/', $post->post_content, $m ) ) {
				foreach ( $m[1] as $url ) {
					if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
						$problems[] = "{$label}: invalid video URL {$url}.";
					}
				}
			}
			if ( preg_match_all( '/\[download id="(\d+)"/', $post->post_content, $m ) ) {
				foreach ( $m[1] as $att ) {
					if ( 'attachment' !== get_post_type( (int) $att ) ) {
						$problems[] = "{$label}: download file {$att} missing.";
					}
				}
			}
			foreach ( get_comments( [ 'post_id' => $id ] ) as $comment ) {
				if ( $comment->comment_date_gmt < $post->post_date_gmt || strtotime( $comment->comment_date_gmt . ' UTC' ) > $now ) {
					$problems[] = "{$label}: comment {$comment->comment_ID} dated outside the post's lifetime.";
				}
			}
		}

		foreach ( $this->flagged_terms() as $term ) {
			if ( 'category' === $term->taxonomy ) {
				$icon = get_term_meta( $term->term_id, 'iso_blog_icon', true );
				if ( ! isset( iso_blog_category_icon_choices()[ $icon ] ) ) {
					$problems[] = "Category {$term->slug}: missing or invalid icon.";
				}
				if ( '' === $term->description ) {
					$problems[] = "Category {$term->slug}: empty description.";
				}
			}
		}

		$bios = 0;
		foreach ( $this->flagged_users() as $user_id ) {
			$bios += '' !== get_the_author_meta( 'description', $user_id ) ? 1 : 0;
		}
		if ( $bios < 1 ) {
			$problems[] = 'No demo author has a bio.';
		}

		$contact = iso_blog_get_contact_page_id();
		if ( ! $contact || ! get_post_meta( $contact, self::FLAG, true ) ) {
			$problems[] = 'No demo page uses the Contact template.';
		} else {
			if ( ! is_email( get_post_meta( $contact, '_iso_blog_contact_email', true ) ) ) {
				$problems[] = 'Contact page: invalid email.';
			}
			if ( '' === get_post_meta( $contact, '_iso_blog_contact_reply', true ) ) {
				$problems[] = 'Contact page: empty reply time.';
			}
			if ( count( iso_blog_get_contact_topics( $contact ) ) < 2 || '' === get_post_meta( $contact, '_iso_blog_contact_topics', true ) ) {
				$problems[] = 'Contact page: no topics.';
			}
		}

		$locations = get_nav_menu_locations();
		foreach ( [ 'primary', 'footer' ] as $location ) {
			if ( empty( $locations[ $location ] ) || ! wp_get_nav_menu_items( $locations[ $location ] ) ) {
				$problems[] = "Menu location {$location} has no menu.";
			}
		}
		$brand = $this->brand();
		if ( get_option( 'blogname' ) !== $brand['name'] || get_option( 'blogdescription' ) !== $brand['tagline'] ) {
			$problems[] = 'Site title or tagline not set.';
		}
		if ( ! wp_attachment_is_image( (int) get_option( 'site_icon' ) ) ) {
			$problems[] = 'Site icon not set.';
		}
		$sticky = array_intersect( (array) get_option( 'sticky_posts', [] ), $ids );
		if ( count( $sticky ) < 1 || count( $sticky ) > 3 ) {
			$problems[] = 'Expected 1-3 sticky demo posts, found ' . count( $sticky ) . '.';
		}
		if ( $ids ) {
			$table = iso_blog_views_table();
			$rows  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE post_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . ')' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- integer IDs; the theme's own counter table.
			if ( ! $rows ) {
				$problems[] = 'No view counts for demo posts.';
			}
			$trending = get_option( 'iso_blog_trending' );
			if ( ! is_array( $trending ) || empty( $trending['5|30'] ) || ! array_intersect( (array) $trending['5|30'], $ids ) ) {
				$problems[] = 'Trending list does not contain demo posts.';
			}
		}

		if ( $problems ) {
			foreach ( $problems as $problem ) {
				WP_CLI::log( '- ' . $problem );
			}
			WP_CLI::error( count( $problems ) . ' problems found.' );
		}
		WP_CLI::success( sprintf( 'All %d demo posts and the site settings match the data model.', count( $ids ) ) );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Utilities.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Seed the random generator for one item and discard one draw.
	 *
	 * @param string $type  Kind of item.
	 * @param int    $index Item index.
	 */
	private function seed( $type, $index ) {
		mt_srand( crc32( "{$this->opts['seed']}:{$type}:{$index}" ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_seeding_mt_srand -- repeatable output per seed is required.
		mt_rand(); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- discard one draw after seeding.
	}

	/**
	 * Shuffle with the seeded generator (shuffle() does not use mt_srand in every PHP version).
	 *
	 * @param  array $items Items.
	 * @return array        Shuffled items.
	 */
	private function shuffle( array $items ) {
		$items = array_values( $items );
		for ( $i = count( $items ) - 1; $i > 0; $i-- ) {
			$j           = mt_rand( 0, $i ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand -- seeded for repeatable output.
			$tmp         = $items[ $i ];
			$items[ $i ] = $items[ $j ];
			$items[ $j ] = $tmp;
		}
		return $items;
	}

	/**
	 * Run as the first administrator when no user is set.
	 */
	private function switch_to_admin() {
		if ( get_current_user_id() ) {
			return;
		}
		$admins = get_users(
			[
				'role'    => 'administrator',
				'number'  => 1,
				'orderby' => 'ID',
				'fields'  => 'ID',
			]
		);
		if ( ! $admins ) {
			WP_CLI::error( 'No administrator found.' );
		}
		wp_set_current_user( (int) $admins[0] );
	}

	/**
	 * Tick the progress bar once.
	 */
	private function tick() {
		if ( $this->progress ) {
			$this->progress->tick();
		}
	}
}

( new Iso_Blog_Demo_Import( isset( $args ) ? (array) $args : [] ) )->run();
