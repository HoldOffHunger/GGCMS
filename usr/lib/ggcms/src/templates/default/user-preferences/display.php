<?php
	$escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	$language = $this->handler->language;
	$languages = $language->GetListOfSupportedLanguageCodes();
	$native_names = $language->GetListOfNativeLanguageNames();
	$default = $language->default_language_code;
	$current = $language->GetLanguageCode();
?>
<main class="width-90percent horizontal-center margin-top-22px" id="reader-preferences"
	data-restored-house-ad="<?= $escape($this->restored_house_ad) ?>">
	<h1>Reader preferences</h1>
	<?php if($this->preference_message !== '') { ?>
		<p role="status"><?= $escape($this->preference_message) ?></p>
	<?php } ?>

	<h2>Language</h2>
	<form method="get" action="/user-preferences.php">
		<?php // Keep language changes off the cacheable, language-only 301 path. ?>
		<input type="hidden" name="preferences" value="1">
		<label for="preference-language">Site language</label>
		<select id="preference-language" name="language">
			<?php foreach($languages as $code => $name) { ?>
				<option value="<?= $escape($code) ?>"<?= $current === $code ? ' selected' : '' ?>>
					<?= $escape(($native_names[$code] ?? $name) . ($code === $default ? ' (site default)' : '')) ?>
				</option>
			<?php } ?>
		</select>
		<button type="submit">Save language</button>
	</form>

	<h2>Appearance</h2>
	<form id="preference-theme-form" hidden>
		<label for="preference-theme">Colour theme</label>
		<select id="preference-theme">
			<option value="">Follow device</option>
			<option value="light">Light</option>
			<option value="dark">Dark</option>
		</select>
		<button type="submit">Save theme</button>
		<p id="preference-theme-status" role="status"></p>
	</form>
	<noscript><p>Theme and tab preferences require JavaScript.</p></noscript>

	<h2>Hidden house ads</h2>
	<?php if($this->form_token !== '') { ?>
		<h3>Hidden on your account</h3>
		<?php if($this->hidden_house_ads) { ?>
			<form method="post" action="/user-preferences.php">
				<input type="hidden" name="preferences_token" value="<?= $escape($this->form_token) ?>">
				<ul>
					<?php foreach($this->hidden_house_ads as $code) { ?>
						<li><?= $escape($code) ?>
							<button type="submit" name="restore_house_ad" value="<?= $escape($code) ?>"
								aria-label="Restore house ad <?= $escape($code) ?>">Restore</button>
						</li>
					<?php } ?>
				</ul>
			</form>
		<?php } else { ?>
			<p>No house ads hidden on your account.</p>
		<?php } ?>
	<?php } ?>
	<section id="preference-tab-ads" hidden>
		<h3>Hidden in this tab</h3>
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
