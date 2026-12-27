/**
 * The header (inc/header.php, patterns/header-actions.php).
 *
 * The Menu button is a disclosure that shows and hides the main navigation on phones and tablets. Enter and Space
 * work because it is a button; Escape closes the open menu and puts focus back on the button.
 *
 * The Search button with nothing typed takes the visitor to the search field (at desktop width the field opens under
 * the bar when it has focus) instead of sending an empty search.
 */
( function () {
	const toggle = document.querySelector( '.site-menu-toggle' );
	const bar = toggle ? toggle.closest( '.site-header__bar' ) : null;
	if ( bar ) {
		const isOpen = () => 'true' === toggle.getAttribute( 'aria-expanded' );
		const setOpen = ( open ) => {
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			bar.classList.toggle( 'is-menu-open', open );
		};

		bar.classList.add( 'has-menu-toggle' );
		toggle.hidden = false;

		toggle.addEventListener( 'click', () => setOpen( ! isOpen() ) );
		document.addEventListener( 'keydown', ( event ) => {
			if ( 'Escape' !== event.key || ! isOpen() ) {
				return;
			}
			setOpen( false );
			toggle.focus();
		} );
	}

	const search = document.querySelector( '.site-header__search' );
	const field = search
		? search.querySelector( '.wp-block-search__input' )
		: null;
	const submit = search
		? search.querySelector( '.wp-block-search__button' )
		: null;
	if ( field && submit ) {
		submit.addEventListener( 'click', ( event ) => {
			if ( '' !== field.value.trim() ) {
				return;
			}
			event.preventDefault();
			field.focus();
		} );
	}
} )();
