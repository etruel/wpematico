/**
 * Schedule boxes of the campaign editor: core's own and the ones of add-ons.
 */
jQuery(function ($) {
	var cfg = window.wpematicoSchedule;

	// Everything is looked up inside its box, and on each call: the Wizard moves them around the page.
	function boxOf(el) {
		return $(el).closest('.wpematico-schedule');
	}

	function field($box, role) {
		return $box.find('[data-role="' + role + '"]');
	}

	function showParts($box) {
		var mode = field($box, 'sched_mode').val();
		$box.find('.wpematico-sched-part').each(function () {
			this.hidden = String($(this).data('modes')).split(' ').indexOf(mode) < 0;
		});
	}

	function times($box) {
		var $times = $box.find('.wpematico-time');
		$times.find('.wpematico-time-remove').prop('hidden', $times.length < 2);
		$box.find('.wpematico-time-add').prop('hidden', $times.length >= cfg.maxTimes);
	}

	function render($box, d) {
		var $p = $box.find('.wpematico-sched-preview').empty();
		if (!d.valid) {
			$p.append($('<p class="wpematico-sched-error">').text(d.message));
			return;
		}
		$p.append($('<p class="wpematico-sched-summary">').text(d.summary));
		$p.append($('<p class="wpematico-sched-next-title">').text(cfg.nextRuns));
		$p.append($('<ul class="wpematico-sched-next">').append($.map(d.next, function (when) {
			return $('<li>').text(when);
		})));
		$.each(d.notes || [], function (i, note) {
			$p.append($('<p class="description">').text(note));
		});
	}

	function preview($box) {
		var mine = ($box.data('seq') || 0) + 1, prefix = String($box.data('prefix') || '');
		var data = $.map($box.find(':input').serializeArray(), function (item) {
			return {name: item.name.slice(prefix.length), value: item.value};
		});
		data.push({name: 'action', value: 'wpematico_schedule_preview'}, {name: 'nonce', value: cfg.nonce});
		$box.data('seq', mine);
		$.post(ajaxurl, $.param(data), function (r) {
			if (mine !== $box.data('seq') || !r || !r.success) {
				return;
			}
			$box.data('invalid', !r.data.valid);
			if (r.data.valid && field($box, 'sched_mode').val() !== 'custom') {
				// The advanced field holds the current schedule, ready to fine-tune.
				field($box, 'cron_expr').val(r.data.period);
			}
			render($box, r.data);
		});
	}

	function changed($box) {
		clearTimeout($box.data('timer'));
		$box.data('timer', setTimeout(function () {
			preview($box);
		}, 300));
	}

	$(document)
		.on('change input', '.wpematico-schedule :input', function (e) {
			var $box = boxOf(this), role = $(this).data('role');
			if ('change' === e.type && 'sched_mode' === role) {
				showParts($box);
			}
			if ('cronperiod' === role) {
				if (!this.value) {
					return;
				}
				field($box, 'cron_expr').val(this.value);
			}
			changed($box);
		})
		.on('change', 'input[type="checkbox"]', function () {
			var box = this;
			$('.wpematico-schedule').each(function () {
				var toggle = $(this).data('toggle');
				if (toggle && $(box).is(toggle)) {
					this.hidden = !box.checked;
				}
			});
		})
		.on('click', '.wpematico-schedule [data-days]', function () {
			var days = String($(this).data('days')).split(','), $box = boxOf(this);
			$box.find('.wpematico-sched-day input').each(function () {
				this.checked = days.indexOf(this.value) >= 0;
			});
			changed($box);
		})
		.on('click', '.wpematico-time-add', function () {
			var $box = boxOf(this), $last = $box.find('.wpematico-time').last(), $new = $last.clone();
			var parts = String($new.find('input').val() || '03:00').split(':');
			// Same minutes as the others: one cron expression has one list of minutes.
			$new.find('input').val(('0' + ((parseInt(parts[0], 10) + 1) % 24)).slice(-2) + ':' + parts[1]);
			$last.after($new);
			times($box);
			changed($box);
		})
		.on('click', '.wpematico-time-remove', function () {
			var $box = boxOf(this);
			$(this).closest('.wpematico-time').remove();
			times($box);
			changed($box);
		});

	// A schedule that does not work is shown, not saved. On the buttons, so the
	// editor's own submit checks never start.
	$('#publish, #save-post').on('click', function (e) {
		var invalid = $('.wpematico-schedule').filter(function () {
			return $(this).data('invalid') && $($(this).data('toggle')).is(':checked');
		}).length;
		if (invalid) {
			e.preventDefault();
			window.alert(cfg.invalid);
		}
	});

	$('.wpematico-schedule').each(function () {
		showParts($(this));
		times($(this));
	});
});
