/**
 * Campaign Wizard: shows the boxes of the campaign editor one step at a time.
 *
 * The real box is moved into the popup and put back in its place, so fields,
 * events and add-on scripts keep working.
 */
jQuery(document).ready(function ($) {
	var $form = $('#post'),
			$wizard = $('#wpematico-wizard');

	if (!$form.length || !$wizard.length) {
		return;
	}

	// Inside the form, so the fields of the box on screen are saved with the campaign.
	$wizard.appendTo($form);

	$('.wp-heading-inline').after($('<a href="#wizard" class="page-title-action thickbox_open"></a>').text(wpematico_object.text_wizard));

	// The first steps, in this order. Then the rest of the main column, the side one and Publish.
	var first = ['campaign_types', 'youtube-box', 'vimeo-box', 'googlenews-box', 'xml-campaign-box', 'bbpress-box', 'feeds-box', 'options-box', 'images-box', 'cron-box', 'template-box'],
			current = 'campaign_types',
			seen = {},
			$place = $('<span class="wpematico-wizard-place"></span>');

	function putBoxBack() {
		var $box = $wizard.find('.wizard-slot > .postbox');
		if ($box.length) {
			$place.after($box);
			$place.detach();
		}
	}

	// Boxes on screen right now: they depend on the campaign type, the add-ons and Screen Options.
	function getSteps() {
		var all = $('#poststuff .postbox').filter(function () {
			return this.id && $(this).is(':visible') && $.trim($(this).find('h2').first().text()) !== '';
		});
		var ids = all.map(function () {
			return this.id;
		}).get();
		var head = $.grep(first, function (id) {
			return $.inArray(id, ids) > -1;
		});
		var rest = all.filter(function () {
			return $.inArray(this.id, head) < 0 && this.id !== 'submitdiv';
		});
		var side = rest.filter(function () {
			return $(this).closest('#postbox-container-1').length > 0;
		});
		var main = rest.not(side);
		var steps = head.concat(main.map(function () {
			return this.id;
		}).get(), side.map(function () {
			return this.id;
		}).get());
		if ($.inArray('submitdiv', ids) > -1) {
			steps.push('submitdiv');
		}
		return steps;
	}

	function getColor($box) {
		var found = '';
		$box.find('> .postbox-header h2, > .postbox-header, > h2').each(function () {
			var style = window.getComputedStyle(this);
			if (style.backgroundColor !== 'transparent' && !/^rgba\(.*,\s*0\)$/.test(style.backgroundColor)) {
				found = style.backgroundColor;
			} else if (style.backgroundImage.indexOf('gradient') > -1) {
				found = (style.backgroundImage.match(/rgb\([^)]*\)/) || [''])[0];
			}
			return !found;
		});
		return found || '#c3c4c7';
	}

	function getName($box) {
		var $title = $box.find('h2').first().clone();
		$title.find('.help_tip, .dashicons, button, input, select, a').remove();
		return $.trim($title.text());
	}

	// Small screens: the list of steps drops down from the step name.
	var compact = window.matchMedia('(max-width: 782px), (max-height: 500px)');

	function toggleList(open) {
		$wizard.find('.wizard-main').toggleClass('list-open', open);
		$wizard.find('.wizard-heading').attr(compact.matches ? {role: 'button', tabindex: 0, 'aria-expanded': open} : {});
		if (open) {
			var item = $wizard.find('.wizard-steps li.current')[0];
			if (item) {
				item.scrollIntoView({block: 'nearest'});
			}
		}
	}

	function show(id) {
		putBoxBack();
		toggleList(false);

		var steps = getSteps();
		if (!steps.length) {
			return;
		}
		if ($.inArray(id, steps) < 0) {
			id = steps[0];
		}
		current = id;
		seen[id] = true;

		var index = $.inArray(id, steps),
				$list = $wizard.find('.wizard-steps').empty();

		$.each(steps, function (i, step) {
			var $box = $('#' + step),
					done = seen[step] && step !== id,
					$button = $('<button type="button"></button>').attr('data-step', step)
					.append($('<span class="wizard-number"></span>').text(done ? '✓' : i + 1))
					.append($('<span></span>').text(getName($box)));
			var $item = $('<li></li>').toggleClass('current', step === id).toggleClass('done', !!done).append($button);
			$item[0].style.setProperty('--step-color', getColor($box));
			$list.append($item);
		});

		var $box = $('#' + id),
				$heading = $wizard.find('.wizard-heading'),
				tip = $box.find('h2').first().find('[title-heltip]').attr('title-heltip') || '';

		$heading.text(getName($box))[0].style.setProperty('--step-color', getColor($box));
		$wizard.find('.wizard-help').html(tip).toggle(tip !== '');

		$box.before($place);
		$wizard.find('.wizard-slot').append($box);
		$box.find('.CodeMirror').each(function () {
			if (this.CodeMirror) {
				this.CodeMirror.refresh();
			}
		});

		var $count = $wizard.find('.wizard-count');
		$count.text($count.data('text').replace('%1$s', index + 1).replace('%2$s', steps.length));
		$wizard.find('.wizard-progress').css('width', (100 * (index + 1) / steps.length) + '%');
		$wizard.find('.wizard-prev').prop('disabled', index === 0);
		$wizard.find('.wizard-next').css('visibility', index < steps.length - 1 ? 'visible' : 'hidden');
		$wizard.find('.wizard-body').scrollTop(0);

		var item = $list.find('li.current')[0];
		if (item && item.scrollIntoView) {
			item.scrollIntoView({block: 'nearest'});
		}
		$('#tiptip_holder').hide();
	}

	function move(offset) {
		// The box on screen is out of its place, so it has to be back before counting.
		putBoxBack();
		var steps = getSteps();
		show(steps[$.inArray(current, steps) + offset]);
	}

	function open() {
		if ($wizard.hasClass('open')) {
			return;
		}
		disable_run_now();
		seen = {};
		$wizard.find('.wizard-title').append($('#titlewrap'));
		$('#title').attr('placeholder', $.trim($('#title-prompt-text').text()));
		$wizard.addClass('open');
		$('body').addClass('wpematico-wizard-open');
		show('campaign_types');
		$wizard.find('.wizard-window').trigger('focus');
	}

	function close() {
		if (!$wizard.hasClass('open')) {
			return;
		}
		putBoxBack();
		toggleList(false);
		$('#title').removeAttr('placeholder');
		$('#titlediv').prepend($('#titlewrap'));
		$('#title-prompt-text').toggleClass('screen-reader-text', $('#title').val() !== '');
		$wizard.removeClass('open');
		$('body').removeClass('wpematico-wizard-open');
		$('#tiptip_holder').hide();
	}

	$(document).on('click', '.thickbox_open', function (e) {
		e.preventDefault();
		open();
	});

	$wizard.on('click', '.wizard-steps button', function () {
		show($(this).attr('data-step'));
	});
	$wizard.on('click', '.wizard-heading', function () {
		if (compact.matches) {
			toggleList(!$wizard.find('.wizard-main').hasClass('list-open'));
		}
	});
	$wizard.on('keydown', '.wizard-heading', function (e) {
		if (compact.matches && (e.key === 'Enter' || e.key === ' ')) {
			e.preventDefault();
			$(this).trigger('click');
		}
	});
	$wizard.on('click', '.wizard-next', function () {
		move(1);
	});
	$wizard.on('click', '.wizard-prev', function () {
		move(-1);
	});
	$wizard.on('click', '.wizard-close', close);
	$wizard.on('click', function (e) {
		if (e.target === this) {
			close();
		}
	});
	$wizard.on('keydown', function (e) {
		if (e.key === 'Escape') {
			if ($wizard.find('.wizard-main').hasClass('list-open')) {
				toggleList(false);
			} else {
				close();
			}
		} else if (e.key === 'Enter' && $(e.target).is('input:not([type=submit])')) {
			// Enter in a field must not publish the campaign.
			e.preventDefault();
		}
	});

	// Saving from the Publish step: the box goes back first, so its errors show in place.
	$wizard.on('click', '.wizard-slot :submit, .wizard-slot a.submitdelete, .wizard-slot #post-preview', close);

	// Another campaign type has other boxes. Wait until the editor finishes showing them.
	$wizard.on('change', '#campaign_type', function () {
		setTimeout(function () {
			if ($wizard.hasClass('open')) {
				show(current);
			}
		}, 600);
	});
});
