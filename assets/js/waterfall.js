/**
 * SpeedLens Waterfall Renderer
 *
 * SVG-based plugin execution waterfall chart.
 * Registered at window.SpeedLensAdmin.Waterfall
 *
 * Usage:
 *   SpeedLensAdmin.Waterfall.draw( containerEl, plugins );
 *
 * plugins: Array of objects:
 *   { name, slug, load_time_ms, query_count, severity }
 *   severity: 'ok' | 'warn' | 'critical'
 *
 * @package SpeedLens
 */
( function () {
	'use strict';

	// ─── Constants ────────────────────────────────────────────────────────────

	var COLORS = {
		ok:       '#7c3aed', // violet-600
		warn:     '#f59e0b', // amber-500
		critical: '#ef4444', // red-500
		grid:     '#e2e8f0',
		label:    '#475569',
		axis:     '#94a3b8',
	};

	var BAR_HEIGHT      = 28;
	var BAR_GAP         = 8;
	var ROW_HEIGHT      = BAR_HEIGHT + BAR_GAP;
	var LEFT_MARGIN     = 180; // space for plugin name
	var RIGHT_MARGIN    = 60;  // space for badge + padding
	var TOP_MARGIN      = 40;  // space for axis labels
	var BOTTOM_MARGIN   = 16;
	var GRID_LINES      = 5;   // 0%, 25%, 50%, 75%, 100%
	var ANIMATION_DELAY = 40;  // ms stagger per bar
	var NS              = 'http://www.w3.org/2000/svg';

	// ─── Tooltip ──────────────────────────────────────────────────────────────

	var _tooltip = null;

	function getTooltip() {
		if ( ! _tooltip ) {
			_tooltip              = document.createElement( 'div' );
			_tooltip.className    = 'sl-waterfall-tooltip';
			_tooltip.style.cssText = [
				'position:fixed',
				'z-index:99999',
				'background:#0f172a',
				'color:#f1f5f9',
				'font:13px/1.5 ui-sans-serif,system-ui,sans-serif',
				'padding:8px 12px',
				'border-radius:6px',
				'pointer-events:none',
				'white-space:nowrap',
				'box-shadow:0 4px 12px rgba(0,0,0,.35)',
				'display:none',
			].join( ';' );
			document.body.appendChild( _tooltip );
		}
		return _tooltip;
	}

	function showTooltip( e, html ) {
		var tip = getTooltip();
		tip.innerHTML = html;
		tip.style.display = 'block';
		positionTooltip( e );
	}

	function positionTooltip( e ) {
		var tip  = getTooltip();
		var x    = e.clientX + 14;
		var y    = e.clientY - 10;
		var rect = tip.getBoundingClientRect();

		if ( x + rect.width > window.innerWidth - 8 ) {
			x = e.clientX - rect.width - 14;
		}
		if ( y + rect.height > window.innerHeight - 8 ) {
			y = window.innerHeight - rect.height - 8;
		}

		tip.style.left = x + 'px';
		tip.style.top  = y + 'px';
	}

	function hideTooltip() {
		var tip = getTooltip();
		tip.style.display = 'none';
	}

	// ─── SVG helpers ──────────────────────────────────────────────────────────

	function el( tag, attrs ) {
		var node = document.createElementNS( NS, tag );
		if ( attrs ) {
			for ( var k in attrs ) {
				if ( Object.prototype.hasOwnProperty.call( attrs, k ) ) {
					node.setAttribute( k, attrs[ k ] );
				}
			}
		}
		return node;
	}

	function esc( str ) {
		return String( str )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' );
	}

	function formatMs( ms ) {
		if ( ms >= 1000 ) {
			return ( ms / 1000 ).toFixed( 2 ) + 's';
		}
		return Math.round( ms ) + 'ms';
	}

	// ─── Core draw ────────────────────────────────────────────────────────────

	/**
	 * Draw the waterfall into `container`.
	 *
	 * @param {HTMLElement} container
	 * @param {Array}       plugins
	 */
	function draw( container, plugins ) {
		// Clear previous.
		container.innerHTML = '';
		hideTooltip();

		if ( ! plugins || ! plugins.length ) {
			container.innerHTML =
				'<p class="sl-empty-state">No profiling data available. Visit a page on your site to collect plugin timing data.</p>';
			return;
		}

		// Sort: slowest first.
		var sorted = plugins.slice().sort( function ( a, b ) {
			return ( b.load_time_ms || 0 ) - ( a.load_time_ms || 0 );
		} );

		var maxMs       = sorted[ 0 ].load_time_ms || 1;
		var chartWidth  = Math.max( container.clientWidth, 480 );
		var trackWidth  = chartWidth - LEFT_MARGIN - RIGHT_MARGIN;
		var svgHeight   = TOP_MARGIN + sorted.length * ROW_HEIGHT + BOTTOM_MARGIN;

		var svg = el( 'svg', {
			width:   chartWidth,
			height:  svgHeight,
			role:    'img',
			'aria-label': 'Plugin execution waterfall',
		} );

		// ── Inject keyframe animation ───────────────────────────────────────
		var defs = el( 'defs' );
		var style = document.createElementNS( NS, 'style' );
		style.textContent = [
			'@keyframes sl-bar-in{from{transform:scaleX(0)}to{transform:scaleX(1)}}',
			'.sl-wf-bar{transform-origin:left center;animation:sl-bar-in .4s cubic-bezier(.4,0,.2,1) both}',
		].join( '' );
		defs.appendChild( style );
		svg.appendChild( defs );

		// ── Grid lines & axis labels ────────────────────────────────────────
		for ( var i = 0; i <= GRID_LINES - 1; i++ ) {
			var pct = i / ( GRID_LINES - 1 );
			var x   = LEFT_MARGIN + Math.round( pct * trackWidth );

			// Grid line.
			svg.appendChild( el( 'line', {
				x1:             x,
				y1:             TOP_MARGIN - 8,
				x2:             x,
				y2:             svgHeight - BOTTOM_MARGIN,
				stroke:         COLORS.grid,
				'stroke-width': 1,
			} ) );

			// Axis label.
			var labelMs = Math.round( pct * maxMs );
			var labelTxt = document.createElementNS( NS, 'text' );
			labelTxt.setAttribute( 'x', x );
			labelTxt.setAttribute( 'y', TOP_MARGIN - 12 );
			labelTxt.setAttribute( 'text-anchor', 'middle' );
			labelTxt.setAttribute( 'font-size', '11' );
			labelTxt.setAttribute( 'fill', COLORS.axis );
			labelTxt.setAttribute( 'font-family', 'ui-sans-serif,system-ui,sans-serif' );
			labelTxt.textContent = formatMs( labelMs );
			svg.appendChild( labelTxt );
		}

		// ── Rows ────────────────────────────────────────────────────────────
		sorted.forEach( function ( plugin, idx ) {
			var ms       = plugin.load_time_ms || 0;
			var queries  = plugin.query_count  || 0;
			var severity = plugin.severity     || 'ok';
			var barColor = COLORS[ severity ] || COLORS.ok;
			var barW     = Math.max( 2, Math.round( ( ms / maxMs ) * trackWidth ) );
			var rowY     = TOP_MARGIN + idx * ROW_HEIGHT;
			var barY     = rowY + ( ROW_HEIGHT - BAR_HEIGHT ) / 2;

			// Row background (hover highlight via CSS would need class).
			var rowBg = el( 'rect', {
				x:      0,
				y:      rowY,
				width:  chartWidth,
				height: ROW_HEIGHT,
				fill:   idx % 2 === 0 ? '#f8fafc' : '#ffffff',
				opacity: 0.6,
			} );
			svg.appendChild( rowBg );

			// Plugin name label.
			var nameTxt = document.createElementNS( NS, 'text' );
			nameTxt.setAttribute( 'x', LEFT_MARGIN - 10 );
			nameTxt.setAttribute( 'y', barY + BAR_HEIGHT / 2 + 4 );
			nameTxt.setAttribute( 'text-anchor', 'end' );
			nameTxt.setAttribute( 'font-size', '12' );
			nameTxt.setAttribute( 'fill', COLORS.label );
			nameTxt.setAttribute( 'font-family', 'ui-sans-serif,system-ui,sans-serif' );

			// Truncate long names.
			var displayName = plugin.name || plugin.slug || 'Unknown';
			if ( displayName.length > 22 ) {
				displayName = displayName.substring( 0, 20 ) + '…';
			}
			nameTxt.textContent = displayName;
			svg.appendChild( nameTxt );

			// Bar.
			var bar = el( 'rect', {
				x:      LEFT_MARGIN,
				y:      barY,
				width:  barW,
				height: BAR_HEIGHT,
				rx:     4,
				fill:   barColor,
				'class': 'sl-wf-bar',
				style:  'animation-delay:' + ( idx * ANIMATION_DELAY ) + 'ms',
			} );
			svg.appendChild( bar );

			// Duration label inside / beside bar.
			var durLabel = document.createElementNS( NS, 'text' );
			var durX, durAnchor, durFill;

			if ( barW > 60 ) {
				durX      = LEFT_MARGIN + barW - 6;
				durAnchor = 'end';
				durFill   = '#ffffff';
			} else {
				durX      = LEFT_MARGIN + barW + 6;
				durAnchor = 'start';
				durFill   = COLORS.label;
			}

			durLabel.setAttribute( 'x', durX );
			durLabel.setAttribute( 'y', barY + BAR_HEIGHT / 2 + 4 );
			durLabel.setAttribute( 'text-anchor', durAnchor );
			durLabel.setAttribute( 'font-size', '11' );
			durLabel.setAttribute( 'font-weight', '600' );
			durLabel.setAttribute( 'fill', durFill );
			durLabel.setAttribute( 'font-family', 'ui-monospace,"JetBrains Mono",monospace' );
			durLabel.textContent = formatMs( ms );
			svg.appendChild( durLabel );

			// Query count badge.
			if ( queries > 0 ) {
				var badgeX = LEFT_MARGIN + barW + ( barW < trackWidth - 50 ? 0 : 0 );
				var badgeLabelX = chartWidth - RIGHT_MARGIN + 6;

				var badgeTxt = document.createElementNS( NS, 'text' );
				badgeTxt.setAttribute( 'x', badgeLabelX );
				badgeTxt.setAttribute( 'y', barY + BAR_HEIGHT / 2 + 4 );
				badgeTxt.setAttribute( 'text-anchor', 'start' );
				badgeTxt.setAttribute( 'font-size', '11' );
				badgeTxt.setAttribute( 'fill', COLORS.axis );
				badgeTxt.setAttribute( 'font-family', 'ui-sans-serif,system-ui,sans-serif' );
				badgeTxt.textContent = queries + 'q';
				svg.appendChild( badgeTxt );
			}

			// Invisible hover target.
			var hitTarget = el( 'rect', {
				x:      0,
				y:      rowY,
				width:  chartWidth,
				height: ROW_HEIGHT,
				fill:   'transparent',
				cursor: 'default',
				'data-idx': idx,
			} );

			hitTarget.addEventListener( 'mouseenter', function ( e ) {
				var p = sorted[ parseInt( this.getAttribute( 'data-idx' ), 10 ) ];
				var html = [
					'<strong>' + esc( p.name || p.slug || 'Unknown' ) + '</strong><br>',
					'Duration: <strong>' + formatMs( p.load_time_ms || 0 ) + '</strong><br>',
					'Queries: <strong>' + ( p.query_count || 0 ) + '</strong>',
				].join( '' );
				showTooltip( e, html );
			} );

			hitTarget.addEventListener( 'mousemove', function ( e ) {
				positionTooltip( e );
			} );

			hitTarget.addEventListener( 'mouseleave', function () {
				hideTooltip();
			} );

			svg.appendChild( hitTarget );
		} );

		container.appendChild( svg );

		// ─── Legend ─────────────────────────────────────────────────────────
		var legend = document.createElement( 'div' );
		legend.className  = 'sl-waterfall-legend';
		legend.style.cssText = 'display:flex;gap:16px;margin-top:12px;font-size:12px;color:#475569;';
		legend.innerHTML = [
			'<span style="display:flex;align-items:center;gap:5px;"><span style="width:12px;height:12px;border-radius:3px;background:#7c3aed;display:inline-block;"></span> Good (&lt;50ms)</span>',
			'<span style="display:flex;align-items:center;gap:5px;"><span style="width:12px;height:12px;border-radius:3px;background:#f59e0b;display:inline-block;"></span> Warning (50–200ms)</span>',
			'<span style="display:flex;align-items:center;gap:5px;"><span style="width:12px;height:12px;border-radius:3px;background:#ef4444;display:inline-block;"></span> Critical (&gt;200ms)</span>',
			'<span style="margin-left:auto;color:#94a3b8;">Sorted by duration (slowest first)</span>',
		].join( '' );
		container.appendChild( legend );
	}

	// ─── ResizeObserver ───────────────────────────────────────────────────────

	var _resizeMap = new WeakMap();

	/**
	 * Attach a ResizeObserver to auto-redraw on width change.
	 *
	 * @param {HTMLElement} container
	 * @param {Array}       plugins
	 */
	function observe( container, plugins ) {
		if ( ! ( 'ResizeObserver' in window ) ) {
			return;
		}

		// Disconnect existing observer on this container if any.
		var existing = _resizeMap.get( container );
		if ( existing ) {
			existing.disconnect();
		}

		var lastWidth = container.clientWidth;
		var ro = new ResizeObserver( function () {
			var w = container.clientWidth;
			if ( Math.abs( w - lastWidth ) > 20 ) {
				lastWidth = w;
				draw( container, plugins );
			}
		} );
		ro.observe( container );
		_resizeMap.set( container, ro );
	}

	// ─── Public API ───────────────────────────────────────────────────────────

	window.SpeedLensAdmin            = window.SpeedLensAdmin || {};
	window.SpeedLensAdmin.Waterfall  = {
		/**
		 * Draw the waterfall chart.
		 *
		 * @param {HTMLElement} container
		 * @param {Array}       plugins
		 */
		draw: function ( container, plugins ) {
			draw( container, plugins );
			observe( container, plugins );
		},
	};

}() );
