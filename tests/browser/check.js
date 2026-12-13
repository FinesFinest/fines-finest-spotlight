/**
 * Browser checks for Fines Finest Spotlight on the local test site.
 * Run: node tests/browser/check.js   (needs the PHP server on 127.0.0.1:8080 and the test content)
 */
const { chromium } = require( 'playwright' );
const fs = require( 'fs' );
const { execSync } = require( 'child_process' );

const BASE = process.env.WP_TEST_URL || 'http://127.0.0.1:8080';
const SHOTS = process.env.SHOTS_DIR || '/home/user/wp-test/shots';
const USER = 'admin';
const PASS = 'admin-test-only';
const WIDTHS = [ 360, 390, 768, 1280 ];
const ROOT = process.env.WP_TEST_ROOT || '/home/user/wp-test';

function wp( args ) {
	return execSync( `php ${ ROOT }/wp-cli.phar --allow-root --path=${ ROOT }/wp ${ args }`, { encoding: 'utf8' } ).trim();
}
function day( offset ) {
	return wp( `eval 'echo FFSPOT_Query::add_days( wp_date( "Y-m-d" ), ${ offset } );'` );
}
async function tab( page, key ) {
	await page.click( `.ffspot-tabs [data-ffspot-tab="${ key }"]` );
	await page.waitForSelector( `[data-ffspot-panel="${ key }"]:not([hidden])` );
}
// Reads the plugin's notice from the editor's notice store. The markup of notices changed in WordPress 7.2, the store did not.
async function editorNotice( page, status ) {
	await page.waitForFunction( ( s ) => wp.data.select( 'core/notices' ).getNotices().some( ( n ) => n.status === s && String( n.content ).startsWith( 'Spotlight:' ) ), status, { timeout: 10000 } ).catch( () => {} );
	return page.evaluate( ( s ) => {
		const found = wp.data.select( 'core/notices' ).getNotices().filter( ( n ) => n.status === s && String( n.content ).startsWith( 'Spotlight:' ) ).pop();
		return found ? String( found.content ) : '';
	}, status );
}
async function saveSettings( page ) {
	await Promise.all( [ page.waitForNavigation(), page.click( '#submit' ) ] );
	await page.waitForSelector( '.ffspot-settings.ffspot-js' );
}

let failures = 0;
function check( name, ok, detail ) {
	console.log( ( ok ? '  ok   ' : '  FAIL ' ) + name + ( detail ? ' (' + detail + ')' : '' ) );
	if ( ! ok ) failures++;
}

async function login( page ) {
	await page.goto( BASE + '/wp-login.php' );
	await page.fill( '#user_login', USER );
	await page.fill( '#user_pass', PASS );
	await Promise.all( [ page.waitForNavigation(), page.click( '#wp-submit' ) ] );
	check( 'login', page.url().includes( '/wp-admin' ), page.url() );
}

async function frontend( browser ) {
	console.log( 'Frontend' );
	const pages = {
		'spotlight-1': { cards: 1, section: true, more: true },
		'spotlight-2': { cards: 2, section: true },
		'spotlight-3': { cards: 3, section: true },
		'spotlight-rueckblick': { cards: 2, section: true, anchor: 'spotlight-rueckblick' },
		'spotlight-leer': { cards: 0, section: false },
		'spotlight-kategorie': { cards: 1, section: true, header: false },
		'spotlight-block': { cards: 4, section: true },
	};
	for ( const width of WIDTHS ) {
		const context = await browser.newContext( { viewport: { width, height: 900 }, deviceScaleFactor: 1 } );
		const page = await context.newPage();
		for ( const [ slug, expect ] of Object.entries( pages ) ) {
			await page.goto( BASE + '/' + slug + '/', { waitUntil: 'networkidle' } );
			const data = await page.evaluate( () => ( {
				scrollWidth: document.documentElement.scrollWidth,
				innerWidth: window.innerWidth,
				cards: document.querySelectorAll( '.ffspot-card' ).length,
				sections: document.querySelectorAll( 'section.ffspot' ).length,
				more: document.querySelectorAll( '.ffspot-more a' ).length,
				headers: document.querySelectorAll( '.ffspot-header' ).length,
				ids: Array.from( document.querySelectorAll( 'section.ffspot' ) ).map( ( s ) => s.id ),
				css: Array.from( document.styleSheets ).some( ( s ) => ( s.href || '' ).includes( 'fines-finest-spotlight/assets/css/frontend.css' ) ),
				skin: document.querySelectorAll( '.ffspot--skin' ).length,
				sponsored: document.querySelectorAll( '.ffspot-card a[rel~="sponsored"]' ).length,
				labels: document.querySelectorAll( '.ffspot-label' ).length,
				hints: document.querySelectorAll( '.ffspot-editor-hint' ).length,
				overflowing: Array.from( document.querySelectorAll( '.ffspot *' ) ).filter( ( el ) => el.getBoundingClientRect().right > window.innerWidth + 1 ).length,
			} ) );
			const tag = slug + ' @' + width;
			check( tag + ' no horizontal scroll', data.scrollWidth <= data.innerWidth + 1, data.scrollWidth + ' vs ' + data.innerWidth );
			check( tag + ' nothing overflows', data.overflowing === 0, data.overflowing + ' elements' );
			check( tag + ' cards = ' + expect.cards, data.cards === expect.cards, 'got ' + data.cards );
			check( tag + ' section ' + ( expect.section ? 'present' : 'absent' ), expect.section ? data.sections > 0 : data.sections === 0, 'sections ' + data.sections );
			check( tag + ' stylesheet ' + ( expect.section ? 'loaded' : 'not loaded' ), expect.section ? data.css : ! data.css );
			check( tag + ' no editor hint for visitors', data.hints === 0, 'hints ' + data.hints );
			if ( expect.more ) check( tag + ' archive link shown', data.more === 1, 'links ' + data.more );
			if ( expect.anchor ) check( tag + ' anchor id', data.ids.includes( expect.anchor ), data.ids.join( ',' ) );
			if ( expect.header === false ) check( tag + ' header hidden', data.headers === 0, 'headers ' + data.headers );
			if ( slug === 'spotlight-3' ) {
				check( tag + ' sponsored on partner links only', data.sponsored === 2, 'sponsored ' + data.sponsored );
				check( tag + ' no label without setting', data.labels === 0, 'labels ' + data.labels );
			}
			await page.screenshot( { path: `${ SHOTS }/${ slug }-${ width }.png`, fullPage: true } );
		}
		await context.close();
	}
}

async function saveInEditor( page ) {
	// Save through the editor store, then wait until post and meta boxes are saved.
	await page.evaluate( () => wp.data.dispatch( 'core/editor' ).savePost() );
	await page.waitForFunction( () => {
		const editor = wp.data.select( 'core/editor' );
		const editPost = wp.data.select( 'core/edit-post' );
		return ! editor.isSavingPost() && ! ( editPost && editPost.isSavingMetaBoxes && editPost.isSavingMetaBoxes() );
	}, null, { timeout: 30000 } );
	await page.waitForTimeout( 1500 );
}

async function admin( browser ) {
	console.log( 'Backend' );
	const context = await browser.newContext( { viewport: { width: 1280, height: 900 }, deviceScaleFactor: 1 } );
	const page = await context.newPage();
	await login( page );

	// Welcome notice on the Plugins page.
	await page.goto( BASE + '/wp-admin/plugins.php' );
	check( 'welcome notice shown', await page.locator( '.ffspot-welcome' ).count() === 1 );
	await page.screenshot( { path: `${ SHOTS }/admin-plugins.png`, fullPage: true } );

	// Migration notice and run.
	check( 'migration notice shown', await page.locator( 'text=entries from TL Spotlight' ).count() === 1 );
	await Promise.all( [ page.waitForNavigation(), page.click( 'text=Take over entries' ) ] );
	const result = await page.locator( '.notice-success, .notice-warning' ).filter( { hasText: 'taken over' } ).first().innerText();
	check( 'migration result', result.includes( '2 entries taken over.' ), result.split( '\n' )[ 0 ] );
	check( 'migration notice gone', await page.locator( 'text=Take over entries' ).count() === 0 );
	await page.screenshot( { path: `${ SHOTS }/admin-migration.png`, fullPage: true } );

	// List table.
	await page.goto( BASE + '/wp-admin/edit.php?post_type=ffspot_item' );
	const rows = await page.locator( '#the-list tr' ).count();
	check( 'list shows 9 spotlights (7 + 2 migrated)', rows === 9, 'rows ' + rows );
	check( 'status column', await page.locator( 'th#ffspot_status' ).count() === 1 );
	check( 'category column', await page.locator( 'th#taxonomy-ffspot_category' ).count() === 1 );
	check( 'scheduled shown', await page.locator( '.ffspot-status--scheduled' ).count() === 1 );
	await page.screenshot( { path: `${ SHOTS }/admin-list.png`, fullPage: true } );

	// Welcome dismiss.
	await Promise.all( [ page.waitForNavigation(), page.click( 'text=Got it, do not show again' ) ] );
	check( 'welcome dismissed', await page.locator( '.ffspot-welcome' ).count() === 0 );

	// Settings page: switch to layout only, set a label, save.
	await page.goto( BASE + '/wp-admin/edit.php?post_type=ffspot_item&page=ffspot-settings' );
	check( 'settings page', await page.locator( 'h1:has-text("Spotlight settings")' ).count() === 1 );
	await page.screenshot( { path: `${ SHOTS }/admin-settings.png`, fullPage: true } );
	check( 'settings: five tabs', await page.locator( '.ffspot-tabs .nav-tab' ).count() === 5 );
	check( 'settings: only one panel visible', await page.locator( '.ffspot-panel:visible' ).count() === 1 );
	check( 'settings: three design cards', await page.locator( '.ffspot-choice' ).count() === 3 );
	await page.check( 'input[name="ffspot_settings[design]"][value="layout"]' );
	await tab( page, 'links' );
	check( 'settings: links tab shows its panel', await page.locator( '#ffspot_partner_label' ).isVisible() && ! await page.locator( '.ffspot-choices' ).isVisible() );
	await page.fill( '#ffspot_partner_label', 'Werbung' );
	await page.screenshot( { path: `${ SHOTS }/admin-settings-links.png`, fullPage: true } );
	await saveSettings( page );
	check( 'settings saved', await page.locator( '#setting-error-settings_updated, .notice-success').count() >= 1 );
	check( 'settings: back on the tab that was open', await page.locator( '#ffspot_partner_label' ).isVisible(), page.url() );
	await tab( page, 'design' );
	const design = await page.locator( 'input[name="ffspot_settings[design]"]:checked' ).inputValue();
	check( 'design = layout', design === 'layout', design );
	const front = await context.newPage();
	await front.goto( BASE + '/spotlight-3/', { waitUntil: 'networkidle' } );
	const fdata = await front.evaluate( () => ( {
		skin: document.querySelectorAll( '.ffspot--skin' ).length,
		layout: document.querySelectorAll( '.ffspot--layout' ).length,
		labels: Array.from( document.querySelectorAll( '.ffspot-label' ) ).map( ( l ) => l.textContent ),
		sponsored: document.querySelectorAll( '.ffspot-card a[rel~="sponsored"]' ).length,
	} ) );
	check( 'frontend without skin class', fdata.skin === 0 && fdata.layout === 1, JSON.stringify( fdata ) );
	check( 'label on partner cards only', fdata.labels.length === fdata.sponsored && fdata.labels.length > 0 && fdata.labels[ 0 ] === 'Werbung', JSON.stringify( fdata ) );
	await front.screenshot( { path: `${ SHOTS }/spotlight-3-layout-only-1280.png`, fullPage: true } );
	await page.check( 'input[name="ffspot_settings[design]"][value="none"]' );
	await saveSettings( page );
	await front.goto( BASE + '/spotlight-3/', { waitUntil: 'networkidle' } );
	const nocss = await front.evaluate( () => Array.from( document.styleSheets ).some( ( s ) => ( s.href || '' ).includes( 'frontend.css' ) ) );
	check( 'design none: no stylesheet', ! nocss );
	await page.check( 'input[name="ffspot_settings[design]"][value="plugin"]' );
	await page.fill( '#ffspot_accent', '#a85c6b' );
	await saveSettings( page );
	await front.goto( BASE + '/spotlight-1/', { waitUntil: 'networkidle' } );
	const accent = await front.evaluate( () => getComputedStyle( document.querySelector( '.ffspot' ) ).getPropertyValue( '--ffspot-accent' ).trim() );
	check( 'accent color applied', accent === '#a85c6b', accent );
	await front.screenshot( { path: `${ SHOTS }/spotlight-1-accent-1280.png`, fullPage: true } );

	// Width, side space and buttons from the theme.
	await page.fill( '#ffspot_max_width', '700' );
	await page.fill( '#ffspot_side_padding', '24' );
	await page.check( '#ffspot_button_theme' );
	await saveSettings( page );
	await front.setViewportSize( { width: 1280, height: 900 } );
	await front.goto( BASE + '/spotlight-3/', { waitUntil: 'networkidle' } );
	const box = await front.evaluate( () => {
		const inner = document.querySelector( '.ffspot-inner' );
		const style = getComputedStyle( inner );
		const button = document.querySelector( '.ffspot-cta .ffspot-button' );
		return {
			content: Math.round( inner.clientWidth - parseFloat( style.paddingLeft ) - parseFloat( style.paddingRight ) ),
			pad: style.paddingLeft,
			classes: button.className,
			border: getComputedStyle( button ).borderTopWidth,
			scroll: document.documentElement.scrollWidth <= window.innerWidth + 1,
		};
	} );
	check( 'max width applied', box.content <= 700 && box.content > 0, JSON.stringify( box ) );
	check( 'side space applied', box.pad === '24px', box.pad );
	check( 'theme button: standard class, no plugin look', box.classes.includes( 'wp-element-button' ) && box.classes.includes( 'ffspot-button--theme' ) && box.border !== '2px', JSON.stringify( box ) );
	await front.screenshot( { path: `${ SHOTS }/spotlight-3-width-themebutton-1280.png`, fullPage: true } );
	await front.setViewportSize( { width: 360, height: 800 } );
	await front.goto( BASE + '/spotlight-3/', { waitUntil: 'networkidle' } );
	check( 'side space: no horizontal scroll at 360', await front.evaluate( () => document.documentElement.scrollWidth <= window.innerWidth + 1 ) );
	await front.setViewportSize( { width: 1280, height: 900 } );
	await page.fill( '#ffspot_max_width', '0' );
	await page.fill( '#ffspot_side_padding', '0' );
	await page.uncheck( '#ffspot_button_theme' );
	await saveSettings( page );

	// Shortcode builder.
	await tab( page, 'builder' );
	check( 'builder: save button hidden', ! await page.locator( '#submit' ).isVisible() );
	check( 'builder: plain shortcode by default', ( await page.locator( '[data-ffspot-output]' ).innerText() ) === '[fines_finest_spotlight]' );
	await page.fill( '#ffspot_b_archive_url', '/spotlight-rueckblick/' );
	check( 'builder: archive link for current view', ( await page.locator( '[data-ffspot-output]' ).innerText() ) === '[fines_finest_spotlight archive_url="/spotlight-rueckblick/"]' );
	await page.selectOption( '#ffspot_b_view', 'archive' );
	await page.selectOption( '#ffspot_b_category', 'xaxx' );
	await page.fill( '#ffspot_b_limit', '2' );
	await page.fill( '#ffspot_b_title', 'Was "vorher" [war]' );
	await page.uncheck( '#ffspot_b_header' );
	const built = await page.locator( '[data-ffspot-output]' ).innerText();
	check( 'builder: assembled shortcode', built === '[fines_finest_spotlight view="archive" category="xaxx" limit="2" title="Was vorher war" header="no"]', built );
	check( 'builder: archive link field hidden for archive view', ! await page.locator( '#ffspot_b_archive_url' ).isVisible() );
	await context.grantPermissions( [ 'clipboard-read', 'clipboard-write' ] );
	await page.click( '[data-ffspot-copy]' );
	await page.waitForFunction( () => document.querySelector( '.ffspot-builder-status' ).textContent !== '' );
	const clip = await page.evaluate( () => navigator.clipboard.readText() ).catch( () => '' );
	check( 'builder: copied to the clipboard', clip === built, clip );
	await page.screenshot( { path: `${ SHOTS }/admin-settings-builder.png`, fullPage: true } );
	const shortPage = wp( `post create --post_type=page --post_status=publish --post_title=Baukasten --post_name=baukasten --post_content='${ built }' --porcelain` );
	await front.goto( BASE + '/baukasten/', { waitUntil: 'networkidle' } );
	check( 'builder: shortcode works on a page', await front.locator( '.ffspot--archive .ffspot-card' ).count() >= 1 && await front.locator( '.ffspot-header' ).count() === 0 );
	wp( `post delete ${ shortPage } --force` );
	for ( const width of [ 390, 782 ] ) {
		await page.setViewportSize( { width, height: 900 } );
		const over = await page.evaluate( () => Array.from( document.querySelectorAll( '.ffspot-settings *' ) ).filter( ( el ) => el.offsetParent && el.getBoundingClientRect().right > window.innerWidth + 1 ).length );
		check( 'builder @' + width + ' nothing overflows', over === 0, over + ' elements' );
		await tab( page, 'design' );
		const over2 = await page.evaluate( () => Array.from( document.querySelectorAll( '.ffspot-settings *' ) ).filter( ( el ) => el.offsetParent && el.getBoundingClientRect().right > window.innerWidth + 1 ).length );
		check( 'design tab @' + width + ' nothing overflows', over2 === 0, over2 + ' elements' );
		await page.screenshot( { path: `${ SHOTS }/admin-settings-design-${ width }.png`, fullPage: true } );
		await tab( page, 'builder' );
	}
	await page.setViewportSize( { width: 1280, height: 900 } );
	await front.close();

	// Edit screen (block editor) with meta box, image sideload from the local server.
	const listPage = await page.goto( BASE + '/wp-admin/edit.php?post_type=ffspot_item&s=Herbst-Paket' );
	const editHref = await page.locator( '#the-list .row-title' ).first().getAttribute( 'href' );
	await page.goto( editHref );
	await page.waitForSelector( '.editor-post-publish-button__button, .edit-post-header', { timeout: 30000 } );
	await page.evaluate( () => {
		try { wp.data.dispatch( 'core/preferences' ).set( 'core/edit-post', 'welcomeGuide', false ); } catch ( e ) {}
		try { wp.data.dispatch( 'core/preferences' ).set( 'core', 'welcomeGuide', false ); } catch ( e ) {}
	} );
	await page.waitForSelector( '#ffspot_box', { timeout: 30000 } );
	check( 'meta box present in block editor', await page.locator( '#ffspot_box' ).count() === 1 );
	check( 'status label in meta box', ( await page.locator( '#ffspot_box .ffspot-status' ).innerText() ).includes( 'Review' ) );
	await page.screenshot( { path: `${ SHOTS }/admin-edit.png`, fullPage: true } );
	await page.fill( '#ffspot_image_url', BASE + '/wp-content/uploads/test-sideload.png' );
	await page.fill( '#ffspot_order', '5' );
	const updateEnabled = await page.locator( '.editor-post-publish-button__button' ).isEnabled();
	check( 'Update button usable with meta box changes', updateEnabled === true, 'enabled=' + updateEnabled );
	await saveInEditor( page );
	const notice = await editorNotice( page, 'success' );
	check( 'sideload notice right away in the block editor', notice.includes( 'added to the media library' ), notice );
	await page.screenshot( { path: `${ SHOTS }/admin-edit-notice.png`, fullPage: false } );
	await page.goto( editHref );
	await page.waitForSelector( '#ffspot_box', { timeout: 30000 } );
	check( 'notice not repeated after reload', await page.locator( '.notice' ).filter( { hasText: 'added to the media library' } ).count() === 0 );
	check( 'image field gone after sideload', await page.locator( '#ffspot_image_url' ).count() === 0 );
	check( 'order saved', ( await page.inputValue( '#ffspot_order' ) ) === '5' );
	await page.fill( '#ffspot_from', '2026-12-24' );
	await page.fill( '#ffspot_until', '2026-12-01' );
	await saveInEditor( page );
	const warn = await editorNotice( page, 'warning' );
	check( 'date order warning right away in the block editor', warn.includes( 'end date is before the start date' ), warn );

	// Block in the editor: insert, preview renders, inspector shows our controls.
	await page.goto( BASE + '/wp-admin/post-new.php?post_type=page' );
	await page.waitForSelector( '.editor-post-publish-button__button, .edit-post-header', { timeout: 30000 } );
	await page.evaluate( () => {
		try { wp.data.dispatch( 'core/preferences' ).set( 'core/edit-post', 'welcomeGuide', false ); } catch ( e ) {}
		try { wp.data.dispatch( 'core/preferences' ).set( 'core', 'welcomeGuide', false ); } catch ( e ) {}
	} );
	await page.waitForTimeout( 1000 );
	const registered = await page.evaluate( () => !! wp.blocks.getBlockType( 'fines-finest/spotlight' ) );
	check( 'block registered in editor', registered );
	await page.evaluate( () => {
		const block = wp.blocks.createBlock( 'fines-finest/spotlight', { view: 'current', limit: 2 } );
		wp.data.dispatch( 'core/block-editor' ).insertBlocks( block );
		wp.data.dispatch( 'core/block-editor' ).selectBlock( block.clientId );
	} );
	const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );
	await canvas.locator( '.ffspot-card' ).first().waitFor( { timeout: 30000 } );
	const previewCards = await canvas.locator( '.ffspot-card' ).count();
	check( 'block preview renders 2 cards', previewCards === 2, 'cards ' + previewCards );
	const previewStyled = await canvas.locator( '.ffspot--skin' ).count();
	check( 'block preview styled', previewStyled === 1 );
	await page.evaluate( () => { try { wp.data.dispatch( 'core/edit-post' ).openGeneralSidebar( 'edit-post/block' ); } catch ( e ) {} } );
	await page.waitForTimeout( 500 );
	check( 'inspector shows block controls', await page.locator( 'text=What to show' ).count() >= 1 );
	await page.screenshot( { path: `${ SHOTS }/admin-block-editor.png`, fullPage: false } );
	// Empty state in the editor.
	await page.evaluate( () => {
		const ids = wp.data.select( 'core/block-editor' ).getBlocks().map( ( b ) => b.clientId );
		wp.data.dispatch( 'core/block-editor' ).updateBlockAttributes( ids[ 0 ], { category: 'gibt-es-nicht' } );
	} );
	await canvas.locator( '.ffspot-empty' ).first().waitFor( { timeout: 30000 } );
	check( 'block empty state shown in editor', await canvas.locator( '.ffspot-empty' ).count() === 1 );
	await page.screenshot( { path: `${ SHOTS }/admin-block-editor-empty.png`, fullPage: false } );

	// Hint for logged-in editors where a section is empty.
	const leer = await context.newPage();
	await leer.goto( BASE + '/spotlight-leer/', { waitUntil: 'networkidle' } );
	check( 'editor hint on the empty page when logged in', await leer.locator( '.ffspot-editor-hint' ).count() === 1 && await leer.locator( '.ffspot-editor-hint a' ).count() === 1 );
	await leer.screenshot( { path: `${ SHOTS }/frontend-editor-hint.png`, fullPage: true } );
	await leer.close();

	// Quick form: create, see it on the website, change it.
	const list = BASE + '/wp-admin/edit.php?post_type=ffspot_item';
	const quick = list + '&page=ffspot-quick';
	await page.goto( quick );
	check( 'quick form: page', await page.locator( 'h1:has-text("Quick add")' ).count() === 1 && await page.locator( '#adminmenu a:has-text("Quick add")' ).count() === 1 );
	check( 'quick form: current checked by default', await page.isChecked( 'input[name="ffspot_q_current"]' ) );
	check( 'quick form: media button shown with JavaScript', await page.locator( '[data-ffspot-media-choose]' ).isVisible() );
	await page.screenshot( { path: `${ SHOTS }/admin-quick.png`, fullPage: true } );
	await page.fill( '#ffspot_q_excerpt', 'Bleibt stehen, auch wenn der Titel fehlt.' );
	await page.evaluate( () => document.getElementById( 'ffspot_q_title' ).removeAttribute( 'required' ) );
	await Promise.all( [ page.waitForNavigation(), page.click( 'button[name="ffspot_q_status"][value="publish"]' ) ] );
	check( 'quick form: refuses without a title and keeps the text', await page.locator( '.notice-error' ).filter( { hasText: 'needs a title' } ).count() === 1 && ( await page.inputValue( '#ffspot_q_excerpt' ) ) === 'Bleibt stehen, auch wenn der Titel fehlt.' );
	await page.fill( '#ffspot_q_title', 'Schnell & "einfach" <b>angelegt</b>' );
	await page.fill( '#ffspot_q_excerpt', 'Kurztext aus dem Schnellformular.' );
	await page.fill( '#ffspot_q_content', 'Erster Absatz.\n\nZweiter Absatz.<script>alert(1)</script>' );
	await page.fill( '#ffspot_q_link', 'https://example.com/schnell' );
	await page.fill( '#ffspot_q_button', 'Los' );
	await page.selectOption( '#ffspot_q_category', { label: 'Angebote' } );
	await page.fill( '#ffspot_q_image_url', BASE + '/wp-content/uploads/test-sideload.png' );
	await Promise.all( [ page.waitForNavigation(), page.click( 'button[name="ffspot_q_status"][value="publish"]' ) ] );
	check( 'quick form: saved, back in the list with notices', page.url().includes( 'edit.php' ) && await page.locator( '.notice-success' ).filter( { hasText: 'is saved and in the spotlight' } ).count() === 1 && await page.locator( '.notice-success' ).filter( { hasText: 'added to the media library' } ).count() === 1 );
	const quickId = wp( 'post list --post_type=ffspot_item --orderby=ID --order=DESC --posts_per_page=1 --field=ID' );
	check( 'quick form: title stored without markup', wp( `post get ${ quickId } --field=post_title` ) === 'Schnell & "einfach" angelegt', wp( `post get ${ quickId } --field=post_title` ) );
	check( 'quick form: script removed from the text', ! wp( `post get ${ quickId } --field=post_content` ).includes( '<script' ) );
	check( 'quick form: meta, category and image stored', wp( `post meta get ${ quickId } _ffspot_link` ) === 'https://example.com/schnell' && wp( `post meta get ${ quickId } _ffspot_current` ) === '1' && wp( `post term list ${ quickId } ffspot_category --field=slug` ) === 'angebote' && wp( `post meta get ${ quickId } _thumbnail_id` ) !== '' );
	const quickFront = await context.newPage();
	wp( `post create --post_type=page --post_status=publish --post_title=Schnelltest --post_name=schnelltest --post_content='[fines_finest_spotlight category="angebote" limit="10"]' --porcelain` );
	await quickFront.goto( BASE + '/schnelltest/', { waitUntil: 'networkidle' } );
	const quickCard = quickFront.locator( '.ffspot-card', { hasText: 'Schnell &' } );
	check( 'quick form: card on the website with image, paragraphs and button', await quickCard.count() === 1 && await quickCard.locator( 'img' ).count() === 1 && await quickCard.locator( '.ffspot-content p' ).count() === 2 && ( await quickCard.locator( '.ffspot-button' ).innerText() ) === 'Los' );
	await quickFront.close();
	await page.goto( list + '&s=einfach' );
	await page.hover( '#the-list tr' );
	await Promise.all( [ page.waitForNavigation(), page.click( '#the-list .ffspot_quick a' ) ] );
	check( 'quick form: opens an existing entry with its values', await page.locator( 'h1:has-text("Change spotlight")' ).count() === 1 && ( await page.inputValue( '#ffspot_q_button' ) ) === 'Los' && await page.locator( '.ffspot-quick-preview img' ).count() === 1 && ( await page.inputValue( '#ffspot_q_content' ) ).includes( 'Zweiter Absatz.' ) );
	await page.screenshot( { path: `${ SHOTS }/admin-quick-edit.png`, fullPage: true } );
	await page.uncheck( 'input[name="ffspot_q_current"]' );
	await page.click( '[data-ffspot-media-remove]' );
	await Promise.all( [ page.waitForNavigation(), page.click( 'button[name="ffspot_q_status"][value="publish"]' ) ] );
	check( 'quick form: change saved (review, image removed)', await page.locator( '.notice-success' ).filter( { hasText: 'in the review of earlier spotlights' } ).count() === 1 && wp( `post meta get ${ quickId } _ffspot_current` ) === '0' && wp( `post meta list ${ quickId } --keys=_thumbnail_id --format=count` ) === '0' );
	const blockId = wp( 'post list --post_type=ffspot_item --name=body-define --field=ID' );
	const before = wp( `post get ${ blockId } --field=post_content` );
	await page.goto( quick + '&post=' + blockId );
	check( 'quick form: block text is not offered for editing', await page.locator( '#ffspot_q_content' ).count() === 0 && await page.locator( '.ffspot-quick-note' ).count() === 1 );
	await Promise.all( [ page.waitForNavigation(), page.click( 'button[name="ffspot_q_status"][value="publish"]' ) ] );
	check( 'quick form: block text untouched after saving', wp( `post get ${ blockId } --field=post_content` ) === before );
	const forgedQuick = await page.request.post( BASE + '/wp-admin/admin-post.php', { form: { action: 'ffspot_quick_save', ffspot_q_post: '0', ffspot_q_title: 'Ohne Nonce', ffspot_q_nonce: 'abc' } } );
	check( 'quick form: refused without a valid nonce', forgedQuick.status() === 403 && wp( 'post list --post_type=ffspot_item --s="Ohne Nonce" --format=count' ) === '0', 'status ' + forgedQuick.status() );
	await page.setViewportSize( { width: 390, height: 900 } );
	await page.goto( quick );
	const quickOver = await page.evaluate( () => Array.from( document.querySelectorAll( '.ffspot-quick *' ) ).filter( ( el ) => el.offsetParent && el.getBoundingClientRect().right > window.innerWidth + 1 ).length );
	check( 'quick form @390 nothing overflows', quickOver === 0, quickOver + ' elements' );
	await page.screenshot( { path: `${ SHOTS }/admin-quick-390.png`, fullPage: true } );
	await page.setViewportSize( { width: 1280, height: 900 } );
	wp( `post delete ${ quickId } --force` );

	// Toggle in the list.
	const herbst = wp( 'post list --post_type=ffspot_item --name=herbst-paket --field=ID' );
	wp( `post meta update ${ herbst } _ffspot_from ${ day( -60 ) }` );
	wp( `post meta update ${ herbst } _ffspot_until ${ day( -30 ) }` );
	await page.goto( list );
	const row = ( title ) => page.locator( '#the-list tr' ).filter( { has: page.locator( '.row-title', { hasText: title } ) } );
	check( 'list: ended entry offers "Change the dates"', ( await row( 'Herbst-Paket' ).locator( '.ffspot-toggle' ).innerText() ) === 'Change the dates' );
	check( 'list: current entry is a pill', await row( 'Winterkurs' ).locator( '.ffspot-status--current' ).count() === 1 );
	await Promise.all( [ page.waitForNavigation(), row( 'Winterkurs' ).locator( '.ffspot-toggle' ).click() ] );
	check( 'toggle: notice', await page.locator( '.notice-success' ).filter( { hasText: 'is now in the review' } ).count() === 1 );
	check( 'toggle: now in the review', await row( 'Winterkurs' ).locator( '.ffspot-status--archive' ).count() === 1 );
	await Promise.all( [ page.waitForNavigation(), row( 'Winterkurs' ).locator( '.ffspot-toggle' ).click() ] );
	check( 'toggle: back in the spotlight', await row( 'Winterkurs' ).locator( '.ffspot-status--current' ).count() === 1 && await page.locator( '.notice-success' ).filter( { hasText: 'is now in the spotlight' } ).count() === 1 );
	const toggleUrl = await row( 'Winterkurs' ).locator( '.ffspot-toggle' ).getAttribute( 'href' );
	const forged = await page.goto( toggleUrl.replace( /_wpnonce=[^&]+/, '_wpnonce=abc' ) );
	check( 'toggle: refused without a valid nonce', forged.status() === 403, 'status ' + forged.status() );

	// Reminder before the end.
	const aloe = wp( 'post list --post_type=ffspot_item --name=aloe-vera-gel --field=ID' );
	wp( `post meta update ${ aloe } _ffspot_until ${ day( 3 ) }` );
	await page.goto( list );
	check( 'reminder: info in the list, others stay current', await page.locator( '.ffspot-reminder.notice-info' ).count() === 1 && ( await page.locator( '.ffspot-reminder' ).innerText() ).includes( 'ends in 3 days' ) );
	check( 'reminder: pill says ends in 3 days', ( await row( 'Aloe Vera Gel' ).locator( '.ffspot-status--ending' ).innerText() ).includes( 'ends in 3 days' ) );
	await page.screenshot( { path: `${ SHOTS }/admin-list-reminder.png`, fullPage: true } );
	await page.goto( BASE + '/wp-admin/index.php' );
	check( 'dashboard: no plugin notice, only the widget', await page.locator( '.notice' ).filter( { hasText: 'Spotlight' } ).count() === 0 && await page.locator( '#ffspot_dashboard' ).count() === 1 );
	check( 'dashboard widget: lists the ending entry, no warning while others stay', ( await page.locator( '#ffspot_dashboard' ).innerText() ).includes( 'ends in 3 days' ) && await page.locator( '#ffspot_dashboard .ffspot-widget-warning' ).count() === 0 );
	const others = wp( 'post list --post_type=ffspot_item --post_status=publish --meta_key=_ffspot_current --meta_value=1 --field=ID' ).split( /\s+/ ).filter( ( id ) => id && id !== aloe );
	others.forEach( ( id ) => wp( `post meta update ${ id } _ffspot_current 0` ) );
	await page.goto( BASE + '/wp-admin/index.php' );
	check( 'dashboard widget: warning when nothing stays', ( await page.locator( '#ffspot_dashboard .ffspot-widget-warning' ).innerText() ).includes( 'nothing is current any more' ) );
	check( 'dashboard: still no notice', await page.locator( '.notice' ).filter( { hasText: 'Spotlight' } ).count() === 0 );
	await page.locator( '#ffspot_dashboard' ).screenshot( { path: `${ SHOTS }/admin-dashboard-widget.png` } );
	await page.goto( list );
	check( 'reminder in the list: warning when nothing stays', await page.locator( '.ffspot-reminder.notice-warning' ).count() === 1 );
	await Promise.all( [ page.waitForNavigation(), page.click( '.ffspot-reminder-hide' ) ] );
	check( 'reminder: hidden after "Hide this note"', await page.locator( '.ffspot-reminder' ).count() === 0 );
	wp( `post meta update ${ aloe } _ffspot_until ${ day( 2 ) }` );
	await page.goto( list );
	check( 'reminder: back when the situation changes', await page.locator( '.ffspot-reminder' ).count() === 1 );
	// Notices of the plugin never appear on other admin pages.
	await page.goto( BASE + '/wp-admin/edit.php' );
	check( 'no plugin notice on the posts list', await page.locator( '.notice' ).filter( { hasText: 'Spotlight' } ).count() === 0 );
	others.forEach( ( id ) => wp( `post meta update ${ id } _ffspot_current 1` ) );
	wp( `post meta update ${ aloe } _ffspot_until ${ day( 20 ) }` );

	await context.close();
}

async function german( browser ) {
	console.log( 'German (WPLANG=de_DE, plugin translation only)' );
	const context = await browser.newContext( { viewport: { width: 1280, height: 900 }, deviceScaleFactor: 1 } );
	const page = await context.newPage();
	await login( page );
	await page.goto( BASE + '/wp-admin/edit.php?post_type=ffspot_item&page=ffspot-settings' );
	check( 'settings page in German', await page.locator( 'h1:has-text("Spotlight-Einstellungen")' ).count() === 1 );
	await page.screenshot( { path: `${ SHOTS }/admin-settings-de.png`, fullPage: true } );
	check( 'tabs in German', await page.locator( '.ffspot-tabs .nav-tab:has-text("Shortcode-Baukasten")' ).count() === 1 && await page.locator( '.ffspot-choice-title:has-text("Nur Layout")' ).count() === 1 );
	await tab( page, 'builder' );
	check( 'builder in German', await page.locator( 'text=Dein Shortcode' ).count() === 1 && await page.locator( '[data-ffspot-copy]:has-text("Kopieren")' ).count() === 1 );
	await page.screenshot( { path: `${ SHOTS }/admin-settings-builder-de.png`, fullPage: true } );
	await page.goto( BASE + '/wp-admin/edit.php?post_type=ffspot_item' );
	check( 'quick form in German', await page.locator( '#adminmenu a:has-text("Schnell anlegen")' ).count() === 1 );
	check( 'toggle in German', await page.locator( '.ffspot-toggle:has-text("In den Rückblick verschieben")' ).count() >= 1 );
	check( 'list in German', await page.locator( 'th#ffspot_status:has-text("Status")' ).count() === 1 && await page.locator( 'th#ffspot_period:has-text("Zeitraum")' ).count() === 1 );
	await page.goto( BASE + '/wp-admin/post-new.php?post_type=page' );
	await page.waitForSelector( '.editor-post-publish-button__button, .edit-post-header', { timeout: 30000 } );
	await page.evaluate( () => {
		try { wp.data.dispatch( 'core/preferences' ).set( 'core/edit-post', 'welcomeGuide', false ); } catch ( e ) {}
		try { wp.data.dispatch( 'core/preferences' ).set( 'core', 'welcomeGuide', false ); } catch ( e ) {}
	} );
	await page.waitForTimeout( 1000 );
	await page.evaluate( () => {
		const block = wp.blocks.createBlock( 'fines-finest/spotlight', { view: 'current' } );
		wp.data.dispatch( 'core/block-editor' ).insertBlocks( block );
		wp.data.dispatch( 'core/block-editor' ).selectBlock( block.clientId );
		try { wp.data.dispatch( 'core/edit-post' ).openGeneralSidebar( 'edit-post/block' ); } catch ( e ) {}
	} );
	await page.waitForTimeout( 1500 );
	check( 'block inspector in German', await page.locator( 'text=Was gezeigt wird' ).count() >= 1 );
	const frontPage = await context.newPage();
	await frontPage.goto( BASE + '/spotlight-3/', { waitUntil: 'networkidle' } );
	const title = await frontPage.locator( '.ffspot-date' ).first().innerText();
	check( 'frontend date text in German', title.startsWith( 'Im Spotlight seit' ), title );
	await frontPage.screenshot( { path: `${ SHOTS }/spotlight-3-de-1280.png`, fullPage: true } );
	await context.close();
}

async function classic( browser ) {
	console.log( 'Classic editor (block editor disabled for spotlights by a test mu-plugin)' );
	const context = await browser.newContext( { viewport: { width: 1280, height: 900 }, deviceScaleFactor: 1 } );
	const page = await context.newPage();
	await login( page );
	await page.goto( BASE + '/wp-admin/edit.php?post_type=ffspot_item&s=Sommer-Spray' );
	const editHref = await page.locator( '#the-list .row-title' ).first().getAttribute( 'href' );
	await page.goto( editHref );
	check( 'classic edit screen', await page.locator( '#post-body' ).count() === 1 && await page.locator( 'iframe[name="editor-canvas"]' ).count() === 0 );
	check( 'meta box present', await page.locator( '#ffspot_box' ).count() === 1 );
	await page.check( 'input[name="ffspot_current"]' );
	await page.fill( '#ffspot_from', '2026-12-24' );
	await page.fill( '#ffspot_until', '2026-12-01' );
	await page.fill( '#ffspot_order', '7' );
	await Promise.all( [ page.waitForNavigation(), page.click( '#publish' ) ] );
	const warn = await page.locator( '.notice-warning' ).filter( { hasText: 'Spotlight:' } ).first().innerText().catch( () => '' );
	check( 'date order warning right after saving', warn.includes( 'end date is before the start date' ), warn );
	check( 'order saved', ( await page.inputValue( '#ffspot_order' ) ) === '7' );
	check( 'from saved', ( await page.inputValue( '#ffspot_from' ) ) === '2026-12-24' );
	check( 'status shows scheduled', ( await page.locator( '#ffspot_box .ffspot-status' ).innerText() ).includes( 'Scheduled' ) );
	await page.screenshot( { path: `${ SHOTS }/admin-edit-classic.png`, fullPage: true } );
	await context.close();
}

( async () => {
	const mode = process.argv[ 2 ] || 'all';
	const browser = await chromium.launch();
	try {
		if ( mode === 'all' || mode === 'frontend' ) await frontend( browser );
		if ( mode === 'all' || mode === 'admin' ) await admin( browser );
		if ( mode === 'german' ) await german( browser );
		if ( mode === 'classic' ) await classic( browser );
	} catch ( e ) {
		failures++;
		console.log( '  FAIL exception: ' + e.message );
	}
	await browser.close();
	console.log( failures === 0 ? '\nAll checks passed' : `\n${ failures } check(s) failed` );
	process.exit( failures === 0 ? 0 : 1 );
} )();
