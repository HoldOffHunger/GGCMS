<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.
	$escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	$text = fn($key) => $this->PreferenceText(['key'=>$key]);
	$browser_keys = ['storage_unavailable', 'theme_failed', 'tab_read_failed', 'tab_restore_failed', 'restore', 'restore_ad', 'empty_tab'];
	$browser_text = array_combine($browser_keys, array_map($text, $browser_keys));
	$language = $this->handler->language;
	$languages = $language->GetListOfSupportedLanguageCodes();
	$native_names = $language->GetListOfNativeLanguageNames();
	$default = $language->default_language_code;
	$current = $language->GetLanguageCode();
?>
<main class="width-90percent horizontal-center margin-top-22px" id="reader-preferences"
	data-preferences-text="<?= $escape(json_encode($browser_text, JSON_UNESCAPED_UNICODE)) ?>"
	data-restored-house-ad="<?= $escape($this->restored_house_ad) ?>">
	<h1><?= $escape($text('title')) ?></h1>
	<?php if($this->preference_message !== '') { ?>
		<p role="status"><?= $escape($this->preference_message) ?></p>
	<?php } ?>

	<h2><?= $escape($text('language')) ?></h2>
	<form method="get" action="/user-preferences.php">
		<?php // Keep language changes off the cacheable, language-only 301 path. ?>
		<input type="hidden" name="preferences" value="1">
		<label for="preference-language"><?= $escape($text('site_language')) ?></label>
		<select id="preference-language" name="language">
			<?php foreach($languages as $code => $name) { ?>
				<option value="<?= $escape($code) ?>"<?= $current === $code ? ' selected' : '' ?>>
					<?= $escape(($native_names[$code] ?? $name) . ($code === $default ? ' (' . $text('site_default') . ')' : '')) ?>
				</option>
			<?php } ?>
		</select>
		<button type="submit"><?= $escape($text('save_language')) ?></button>
	</form>

	<h2><?= $escape($text('appearance')) ?></h2>
	<form id="preference-theme-form" hidden>
		<label for="preference-theme"><?= $escape($text('theme')) ?></label>
		<select id="preference-theme">
			<option value=""><?= $escape($text('follow_device')) ?></option>
			<option value="light"><?= $escape($text('light')) ?></option>
			<option value="dark"><?= $escape($text('dark')) ?></option>
		</select>
		<button type="submit"><?= $escape($text('save_theme')) ?></button>
		<p id="preference-theme-status" role="status"></p>
	</form>
	<noscript><p><?= $escape($text('javascript_required')) ?></p></noscript>

	<?php if($this->username_token !== '') { // J-294: a username for accounts that have none ?>
		<h2><?= $escape($text('username_heading')) ?></h2>
		<?php if($this->current_username !== '') { ?>
			<p><?= $escape(sprintf($text('username_current'), $this->current_username)) ?></p>
		<?php } else { ?>
			<p><?= $escape($text('username_choose')) ?></p>
			<form method="post" action="/user-preferences.php">
				<input type="hidden" name="username_token" value="<?= $escape($this->username_token) ?>">
				<label for="preference-username"><?= $escape($text('username_label')) ?></label>
				<input id="preference-username" name="username" type="text" required
					maxlength="<?= (int)Usernames::MAX_LENGTH ?>" value="<?= $escape($this->username_attempt) ?>">
				<button type="submit" name="set_username" value="1"><?= $escape($text('save_username')) ?></button>
			</form>
		<?php } ?>
	<?php } ?>

	<?php if($this->devices_token !== '') { // J-244: where this account stays signed in ?>
		<h2 id="trusted-devices"><?= $escape($text('devices')) ?></h2>
		<p><?= $escape(sprintf($text('devices_about'), TrustedDevices::LIFETIME_DAYS)) ?></p>
		<form method="post" action="/user-preferences.php">
			<input type="hidden" name="devices_token" value="<?= $escape($this->devices_token) ?>">
			<?php if($this->trusted_devices) { ?>
				<ul>
					<?php foreach($this->trusted_devices as $device) {
						$device_name = $device['Label'] !== '' ? $device['Label'] : $text('device_unknown'); ?>
						<li>
							<strong><?= $escape($device_name) ?></strong><?= (int)$device['id'] === $this->current_device_id ? ' (' . $escape($text('device_this')) . ')' : '' ?><br>
							<?= $escape(sprintf($text('device_dates'), substr($device['OriginalCreationDate'], 0, 10), substr($device['LastSeen'], 0, 10), substr($device['ExpirationDate'], 0, 10))) ?><br>
							<button type="submit" name="sign_out_device" value="<?= (int)$device['id'] ?>"
								aria-label="<?= $escape(sprintf($text('device_sign_out_named'), $device_name)) ?>"><?= $escape($text('device_sign_out')) ?></button>
						</li>
					<?php } ?>
				</ul>
			<?php } else { ?>
				<p><?= $escape($text('devices_none')) ?></p>
			<?php } ?>
			<p><button type="submit" name="sign_out_everywhere" value="1"><?= $escape($text('devices_sign_out_all')) ?></button></p>
		</form>
	<?php } ?>

	<h2><?= $escape($text('hidden_ads')) ?></h2>
	<?php if($this->form_token !== '') { ?>
		<h3><?= $escape($text('hidden_account')) ?></h3>
		<?php if($this->hidden_house_ads) { ?>
			<form method="post" action="/user-preferences.php">
				<input type="hidden" name="preferences_token" value="<?= $escape($this->form_token) ?>">
				<ul>
					<?php foreach($this->hidden_house_ads as $code) { ?>
						<li><?= $escape($code) ?>
							<button type="submit" name="restore_house_ad" value="<?= $escape($code) ?>"
								aria-label="<?= $escape(sprintf($text('restore_ad'), $code)) ?>"><?= $escape($text('restore')) ?></button>
						</li>
					<?php } ?>
				</ul>
			</form>
		<?php } else { ?>
			<p><?= $escape($text('empty_account')) ?></p>
		<?php } ?>
	<?php } ?>
	<section id="preference-tab-ads" hidden>
		<h3><?= $escape($text('hidden_tab')) ?></h3>
		<ul id="preference-tab-ad-list"></ul>
		<p id="preference-tab-ad-status" role="status"></p>
	</section>
</main>
<script src="/javascript/user-preferences.js" defer></script>
<?php
	require_once(GGCMS_DIR . 'modules/spacing.php');
	require_once(GGCMS_DIR . 'modules/html/navigation.php');
	$navigation = new module_navigation([
		'globals'=>$this->handler->globals,
		'languageobject'=>$this->language_object,
		'domainobject'=>$this->domain_object,
		'divider'=>NULL,
	]);
	$navigation->DisplayBottomNavigation(['thispage'=>'ReaderPreferences']);
?>
