/**
 * Schedule box of the campaign editor.
 */
jQuery(function ($) {
	var cfg = window.wpematicoSchedule, timer = null, seq = 0, valid = true;
	var fields = '.wpematico-schedule :input';

	// The box is looked up on each call: the Wizard moves it around the page.
	function showParts() {
		var mode = $('#sched_mode').val();
		$('.wpematico-schedule .wpematico-sched-part').each(function () {
			this.hidden = String($(this).data('modes')).split(' ').indexOf(mode) < 0;
		});
	}

	function times() {
		var $times = $('.wpematico-schedule .wpematico-time');
		$times.find('.wpematico-time-remove').prop('hidden', $times.length < 2);
		$('.wpematico-schedule .wpematico-time-add').prop('hidden', $times.length >= cfg.maxTimes);
	}

	function render(d) {
		var $p = $('#wpematico-sched-preview').empty();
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

	function preview() {
		var mine = ++seq;
		var data = $(fields).serialize() + '&' + $.param({action: 'wpematico_schedule_preview', nonce: cfg.nonce});
		$.post(ajaxurl, data, function (r) {
			if (mine !== seq || !r || !r.success) {
				return;
			}
			valid = !!r.data.valid;
			if (valid && $('#sched_mode').val() !== 'custom') {
				// The advanced field holds the current schedule, ready to fine-tune.
				$('#cron_expr').val(r.data.period);
			}
			render(r.data);
		});
	}

	function changed() {
		clearTimeout(timer);
		timer = setTimeout(preview, 300);
	}

	$(document)
		.on('change', '#activated', function () {
			$('.wpematico-schedule').prop('hidden', !this.checked);
		})
		.on('change', '#sched_mode', showParts)
		.on('change input', fields, changed)
		.on('click', '.wpematico-schedule [data-days]', function () {
			var days = String($(this).data('days')).split(',');
			$('.wpematico-schedule input[name="sched_days[]"]').each(function () {
				this.checked = days.indexOf(this.value) >= 0;
			});
			changed();
		})
		.on('click', '.wpematico-time-add', function () {
			var $last = $('.wpematico-schedule .wpematico-time').last(), $new = $last.clone();
			var parts = String($new.find('input').val() || '03:00').split(':');
			// Same minutes as the others: one cron expression has one list of minutes.
			$new.find('input').val(('0' + ((parseInt(parts[0], 10) + 1) % 24)).slice(-2) + ':' + parts[1]);
			$last.after($new);
			times();
			changed();
		})
		.on('click', '.wpematico-time-remove', function () {
			$(this).closest('.wpematico-time').remove();
			times();
			changed();
		})
		.on('change', '#cronperiod', function () {
			if (this.value) {
				$('#cron_expr').val(this.value);
				changed();
			}
		});

	// A schedule that does not work is shown, not saved. On the buttons, so the
	// editor's own submit checks never start.
	$('#publish, #save-post').on('click', function (e) {
		if (!valid && $('#activated').is(':checked')) {
			e.preventDefault();
			window.alert(cfg.invalid);
		}
	});

	showParts();
	times();
});
