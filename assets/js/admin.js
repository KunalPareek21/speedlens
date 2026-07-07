/**
 * SpeedLens Admin JavaScript
 *
 * Pure vanilla JS — no jQuery, no framework, no build step.
 * ES2020+ syntax (safe in WordPress admin, modern browsers only).
 *
 * Requires: speedlensData global (from wp_localize_script in AdminAssets.php)
 *
 * @package SpeedLens
 */

/* global speedlensData */
(function (SL) {
	'use strict';

	// ── Configuration ─────────────────────────────────────────────────────────
	const cfg = window.speedlensData || {};
	// cfg.restBase, cfg.nonce, cfg.aiEnabled, cfg.adminUrl, cfg.version

	// Vital thresholds (ms / unitless for CLS)
	const VITAL_THRESHOLDS = {
		lcp:  { good: 2500,  poor: 4000  },
		cls:  { good: 0.1,   poor: 0.25  },
		inp:  { good: 200,   poor: 500   },
		fcp:  { good: 1800,  poor: 3000  },
		ttfb: { good: 800,   poor: 1800  },
	};

	// ── API Client ─────────────────────────────────────────────────────────────
	SL.API = {
		async request(path, options) {
			options = options || {};
			const res = await fetch(cfg.restBase + path, Object.assign({}, options, {
				headers: Object.assign(
					{ 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
					options.headers || {}
				),
			}));
			const body = await res.json().catch(function () { return {}; });
			if (!res.ok) {
				const err = new Error(body.message || 'HTTP ' + res.status);
				err.status = res.status;
				err.body   = body;
				throw err;
			}
			return body;
		},
		get: function (path) { return SL.API.request(path); },
		post: function (path, data) {
			return SL.API.request(path, { method: 'POST', body: JSON.stringify(data) });
		},
	};

	// ── Utilities ──────────────────────────────────────────────────────────────
	SL.Utils = {
		/** XSS-safe HTML escaping for use in innerHTML template strings */
		esc: function (str) {
			return String(str == null ? '' : str)
				.replace(/&/g, '&amp;')
				.replace(/</g, '&lt;')
				.replace(/>/g, '&gt;')
				.replace(/"/g, '&quot;')
				.replace(/'/g, '&#039;');
		},
		debounce: function (fn, ms) {
			let t;
			return function () {
				const args = arguments;
				clearTimeout(t);
				t = setTimeout(function () { fn.apply(null, args); }, ms);
			};
		},
		formatMs: function (ms) {
			ms = parseFloat(ms);
			if (!ms && ms !== 0) return '—';
			if (ms >= 1000) return (ms / 1000).toFixed(2) + 's';
			return Math.round(ms) + 'ms';
		},
		formatBytes: function (b) {
			b = parseInt(b, 10);
			if (isNaN(b)) return '—';
			if (b >= 1048576) return (b / 1048576).toFixed(1) + ' MB';
			if (b >= 1024)    return (b / 1024).toFixed(1) + ' KB';
			return b + ' B';
		},
		vitalScore: function (metric, value) {
			const t = VITAL_THRESHOLDS[metric];
			if (!t) return 'ok';
			return value <= t.good ? 'good' : value <= t.poor ? 'needs-improvement' : 'poor';
		},
		vitalLabel: function (metric, value) {
			const score = SL.Utils.vitalScore(metric, value);
			return score === 'good' ? 'Good' : score === 'needs-improvement' ? 'Needs improvement' : 'Poor';
		},
		formatVital: function (metric, value) {
			if (value == null) return '—';
			if (metric === 'cls') return parseFloat(value).toFixed(3);
			if (metric === 'lcp' || metric === 'fcp' || metric === 'ttfb') {
				return (parseFloat(value) / 1000).toFixed(2) + 's';
			}
			return Math.round(value) + 'ms';
		},
		/** Safe simple markdown rendering (subset only) */
		renderMarkdown: function (text, el) {
			const escaped = SL.Utils.esc(text);
			const html = escaped
				.replace(/^### (.+)$/gm, '<h3>$1</h3>')
				.replace(/^## (.+)$/gm,  '<h2>$1</h2>')
				.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
				.replace(/`(.+?)`/g,       '<code>$1</code>')
				.replace(/^---+$/gm,       '<hr>')
				.replace(/\n\n/g,          '</p><p>')
				.replace(/\n/g,            '<br>');
			el.innerHTML = '<p>' + html + '</p>';
		},
	};

	// ── Metric Cards ───────────────────────────────────────────────────────────
	SL.Metric = {
		set: function (id, value, severity) {
			const card = document.querySelector('[data-metric="' + id + '"]');
			if (!card) return;
			card.classList.remove('sl-loading', 'sl-metric-card--ok', 'sl-metric-card--warn', 'sl-metric-card--critical');
			const valEl = card.querySelector('.sl-metric-value');
			if (valEl) valEl.textContent = value != null ? value : '—';
			if (severity) card.classList.add('sl-metric-card--' + severity);
		},
	};

	// ── Table Helpers ──────────────────────────────────────────────────────────
	SL.Table = {
		spinner: function (tbodyId, cols) {
			cols = cols || 6;
			const el = document.getElementById(tbodyId);
			if (!el) return;
			el.innerHTML = '<tr class="sl-row--loading"><td colspan="' + cols + '" class="sl-cell sl-cell--center">' +
				'<div class="sl-spinner" role="status"><span class="screen-reader-text">Loading\u2026</span></div>' +
				'</td></tr>';
		},
		empty: function (tbodyId, msg, cols) {
			cols = cols || 6;
			const el = document.getElementById(tbodyId);
			if (!el) return;
			el.innerHTML = '<tr><td colspan="' + cols + '" class="sl-cell sl-cell--center sl-muted">' + SL.Utils.esc(msg) + '</td></tr>';
		},
		sort: function (th) {
			const currentDir = th.getAttribute('aria-sort');
			const sortAsc    = currentDir === 'descending'; // toggle
			const key        = th.dataset.sort;
			const tbody      = th.closest('table').querySelector('tbody');
			if (!tbody || !key) return;

			// Reset siblings
			th.closest('thead').querySelectorAll('[aria-sort]').forEach(function (h) {
				if (h !== th) h.removeAttribute('aria-sort');
			});
			th.setAttribute('aria-sort', sortAsc ? 'ascending' : 'descending');

			const rows = Array.from(tbody.querySelectorAll('tr[data-' + key + ']'));
			rows.sort(function (a, b) {
				const av = parseFloat(a.getAttribute('data-' + key) || 0);
				const bv = parseFloat(b.getAttribute('data-' + key) || 0);
				return sortAsc ? av - bv : bv - av;
			});
			rows.forEach(function (r) { tbody.appendChild(r); });
		},
		filter: function (query, container) {
			const q = query.toLowerCase().trim();
			container.querySelectorAll('tbody tr').forEach(function (row) {
				row.hidden = q.length > 0 && !row.textContent.toLowerCase().includes(q);
			});
		},
	};

	// ── UI Helpers ─────────────────────────────────────────────────────────────
	SL.UI = {
		tabs: function (tabBar) {
			if (!tabBar) return;
			tabBar.querySelectorAll('.sl-tab').forEach(function (tab) {
				tab.addEventListener('click', function () {
					tabBar.querySelectorAll('.sl-tab').forEach(function (t) {
						t.classList.remove('sl-tab--active');
					});
					tab.classList.add('sl-tab--active');

					const panelId = 'sl-tab-' + tab.dataset.tab;
					document.querySelectorAll('.sl-tab-panel').forEach(function (p) {
						p.hidden = (p.id !== panelId);
					});

					// Fire custom event
					tab.dispatchEvent(new CustomEvent('sl:tab-changed', {
						bubbles: true,
						detail: { tab: tab.dataset.tab },
					}));
				});
			});
		},
		feedback: function (msg, type) {
			type = type || 'success';
			const el = document.getElementById('sl-settings-feedback');
			if (!el) return;
			el.className = 'sl-notice sl-notice--' + type;
			el.textContent = msg;
			el.hidden = false;
			setTimeout(function () { el.hidden = true; }, 5000);
		},
		openDetail: function (panelId) {
			const panel = document.getElementById(panelId);
			if (panel) panel.hidden = false;
		},
		closeDetail: function (panelId) {
			const panel = document.getElementById(panelId);
			if (panel) panel.hidden = true;
		},
	};

	// ── Canvas Line Chart ──────────────────────────────────────────────────────
	SL.Chart = {
		line: function (canvas, data, xKey, lines, thresholds) {
			if (!canvas || !data || !data.length) return;
			thresholds = thresholds || {};
			const ctx = canvas.getContext('2d');
			const dpr = window.devicePixelRatio || 1;
			const W   = canvas.offsetWidth || 800;
			const H   = canvas.offsetHeight || 240;
			canvas.width  = W * dpr;
			canvas.height = H * dpr;
			ctx.scale(dpr, dpr);

			const PAD = { top: 20, right: 20, bottom: 38, left: 58 };
			const cW  = W - PAD.left - PAD.right;
			const cH  = H - PAD.top  - PAD.bottom;

			const allVals = data.reduce(function (acc, d) {
				lines.forEach(function (l) { if (d[l.key]) acc.push(d[l.key]); });
				return acc;
			}, []);
			const maxV = Math.max.apply(null, allVals.concat([thresholds.poor || 0, 1])) * 1.1;

			function xp(i) { return PAD.left + (i / Math.max(data.length - 1, 1)) * cW; }
			function yp(v) { return PAD.top + cH - (v / maxV) * cH; }

			// Grid
			[0, 0.25, 0.5, 0.75, 1].forEach(function (t) {
				const y = PAD.top + cH * (1 - t);
				ctx.strokeStyle = 'rgba(226,232,240,0.7)';
				ctx.lineWidth   = 1;
				ctx.beginPath(); ctx.moveTo(PAD.left, y); ctx.lineTo(W - PAD.right, y); ctx.stroke();
				ctx.fillStyle = '#94a3b8';
				ctx.font      = '10px system-ui, sans-serif';
				ctx.textAlign = 'right';
				const label = Math.round(maxV * t);
				ctx.fillText(label + (lines[0] && lines[0].unit ? lines[0].unit : 'ms'), PAD.left - 4, y + 3);
			});

			// X labels
			const step = Math.max(1, Math.ceil(data.length / 8));
			ctx.fillStyle = '#94a3b8';
			ctx.font      = '10px system-ui, sans-serif';
			ctx.textAlign = 'center';
			data.forEach(function (d, i) {
				if (i % step !== 0 && i !== data.length - 1) return;
				const label = String(d[xKey] || '').slice(5); // strip YYYY-
				ctx.fillText(label, xp(i), H - PAD.bottom + 14);
			});

			// Threshold lines
			if (thresholds.good) {
				ctx.strokeStyle = 'rgba(16,185,129,0.4)';
				ctx.setLineDash([4, 3]);
				ctx.lineWidth = 1;
				const y = yp(thresholds.good);
				ctx.beginPath(); ctx.moveTo(PAD.left, y); ctx.lineTo(W - PAD.right, y); ctx.stroke();
			}
			if (thresholds.poor) {
				ctx.strokeStyle = 'rgba(239,68,68,0.4)';
				const y = yp(thresholds.poor);
				ctx.beginPath(); ctx.moveTo(PAD.left, y); ctx.lineTo(W - PAD.right, y); ctx.stroke();
			}
			ctx.setLineDash([]);

			// Lines
			lines.forEach(function (line) {
				const pts = data.map(function (d, i) { return [xp(i), yp(d[line.key] || 0)]; });
				ctx.strokeStyle = line.color;
				ctx.lineWidth   = 2;
				ctx.lineJoin    = 'round';
				ctx.lineCap     = 'round';
				ctx.beginPath();
				pts.forEach(function (p, i) {
					if (i === 0) ctx.moveTo(p[0], p[1]); else ctx.lineTo(p[0], p[1]);
				});
				ctx.stroke();
				// Dots (only if few data points)
				if (data.length <= 30) {
					ctx.fillStyle = line.color;
					pts.forEach(function (p) {
						ctx.beginPath(); ctx.arc(p[0], p[1], 3, 0, 2 * Math.PI); ctx.fill();
					});
				}
			});
		},
	};

	// ── Page: Overview ─────────────────────────────────────────────────────────
	SL.Pages = SL.Pages || {};

	SL.Pages.overview = async function () {
		const [pluginsResult, dbResult, vitalsResult] = await Promise.allSettled([
			SL.API.get('/plugins/profiles'),
			SL.API.get('/database/scan'),
			SL.API.get('/vitals?days=30'),
		]);

		// Plugin data → top plugins panel + load time metric
		if (pluginsResult.status === 'fulfilled') {
			const plugins = pluginsResult.value.plugins || [];
			const maxMs   = plugins.reduce(function (m, p) { return Math.max(m, p.total_impact_ms || 0); }, 1);

			// Top plugins list
			const topEl = document.getElementById('sl-top-plugins');
			if (topEl && plugins.length > 0) {
				const top5 = plugins.slice(0, 5);
				topEl.innerHTML = top5.map(function (p) {
					return '<div class="sl-top-plugin-row" style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--sl-panel-border)">' +
						'<span class="sl-badge sl-badge--' + SL.Utils.esc(p.severity || 'ok') + '">' + SL.Utils.esc(p.severity || 'ok') + '</span>' +
						'<span style="flex:1;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + SL.Utils.esc(p.name || p.slug) + '</span>' +
						'<span style="font-family:var(--sl-mono);font-size:12px;color:var(--sl-text-muted)">' + SL.Utils.esc(SL.Utils.formatMs(p.total_impact_ms)) + '</span>' +
						'</div>';
				}).join('');
			} else if (topEl) {
				topEl.innerHTML = '<p class="sl-muted">No profile data yet. Load a frontend page.</p>';
			}
		}

		// DB data → metric cards
		if (dbResult.status === 'fulfilled') {
			const db = dbResult.value;
			const summary = db.summary || {};
			SL.Metric.set('query_count', summary.query_count || 0);
			SL.Metric.set('memory', summary.peak_memory_mb ? summary.peak_memory_mb.toFixed(1) : '—');
		}

		// Vitals data → chips
		if (vitalsResult.status === 'fulfilled') {
			const vitals = vitalsResult.value.averages || {};
			['lcp', 'cls', 'inp', 'fcp', 'ttfb'].forEach(function (metric) {
				const val  = vitals[metric];
				const chip = document.querySelector('[data-vital="' + metric + '"]');
				if (!chip) return;
				chip.classList.remove('sl-loading');
				const valEl   = chip.querySelector('.sl-vital-value');
				const badgeEl = chip.querySelector('.sl-vital-badge');
				if (val != null) {
					if (valEl)   valEl.textContent   = SL.Utils.formatVital(metric, val);
					if (badgeEl) badgeEl.textContent = SL.Utils.vitalLabel(metric, val);
					chip.setAttribute('data-score', SL.Utils.vitalScore(metric, val));
				} else {
					if (valEl) valEl.textContent = '—';
					if (badgeEl) badgeEl.textContent = 'No data';
				}
			});
		}

		// Snapshot count
		try {
			const snaps = await SL.API.get('/snapshots?per_page=1');
			SL.Metric.set('snapshots', snaps.total || 0);
		} catch (e) {}

		// Issues list
		const issuesEl = document.getElementById('sl-issues-list');
		if (issuesEl) {
			const issues = [];
			if (dbResult.status === 'fulfilled') {
				const slow = (dbResult.value.slow_queries || []).length;
				if (slow > 0) issues.push({ severity: 'warn', text: slow + ' slow ' + (slow === 1 ? 'query' : 'queries') + ' detected' });
				const autoload = dbResult.value.autoload || {};
				if (autoload.severity === 'critical') issues.push({ severity: 'critical', text: 'Autoload options bloated (' + autoload.total_kb + ' KB)' });
			}
			if (issues.length === 0) {
				issuesEl.innerHTML = '<p class="sl-muted" style="padding:8px 0">No critical issues detected.</p>';
			} else {
				issuesEl.innerHTML = issues.map(function (i) {
					return '<div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--sl-panel-border)">' +
						'<span class="sl-badge sl-badge--' + SL.Utils.esc(i.severity) + '">' + SL.Utils.esc(i.severity) + '</span>' +
						'<span style="font-size:13px">' + SL.Utils.esc(i.text) + '</span>' +
						'</div>';
				}).join('');
			}
		}
	};

	// ── Page: Plugin Profiler ──────────────────────────────────────────────────
	SL.Pages.plugins = async function (forceRefresh) {
		SL.Table.spinner('sl-plugin-tbody', 6);
		let data;
		try {
			data = await SL.API.get('/plugins/profiles');
		} catch (e) {
			SL.Table.empty('sl-plugin-tbody', 'Failed to load plugin data: ' + e.message, 6);
			return;
		}

		const plugins = data.plugins || [];
		if (plugins.length === 0) {
			SL.Table.empty('sl-plugin-tbody', 'No plugin profile data yet. Load a frontend page.', 6);
			return;
		}

		const maxMs  = plugins.reduce(function (m, p) { return Math.max(m, p.total_impact_ms || 0); }, 1);
		const tbody  = document.getElementById('sl-plugin-tbody');
		if (!tbody) return;

		tbody.innerHTML = plugins.map(function (p) {
			const sev  = SL.Utils.esc(p.severity || 'ok');
			const pct  = Math.max(2, ((p.total_impact_ms || 0) / maxMs * 100)).toFixed(1);
			return '<tr class="sl-row sl-row--' + sev + '" ' +
				'data-plugin="' + SL.Utils.esc(p.slug) + '" ' +
				'data-execution_ms="' + (p.total_impact_ms || 0) + '" ' +
				'data-memory_bytes="' + (p.memory_bytes || 0) + '" ' +
				'data-query_count="' + (p.query_count || 0) + '">' +
				'<td class="sl-cell"><span class="sl-badge sl-badge--' + sev + '">' + sev + '</span></td>' +
				'<td class="sl-cell">' +
					'<div class="sl-plugin-name">' + SL.Utils.esc(p.name || p.slug) + '</div>' +
					'<div class="sl-plugin-slug">' + SL.Utils.esc(p.slug) + '</div>' +
				'</td>' +
				'<td class="sl-cell sl-cell--mono">' + SL.Utils.formatMs(p.total_impact_ms) + '</td>' +
				'<td class="sl-cell sl-cell--mono">' + SL.Utils.formatBytes(p.memory_bytes) + '</td>' +
				'<td class="sl-cell sl-cell--mono">' + (p.query_count || 0) + '</td>' +
				'<td class="sl-cell sl-cell--bar"><div class="sl-impact-bar-wrap"><div class="sl-impact-bar" style="width:' + pct + '%"></div></div></td>' +
				'</tr>';
		}).join('');

		// Row click → detail panel
		tbody.querySelectorAll('tr[data-plugin]').forEach(function (row) {
			row.addEventListener('click', function () {
				const slug = row.dataset.plugin;
				const p    = plugins.find(function (pl) { return pl.slug === slug; });
				if (!p) return;
				const titleEl = document.getElementById('sl-plugin-detail-title');
				const bodyEl  = document.getElementById('sl-plugin-detail-content');
				if (titleEl) titleEl.textContent = p.name || p.slug;
				if (bodyEl) {
					bodyEl.innerHTML = '<div class="sl-detail-metric-grid">' +
						'<div class="sl-detail-metric"><div class="sl-detail-metric-value">' + SL.Utils.formatMs(p.total_impact_ms) + '</div><div class="sl-detail-metric-label">Load Time</div></div>' +
						'<div class="sl-detail-metric"><div class="sl-detail-metric-value">' + SL.Utils.formatBytes(p.memory_bytes) + '</div><div class="sl-detail-metric-label">Memory</div></div>' +
						'<div class="sl-detail-metric"><div class="sl-detail-metric-value">' + (p.query_count || 0) + '</div><div class="sl-detail-metric-label">Queries</div></div>' +
						'</div>' +
						'<p class="sl-muted" style="margin-top:8px">Hook count: ' + SL.Utils.esc(p.hook_count || 0) + '</p>';
				}
				SL.UI.openDetail('sl-plugin-detail');
			});
		});
	};

	// ── Page: Frontend Assets ──────────────────────────────────────────────────
	SL.Pages.assets = async function () {
		SL.Table.spinner('sl-asset-tbody', 5);
		let data;
		try {
			data = await SL.API.get('/assets');
		} catch (e) {
			SL.Table.empty('sl-asset-tbody', 'Failed to load asset data: ' + e.message, 5);
			return;
		}

		const summary = data.summary || {};
		SL.Metric.set('total_scripts',  summary.total_scripts  || 0);
		SL.Metric.set('total_styles',   summary.total_styles   || 0);
		SL.Metric.set('render_blocking', summary.render_blocking || 0, summary.render_blocking > 0 ? 'critical' : 'ok');
		SL.Metric.set('duplicate_libs',  summary.duplicate_libraries || 0, summary.duplicate_libraries > 0 ? 'warn' : 'ok');

		const assets = data.assets || [];
		const tbody  = document.getElementById('sl-asset-tbody');
		if (!tbody) return;

		if (assets.length === 0) {
			SL.Table.empty('sl-asset-tbody', 'No asset data yet. Load a frontend page.', 5);
			return;
		}

		tbody.innerHTML = assets.map(function (a) {
			const blocking = a.render_blocking ? '1' : '0';
			const badgeHtml = a.render_blocking
				? '<span class="sl-badge sl-badge--critical">Blocking</span>'
				: '<span class="sl-badge sl-badge--ok">OK</span>';
			return '<tr data-type="' + SL.Utils.esc(a.type) + '" data-blocking="' + blocking + '">' +
				'<td class="sl-cell">' + SL.Utils.esc(a.plugin || '—') + '</td>' +
				'<td class="sl-cell sl-cell--mono">' + SL.Utils.esc(a.type) + '</td>' +
				'<td class="sl-cell sl-cell--mono">' + SL.Utils.esc(a.handle) + '</td>' +
				'<td class="sl-cell sl-cell--mono">' + SL.Utils.formatBytes(a.size_bytes) + '</td>' +
				'<td class="sl-cell">' + badgeHtml + '</td>' +
				'</tr>';
		}).join('');

		// Store assets for filter
		tbody._assets = assets;
	};

	// ── Page: Core Web Vitals ──────────────────────────────────────────────────
	SL.Pages.vitals = async function () {
		const periodEl  = document.getElementById('sl-vitals-period');
		const days      = periodEl ? periodEl.value : '30';
		const activeBtn = document.querySelector('.sl-device-filters .sl-filter-btn--active');
		const device    = activeBtn ? (activeBtn.dataset.device || 'all') : 'all';

		let data;
		try {
			data = await SL.API.get('/vitals?days=' + days + '&device=' + device);
		} catch (e) { return; }

		const avgs = data.averages || {};
		['lcp', 'cls', 'inp', 'fcp', 'ttfb'].forEach(function (metric) {
			const chip    = document.querySelector('[data-vital="' + metric + '"]');
			if (!chip) return;
			chip.classList.remove('sl-loading');
			const val     = avgs[metric];
			const valEl   = chip.querySelector('.sl-vital-value');
			const badgeEl = chip.querySelector('.sl-vital-badge');
			if (val != null) {
				if (valEl)   valEl.textContent   = SL.Utils.formatVital(metric, val);
				if (badgeEl) badgeEl.textContent = SL.Utils.vitalLabel(metric, val);
				chip.setAttribute('data-score', SL.Utils.vitalScore(metric, val));
			} else {
				if (valEl)   valEl.textContent   = '—';
				if (badgeEl) badgeEl.textContent = 'No data';
			}
		});

		const countEl = document.getElementById('sl-vitals-sample-count');
		if (countEl) countEl.textContent = (data.total_samples || 0) + ' samples collected';

		// Chart
		const canvas = document.getElementById('sl-vitals-chart');
		if (canvas && data.trend && data.trend.length > 0) {
			const metric = 'lcp';
			const t = VITAL_THRESHOLDS[metric];
			SL.Chart.line(canvas, data.trend, 'date',
				[{ key: 'avg_' + metric, color: '#7c3aed', label: 'LCP' }],
				t
			);
		}
	};

	// ── Page: Database ─────────────────────────────────────────────────────────
	SL.Pages.database = async function () {
		SL.Table.spinner('sl-db-tables-tbody', 6);
		SL.Table.spinner('sl-db-slow-tbody', 4);

		let data;
		try {
			data = await SL.API.get('/database/scan');
		} catch (e) {
			SL.Table.empty('sl-db-tables-tbody', 'Scan failed: ' + e.message, 6);
			SL.Table.empty('sl-db-slow-tbody', '', 4);
			return;
		}

		const summary = data.summary || {};
		const score   = summary.health_score || 0;
		const scoreSev = score >= 70 ? 'ok' : score >= 40 ? 'warn' : 'critical';
		SL.Metric.set('health_score',  score,                         scoreSev);
		SL.Metric.set('query_count',   summary.query_count   || 0);
		SL.Metric.set('slow_queries',  summary.slow_queries  || 0,   summary.slow_queries > 0 ? 'warn' : 'ok');
		SL.Metric.set('autoload_kb',   summary.autoload_kb   || 0);

		// Autoload panel
		const autoloadEl = document.getElementById('sl-db-autoload');
		if (autoloadEl && data.autoload) {
			const a = data.autoload;
			autoloadEl.innerHTML =
				'<p><strong>' + SL.Utils.esc(a.total_kb) + ' KB</strong> autoloaded on every request</p>' +
				'<p class="sl-muted">' + SL.Utils.esc(a.option_count) + ' autoloaded options</p>' +
				(a.severity !== 'ok' ? '<span class="sl-badge sl-badge--' + SL.Utils.esc(a.severity) + '">' + SL.Utils.esc(a.severity) + '</span>' : '');
		}

		// Transients panel
		const transientsEl = document.getElementById('sl-db-transients');
		if (transientsEl && data.transients) {
			const t = data.transients;
			transientsEl.innerHTML =
				'<p><strong>' + SL.Utils.esc(t.expired_count) + '</strong> expired transients</p>' +
				'<p><strong>' + SL.Utils.esc(t.total_count) + '</strong> total transients</p>';
		}

		// Table health
		const tables = data.tables || [];
		const tablesTbody = document.getElementById('sl-db-tables-tbody');
		if (tablesTbody) {
			if (tables.length === 0) {
				SL.Table.empty('sl-db-tables-tbody', 'No table data available', 6);
			} else {
				tablesTbody.innerHTML = tables.map(function (t) {
					const fragSev = t.fragmentation_pct > 20 ? (t.fragmentation_pct > 50 ? 'critical' : 'warn') : 'ok';
					return '<tr>' +
						'<td class="sl-cell sl-cell--mono">' + SL.Utils.esc(t.table_name) + '</td>' +
						'<td class="sl-cell">' + SL.Utils.esc(t.engine) + '</td>' +
						'<td class="sl-cell sl-cell--mono">' + SL.Utils.esc(parseInt(t.rows).toLocaleString()) + '</td>' +
						'<td class="sl-cell sl-cell--mono">' + SL.Utils.formatBytes(t.data_bytes) + '</td>' +
						'<td class="sl-cell sl-cell--mono">' + SL.Utils.formatBytes(t.index_bytes) + '</td>' +
						'<td class="sl-cell"><span class="sl-badge sl-badge--' + fragSev + '">' + SL.Utils.esc(t.fragmentation_pct) + '%</span></td>' +
						'</tr>';
				}).join('');
			}
		}

		// Slow queries
		const slowQueries = data.slow_queries || [];
		const slowTbody   = document.getElementById('sl-db-slow-tbody');
		if (slowTbody) {
			if (slowQueries.length === 0) {
				SL.Table.empty('sl-db-slow-tbody', 'No slow queries detected (\u2265200ms)', 4);
			} else {
				slowTbody.innerHTML = slowQueries.map(function (q) {
					const sql = (q.sql || q.query || '').substring(0, 120) + ((q.sql || q.query || '').length > 120 ? '\u2026' : '');
					return '<tr>' +
						'<td class="sl-cell sl-cell--mono"><span class="sl-badge sl-badge--warn">' + SL.Utils.formatMs(q.duration_ms) + '</span></td>' +
						'<td class="sl-cell sl-cell--mono" style="max-width:400px;overflow:hidden;text-overflow:ellipsis">' + SL.Utils.esc(sql) + '</td>' +
						'<td class="sl-cell">' + SL.Utils.esc(q.plugin || '—') + '</td>' +
						'<td class="sl-cell">' + SL.Utils.esc(q.hook || '—') + '</td>' +
						'</tr>';
				}).join('');
			}
		}
	};

	// ── Page: Waterfall ────────────────────────────────────────────────────────
	SL.Pages.waterfall = async function () {
		const container = document.getElementById('sl-waterfall-container');
		const emptyEl   = document.getElementById('sl-waterfall-empty');
		if (!container) return;

		let data;
		try {
			data = await SL.API.get('/plugins/profiles');
		} catch (e) {
			if (emptyEl) emptyEl.hidden = false;
			return;
		}

		const plugins = data.plugins || [];
		if (plugins.length === 0) {
			if (emptyEl) emptyEl.hidden = false;
			return;
		}
		if (emptyEl) emptyEl.hidden = true;

		if (window.SpeedLensAdmin && window.SpeedLensAdmin.Waterfall) {
			window.SpeedLensAdmin.Waterfall.draw(container, plugins);
		}
	};

	// ── Page: Monitoring ───────────────────────────────────────────────────────
	SL.Pages.monitoring = async function () {
		const activeBtn = document.querySelector('#sl-rum-device-filters .sl-filter-btn--active');
		const device    = activeBtn ? (activeBtn.dataset.device || 'all') : 'all';

		let data;
		try {
			data = await SL.API.get('/vitals?days=30&device=' + device);
		} catch (e) { return; }

		const avgs    = data.averages || {};
		const noticeEl = document.getElementById('sl-rum-notice');
		if (noticeEl) noticeEl.hidden = (data.total_samples || 0) > 0;

		['lcp', 'cls', 'inp', 'fcp', 'ttfb'].forEach(function (metric) {
			const chip  = document.querySelector('#sl-rum-vitals [data-vital="' + metric + '"]');
			if (!chip) return;
			chip.classList.remove('sl-loading');
			const val = avgs[metric];
			const valEl   = chip.querySelector('.sl-vital-value');
			const badgeEl = chip.querySelector('.sl-vital-badge');
			if (val != null) {
				if (valEl)   valEl.textContent   = SL.Utils.formatVital(metric, val);
				if (badgeEl) badgeEl.textContent = SL.Utils.vitalLabel(metric, val);
				chip.setAttribute('data-score', SL.Utils.vitalScore(metric, val));
			}
		});

		const infoEl = document.getElementById('sl-rum-sample-info');
		if (infoEl) infoEl.textContent = (data.total_samples || 0) + ' samples in the last 30 days';

		// Device breakdown
		const breakdownTbody = document.getElementById('sl-rum-device-tbody');
		if (breakdownTbody && data.by_device) {
			breakdownTbody.innerHTML = Object.entries(data.by_device).map(function (entry) {
				const dev = entry[0]; const stats = entry[1];
				return '<tr>' +
					'<td class="sl-cell">' + SL.Utils.esc(dev) + '</td>' +
					'<td class="sl-cell sl-cell--mono">' + (stats.count || 0) + '</td>' +
					'<td class="sl-cell sl-cell--mono">' + SL.Utils.formatVital('lcp', stats.avg_lcp) + '</td>' +
					'<td class="sl-cell sl-cell--mono">' + (stats.avg_cls != null ? parseFloat(stats.avg_cls).toFixed(3) : '—') + '</td>' +
					'<td class="sl-cell sl-cell--mono">' + SL.Utils.formatVital('inp', stats.avg_inp) + '</td>' +
					'</tr>';
			}).join('');
		}

		// Trend chart
		const canvas = document.getElementById('sl-rum-trend-chart');
		if (canvas && data.trend && data.trend.length > 0) {
			SL.Chart.line(canvas, data.trend, 'date',
				[{ key: 'avg_lcp', color: '#7c3aed', label: 'LCP' }],
				VITAL_THRESHOLDS.lcp
			);
		}
	};

	// ── Page: Insights ─────────────────────────────────────────────────────────
	SL.Pages.insights = function () {
		const typeInput = document.getElementById('sl-analysis-type');
		const outputEl  = document.getElementById('sl-system-output');
		const aiOutputEl = document.getElementById('sl-ai-output');

		// Analysis type tabs
		const analysisTabs = document.getElementById('sl-analysis-tabs');
		if (analysisTabs) {
			analysisTabs.querySelectorAll('.sl-tab').forEach(function (tab) {
				tab.addEventListener('click', function () {
					analysisTabs.querySelectorAll('.sl-tab').forEach(function (t) {
						t.classList.remove('sl-tab--active');
					});
					tab.classList.add('sl-tab--active');
					if (typeInput) typeInput.value = tab.dataset.tab;
				});
			});
		}
	};

	// ── Page: Reports ──────────────────────────────────────────────────────────
	SL.Pages.reports = async function (page) {
		page = page || 1;
		SL.Table.spinner('sl-reports-tbody', 6);

		let data;
		try {
			data = await SL.API.get('/snapshots?page=' + page + '&per_page=25');
		} catch (e) {
			SL.Table.empty('sl-reports-tbody', 'Failed to load: ' + e.message, 6);
			return;
		}

		const snapshots  = data.snapshots || data.items || [];
		const total      = data.total || 0;
		const perPage    = 25;
		const totalPages = Math.ceil(total / perPage);

		// Summary
		SL.Metric.set('total_snapshots', total);

		const tbody = document.getElementById('sl-reports-tbody');
		if (!tbody) return;

		if (snapshots.length === 0) {
			SL.Table.empty('sl-reports-tbody', 'No snapshots yet. Load a frontend page to capture data.', 6);
			return;
		}

		tbody.innerHTML = snapshots.map(function (s) {
			const loadMs = s.load_time_ms || s.total_time_ms || 0;
			const sev    = loadMs > 2000 ? 'critical' : loadMs > 1000 ? 'warn' : 'ok';
			const date   = s.created_at ? s.created_at.substring(0, 16).replace('T', ' ') : '—';
			return '<tr data-id="' + SL.Utils.esc(s.id) + '" style="cursor:pointer">' +
				'<td class="sl-cell sl-cell--mono">' + SL.Utils.esc(date) + '</td>' +
				'<td class="sl-cell" style="max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + SL.Utils.esc(s.url || '—') + '</td>' +
				'<td class="sl-cell sl-cell--mono"><span class="sl-badge sl-badge--' + sev + '">' + SL.Utils.formatMs(loadMs) + '</span></td>' +
				'<td class="sl-cell sl-cell--mono">' + (s.query_count || '—') + '</td>' +
				'<td class="sl-cell sl-cell--mono">' + SL.Utils.formatBytes(s.peak_memory || 0) + '</td>' +
				'</tr>';
		}).join('');

		// Row click → detail
		tbody.querySelectorAll('tr[data-id]').forEach(function (row) {
			row.addEventListener('click', async function () {
				const id = row.dataset.id;
				try {
					const snap = await SL.API.get('/snapshots/' + id);
					const titleEl = document.getElementById('sl-snapshot-detail-title');
					const bodyEl  = document.getElementById('sl-snapshot-detail-body');
					if (titleEl) titleEl.textContent = 'Snapshot #' + id;
					if (bodyEl) {
						bodyEl.innerHTML = '<pre style="font-size:11px;overflow:auto;background:var(--sl-bg);padding:12px;border-radius:6px;max-height:400px">' +
							SL.Utils.esc(JSON.stringify(snap, null, 2)) + '</pre>';
					}
					SL.UI.openDetail('sl-snapshot-detail');
				} catch (e) {}
			});
		});

		// Pagination
		const pagEl = document.getElementById('sl-reports-pagination');
		if (pagEl && totalPages > 1) {
			let html = '';
			if (page > 1)        html += '<a href="#" data-page="' + (page - 1) + '">&laquo;</a>';
			for (let i = 1; i <= totalPages; i++) {
				html += i === page
					? '<span class="current">' + i + '</span>'
					: '<a href="#" data-page="' + i + '">' + i + '</a>';
			}
			if (page < totalPages) html += '<a href="#" data-page="' + (page + 1) + '">&raquo;</a>';
			pagEl.innerHTML = html;
			pagEl.querySelectorAll('a[data-page]').forEach(function (a) {
				a.addEventListener('click', function (e) {
					e.preventDefault();
					SL.Pages.reports(parseInt(a.dataset.page, 10));
				});
			});
		} else if (pagEl) {
			pagEl.innerHTML = '';
		}
	};

	// ── Page: Settings ─────────────────────────────────────────────────────────
	SL.Pages.settings = async function () {
		// Init tabs
		SL.UI.tabs(document.querySelector('.sl-tab-bar'));

		// On AI tab open: load usage stats
		document.addEventListener('sl:tab-changed', async function (e) {
			if (e.detail && e.detail.tab === 'ai') {
				try {
					const usage = await SL.API.get('/ai/usage');
					const usageEl = document.getElementById('sl-ai-usage');
					if (usageEl && usage) {
						usageEl.innerHTML =
							'<p><strong>Today:</strong> ' + (usage.today_count || 0) + ' requests</p>' +
							'<p><strong>This month:</strong> ' + (usage.month_count || 0) + ' requests</p>' +
							'<p><strong>Total tokens:</strong> ' + (usage.total_tokens || 0).toLocaleString() + '</p>';
					}
				} catch (e) {}
			}
		});

		// Provider radio cards — sync active class
		document.querySelectorAll('.sl-provider-card input[type="radio"]').forEach(function (radio) {
			radio.addEventListener('change', function () {
				document.querySelectorAll('.sl-provider-card').forEach(function (c) {
					c.classList.remove('sl-provider-card--active');
				});
				if (radio.checked) {
					radio.closest('.sl-provider-card').classList.add('sl-provider-card--active');
				}
			});
		});

		// API key show/hide toggles
		document.querySelectorAll('.sl-key-toggle').forEach(function (btn) {
			btn.addEventListener('click', function () {
				const input = btn.previousElementSibling;
				if (!input) return;
				const show = input.type === 'password';
				input.type = show ? 'text' : 'password';
				const icon = btn.querySelector('.dashicons');
				if (icon) {
					icon.className = 'dashicons ' + (show ? 'dashicons-hidden' : 'dashicons-visibility');
				}
			});
		});

		// Test connection buttons
		document.querySelectorAll('[data-action="test-connection"]').forEach(function (btn) {
			btn.addEventListener('click', async function () {
				const provider  = btn.dataset.provider;
				const statusEl  = document.querySelector('.sl-connection-status[data-provider="' + provider + '"]');
				btn.disabled    = true;
				const origText  = btn.textContent;
				btn.textContent = 'Testing\u2026';
				if (statusEl) { statusEl.textContent = ''; statusEl.className = 'sl-connection-status'; }
				try {
					const result = await SL.API.post('/ai/test-connection', { provider: provider });
					if (statusEl) {
						statusEl.textContent = result.message;
						statusEl.className   = 'sl-connection-status sl-connection-status--' + (result.success ? 'ok' : 'error');
					}
				} catch (e) {
					if (statusEl) { statusEl.textContent = 'Error: ' + e.message; statusEl.className = 'sl-connection-status sl-connection-status--error'; }
				} finally {
					btn.disabled    = false;
					btn.textContent = origText;
				}
			});
		});

		// Form submit
		const form = document.getElementById('sl-settings-form');
		if (form) {
			form.addEventListener('submit', async function (e) {
				e.preventDefault();
				const saveBtn = document.getElementById('sl-save-btn');
				if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = 'Saving\u2026'; }

				const formData = new FormData(form);
				const payload  = {};
				formData.forEach(function (val, key) { payload[key] = val; });

				// Checkboxes: FormData only includes checked ones — add unchecked as false
				form.querySelectorAll('input[type="checkbox"]').forEach(function (cb) {
					payload[cb.name] = cb.checked;
				});

				// Strip empty API key fields to avoid overwriting with blank
				['openai', 'claude', 'gemini', 'openrouter', 'custom'].forEach(function (p) {
					const k = 'ai_' + p + '_api_key';
					if (payload[k] === '' || payload[k] == null) delete payload[k];
				});

				// Remove nonce from payload (it's for CSRF, not REST)
				delete payload.speedlens_nonce;
				delete payload['_wpnonce'];

				try {
					const result = await SL.API.post('/settings', payload);
					SL.UI.feedback(result.message || 'Settings saved.', 'success');
				} catch (e) {
					SL.UI.feedback(e.message || 'Save failed.', 'error');
				} finally {
					if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = 'Save Settings'; }
				}
			});
		}
	};

	// ── Common Behaviors (all pages) ───────────────────────────────────────────
	SL.Pages.common = function () {
		// Global data-action delegation
		document.addEventListener('click', function (e) {
			const btn = e.target.closest('[data-action]');
			if (!btn) return;
			const action = btn.dataset.action;

			if (action === 'refresh-overview')  { SL.Pages.overview();         return; }
			if (action === 'refresh-plugins')   { SL.Pages.plugins(true);      return; }
			if (action === 'scan-database')     { SL.Pages.database();         return; }
			if (action === 'refresh-waterfall') { SL.Pages.waterfall();        return; }
			if (action === 'analyse-assets')    { SL.Pages.assets();           return; }
			if (action === 'run-system-analysis') {
				const typeInput = document.getElementById('sl-analysis-type');
				const outputEl  = document.getElementById('sl-system-output');
				const dataType  = typeInput ? typeInput.value : 'overview';
				if (outputEl) {
					outputEl.innerHTML = '<div class="sl-spinner" role="status"></div>';
					SL.API.post('/ai/explain', { data_type: dataType, ai: false })
						.then(function (res) {
							if (res.content) SL.Utils.renderMarkdown(res.content, outputEl);
							else outputEl.innerHTML = '<p class="sl-muted">No analysis data available.</p>';
						})
						.catch(function (err) {
							outputEl.innerHTML = '<p class="sl-muted">Error: ' + SL.Utils.esc(err.message) + '</p>';
						});
				}
				return;
			}
			if (action === 'run-ai-analysis') {
				const typeInput  = document.getElementById('sl-analysis-type');
				const aiOutputEl = document.getElementById('sl-ai-output');
				const dataType   = typeInput ? typeInput.value : 'overview';
				if (aiOutputEl) {
					aiOutputEl.innerHTML = '<div class="sl-spinner" role="status"></div>';
					SL.API.post('/ai/explain', { data_type: dataType, ai: true })
						.then(function (res) {
							if (res.content) SL.Utils.renderMarkdown(res.content, aiOutputEl);
							else aiOutputEl.innerHTML = '<p class="sl-muted">No AI response received.</p>';
						})
						.catch(function (err) {
							aiOutputEl.innerHTML = '<p class="sl-muted">Error: ' + SL.Utils.esc(err.message) + '</p>';
						});
				}
				return;
			}
			if (action === 'close-detail') {
				const panel = e.target.closest('.sl-detail-panel');
				if (panel) panel.hidden = true;
				return;
			}
		});

		// Global sortable table header delegation
		document.addEventListener('click', function (e) {
			const th = e.target.closest('.sl-th--sortable');
			if (th) SL.Table.sort(th);
		});

		// Global search input delegation
		document.querySelectorAll('.sl-search-input').forEach(function (input) {
			input.addEventListener('input', SL.Utils.debounce(function (e) {
				const table = document.querySelector('.sl-table');
				if (table) SL.Table.filter(e.target.value, table);
			}, 200));
		});

		// Global asset filter buttons
		document.querySelectorAll('.sl-filter-btn[data-filter]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				btn.closest('.sl-filter-bar').querySelectorAll('.sl-filter-btn').forEach(function (b) {
					b.classList.remove('sl-filter-btn--active');
				});
				btn.classList.add('sl-filter-btn--active');

				const filter = btn.dataset.filter;
				const tbody  = document.getElementById('sl-asset-tbody');
				if (!tbody) return;
				tbody.querySelectorAll('tr').forEach(function (row) {
					if (filter === 'all') { row.hidden = false; return; }
					if (filter === 'blocking') { row.hidden = row.getAttribute('data-blocking') !== '1'; return; }
					row.hidden = row.getAttribute('data-type') !== filter;
				});
			});
		});

		// Device filter buttons (vitals / monitoring pages)
		document.querySelectorAll('.sl-device-filters .sl-filter-btn[data-device]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				btn.closest('.sl-device-filters').querySelectorAll('.sl-filter-btn').forEach(function (b) {
					b.classList.remove('sl-filter-btn--active');
				});
				btn.classList.add('sl-filter-btn--active');
				const page = document.querySelector('.speedlens-wrap') && document.querySelector('.speedlens-wrap').dataset.slPage;
				if (page === 'vitals')     SL.Pages.vitals();
				if (page === 'monitoring') SL.Pages.monitoring();
			});
		});

		// Period select (vitals page)
		const periodEl = document.getElementById('sl-vitals-period');
		if (periodEl) {
			periodEl.addEventListener('change', function () { SL.Pages.vitals(); });
		}
	};

	// ── Router ─────────────────────────────────────────────────────────────────
	document.addEventListener('DOMContentLoaded', function () {
		const wrap = document.querySelector('.speedlens-wrap');
		const page = wrap ? (wrap.dataset.slPage || 'overview') : 'overview';

		SL.Pages.common();

		if (typeof SL.Pages[page] === 'function') {
			SL.Pages[page]();
		}
	});

})(window.SpeedLensAdmin = window.SpeedLensAdmin || {});
