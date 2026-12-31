import './admin-settings-page.css';

const root = document.getElementById( 'rubymaco-admin-settings-page' );
const form = root?.querySelector( 'form' );

if ( form ) {
	let submitting = false;
	form.addEventListener( 'submit', ( event ) => {
		if ( submitting ) {
			event.preventDefault();
			return;
		}
		submitting = true;
	} );

	window.addEventListener( 'pageshow', () => {
		submitting = false;
	} );
}
