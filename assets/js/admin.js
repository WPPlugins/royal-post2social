(function ($) {
	'use strict';

	if (typeof window.rwspAdmin === 'undefined') {
		return;
	}

	const cfg = window.rwspAdmin;
	const i18n = cfg.i18n || {};

	function toast(icon, title, text) {
		if (typeof Swal !== 'undefined') {
			return Swal.fire({
				icon: icon,
				title: title || (icon === 'success' ? i18n.success : i18n.error),
				text: text || '',
				confirmButtonColor: '#2563eb'
			});
		}
		window.alert((title ? title + ': ' : '') + (text || ''));
	}

	function postAjax(action, data) {
		const payload = Object.assign({ action: action, nonce: cfg.nonce }, data || {});
		return $.ajax({
			url: cfg.ajaxUrl,
			method: 'POST',
			data: payload
		});
	}

	// Track last focused template textarea for tag chip insertion.
	let activeTextarea = null;
	$(document).on('focus', '.rwsp-template-input', function () {
		activeTextarea = this;
	});

	// Clickable tag chips.
	$(document).on('click', '.rwsp-tag-chip', function () {
		const $chip = $(this);
		const tag = $chip.data('tag');
		const el = activeTextarea || $('.rwsp-template-input').first()[0];
		if (!el || !tag) {
			return;
		}
		const start = el.selectionStart || 0;
		const end = el.selectionEnd || 0;
		const val = el.value;
		el.value = val.slice(0, start) + tag + val.slice(end);
		el.focus();
		el.selectionStart = el.selectionEnd = start + tag.length;

		$chip.addClass('is-inserted');
		window.setTimeout(function () {
			$chip.removeClass('is-inserted');
		}, 650);
	});

	// Live visual state for Auto-Publish Rules channel toggle switches.
	$(document).on('change', '.rwsp-rule-channel-toggle', function () {
		const $card = $(this).closest('.rwsp-rule-channel');
		const enabled = $(this).is(':checked');
		$card.toggleClass('is-enabled', enabled).toggleClass('is-disabled', !enabled);
	});

	// Show/hide Custom Field Date Meta Key when schedule mode changes.
	$(document).on('change', '.rwsp-schedule-mode-select', function () {
		const $box = $(this).closest('.rwsp-status-box');
		$box.find('.rwsp-schedule-meta-wrap').toggle($(this).val() === 'custom_field_date');
	});

	// Add & remove multiple status messages per channel in Auto-Publish Rules.
	function syncStatusRemoveButtons($wrap) {
		const $boxes = $wrap.find('.rwsp-status-box');
		$boxes.find('.rwsp-remove-status').toggle($boxes.length > 1);
	}

	$(document).on('click', '.rwsp-add-status', function () {
		const $btn = $(this);
		const cid = $btn.data('channel-id');
		const nextIdx = parseInt($btn.attr('data-next-idx'), 10) || 1;
		const $wrap = $btn.closest('.rwsp-rule-channel').find('.rwsp-statuses-wrap');
		const $clone = $wrap.find('.rwsp-status-box').first().clone();

		$clone.find('[name]').each(function () {
			const name = $(this).attr('name');
			if (name) {
				$(this).attr('name', name.replace(/channels\[\d+\]\[statuses\]\[\d+\]/, 'channels[' + cid + '][statuses][' + nextIdx + ']'));
			}
		});
		$wrap.append($clone);
		$btn.attr('data-next-idx', nextIdx + 1);
		syncStatusRemoveButtons($wrap);
	});

	$(document).on('click', '.rwsp-remove-status', function () {
		const $wrap = $(this).closest('.rwsp-statuses-wrap');
		if ($wrap.find('.rwsp-status-box').length <= 1) {
			return;
		}
		$(this).closest('.rwsp-status-box').remove();
		syncStatusRemoveButtons($wrap);
	});

	// Client-side nested tabs (Accounts sections, Scheduling Hub tabs, and SocialManager-style Direct platform selector).
	function activateLocalTab($root, target) {
		if (!$root.length || !target) {
			return;
		}
		const $tablist = $root.find('[role="tablist"]').first();
		$tablist.find('[data-rwsp-tab-target]').each(function () {
			const isMatch = $(this).attr('data-rwsp-tab-target') === target;
			$(this).toggleClass('is-active', isMatch).attr('aria-selected', isMatch ? 'true' : 'false');
		});

		const $panels = $root.find('[data-rwsp-tab-panel]').filter(function () {
			return $(this).closest('[data-rwsp-tabs]')[0] === $root[0];
		});
		$panels.each(function () {
			const isMatch = $(this).attr('data-rwsp-tab-panel') === target;
			$(this).toggleClass('is-active', isMatch).prop('hidden', !isMatch);
		});
	}

	$(document).on('click', '[data-rwsp-tabs] [data-rwsp-tab-target]', function () {
		const $btn = $(this);
		const target = $btn.attr('data-rwsp-tab-target');
		const $root = $btn.closest('[data-rwsp-tabs]');
		activateLocalTab($root, target);
	});

	$(document).on('click', '[data-rwsp-switch-tab]', function () {
		const target = $(this).attr('data-rwsp-switch-tab');
		const $root = $(this).closest('[data-rwsp-tabs]');
		activateLocalTab($root, target);
	});

	// `{` inline autocomplete on template inputs.
	let $acBox = null;
	function closeAutocomplete() {
		if ($acBox) {
			$acBox.remove();
			$acBox = null;
		}
	}

	$(document).on('keyup', '.rwsp-template-input', function (e) {
		if (e.key === 'Escape') {
			closeAutocomplete();
			return;
		}
		const el = this;
		const pos = el.selectionStart || 0;
		const before = el.value.slice(0, pos);
		const match = before.match(/\{([a-zA-Z0-9_:]*)$/);
		if (!match) {
			closeAutocomplete();
			return;
		}
		const query = (match[1] || '').toLowerCase();
		const list = (cfg.tagChips || []).filter(function (c) {
			return c.tag.toLowerCase().indexOf(query) !== -1 || c.label.toLowerCase().indexOf(query) !== -1;
		}).slice(0, 10);

		if (!list.length) {
			closeAutocomplete();
			return;
		}

		closeAutocomplete();
		const rect = el.getBoundingClientRect();
		$acBox = $('<div class="rwsp-autocomplete-box"></div>').css({
			top: rect.bottom + window.scrollY + 4,
			left: rect.left + window.scrollX
		});

		list.forEach(function (item) {
			const $row = $('<div class="rwsp-autocomplete-item"></div>');
			$row.append($('<code></code>').text(item.tag));
			$row.append($('<span class="rwsp-muted"></span>').text(item.label));
			$row.on('mousedown', function (ev) {
				ev.preventDefault();
				const replaceStart = pos - match[0].length;
				el.value = el.value.slice(0, replaceStart) + item.tag + el.value.slice(pos);
				el.focus();
				el.selectionStart = el.selectionEnd = replaceStart + item.tag.length;
				closeAutocomplete();
			});
			$acBox.append($row);
		});

		$('body').append($acBox);
	});

	$(document).on('click', function (e) {
		if ($acBox && !$(e.target).closest('.rwsp-autocomplete-box, .rwsp-template-input').length) {
			closeAutocomplete();
		}
	});

	// Connect Hub or Direct Account.
	$(document).on('submit', '.rwsp-connect-form', function (e) {
		e.preventDefault();
		const $form = $(this);
		const provider = $form.data('provider');
		const formData = $form.serialize() + '&action=rwsp_connect_account&nonce=' + encodeURIComponent(cfg.nonce) + '&provider=' + encodeURIComponent(provider);

		if (typeof Swal !== 'undefined') {
			Swal.fire({ title: i18n.working, allowOutsideClick: false, didOpen: function () { Swal.showLoading(); } });
		}

		$.post(cfg.ajaxUrl, formData)
			.done(function (res) {
				if (res.success) {
					toast('success', i18n.success, res.data.message).then(function () { window.location.reload(); });
				} else {
					toast('error', i18n.error, (res.data && res.data.message) || i18n.requestFailed);
				}
			})
			.fail(function () { toast('error', i18n.error, i18n.requestFailed); });
	});

	// Account actions: sync, test, toggle, rename, delete.
	$(document).on('click', '.rwsp-sync-account', function () {
		const id = $(this).data('id');
		postAjax('rwsp_sync_account', { account_id: id }).done(function (res) {
			if (res.success) {
				toast('success', i18n.success, res.data.message).then(function () { window.location.reload(); });
			} else {
				toast('error', i18n.error, res.data.message);
			}
		});
	});

	$(document).on('click', '.rwsp-test-account', function () {
		const id = $(this).data('id');
		postAjax('rwsp_test_account', { account_id: id }).done(function (res) {
			toast(res.success ? 'success' : 'error', res.success ? i18n.success : i18n.error, res.data.message);
		});
	});

	$(document).on('click', '.rwsp-toggle-account', function () {
		const id = $(this).data('id');
		postAjax('rwsp_toggle_account', { account_id: id }).done(function (res) {
			if (res.success) {
				window.location.reload();
			} else {
				toast('error', i18n.error, res.data.message);
			}
		});
	});

	$(document).on('click', '.rwsp-rename-account', function () {
		const id = $(this).data('id');
		const current = $(this).data('label') || '';
		Swal.fire({
			title: i18n.renamePrompt,
			input: 'text',
			inputValue: current,
			showCancelButton: true,
			confirmButtonText: i18n.save,
			cancelButtonText: i18n.cancel
		}).then(function (r) {
			if (r.isConfirmed && r.value) {
				postAjax('rwsp_rename_account', { account_id: id, label: r.value }).done(function (res) {
					if (res.success) {
						window.location.reload();
					} else {
						toast('error', i18n.error, res.data.message);
					}
				});
			}
		});
	});

	$(document).on('click', '.rwsp-delete-account', function () {
		const id = $(this).data('id');
		Swal.fire({
			icon: 'warning',
			title: i18n.confirm,
			showCancelButton: true,
			confirmButtonColor: '#dc2626',
			confirmButtonText: i18n.yesDelete,
			cancelButtonText: i18n.cancel
		}).then(function (r) {
			if (r.isConfirmed) {
				postAjax('rwsp_delete_account', { account_id: id }).done(function (res) {
					if (res.success) {
						window.location.reload();
					} else {
						toast('error', i18n.error, res.data.message);
					}
				});
			}
		});
	});

	$(document).on('click', '.rwsp-toggle-channel', function () {
		const id = $(this).data('id');
		postAjax('rwsp_toggle_channel', { channel_id: id }).done(function (res) {
			if (res.success) {
				window.location.reload();
			} else {
				toast('error', i18n.error, res.data.message);
			}
		});
	});

	// Save Rules.
	$(document).on('submit', '#rwsp-rules-form', function (e) {
		e.preventDefault();
		const data = $(this).serialize() + '&action=rwsp_save_rules&nonce=' + encodeURIComponent(cfg.nonce);
		$.post(cfg.ajaxUrl, data).done(function (res) {
			toast(res.success ? 'success' : 'error', res.success ? i18n.success : i18n.error, res.data.message);
		});
	});

	// Preview Status.
	$(document).on('click', '.rwsp-preview-btn', function () {
		const $box = $(this).closest('.rwsp-status-box');
		const tpl = $box.find('.rwsp-template-input').val();
		postAjax('rwsp_preview_status', {
			template: tpl,
			post_type: $(this).data('pt'),
			network: $(this).data('network')
		}).done(function (res) {
			if (res.success) {
				Swal.fire({
					title: res.data.post_title,
					html: '<pre style="text-align:start;white-space:pre-wrap;background:#f8fafc;padding:12px;border-radius:6px;max-height:320px;overflow:auto;"></pre>',
					didOpen: function (popup) {
						popup.querySelector('pre').textContent = res.data.preview;
					}
				});
			} else {
				toast('error', i18n.error, res.data.message);
			}
		});
	});

	// Test Send / Dry Run Latest Post.
	$(document).on('click', '.rwsp-test-latest', function () {
		const pt = $(this).data('pt');
		const dry = $(this).data('dry');
		postAjax('rwsp_test_send_latest', { post_type: pt, dry_run: dry }).done(function (res) {
			const detail = (res.data && res.data.details && res.data.details.length)
				? '\n' + res.data.details.join('\n')
				: '';
			toast(res.success ? 'success' : 'error', res.success ? i18n.success : i18n.error, (res.data.message || '') + detail);
		});
	});

	// Manual Composer: character counter + media picker + submit.
	let composerMediaIds = [];
	function updateComposerCounter() {
		const $ta = $('#rwsp-comp-content');
		if (!$ta.length) {
			return;
		}
		const len = ($ta.val() || '').length;
		let minLimit = 0;
		let selectedCount = 0;
		$('#rwsp-composer-form input[name="channel_ids[]"]').each(function () {
			const checked = $(this).is(':checked');
			$(this).closest('.rwsp-channel-item').toggleClass('is-selected', checked);
			if (checked) {
				selectedCount++;
				const lim = parseInt($(this).data('limit'), 10) || 0;
				if (lim > 0 && (minLimit === 0 || lim < minLimit)) {
					minLimit = lim;
				}
			}
		});
		const charsLabel = i18n.chars || 'chars';
		const $c = $('#rwsp-comp-counter');
		$c.text(minLimit > 0 ? (len + ' / ' + minLimit + ' ' + charsLabel) : (len + ' ' + charsLabel));
		$c.toggleClass('is-over', minLimit > 0 && len > minLimit);

		const $sel = $('#rwsp-comp-selected-count');
		if ($sel.length) {
			$sel.text(selectedCount + ' ' + (i18n.selected || 'selected'));
		}
	}

	$(document).on('input', '#rwsp-comp-content', updateComposerCounter);
	$(document).on('change', '#rwsp-composer-form input[name="channel_ids[]"]', updateComposerCounter);

	$(document).on('click', '#rwsp-comp-select-all', function () {
		$('#rwsp-composer-form input[name="channel_ids[]"]').prop('checked', true);
		updateComposerCounter();
	});

	$(document).on('click', '#rwsp-comp-clear-all', function () {
		$('#rwsp-composer-form input[name="channel_ids[]"]').prop('checked', false);
		updateComposerCounter();
	});

	if ($('#rwsp-composer-form').length) {
		updateComposerCounter();
	}

	let mediaFrame = null;
	$(document).on('click', '#rwsp-comp-pick-media', function (e) {
		e.preventDefault();
		if (typeof wp === 'undefined' || !wp.media) {
			return;
		}
		if (!mediaFrame) {
			mediaFrame = wp.media({
				title: i18n.selectMedia,
				button: { text: i18n.useMedia },
				multiple: true
			});
			mediaFrame.on('select', function () {
				const selection = mediaFrame.state().get('selection').toJSON();
				composerMediaIds = [];
				const $prev = $('#rwsp-comp-media-preview').empty();
				selection.forEach(function (att) {
					composerMediaIds.push(att.id);
					const thumb = (att.sizes && att.sizes.thumbnail && att.sizes.thumbnail.url) ? att.sizes.thumbnail.url : att.url;
					if (att.type === 'image') {
						$prev.append($('<img>').attr('src', thumb).attr('alt', att.alt || ''));
					} else {
						$prev.append($('<span class="rwsp-pill"></span>').text(att.filename || att.title));
					}
				});
				$('#rwsp-comp-clear-media').toggle(composerMediaIds.length > 0);
			});
		}
		mediaFrame.open();
	});

	$(document).on('click', '#rwsp-comp-clear-media', function () {
		composerMediaIds = [];
		$('#rwsp-comp-media-preview').empty();
		$(this).hide();
	});

	$(document).on('submit', '#rwsp-composer-form', function (e) {
		e.preventDefault();
		const channelIds = [];
		$(this).find('input[name="channel_ids[]"]:checked').each(function () {
			channelIds.push($(this).val());
		});

		Swal.fire({ title: i18n.working, allowOutsideClick: false, didOpen: function () { Swal.showLoading(); } });

		postAjax('rwsp_create_manual_post', {
			title: $('#rwsp-comp-title').val(),
			content: $('#rwsp-comp-content').val(),
			link_url: $('#rwsp-comp-link').val(),
			schedule_mode: $('#rwsp-comp-mode').val(),
			scheduled_at: $('#rwsp-comp-schedule').val(),
			channel_ids: channelIds,
			media_ids: composerMediaIds
		}).done(function (res) {
			if (res.success) {
				toast('success', i18n.success, res.data.message).then(function () {
					$('#rwsp-composer-form')[0].reset();
					composerMediaIds = [];
					$('#rwsp-comp-media-preview').empty();
					$('#rwsp-comp-clear-media').hide();
					updateComposerCounter();
				});
			} else {
				toast('error', i18n.error, (res.data && res.data.message) || i18n.requestFailed);
			}
		}).fail(function () { toast('error', i18n.error, i18n.requestFailed); });
	});

	// Posts List: Retry Target & Delete Post.
	$(document).on('click', '.rwsp-retry-target', function () {
		const tid = $(this).data('target-id');
		postAjax('rwsp_retry_target', { target_id: tid }).done(function (res) {
			toast(res.success ? 'success' : 'error', res.success ? i18n.success : i18n.error, res.data.message)
				.then(function () { window.location.reload(); });
		});
	});

	$(document).on('click', '.rwsp-delete-post', function () {
		const pid = $(this).data('post-id');
		Swal.fire({
			icon: 'warning',
			title: i18n.confirm,
			showCancelButton: true,
			confirmButtonColor: '#dc2626',
			confirmButtonText: i18n.yesDelete,
			cancelButtonText: i18n.cancel
		}).then(function (r) {
			if (r.isConfirmed) {
				postAjax('rwsp_delete_social_post', { post_id: pid }).done(function (res) {
					if (res.success) {
						window.location.reload();
					}
				});
			}
		});
	});

	// Logs: Inspect Payload & Clear Logs.
	$(document).on('click', '.rwsp-view-payload', function () {
		const payload = $(this).attr('data-payload') || '';
		const resp = $(this).attr('data-response') || '';
		let text = '';
		try {
			if (payload) {
				text += '=== PAYLOAD ===\n' + JSON.stringify(JSON.parse(payload), null, 2) + '\n\n';
			}
		} catch (err) {
			text += '=== PAYLOAD ===\n' + payload + '\n\n';
		}
		try {
			if (resp) {
				text += '=== RESPONSE ===\n' + JSON.stringify(JSON.parse(resp), null, 2);
			}
		} catch (err) {
			text += '=== RESPONSE ===\n' + resp;
		}

		Swal.fire({
			title: i18n.payloadDetails,
			width: 720,
			html: '<pre style="text-align:start;white-space:pre-wrap;font-size:12px;background:#0f172a;color:#e2e8f0;padding:12px;border-radius:8px;max-height:420px;overflow:auto;"></pre>',
			didOpen: function (popup) {
				popup.querySelector('pre').textContent = text;
			}
		});
	});

	$(document).on('click', '#rwsp-clear-logs', function () {
		Swal.fire({
			icon: 'warning',
			title: i18n.confirm,
			text: i18n.confirmClear,
			showCancelButton: true,
			confirmButtonColor: '#dc2626',
			confirmButtonText: i18n.yesDelete,
			cancelButtonText: i18n.cancel
		}).then(function (r) {
			if (r.isConfirmed) {
				postAjax('rwsp_clear_logs').done(function () { window.location.reload(); });
			}
		});
	});

	// Settings Save.
	$(document).on('submit', '#rwsp-settings-form', function (e) {
		e.preventDefault();
		const data = $(this).serialize() + '&action=rwsp_save_settings&nonce=' + encodeURIComponent(cfg.nonce);
		$.post(cfg.ajaxUrl, data).done(function (res) {
			toast(res.success ? 'success' : 'error', res.success ? i18n.success : i18n.error, res.data.message);
		});
	});

	// Metabox actions.
	$(document).on('click', '.rwsp-metabox-send-now', function () {
		const pid = $(this).data('post-id');
		postAjax('rwsp_metabox_send_now', { post_id: pid }).done(function (res) {
			toast(res.success ? 'success' : 'error', res.success ? i18n.success : i18n.error, res.data.message);
		});
	});

	$(document).on('click', '.rwsp-metabox-reset-sent', function () {
		const pid = $(this).data('post-id');
		postAjax('rwsp_metabox_reset_sent', { post_id: pid }).done(function (res) {
			if (res.success) {
				toast('success', i18n.success, res.data.message).then(function () { window.location.reload(); });
			}
		});
	});

	// Visual Calendar renderer (powered by authenticated REST API /rwsp/v1/calendar).
	let calYear = new Date().getFullYear();
	let calMonth = new Date().getMonth() + 1;

	function renderCalendar() {
		const $calRoot = $('#rwsp-calendar-root');
		if (!$calRoot.length) {
			return;
		}
		const months = i18n.months || [];
		const weekdays = i18n.weekdays || ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
		$('#rwsp-cal-title').text((months[calMonth - 1] || calMonth) + ' ' + calYear);

		$.ajax({
			url: cfg.restUrl + '/calendar',
			method: 'GET',
			headers: { 'X-WP-Nonce': cfg.restNonce },
			data: { year: calYear, month: calMonth }
		}).done(function (res) {
			const eventsByDay = {};
			((res && res.events) || []).forEach(function (ev) {
				if (!eventsByDay[ev.date]) {
					eventsByDay[ev.date] = [];
				}
				eventsByDay[ev.date].push(ev);
			});

			const $grid = $('#rwsp-cal-grid').empty();
			weekdays.forEach(function (d) {
				$grid.append($('<div class="rwsp-cal-dow"></div>').text(d));
			});

			const firstDow = new Date(calYear, calMonth - 1, 1).getDay();
			const daysInMonth = new Date(calYear, calMonth, 0).getDate();

			for (let i = 0; i < firstDow; i++) {
				$grid.append('<div class="rwsp-cal-cell is-empty"></div>');
			}

			const now = new Date();
			const todayIso = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');

			for (let day = 1; day <= daysInMonth; day++) {
				const iso = calYear + '-' + String(calMonth).padStart(2, '0') + '-' + String(day).padStart(2, '0');
				const $cell = $('<div class="rwsp-cal-cell"></div>');
				if (iso === todayIso) {
					$cell.addClass('is-today');
				}
				const $dayHeader = $('<div class="rwsp-cal-day"></div>');
				$dayHeader.append($('<span class="rwsp-cal-day-num"></span>').text(day));
				$cell.append($dayHeader);

				(eventsByDay[iso] || []).forEach(function (ev) {
					const cls = ev.status === 'failed' ? 'is-failed' : (ev.status === 'published' ? 'is-published' : '');
					const $ev = $('<div class="rwsp-cal-event ' + cls + '"></div>').text((ev.time ? ev.time + ' ' : '') + ev.title);
					$ev.on('click', function () {
						const lines = (ev.targets || []).map(function (t) {
							return (t.channel_name || t.network) + ': ' + t.status + (t.error_message ? ' (' + t.error_message + ')' : '');
						});
						Swal.fire({
							title: ev.title,
							html: '<p style="text-align:start;"></p><div style="text-align:start;font-size:12px;margin-top:8px;"></div>',
							didOpen: function (popup) {
								popup.querySelector('p').textContent = ev.content;
								popup.querySelector('div').textContent = lines.join(' | ');
							}
						});
					});
					$cell.append($ev);
				});

				$grid.append($cell);
			}
		});
	}

	function initCalendar() {
		if (!$('#rwsp-calendar-root').length) {
			return;
		}
		const now = new Date();
		calYear = now.getFullYear();
		calMonth = now.getMonth() + 1;
		renderCalendar();
	}

	$(document).on('click', '#rwsp-cal-prev', function () {
		calMonth--;
		if (calMonth < 1) {
			calMonth = 12;
			calYear--;
		}
		renderCalendar();
	});

	$(document).on('click', '#rwsp-cal-today', function () {
		const current = new Date();
		calYear = current.getFullYear();
		calMonth = current.getMonth() + 1;
		renderCalendar();
	});

	$(document).on('click', '#rwsp-cal-next', function () {
		calMonth++;
		if (calMonth > 12) {
			calMonth = 1;
			calYear++;
		}
		renderCalendar();
	});

	initCalendar();

	// Instant AJAX Tab Navigation (loads tabs, sub-tabs, and filters on click without full page reload).
	const $wrap = $('.rwsp-wrap');
	if ($wrap.length && $('#rwsp-tab-body').length) {
		let activeTabXhr = null;
		const allowedParamKeys = ['view', 'pt', 'act', 'status', 'source', 'provider', 's', 'paged'];

		function parsePluginUrl(href) {
			if (!href || href.charAt(0) === '#') {
				return null;
			}
			let urlObj;
			try {
				urlObj = new URL(href, window.location.href);
			} catch (err) {
				return null;
			}
			if (urlObj.origin !== window.location.origin) {
				return null;
			}
			if (!/\/admin\.php$/i.test(urlObj.pathname)) {
				return null;
			}
			if (urlObj.searchParams.get('page') !== 'royal-post2social') {
				return null;
			}
			const tab = urlObj.searchParams.get('tab') || 'dashboard';
			const params = {};
			allowedParamKeys.forEach(function (k) {
				const v = urlObj.searchParams.get(k);
				if (v !== null && v !== '') {
					params[k] = v;
				}
			});
			return { tab: tab, params: params, url: urlObj.href };
		}

		function setActiveNavigation(tabSlug) {
			$wrap.attr('data-active-tab', tabSlug);
			$('.rwsp-nav .rwsp-nav-item').each(function () {
				$(this).toggleClass('is-active', $(this).data('tab') === tabSlug);
			});

			// Keep WordPress admin left-sidebar submenu highlight synchronized.
			const targetSub = tabSlug === 'dashboard' ? 'royal-post2social' : 'royal-post2social&tab=' + tabSlug;
			const $submenuLinks = $('#toplevel_page_royal-post2social .wp-submenu a');
			if ($submenuLinks.length) {
				$submenuLinks.removeClass('current').closest('li').removeClass('current');
				$submenuLinks.each(function () {
					const h = $(this).attr('href') || '';
					if (h === 'admin.php?page=' + targetSub || h.endsWith('page=' + targetSub)) {
						$(this).addClass('current').closest('li').addClass('current');
					}
				});
			}
		}

		function updateHeader(data) {
			const $header = $('#rwsp-page-header');
			if ($header.length && data.theme) {
				const prevTheme = $header.attr('data-theme');
				if (prevTheme) {
					$header.removeClass('rwsp-theme-' + prevTheme);
				}
				$header.addClass('rwsp-theme-' + data.theme).attr('data-theme', data.theme);
			}
			if (data.header_icon) {
				$('#rwsp-header-icon').attr('class', 'dashicons ' + data.header_icon);
			}
			if (typeof data.title === 'string') {
				$('#rwsp-header-title').text(data.title);
			}
			if (typeof data.subtitle === 'string') {
				$('#rwsp-header-subtitle').text(data.subtitle);
			}
			if (data.cta_href) {
				const $cta = $('#rwsp-hero-cta');
				$cta.attr('href', data.cta_href);
				if (data.cta_icon) {
					$cta.find('.rwsp-hero-cta-icon').attr('class', 'dashicons ' + data.cta_icon + ' rwsp-hero-cta-icon');
				}
				if (data.cta_label) {
					$cta.find('.rwsp-hero-cta-label').text(data.cta_label);
				}
			}
		}

		function initTabWidgets(data) {
			activeTextarea = null;
			closeAutocomplete();
			composerMediaIds = [];

			if ($('#rwsp-composer-form').length) {
				updateComposerCounter();
			}
			if ($('#rwsp-calendar-root').length) {
				initCalendar();
			}
			$(document).trigger('rwsp:tabLoaded', [data]);
		}

		function loadPluginUrl(targetUrl, pushHistory) {
			const parsed = parsePluginUrl(targetUrl);
			if (!parsed) {
				window.location.href = targetUrl;
				return;
			}

			if (activeTabXhr && activeTabXhr.readyState !== 4) {
				activeTabXhr.abort();
			}

			const $body = $('#rwsp-tab-body');
			const $progress = $('#rwsp-tab-progress');

			setActiveNavigation(parsed.tab);
			$body.addClass('is-loading').removeClass('is-entering');
			$progress.addClass('is-active');

			const queryData = Object.assign(
				{
					action: 'rwsp_load_tab',
					nonce: cfg.nonce,
					tab: parsed.tab
				},
				parsed.params
			);

			activeTabXhr = $.ajax({
				url: cfg.ajaxUrl,
				method: 'GET',
				cache: false,
				data: queryData
			});

			activeTabXhr.done(function (res) {
				if (!res || !res.success || !res.data || typeof res.data.html !== 'string') {
					window.location.href = parsed.url;
					return;
				}
				const data = res.data;
				$('.rwsp-notice').remove();
				setActiveNavigation(data.tab);
				updateHeader(data);

				$body.html(data.html).removeClass('is-loading');
				void $body[0].offsetWidth;
				$body.addClass('is-entering');

				if (pushHistory && window.history && typeof window.history.pushState === 'function') {
					window.history.pushState({ rwspUrl: parsed.url }, '', parsed.url);
				}

				initTabWidgets(data);
			}).fail(function (_jqXHR, textStatus) {
				if (textStatus === 'abort') {
					return;
				}
				window.location.href = parsed.url;
			}).always(function (_a, textStatus) {
				if (textStatus !== 'abort') {
					$progress.removeClass('is-active');
					$body.removeClass('is-loading');
				}
			});
		}

		// Intercept plugin navigation tabs, hero CTA, Quick Actions, sub-tabs, and internal links.
		$(document).on('click', '.rwsp-wrap a[href], #toplevel_page_royal-post2social .wp-submenu a[href]', function (e) {
			if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.which !== 1) {
				return;
			}
			const $link = $(this);
			if ($link.attr('target') === '_blank' || $link.is('[download]')) {
				return;
			}
			const href = $link.attr('href');
			const parsed = parsePluginUrl(href);
			if (!parsed) {
				return;
			}
			e.preventDefault();
			loadPluginUrl(parsed.url, true);
		});

		// Intercept GET filter forms inside tab views (Posts & Logs filters) for instant filtering.
		$(document).on('submit', '#rwsp-tab-body form[method="get"]', function (e) {
			const $form = $(this);
			if ($form.find('input[name="page"][value="royal-post2social"]').length === 0) {
				return;
			}
			e.preventDefault();
			const baseUrl = new URL('admin.php', window.location.href);
			const qs = $form.serialize();
			const target = baseUrl.pathname + (qs ? '?' + qs : '');
			loadPluginUrl(target, true);
		});

		// Support browser Back & Forward navigation cleanly.
		if (window.history && typeof window.history.replaceState === 'function') {
			window.history.replaceState({ rwspUrl: window.location.href }, '', window.location.href);
		}
		window.addEventListener('popstate', function (e) {
			const url = (e.state && e.state.rwspUrl) ? e.state.rwspUrl : window.location.href;
			if (parsePluginUrl(url)) {
				loadPluginUrl(url, false);
			}
		});
	}
})(jQuery);
