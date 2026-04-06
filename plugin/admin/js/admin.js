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

	$(document).ready(function () {

		// Toggle custom URL field based on provider selection.
		$('.dwap-provider-select').on('change', function () {
			var $row = $(this).closest('table').find('.dwap-custom-url-row');
			if ($(this).val() === 'custom') {
				$row.show();
			} else {
				$row.hide();
			}
		});

		// Update provider links on select change.
		$('#dwap-text-provider').on('change', function () {
			updateProviderLink('text', $(this).val());
		});
		$('#dwap-image-provider').on('change', function () {
			updateProviderLink('image', $(this).val());
		});

		// Toggle Pixazo model dropdown vs text input.
		$('#dwap-image-provider').on('change', function () {
			if ($(this).val() === 'pixazo') {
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

		// Fetch models button (OpenRouter).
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

			$btn.prop('disabled', true);
			$status.text(dwapAjax.i18n?.generating || 'Generating...');

			$.post(dwapAjax.ajaxUrl, {
				action: 'dwap_generate_article',
				nonce: dwapAjax.nonce,
				prompt_id: promptId
			}, function (response) {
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
