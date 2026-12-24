/* global jQuery, geoblock_admin */
( function ( $ ) {
	'use strict';

	// ── Cached elements ───────────────────────────────────────────────────────
	var $saveBtn   = $( '#gg-save-btn' );
	var $resetBtn  = $( '#gg-reset-btn' );
	var $toast     = $( '#gg-toast' );
	var $form      = $( '#gg-settings-form' );
	var toastTimer = null;
	var $breadcrumbCurrent = $( '#gg-breadcrumb-current' );
	var $footerBar = $( '#gg-footer-bar' );

	function updateTabUi( target, label ) {
		if ( $breadcrumbCurrent.length ) {
			$breadcrumbCurrent.text( label || '' );
		}
		if ( $footerBar.length ) {
			var visible = ( $footerBar.data( 'tab-visible' ) || '' ).toString().split( ',' );
			var show = visible.indexOf( target ) !== -1;
			$footerBar.toggle( show );
		}
	}

	function initCommonSettingsAccordion() {
		$( '.gg-tab-panel[data-panel="general"] .gg-card, .gg-tab-panel[data-panel="advanced"] .gg-card' ).each( function ( cardIndex ) {
			var $card = $( this );
			if ( $card.data( 'ggAccordionInit' ) ) {
				return;
			}

			var $header = $card.find( '.gg-card-header' ).first();
			if ( ! $header.length ) {
				return;
			}

			$card.data( 'ggAccordionInit', true ).addClass( 'gg-card-accordion-enabled' );

			var $actions = $header.find( '.gg-card-header-actions' ).first();
			if ( ! $actions.length ) {
				$actions = $( '<div class="gg-card-header-actions"></div>' ).appendTo( $header );
			}

			var $toggle = $actions.find( '[data-card-accordion-toggle]' ).first();
			if ( ! $toggle.length ) {
				$toggle = $( '<button type="button" class="gg-card-accordion-toggle" data-card-accordion-toggle aria-expanded="true"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>' );
				$actions.append( $toggle );
			}

			var $content = $card.find( '.gg-card-accordion-content' ).first();
			if ( ! $content.length ) {
				$content = $( '<div class="gg-card-accordion-content"></div>' );
				$header.nextAll().appendTo( $content );
				$header.after( $content );
			}

			var panelName = $card.closest( '.gg-tab-panel' ).data( 'panel' ) || 'panel';
			var storageKey = 'geoblock_free_card_collapsed_' + panelName + '_' + cardIndex;

			function setCollapsed( collapsed, skipAnimation ) {
				$card.toggleClass( 'is-collapsed', !! collapsed );
				$toggle.attr( 'aria-expanded', collapsed ? 'false' : 'true' );

				if ( skipAnimation ) {
					$content.toggle( ! collapsed );
					return;
				}
				if ( collapsed ) {
					$content.stop( true, true ).slideUp( 160 );
				} else {
					$content.stop( true, true ).slideDown( 180 );
				}
			}

			var isCollapsed = false;
			try {
				isCollapsed = window.localStorage.getItem( storageKey ) === '1';
			} catch ( e ) {
				isCollapsed = false;
			}
			setCollapsed( isCollapsed, true );

			function toggleAccordion() {
				var collapsed = ! $card.hasClass( 'is-collapsed' );
				setCollapsed( collapsed, false );
				try {
					window.localStorage.setItem( storageKey, collapsed ? '1' : '0' );
				} catch ( e ) {
					/* no-op */
				}
			}

			$header.on( 'click', function () {
				toggleAccordion();
			} );
			$toggle.on( 'click', function ( e ) {
				e.preventDefault();
				e.stopPropagation();
				toggleAccordion();
			} );
		} );
	}

	// ── Tab switching ─────────────────────────────────────────────────────────
	$( '.gg-tab-btn' ).on( 'click', function () {
		var target = $( this ).data( 'tab' );
		var label  = $( this ).data( 'breadcrumb' ) || $( this ).text().trim();

		$( '.gg-tab-btn' ).removeClass( 'gg-tab-active' ).attr( 'aria-selected', 'false' );
		$( this ).addClass( 'gg-tab-active' ).attr( 'aria-selected', 'true' );

		$( '.gg-tab-panel' ).removeClass( 'gg-tab-panel-active' );
		$( '[data-panel="' + target + '"]' ).addClass( 'gg-tab-panel-active' );
		updateTabUi( target, label );
	} );

	// Links elsewhere on the page that open a tab.
	$( '[data-goto-tab]' ).on( 'click', function ( event ) {
		event.preventDefault();
		$( '.gg-tab-btn[data-tab="' + $( this ).data( 'goto-tab' ) + '"]' ).trigger( 'click' ).trigger( 'focus' );
		$( '#gg-help-dropdown' ).attr( 'hidden', '' );
		$( '#gg-help-btn' ).removeClass( 'is-open' ).attr( 'aria-expanded', 'false' );
	} );

	var $activeTab = $( '.gg-tab-btn.gg-tab-active' );
	if ( $activeTab.length ) {
		updateTabUi( $activeTab.data( 'tab' ), $activeTab.data( 'breadcrumb' ) || $activeTab.text().trim() );
	}
	initCommonSettingsAccordion();

	// ── Radio card selection ──────────────────────────────────────────────────
	$( '.gg-radio-card' ).on( 'click', function () {
		var $card = $( this );
		var mode  = $card.find( '.gg-radio-input' ).val();

		$( '.gg-radio-card' ).removeClass( 'gg-selected' );
		$card.addClass( 'gg-selected' );

		if ( mode === 'hide' || mode === 'catalog_only' ) {
			$( '#gg-row-message' ).addClass( 'gg-hidden' );
			$( '#gg-row-message-pos' ).addClass( 'gg-hidden' );
		} else {
			$( '#gg-row-message' ).removeClass( 'gg-hidden' );
			$( '#gg-row-message-pos' ).removeClass( 'gg-hidden' );
		}

		// Show redirect sub-option only under Hide mode
		if ( mode === 'hide' ) {
			$( '#gg-sub-redirect' ).removeClass( 'gg-hidden' );
		} else {
			$( '#gg-sub-redirect' ).addClass( 'gg-hidden' );
		}

		// Show catalog purchasable sub-option only under catalog_only mode
		if ( mode === 'catalog_only' ) {
			$( '#gg-sub-catalog' ).removeClass( 'gg-hidden' );
		} else {
			$( '#gg-sub-catalog' ).addClass( 'gg-hidden' );
		}
	} );

	// ── AJAX Save ─────────────────────────────────────────────────────────────
	$saveBtn.on( 'click', function () {
		var settings = collectFormData();
		var needsRedirectUrl = ( settings.restriction_mode === 'hide' && settings.redirect_enabled === 'yes' );
		var redirectUrl = ( settings.redirect_url || '' ).trim();
		if ( needsRedirectUrl && ! redirectUrl ) {
			showToast( geoblock_admin.i18n.redirect_url_required, 'error' );
			$( '#gg-sub-url-field' ).removeClass( 'gg-hidden' );
			$( '#geoblock_redirect_url' ).trigger( 'focus' );
			return;
		}
		setBusy( true );
		showToast( '', 'saving' );

		$.ajax( {
			url:    geoblock_admin.ajax_url,
			method: 'POST',
			data: {
				action:   'geoblock_save_settings',
				nonce:    geoblock_admin.save_nonce,
				settings: settings,
			},
		} )
		.done( function ( response ) {
			if ( response.success ) {
				showToast( geoblock_admin.i18n.saved, 'success' );
			} else {
				var msg = ( response.data && response.data.message ) ? response.data.message : geoblock_admin.i18n.save_error;
				showToast( msg, 'error' );
			}
		} )
		.fail( function () {
			showToast( geoblock_admin.i18n.save_error, 'error' );
		} )
		.always( function () {
			setBusy( false );
		} );
	} );

	// ── AJAX Reset ────────────────────────────────────────────────────────────
	$resetBtn.on( 'click', function () {
		if ( ! window.confirm( geoblock_admin.i18n.reset_confirm ) ) {
			return;
		}

		setBusy( true );
		showToast( '', 'saving' );

		$.ajax( {
			url:    geoblock_admin.ajax_url,
			method: 'POST',
			data: {
				action: 'geoblock_reset_settings',
				nonce:  geoblock_admin.reset_nonce,
			},
		} )
		.done( function ( response ) {
			if ( response.success ) {
				applySettingsToForm( response.data.settings );
				showToast( '&#8635; ' + geoblock_admin.i18n.reset_done, 'reset' );
			} else {
				showToast( geoblock_admin.i18n.reset_error, 'error' );
			}
		} )
		.fail( function () {
			showToast( geoblock_admin.i18n.reset_error, 'error' );
		} )
		.always( function () {
			setBusy( false );
		} );
	} );

	// ── Collect form values ───────────────────────────────────────────────────
	function collectFormData() {
		var data = {};
		var arr  = $form.serializeArray();

		$.each( arr, function ( i, field ) {
			var match = field.name.match( /geoblock_settings\[(\w+)\]/ );
			if ( match ) {
				data[ match[1] ] = field.value;
			}
		} );

		// Unchecked checkboxes are not included in serializeArray — add 'no' fallbacks.
		if ( ! data.debug_mode )            { data.debug_mode            = 'no'; }
		if ( ! data.force_geolocation )     { data.force_geolocation     = 'no'; }
		if ( ! data.redirect_enabled )      { data.redirect_enabled      = 'no'; }
		if ( ! data.catalog_purchasable )   { data.catalog_purchasable   = 'no'; }
		if ( ! data.bypass_admins )         { data.bypass_admins         = 'no'; }
		if ( ! data.exempt_bots )           { data.exempt_bots           = 'no'; }

		return data;
	}

	// ── Apply settings back to form after reset ───────────────────────────────
	function applySettingsToForm( settings ) {
		if ( ! settings ) { return; }

		if ( settings.restriction_mode ) {
			$( '.gg-radio-card' ).removeClass( 'gg-selected' );
			$( '.gg-radio-input[value="' + settings.restriction_mode + '"]' )
				.closest( '.gg-radio-card' )
				.addClass( 'gg-selected' )
				.find( '.gg-radio-input' )
				.prop( 'checked', true );

			var isHideMode = ( settings.restriction_mode === 'hide' );
			var isHideOrCatalog = ( settings.restriction_mode === 'hide' || settings.restriction_mode === 'catalog_only' );

			// Show/hide message + message position rows.
			if ( isHideOrCatalog ) {
				$( '#gg-row-message' ).addClass( 'gg-hidden' );
				$( '#gg-row-message-pos' ).addClass( 'gg-hidden' );
			} else {
				$( '#gg-row-message' ).removeClass( 'gg-hidden' );
				$( '#gg-row-message-pos' ).removeClass( 'gg-hidden' );
			}

			// Show/hide redirect sub-option.
			if ( isHideMode ) {
				$( '#gg-sub-redirect' ).removeClass( 'gg-hidden' );
			} else {
				$( '#gg-sub-redirect' ).addClass( 'gg-hidden' );
			}
		}

		if ( typeof settings.custom_message !== 'undefined' ) {
			$( '#geoblock_custom_message' ).val( settings.custom_message );
		}

		if ( typeof settings.redirect_url !== 'undefined' ) {
			$( '#geoblock_redirect_url' ).val( settings.redirect_url );
			var hasRedirect = ( settings.redirect_url && settings.redirect_url.length > 0 );
			$( '#gg-redirect-toggle' ).prop( 'checked', hasRedirect );
			if ( hasRedirect ) {
				$( '#gg-sub-url-field' ).removeClass( 'gg-hidden' );
			} else {
				$( '#gg-sub-url-field' ).addClass( 'gg-hidden' );
			}
		}

		if ( settings.message_position ) {
			$( '.gg-position-card' ).removeClass( 'gg-pos-selected' );
			$( 'input[name="geoblock_settings[message_position]"][value="' + settings.message_position + '"]' )
				.closest( '.gg-position-card' ).addClass( 'gg-pos-selected' );
		}

		var forceGeoOn = ( settings.force_geolocation === 'yes' );
		$( '#gg-force-geo-toggle' ).prop( 'checked', forceGeoOn );

		var debugOn = ( settings.debug_mode === 'yes' );
		$( '#gg-debug-toggle' ).prop( 'checked', debugOn );

		$( '#gg-bypass-admins-toggle' ).prop( 'checked', settings.bypass_admins === 'yes' );
		$( '#gg-exempt-bots-toggle' ).prop( 'checked', settings.exempt_bots === 'yes' );

		// Show/hide catalog sub-option on reset
		if ( settings.restriction_mode === 'catalog_only' ) {
			$( '#gg-sub-catalog' ).removeClass( 'gg-hidden' );
		} else {
			$( '#gg-sub-catalog' ).addClass( 'gg-hidden' );
		}
		var catalogPurchasableOn = ( settings.catalog_purchasable === 'yes' );
		$( '#gg-catalog-purchasable-toggle' ).prop( 'checked', catalogPurchasableOn );
	}

	// ── Busy state ────────────────────────────────────────────────────────────
	function setBusy( busy ) {
		$saveBtn.prop( 'disabled', busy );
		$resetBtn.prop( 'disabled', busy );

		if ( busy ) {
			$saveBtn.find( '.gg-btn-icon' ).html( '<span class="gg-spinner"></span>' );
			$saveBtn.find( '.gg-btn-label' ).text( geoblock_admin.i18n.saving );
		} else {
			$saveBtn.find( '.gg-btn-icon' ).html( '&#128190;' );
			$saveBtn.find( '.gg-btn-label' ).text( 'Save Settings' );
		}
	}

	// ── Toast ─────────────────────────────────────────────────────────────────
	// Save message card: title, optional second line, close button and time bar. Errors stay until closed.
	function toastCard( el, prefix, message, type, asHtml ) {
		if ( ! el ) { return; }
		clearTimeout( el.toastCardTimer );
		var state = 'saving' === type ? 'info' : ( 'error' === type || 'reset' === type ? type : 'success' );
		var base  = prefix + '-toast';
		el.textContent = '';
		el.className   = base;
		if ( ! message ) { return; }

		var add = function ( parent, tag, name, text ) {
			var node = document.createElement( tag );
			node.className = base + '-' + name;
			if ( text ) { node[ asHtml ? 'innerHTML' : 'textContent' ] = text; }
			parent.appendChild( node );
			return node;
		};
		var title = String( message );
		var note  = '';
		var two   = title.match( /^([^<]+?[.!?])\s+([^<]+)$/ );
		if ( two ) {
			title = two[ 1 ].replace( /\.$/, '' );
			note  = two[ 2 ];
		}

		add( el, 'span', 'icon' ).setAttribute( 'aria-hidden', 'true' );
		var body = add( el, 'span', 'body' );
		add( body, 'span', 'title', title );
		if ( note ) { add( body, 'span', 'note', note ); }

		var hide = function () {
			clearTimeout( el.toastCardTimer );
			el.classList.remove( base + '-show' );
		};
		if ( 'info' !== state ) {
			var close = add( el, 'button', 'close' );
			close.type = 'button';
			close.setAttribute( 'aria-label', el.getAttribute( 'data-close' ) || 'Close' );
			close.addEventListener( 'click', hide );
		}
		if ( 'success' === state || 'reset' === state ) {
			add( el, 'span', 'bar' );
			el.toastCardTimer = setTimeout( hide, 3000 );
		}

		el.className = base + ' ' + base + '-' + state;
		void el.offsetHeight;
		el.classList.add( base + '-show' );
	}

	function showToast( message, type ) {
		toastCard( $toast[ 0 ], 'gg', 'saving' === type ? geoblock_admin.i18n.saving : message, type, true );
	}

	// ── Select2 on product meta box ───────────────────────────────────────────
	if ( $.fn.select2 && $( '#geoblock_countries_select' ).length ) {
		var $select = $( '#geoblock_countries_select' );

		$select.select2( {
			placeholder:      geoblock_admin.i18n.select_countries,
			allowClear:       true,
			width:            '100%',
			language: {
				noResults: function () {
					return geoblock_admin.i18n.no_results;
				},
			},
		} );

		$select.on( 'change', function () {
			var mode = $( 'input[name="geoblock_mode"]:checked' ).val() || 'exclude';
			updateRuleSummary( mode );
		} );

		// Region presets: add a whole group to the selection / clear it.
		$( '.gg-region-btn' ).on( 'click', function () {
			var group    = ( geoblock_admin.regions || {} )[ $( this ).data( 'region' ) ] || [];
			var selected = $select.val() || [];
			$select.val( selected.concat( group.filter( function ( code ) {
				return selected.indexOf( code ) === -1;
			} ) ) ).trigger( 'change' );
		} );

		$( '.gg-region-clear' ).on( 'click', function () {
			$select.val( [] ).trigger( 'change' );
		} );

	}

	// ── Redirect toggle — show/hide URL field ──────────────────────────────────
	$( '#gg-redirect-toggle' ).on( 'change', function () {
		if ( $( this ).is( ':checked' ) ) {
			$( '#gg-sub-url-field' ).removeClass( 'gg-hidden' );
		} else {
			$( '#gg-sub-url-field' ).addClass( 'gg-hidden' );
			$( '#geoblock_redirect_url' ).val( '' );
		}
	} );

	// ── Message position card interactivity ──────────────────────────────────────
	$( '.gg-position-card' ).on( 'click', function () {
		$( '.gg-position-card' ).removeClass( 'gg-pos-selected' );
		$( this ).addClass( 'gg-pos-selected' );
		$( this ).find( '.gg-position-radio' ).prop( 'checked', true );
	} );

	// ── Rule pill interactivity ───────────────────────────────────────────────
	$( '.gg-rule-radio' ).on( 'change', function () {
		var value = $( this ).val();
		$( '.gg-rule-pill' ).removeClass( 'gg-pill-active' );
		$( this ).closest( '.gg-rule-pill' ).addClass( 'gg-pill-active' );
		updateRuleSummary( value );
	} );

	$( '.gg-rule-pill' ).on( 'click', function () {
		$( this ).find( '.gg-rule-radio' ).prop( 'checked', true ).trigger( 'change' );
	} );

	// ── Rule summary ─────────────────────────────────────────────────────────
	function updateRuleSummary( mode ) {
		var $summary     = $( '#gg-rule-summary' );
		if ( ! $summary.length ) { return; }

		var selected     = $( '#geoblock_countries_select' ).val() || [];
		var allCountries = geoblock_admin.countries || {};

		if ( ! selected.length ) {
			$summary.attr( 'class', 'gg-rule-summary gg-summary-none' );
			$summary.html(
				'<span class="gg-summary-icon">\u2705</span>' +
				'<span class="gg-summary-text">' + geoblock_admin.i18n.no_restrictions + '</span>'
			);
			return;
		}

		function formatCountryLabel( name, code ) {
			var label = name || code;
			var codeTag = ' (' + code + ')';
			if ( label.toUpperCase().indexOf( codeTag.toUpperCase() ) === -1 ) {
				label += codeTag;
			}
			return label;
		}

		var names = selected.map( function ( code ) {
			return formatCountryLabel( allCountries[ code ], code );
		} ).join( ', ' );

		var icon, cls, text;

		if ( mode === 'include' ) {
			icon = '\u2705';
			cls  = 'gg-rule-summary gg-summary-include';
			text = geoblock_admin.i18n.include_text.replace( '%s', '<strong>' + escHtml( names ) + '</strong>' );
		} else {
			icon = '\uD83D\uDEAB';
			cls  = 'gg-rule-summary gg-summary-exclude';
			text = geoblock_admin.i18n.exclude_text.replace( '%s', '<strong>' + escHtml( names ) + '</strong>' );
		}

		$summary.attr( 'class', cls ).html(
			'<span class="gg-summary-icon">' + icon + '</span>' +
			'<span class="gg-summary-text">' + text + '</span>'
		);
	}

	function escHtml( str ) {
		return $( '<div>' ).text( str ).html();
	}

	// Init rule summary on load.
	var savedMode = $( 'input[name="geoblock_mode"]:checked' ).val();
	if ( savedMode ) { updateRuleSummary( savedMode ); }

	// ── Review notice dismiss ─────────────────────────────────────────────
	if ( typeof geoblock_notices !== 'undefined' && geoblock_notices.nonce ) {
		$( document ).on( 'click', '[data-gg-review-action]', function () {
			var action  = $( this ).data( 'gg-review-action' );
			var $notice = $( '#gg-review-notice' );
			$.post( geoblock_notices.ajaxUrl, {
				action:         'geoblock_dismiss_review',
				nonce:          geoblock_notices.nonce,
				dismiss_action: action,
			} ).always( function () {
				$notice.slideUp( 200 );
			} );
		} );

		// WP's native X button — treat as "Maybe Later" (14-day hide).
		$( '#gg-review-notice' ).on( 'click', '.notice-dismiss', function () {
			$.post( geoblock_notices.ajaxUrl, {
				action:         'geoblock_dismiss_review',
				nonce:          geoblock_notices.nonce,
				dismiss_action: 'later',
			} );
		} );
	}

	// ── Help dropdown ─────────────────────────────────────────────────────────
	var $helpBtn      = $( '#gg-help-btn' );
	var $helpDropdown = $( '#gg-help-dropdown' );

	$helpBtn.on( 'click', function ( e ) {
		e.stopPropagation();
		var opening = $helpDropdown.attr( 'hidden' ) !== undefined;
		if ( opening ) {
			$helpDropdown.removeAttr( 'hidden' );
			$helpBtn.addClass( 'is-open' ).attr( 'aria-expanded', 'true' );
		} else {
			$helpDropdown.attr( 'hidden', '' );
			$helpBtn.removeClass( 'is-open' ).attr( 'aria-expanded', 'false' );
		}
	} );

	$( document ).on( 'click', function () {
		$helpDropdown.attr( 'hidden', '' );
		$helpBtn.removeClass( 'is-open' ).attr( 'aria-expanded', 'false' );
	} );

	$helpDropdown.on( 'click', function ( e ) {
		e.stopPropagation();
	} );

	// Escape closes the menu and hands focus back to the Help button.
	$( document ).on( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && $helpDropdown.attr( 'hidden' ) === undefined ) {
			$helpDropdown.attr( 'hidden', '' );
			$helpBtn.removeClass( 'is-open' ).attr( 'aria-expanded', 'false' ).trigger( 'focus' );
		}
	} );

} )( jQuery );

/* Save button in the header of every settings card. It stands in for the tab's own Save button:
 * a click is passed on to it, so saving works as before and still saves the whole tab. */
( function () {
	'use strict';

	function init() {
		var save = document.querySelector( '#gg-save-btn' );
		var form = save && save.closest( 'form' );
		if ( ! form ) {
			return;
		}
		var bar = save.closest( '[data-tab-visible]' );
		var tabs = bar ? bar.getAttribute( 'data-tab-visible' ).split( ',' ) : [];
		var wanted = '[name^="geoblock"]';
		var covered = {};
		var buttons = [];
		var active = null;

		Array.prototype.forEach.call( form.querySelectorAll( '.gg-card' ), function ( card ) {
			var panel = card.closest( '[data-panel]' );
			var tab = panel ? panel.getAttribute( 'data-panel' ) : '';
			var head = card.querySelector( '.gg-card-header' );
			if ( ( bar && tabs.indexOf( tab ) === -1 ) || ! head || ! card.querySelector( wanted ) ) {
				return;
			}
			var actions = head.querySelector( '.gg-card-header-actions' );
			if ( ! actions ) {
				actions = document.createElement( 'div' );
				actions.className = 'gg-card-header-actions';
				head.appendChild( actions );
			}
			var button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'wc-head-save';
			button.textContent = save.textContent.trim();
			button.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				event.stopPropagation();
				if ( save.disabled ) {
					return;
				}
				active = button;
				save.click();
			} );
			actions.insertBefore( button, actions.firstChild );
			buttons.push( button );
			covered[ tab ] = true;
		} );

		// The bottom button is hidden only when every tab it serves now has one in a header.
		var missed = tabs.some( function ( tab ) {
			return form.querySelector( '[data-panel="' + tab + '"]' ) && ! covered[ tab ];
		} );
		if ( ! buttons.length || missed ) {
			return;
		}
		save.style.setProperty( 'display', 'none', 'important' );

		new MutationObserver( function () {
			// Only the clicked button shows the saving state.
			if ( active ) {
				active.disabled = save.disabled;
				active.textContent = save.textContent.trim();
			}
		} ).observe( save, { attributes: true, childList: true, characterData: true, subtree: true } );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );

/* Copy button for the first-order offer code on the PRO tab. */
( function () {
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '[data-gg-offer-copy]' ) : null;
		if ( ! button ) {
			return;
		}
		var field = document.querySelector( button.getAttribute( 'data-gg-offer-copy' ) );
		if ( ! field ) {
			return;
		}
		var original = button.textContent;
		function done() {
			button.textContent = button.getAttribute( 'data-gg-offer-copied' ) || 'Copied';
			window.setTimeout( function () {
				button.textContent = original;
			}, 1600 );
		}
		function fallback() {
			field.select();
			try {
				document.execCommand( 'copy' );
				done();
			} catch ( err ) {
				/* The code is selected, so the user can copy it by hand. */
			}
		}
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( field.value ).then( done, fallback );
		} else {
			fallback();
		}
	} );
}() );
