(function() {
	const themeKey = 'ggcms-theme';
	const tabAdsKey = 'ggcms-hidden-house-ads';
	const page = document.getElementById('reader-preferences');
	const themeForm = document.getElementById('preference-theme-form');
	const theme = document.getElementById('preference-theme');
	const themeStatus = document.getElementById('preference-theme-status');
	themeForm.hidden = false;
	try {
		const saved = localStorage.getItem(themeKey);
		theme.value = saved === 'light' || saved === 'dark' ? saved : '';
	} catch {
		themeStatus.textContent = 'Browser storage is unavailable.';
	}

	themeForm.addEventListener('submit', function(event) {
		event.preventDefault();
		try {
			if(theme.value === '') {
				localStorage.removeItem(themeKey);
			} else {
				localStorage.setItem(themeKey, theme.value);
			}
			window.location.replace('/user-preferences.php');
		} catch {
			themeStatus.textContent = 'The theme could not be saved in this browser.';
		}
	});

	const section = document.getElementById('preference-tab-ads');
	const list = document.getElementById('preference-tab-ad-list');
	const status = document.getElementById('preference-tab-ad-status');
	section.hidden = false;

	let hiddenCodes;
	try {
		const saved = JSON.parse(sessionStorage.getItem(tabAdsKey) || '[]');
		hiddenCodes = Array.isArray(saved) ? [...new Set(saved.filter(code =>
			typeof code === 'string' && /^[a-z0-9-]{1,64}$/.test(code)
		))] : [];
	} catch {
		status.textContent = 'The hidden ads for this tab could not be read.';
		return;
	}

	function restore(code) {
		const remaining = hiddenCodes.filter(hidden => hidden !== code);
		try {
			sessionStorage.setItem(tabAdsKey, JSON.stringify(remaining));
			hiddenCodes = remaining;
			return true;
		} catch {
			status.textContent = 'This tab could not restore the house ad.';
			return false;
		}
	}

	const restoredOnAccount = page.dataset.restoredHouseAd;
	function showTabAds() {
		list.replaceChildren();
		for(const code of hiddenCodes) {
			const item = document.createElement('li');
			const button = document.createElement('button');
			button.type = 'button';
			button.textContent = 'Restore';
			button.setAttribute('aria-label', 'Restore house ad ' + code);
			button.addEventListener('click', function() {
				if(restore(code)) {
					showTabAds();
				}
			});
			item.append(code + ' ', button);
			list.append(item);
		}
		status.textContent = hiddenCodes.length ? '' : 'No house ads hidden in this tab.';
	}

	showTabAds();
	if(hiddenCodes.includes(restoredOnAccount) && restore(restoredOnAccount)) {
		showTabAds();
	}
})();
