/**
 * SpeedLens Real User Monitoring Collector
 *
 * Collects Core Web Vitals using native browser PerformanceObserver API.
 * Zero npm dependencies — no build step required.
 *
 * Vitals collected: LCP, CLS, INP, FCP, TTFB
 *
 * Configuration via `window.speedlensRUM` (injected by wp_localize_script):
 *   restBase   {string}  REST API base URL
 *   nonce      {string}  WordPress nonce (speedlens_rum)
 *   sampleRate {number}  0–1, e.g. 0.25 = 25% of sessions
 *
 * @package SpeedLens
 */
( function () {
	'use strict';

	// ─── Guard: config must exist ─────────────────────────────────────────────
	var cfg = window.speedlensRUM;
	if ( ! cfg || ! cfg.restBase || ! cfg.nonce ) {
		return;
	}

	// ─── Sample rate gate ─────────────────────────────────────────────────────
	var sampleRate = parseFloat( cfg.sampleRate ) || 0.25;
	if ( Math.random() > sampleRate ) {
		return;
	}

	// ─── State ────────────────────────────────────────────────────────────────
	var vitals    = {};       // collected metric values
	var sessionId = generateId();
	var flushed   = false;
	var flushTimer = null;

	// ─── Helpers ──────────────────────────────────────────────────────────────

	function generateId() {
		// Simple session ID — not cryptographically strong, just enough to dedupe.
		return Date.now().toString( 36 ) + Math.random().toString( 36 ).slice( 2, 8 );
	}

	function getDeviceType() {
		var ua = navigator.userAgent;
		if ( /tablet|ipad|playbook|silk/i.test( ua ) ) {
			return 'tablet';
		}
		if ( /mobile|android|iphone|ipod|blackberry|opera mini|iemobile/i.test( ua ) ) {
			return 'mobile';
		}
		return 'desktop';
	}

	function getConnection() {
		var conn = ( navigator.connection || navigator.mozConnection || navigator.webkitConnection );
		if ( ! conn ) {
			return '';
		}
		return conn.effectiveType || '';
	}

	function getPageType() {
		// Best-effort — reads <body> classes added by WordPress.
		var body = document.body;
		if ( ! body ) {
			return 'other';
		}
		var cls = body.className;
		if ( /\bhome\b/.test( cls ) )        { return 'home'; }
		if ( /\bsingle\b/.test( cls ) )      { return 'single'; }
		if ( /\barchive\b/.test( cls ) )     { return 'archive'; }
		if ( /\bpage\b/.test( cls ) )        { return 'page'; }
		if ( /\bsearch\b/.test( cls ) )      { return 'search'; }
		if ( /\bwoocommerce\b/.test( cls ) ) { return 'woocommerce'; }
		return 'other';
	}

	// ─── Debounced flush ──────────────────────────────────────────────────────

	function scheduleFlush() {
		if ( flushTimer ) {
			clearTimeout( flushTimer );
		}
		flushTimer = setTimeout( flush, 2500 );
	}

	function flush() {
		if ( flushed ) {
			return;
		}
		flushed = true;

		if ( ! Object.keys( vitals ).length ) {
			return;
		}

		var payload = {
			url:         window.location.href,
			page_type:   getPageType(),
			device_type: getDeviceType(),
			connection:  getConnection(),
			session_id:  sessionId,
			lcp:         vitals.lcp  || null,
			fid:         vitals.fid  || null,
			cls:         vitals.cls  || null,
			inp:         vitals.inp  || null,
			fcp:         vitals.fcp  || null,
			ttfb:        vitals.ttfb || null,
		};

		var endpoint = cfg.restBase.replace( /\/$/, '' ) + '/rum/collect';

		try {
			navigator.sendBeacon
				? sendViaBeacon( endpoint, payload )
				: sendViaFetch( endpoint, payload );
		} catch ( e ) {
			// Silently fail — never throw errors on page.
		}
	}

	function sendViaBeacon( endpoint, payload ) {
		var blob = new Blob(
			[ JSON.stringify( payload ) ],
			{ type: 'application/json' }
		);
		// sendBeacon doesn't support custom headers; fall back to fetch.
		sendViaFetch( endpoint, payload );
	}

	function sendViaFetch( endpoint, payload ) {
		fetch( endpoint, {
			method:      'POST',
			keepalive:   true,
			headers: {
				'Content-Type':      'application/json',
				'X-SpeedLens-Nonce': cfg.nonce,
			},
			body: JSON.stringify( payload ),
		} ).catch( function () {
			// Silently ignore network errors.
		} );
	}

	// ─── Flush on page hide ───────────────────────────────────────────────────

	document.addEventListener( 'visibilitychange', function () {
		if ( document.visibilityState === 'hidden' ) {
			if ( flushTimer ) {
				clearTimeout( flushTimer );
			}
			flush();
		}
	} );

	// ─── TTFB ─────────────────────────────────────────────────────────────────
	// TTFB is available synchronously from Navigation Timing API.

	( function collectTTFB() {
		try {
			var navEntries = performance.getEntriesByType( 'navigation' );
			if ( navEntries && navEntries.length ) {
				vitals.ttfb = Math.round( navEntries[ 0 ].responseStart );
				scheduleFlush();
			}
		} catch ( e ) {}
	}() );

	// ─── FCP ─────────────────────────────────────────────────────────────────
	// First Contentful Paint via paint observer.

	( function collectFCP() {
		try {
			var po = new PerformanceObserver( function ( list ) {
				var entries = list.getEntries();
				for ( var i = 0; i < entries.length; i++ ) {
					if ( entries[ i ].name === 'first-contentful-paint' ) {
						vitals.fcp = Math.round( entries[ i ].startTime );
						po.disconnect();
						scheduleFlush();
						break;
					}
				}
			} );
			po.observe( { type: 'paint', buffered: true } );
		} catch ( e ) {}
	}() );

	// ─── LCP ─────────────────────────────────────────────────────────────────
	// Largest Contentful Paint — value finalises on first user interaction
	// or when page is hidden.

	( function collectLCP() {
		var lcpValue = 0;

		try {
			var po = new PerformanceObserver( function ( list ) {
				var entries = list.getEntries();
				if ( entries.length ) {
					// The last entry is the most current candidate.
					lcpValue = Math.round( entries[ entries.length - 1 ].startTime );
				}
			} );
			po.observe( { type: 'largest-contentful-paint', buffered: true } );

			// Finalise on first user interaction.
			function finaliseLCP() {
				if ( lcpValue ) {
					vitals.lcp = lcpValue;
					scheduleFlush();
				}
				po.disconnect();
				[ 'keydown', 'click', 'pointerdown' ].forEach( function ( ev ) {
					document.removeEventListener( ev, finaliseLCP, true );
				} );
			}

			[ 'keydown', 'click', 'pointerdown' ].forEach( function ( ev ) {
				document.addEventListener( ev, finaliseLCP, { capture: true, once: true } );
			} );

			// Also finalise when page is hidden.
			document.addEventListener( 'visibilitychange', function () {
				if ( document.visibilityState === 'hidden' && lcpValue ) {
					vitals.lcp = lcpValue;
					po.disconnect();
				}
			} );
		} catch ( e ) {}
	}() );

	// ─── CLS ─────────────────────────────────────────────────────────────────
	// Cumulative Layout Shift — session window algorithm (max session score).

	( function collectCLS() {
		var clsValue      = 0;
		var sessionValue  = 0;
		var sessionStart  = 0;
		var lastEntry     = null;
		var GAP_MS        = 1000;
		var MAX_SESSION   = 5000;

		try {
			var po = new PerformanceObserver( function ( list ) {
				var entries = list.getEntries();
				for ( var i = 0; i < entries.length; i++ ) {
					var entry = entries[ i ];

					// Ignore layout shifts with recent input.
					if ( entry.hadRecentInput ) {
						continue;
					}

					var firstSt = lastEntry ? lastEntry.startTime : 0;
					var elapsed = entry.startTime - firstSt;

					if ( ! lastEntry || elapsed > GAP_MS || entry.startTime - sessionStart > MAX_SESSION ) {
						sessionValue = 0;
						sessionStart = entry.startTime;
					}

					sessionValue += entry.value;
					lastEntry     = entry;

					if ( sessionValue > clsValue ) {
						clsValue = sessionValue;
						vitals.cls = parseFloat( clsValue.toFixed( 4 ) );
						scheduleFlush();
					}
				}
			} );
			po.observe( { type: 'layout-shift', buffered: true } );
		} catch ( e ) {}
	}() );

	// ─── INP ─────────────────────────────────────────────────────────────────
	// Interaction to Next Paint — 98th percentile of interaction latencies.

	( function collectINP() {
		var durations = [];

		function percentile98( arr ) {
			if ( ! arr.length ) { return 0; }
			var sorted = arr.slice().sort( function ( a, b ) { return a - b; } );
			var idx    = Math.floor( sorted.length * 0.98 );
			return sorted[ Math.min( idx, sorted.length - 1 ) ];
		}

		try {
			var po = new PerformanceObserver( function ( list ) {
				var entries = list.getEntries();
				for ( var i = 0; i < entries.length; i++ ) {
					var e = entries[ i ];
					// Only count discrete interactions (click, keypress, tap).
					if ( e.interactionId > 0 ) {
						durations.push( e.duration );
						vitals.inp = Math.round( percentile98( durations ) );
						scheduleFlush();
					}
				}
			} );
			po.observe( { type: 'event', buffered: true, durationThreshold: 16 } );
		} catch ( e ) {}
	}() );

	// ─── FID (legacy) ─────────────────────────────────────────────────────────
	// First Input Delay — kept for older browsers / historical data.

	( function collectFID() {
		try {
			var po = new PerformanceObserver( function ( list ) {
				var entries = list.getEntries();
				if ( entries.length ) {
					vitals.fid = Math.round( entries[ 0 ].processingStart - entries[ 0 ].startTime );
					po.disconnect();
					scheduleFlush();
				}
			} );
			po.observe( { type: 'first-input', buffered: true } );
		} catch ( e ) {}
	}() );

}() );
