/**
 * Screenshots for wordpress.org and the README.
 *
 * The numbers match the `== Screenshots ==` section in `readme.txt`. The raw
 * screenshots go to `build/screenshots`, `frame.js` frames them into
 * `.wordpress-org`. The demo data and the fictitious FreeScout API come from
 * `seed.php`.
 */
const path = require( 'path' );
const { test } = require( '@wordpress/e2e-test-utils-playwright' );
const {
	isolatePlugin,
	restorePlugins,
	setUserLocale,
	seed,
	seedState,
	visitAdminPage,
	hideNotices,
	settle,
} = require( './wp' );

const root = path.join( __dirname, '../..' );

const screenshotPath = ( number ) =>
	path.join( root, 'build/screenshots', `screenshot-${ number }.png` );

test.describe( 'Screenshots', () => {
	let state = {};

	let pluginChanges = null;

	test.beforeAll( async ( { requestUtils, baseURL } ) => {
		/*
		 * `wp-env` of this project and the site of `WP_BASE_URL` must be
		 * the same site, before anything is changed.
		 */
		const { home } = seedState();

		if ( new URL( home ).origin !== new URL( baseURL ).origin ) {
			throw new Error(
				`\`wp-env\` runs on ${ home }, but \`WP_BASE_URL\` is ${ baseURL }. Run \`WP_BASE_URL=${ home } npm run screenshots\`.`
			);
		}

		pluginChanges = await isolatePlugin( requestUtils );

		seed( 'seed' );

		state = seedState();

		// Screenshots in English, `.wp-env.json` sets the site to Dutch.
		await setUserLocale( requestUtils, 'en_US' );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		seed( 'clean' );

		if ( null !== pluginChanges ) {
			await restorePlugins( requestUtils, pluginChanges );
		}

		// Back to the site language.
		await setUserLocale( requestUtils, '' );
	} );

	test( '1. Entry with link to the FreeScout conversation', async ( {
		page,
		baseURL,
	} ) => {
		// Higher than the other screenshots, down to the FreeScout meta box.
		await page.setViewportSize( { width: 1280, height: 1000 } );

		await visitAdminPage(
			page,
			baseURL,
			`page=gf_entries&view=entry&id=${ state.form_id }&lid=${ state.entry_id }`
		);
		await hideNotices( page );

		// The FreeScout meta box below the entry box, as if dragged there.
		await page.evaluate( () => {
			const box = document.getElementById( 'solvebeam_freescout' );

			box.parentElement.firstElementChild.after( box );
		} );

		await settle( page );

		await page.screenshot( { path: screenshotPath( 1 ) } );
	} );

	test( '2. Feed settings', async ( { page, baseURL } ) => {
		await visitAdminPage(
			page,
			baseURL,
			`page=gf_edit_forms&view=settings&subview=solvebeam-freescout-add-on-for-gravity-forms&id=${ state.form_id }&fid=${ state.feed_id }`
		);
		await hideNotices( page );
		await settle( page );

		await page.screenshot( { path: screenshotPath( 2 ) } );
	} );

	test( '3. Customer fields and message', async ( { page, baseURL } ) => {
		await visitAdminPage(
			page,
			baseURL,
			`page=gf_edit_forms&view=settings&subview=solvebeam-freescout-add-on-for-gravity-forms&id=${ state.form_id }&fid=${ state.feed_id }`
		);
		await hideNotices( page );

		// Down to the customer fields, with some space above the section.
		await page
			.getByText( 'Customer', { exact: true } )
			.first()
			.evaluate( ( element ) =>
				window.scrollBy( 0, element.getBoundingClientRect().top - 120 )
			);

		await settle( page );

		await page.screenshot( { path: screenshotPath( 3 ) } );
	} );

	test( '4. Entries with the FreeScout conversation column', async ( {
		page,
		baseURL,
	} ) => {
		await visitAdminPage(
			page,
			baseURL,
			`page=gf_entries&id=${ state.form_id }`
		);
		await hideNotices( page );
		await settle( page );

		await page.screenshot( { path: screenshotPath( 4 ) } );
	} );

	test( '5. Plugin settings', async ( { page, baseURL } ) => {
		await visitAdminPage(
			page,
			baseURL,
			'page=gf_settings&subview=solvebeam-freescout-add-on-for-gravity-forms'
		);
		await hideNotices( page );
		await settle( page );

		await page.screenshot( { path: screenshotPath( 5 ) } );
	} );
} );
