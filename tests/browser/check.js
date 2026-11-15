/**
 * Browser checks for Fines Finest Spotlight on the local test site.
 * Run: node tests/browser/check.js   (needs the PHP server on 127.0.0.1:8080 and the test content)
 */
const { chromium } = require( 'playwright' );
const fs = require( 'fs' );

const BASE = process.env.WP_TEST_URL || 'http://127.0.0.1:8080';
const SHOTS = process.env.SHOTS_DIR || '/home/user/wp-test/shots';
const USER = 'admin';
const PASS = 'admin-test-only';
const WIDTHS = [ 360, 390, 768, 1280 ];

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
				overflowing: Array.from( document.querySelectorAll( '.ffspot *' ) ).filter( ( el ) => el.getBoundingClientRect().right > window.innerWidth + 1 ).length,
			} ) );
			const tag = slug + ' @' + width;
			check( tag + ' no horizontal scroll', data.scrollWidth <= data.innerWidth + 1, data.scrollWidth + ' vs ' + data.innerWidth );
			check( tag + ' nothing overflows', data.overflowing === 0, data.overflowing + ' elements' );
			check( tag + ' cards = ' + expect.cards, data.cards === expect.cards, 'got ' + data.cards );
			check( tag + ' section ' + ( expect.section ? 'present' : 'absent' ), expect.section ? data.sections > 0 : data.sections === 0, 'sections ' + data.sections );
			check( tag + ' stylesheet ' + ( expect.section ? 'loaded' : 'not loaded' ), expect.section ? data.css : ! data.css );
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
	await page.selectOption( '#ffspot_design', 'layout' );
	await page.fill( '#ffspot_partner_label', 'Werbung' );
	await Promise.all( [ page.waitForNavigation(), page.click( '#submit' ) ] );
	check( 'settings saved', await page.locator( '#setting-error-settings_updated, .notice-success').count() >= 1 );
	const design = await page.inputValue( '#ffspot_design' );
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
	await page.selectOption( '#ffspot_design', 'none' );
	await Promise.all( [ page.waitForNavigation(), page.click( '#submit' ) ] );
	await front.goto( BASE + '/spotlight-3/', { waitUntil: 'networkidle' } );
	const nocss = await front.evaluate( () => Array.from( document.styleSheets ).some( ( s ) => ( s.href || '' ).includes( 'frontend.css' ) ) );
	check( 'design none: no stylesheet', ! nocss );
	await page.selectOption( '#ffspot_design', 'plugin' );
	await page.fill( '#ffspot_accent', '#a85c6b' );
	await Promise.all( [ page.waitForNavigation(), page.click( '#submit' ) ] );
	await front.goto( BASE + '/spotlight-1/', { waitUntil: 'networkidle' } );
	const accent = await front.evaluate( () => getComputedStyle( document.querySelector( '.ffspot' ) ).getPropertyValue( '--ffspot-accent' ).trim() );
	check( 'accent color applied', accent === '#a85c6b', accent );
	await front.screenshot( { path: `${ SHOTS }/spotlight-1-accent-1280.png`, fullPage: true } );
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
	await page.goto( editHref );
	await page.waitForSelector( '#ffspot_box', { timeout: 30000 } );
	const notice = await page.locator( '.notice' ).filter( { hasText: 'Spotlight:' } ).first().innerText().catch( () => '' );
	check( 'sideload notice', notice.includes( 'added to the media library' ), notice );
	check( 'image field gone after sideload', await page.locator( '#ffspot_image_url' ).count() === 0 );
	check( 'order saved', ( await page.inputValue( '#ffspot_order' ) ) === '5' );
	await page.fill( '#ffspot_from', '2026-12-24' );
	await page.fill( '#ffspot_until', '2026-12-01' );
	await saveInEditor( page );
	await page.goto( editHref );
	await page.waitForSelector( '#ffspot_box', { timeout: 30000 } );
	const warn = await page.locator( '.notice-warning' ).filter( { hasText: 'Spotlight:' } ).first().innerText().catch( () => '' );
	check( 'date order warning', warn.includes( 'end date is before the start date' ), warn );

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
	await page.goto( BASE + '/wp-admin/edit.php?post_type=ffspot_item' );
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
