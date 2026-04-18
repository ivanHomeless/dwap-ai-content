/**
 * DWAP AI Content — Admin JavaScript
 */
(function ($) {
	'use strict';

	var providerLinks = {
		text: {
			openrouter: { url: 'https://openrouter.ai', label: 'openrouter.ai' },
			polza:      { url: 'https://polza.ai/?referral=eiUcCxvPsa', label: 'polza.ai' }
		},
		image: {
			pixazo: { url: 'https://pixazo.ai', label: 'pixazo.ai' },
			polza:  { url: 'https://polza.ai/?referral=eiUcCxvPsa', label: 'polza.ai' }
		}
	};

	function updateProviderLink(type, provider) {
		var $span = $('#dwap-' + type + '-provider-link');
		if (!$span.length) return;
		var link = providerLinks[type] && providerLinks[type][provider];
		if (link) {
			$span.html('<a href="' + link.url + '" target="_blank" rel="noopener" class="dwap-provider-link">' + link.label + ' ↗</a>');
		} else {
			$span.empty();
		}
	}

	/**
	 * Swap API key when provider changes.
	 * Saves current key to hidden per-provider field, loads new provider's key.
	 */
	function swapApiKey(type, oldProvider, newProvider) {
		var $keyInput = $('#dwap-' + type + '-api-key');
		if (!$keyInput.length) return;

		// Save current key to old provider's hidden field.
		var $oldHidden = $('#dwap-' + type + '-api-key-' + oldProvider);
		if ($oldHidden.length) {
			$oldHidden.val($keyInput.val());
		}

		// Load new provider's key.
		var $newHidden = $('#dwap-' + type + '-api-key-' + newProvider);
		$keyInput.val($newHidden.length ? $newHidden.val() : '');
	}

	$(document).ready(function () {

		// Track current provider for key swapping.
		var currentTextProvider = $('#dwap-text-provider').val();
		var currentImageProvider = $('#dwap-image-provider').val();

		// Toggle custom URL field based on provider selection.
		$('.dwap-provider-select').on('change', function () {
			var $row = $(this).closest('table').find('.dwap-custom-url-row');
			if ($(this).val() === 'custom') {
				$row.show();
			} else {
				$row.hide();
			}
		});

		// Text provider change: link, key swap, OpenRouter-only elements.
		$('#dwap-text-provider').on('change', function () {
			var newProvider = $(this).val();
			updateProviderLink('text', newProvider);
			swapApiKey('text', currentTextProvider, newProvider);
			currentTextProvider = newProvider;

			// Show/hide OpenRouter-only elements.
			if (newProvider === 'openrouter') {
				$('.dwap-openrouter-only').show();
			} else {
				$('.dwap-openrouter-only').hide();
				$('#dwap-text-models-list').hide();
			}
		});

		// Image provider change: link, key swap, Pixazo model toggle.
		$('#dwap-image-provider').on('change', function () {
			var newProvider = $(this).val();
			updateProviderLink('image', newProvider);
			swapApiKey('image', currentImageProvider, newProvider);
			currentImageProvider = newProvider;

			if (newProvider === 'pixazo') {
				$('#dwap-pixazo-models').show();
				$('#dwap-image-model-pixazo').prop('disabled', false);
				$('#dwap-other-image-model').hide();
				$('#dwap-image-model-text').prop('disabled', true);
			} else {
				$('#dwap-pixazo-models').hide();
				$('#dwap-image-model-pixazo').prop('disabled', true);
				$('#dwap-other-image-model').show();
				$('#dwap-image-model-text').prop('disabled', false);
			}
		});

		// Before form submit: sync current key to hidden field.
		$('form').on('submit', function () {
			var $textKey = $('#dwap-text-api-key');
			var $textProvider = $('#dwap-text-provider');
			if ($textKey.length && $textProvider.length) {
				var $hidden = $('#dwap-text-api-key-' + $textProvider.val());
				if ($hidden.length) {
					$hidden.val($textKey.val());
				}
			}

			var $imageKey = $('#dwap-image-api-key');
			var $imageProvider = $('#dwap-image-provider');
			if ($imageKey.length && $imageProvider.length) {
				var $hidden = $('#dwap-image-api-key-' + $imageProvider.val());
				if ($hidden.length) {
					$hidden.val($imageKey.val());
				}
			}
		});

		// Fetch models button (OpenRouter only).
		$('#dwap-fetch-text-models').on('click', function () {
			var $btn = $(this);
			var $list = $('#dwap-text-models-list');
			var $select = $('#dwap-text-models-select');

			$btn.prop('disabled', true).text(dwapAjax.i18n?.loading || 'Loading...');

			$.post(dwapAjax.ajaxUrl, {
				action: 'dwap_fetch_models',
				nonce: dwapAjax.nonce
			}, function (response) {
				$btn.prop('disabled', false).text(dwapAjax.i18n?.fetchModels || 'Fetch Models');

				if (response.success && response.data) {
					$select.empty();
					$.each(response.data, function (i, model) {
						$select.append(
							$('<option></option>')
								.val(model.id)
								.text(model.name || model.id)
						);
					});
					$list.show();

					$select.on('dblclick', 'option', function () {
						$('#dwap-text-model').val($(this).val());
						$list.hide();
					});
				} else {
					alert(response.data || 'Failed to fetch models.');
				}
			}).fail(function () {
				$btn.prop('disabled', false).text(dwapAjax.i18n?.fetchModels || 'Fetch Models');
				alert('Request failed.');
			});
		});

		// Generate article button.
		$('#dwap-generate-btn').on('click', function () {
			var $btn = $(this);
			var $status = $('#dwap-generate-status');
			var promptId = $('#dwap-prompt-select').val();
			var manualTopic = $('#dwap-manual-topic').val() || '';

			$btn.prop('disabled', true);
			$status.text(dwapAjax.i18n?.generating || 'Generating...');

			$.ajax({
				url: dwapAjax.ajaxUrl,
				method: 'POST',
				timeout: 300000, // 5 min — generation includes text + image + retries.
				data: {
					action: 'dwap_generate_article',
					nonce: dwapAjax.nonce,
					prompt_id: promptId,
					topic: manualTopic
				}
			}).done(function (response) {
				$btn.prop('disabled', false);

				if (response.success) {
					$status.text(dwapAjax.i18n?.success || 'Article created!');
					if (response.data && response.data.edit_url) {
						$status.html(
							'<a href="' + response.data.edit_url + '">' +
							(dwapAjax.i18n?.viewArticle || 'View Article') +
							'</a>'
						);
					}
				} else {
					$status.text(response.data || 'Generation failed.');
				}
			}).fail(function () {
				$btn.prop('disabled', false);
				$status.text('Request failed.');
			});
		});
	});
})(jQuery);
