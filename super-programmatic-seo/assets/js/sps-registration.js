/**
 * SPS Registration card behaviour (FREE).
 *
 * Externalised from the former inline admin_footer script. Configuration
 * (ajaxurl, nonce and UI strings) is provided via the `SPS_MASTER` object
 * created with wp_localize_script().
 *
 * @package Super_Programmatic_SEO
 */
(function () {
	var cfg = window.SPS_MASTER || {};
	var box = document.getElementById('sps-master-register');
	if (!box) { return; }

	var msg = document.getElementById('sps-master-message');
	var reqBtn = document.getElementById('sps-master-request');
	var verBtn = document.getElementById('sps-master-verify');

	function post(action, data, cb) {
		var body = new URLSearchParams();
		body.append('action', action);
		body.append('nonce', cfg.nonce);
		for (var k in data) {
			if (Object.prototype.hasOwnProperty.call(data, k)) {
				body.append(k, data[k]);
			}
		}
		fetch(cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json(); })
			.then(cb);
	}

	function showError(res) {
		msg.textContent = (res && res.data && res.data.message) ? res.data.message : cfg.error;
	}

	if (reqBtn) {
		reqBtn.addEventListener('click', function () {
			msg.textContent = cfg.sending;
			post('sps_request_otp', {
				user_name: document.getElementById('sps-master-name').value,
				user_email: document.getElementById('sps-master-email').value,
				marketing_consent: document.getElementById('sps-master-consent').checked ? 'true' : 'false'
			}, function (res) {
				if (res && res.success) {
					document.getElementById('sps-master-otp-wrap').style.display = 'block';
					verBtn.style.display = 'inline-block';
					reqBtn.style.display = 'none';
					msg.textContent = (res.data && res.data.message) ? res.data.message : cfg.sent;
				} else {
					showError(res);
				}
			});
		});
	}

	if (verBtn) {
		verBtn.addEventListener('click', function () {
			msg.textContent = cfg.verifying;
			post('sps_verify_otp', {
				user_email: document.getElementById('sps-master-email').value,
				otp_code: document.getElementById('sps-master-otp').value
			}, function (res) {
				if (res && res.success) {
					window.location.reload();
				} else {
					showError(res);
				}
			});
		});
	}
})();
