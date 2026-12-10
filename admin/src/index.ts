import './index.scss';

const root = document.getElementById( 'rubymaco-admin-root' );
const form = root?.querySelector( 'form' );
const tabList = root?.querySelector( '.nav-tab-wrapper' );

if ( form && tabList ) {
	const tabs = Array.from(
		tabList.querySelectorAll< HTMLAnchorElement >( '.nav-tab' )
	);
	const panels = form.querySelectorAll< HTMLElement >(
		'.rubymaco-settings-panel'
	);

	const tabParam = 'rubymaco-tab';
	const tabUrl = ( url: URL, tab: HTMLAnchorElement ) => {
		// タブの選択でブラウザーがパネルまでスクロールしないようにする。
		url.searchParams.set( tabParam, tab.hash.slice( 1 ) );
		return url.pathname + url.search;
	};

	tabList.setAttribute( 'role', 'tablist' );
	const selectPanel = () => {
		const fromQuery = new URLSearchParams( window.location.search ).get(
			tabParam
		);
		const target = window.location.hash || '#' + ( fromQuery ?? '' );
		const active = tabs.find( ( tab ) => tab.hash === target ) ?? tabs[ 0 ];

		tabs.forEach( ( tab ) => {
			const selected = tab === active;
			tab.classList.toggle( 'nav-tab-active', selected );
			tab.setAttribute( 'aria-selected', String( selected ) );
			tab.tabIndex = selected ? 0 : -1;
		} );
		panels.forEach( ( panel ) => {
			panel.hidden = '#' + panel.id !== active.hash;
		} );
	};

	tabs.forEach( ( tab, index ) => {
		tab.id = tab.hash.slice( 1 ) + '-tab';
		tab.setAttribute( 'role', 'tab' );
		tab.setAttribute( 'aria-controls', tab.hash.slice( 1 ) );
		const panel = document.getElementById( tab.hash.slice( 1 ) );
		panel?.setAttribute( 'role', 'tabpanel' );
		panel?.setAttribute( 'aria-labelledby', tab.id );
		tab.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			window.history.replaceState(
				null,
				'',
				tabUrl( new URL( window.location.href ), tab )
			);
			selectPanel();
		} );
		tab.addEventListener( 'keydown', ( event ) => {
			const left = document.dir === 'rtl' ? 1 : -1;
			const offsets: Record< string, number > = {
				ArrowLeft: left,
				ArrowRight: -left,
				Home: -index,
				End: tabs.length - 1 - index,
			};
			if ( event.key === ' ' ) {
				event.preventDefault();
				tab.click();
			} else if ( Object.hasOwn( offsets, event.key ) ) {
				event.preventDefault();
				tabs[
					( index + offsets[ event.key ] + tabs.length ) % tabs.length
				].focus();
			}
		} );
	} );

	const custom = form.querySelector< HTMLInputElement >(
		'[data-bouten-custom]'
	);
	const previews = form.querySelectorAll< HTMLElement >(
		'[data-bouten-style][data-bouten-method]'
	);
	const feedback = form.querySelector< HTMLElement >(
		'[data-save-feedback]'
	);
	const saveHint = feedback?.textContent ?? '';
	const snapshot = () => {
		const fields = new FormData( form );
		fields.delete( '_wp_http_referer' );
		return JSON.stringify( Array.from( fields ) );
	};
	const saved = snapshot();

	const refresh = () => {
		const style = form.querySelector< HTMLInputElement >(
			'[data-bouten-style-choice]:checked'
		)?.value;
		const method = custom?.checked
			? custom.value
			: custom?.dataset.defaultMethod;

		previews.forEach( ( preview ) => {
			preview.hidden =
				preview.dataset.boutenStyle !== style ||
				preview.dataset.boutenMethod !== method;
		} );
		if ( feedback ) {
			feedback.textContent =
				snapshot() === saved
					? saveHint
					: feedback.dataset.unsaved ?? '';
		}
	};

	let submitting = false;
	form.addEventListener( 'submit', ( event ) => {
		if ( submitting ) {
			event.preventDefault();
			return;
		}
		submitting = true;

		// options.php はこの参照元に保存結果を付けてリダイレクトする。
		const referer = form.querySelector< HTMLInputElement >(
			'[name="_wp_http_referer"]'
		);
		const active = tabs.find(
			( tab ) => tab.getAttribute( 'aria-selected' ) === 'true'
		);
		if ( referer && active ) {
			const returnUrl = new URL( referer.value, window.location.href );
			referer.value = tabUrl( returnUrl, active );
		}
	} );

	selectPanel();
	refresh();
	window.addEventListener( 'hashchange', selectPanel );
	window.addEventListener( 'pageshow', () => {
		submitting = false;
		refresh();
	} );
	form.addEventListener( 'change', refresh );
}
