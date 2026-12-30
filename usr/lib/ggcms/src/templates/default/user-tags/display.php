<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		// J-313: a reader's form for one text's tags, or the list of everything they have suggested.

	ggreq('modules/spacing.php');

	ggreq('modules/html/navigation.php');
	$navigation = new module_navigation([
		'globals'=>$this->handler->globals,
		'languageobject'=>$this->language_object,
		'domainobject'=>$this->domain_object,
	]);

	require_once(GGCMS_DIR . 'modules/html/site-bar.php');
	$site_bar = new module_sitebar(['that'=>$this]);
	$site_bar->Display();

		// Titles and tags are stored as text, some with entities in them already
	$text = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8', FALSE);
	$status = $this->result['status'] ?? '';
	$message = $this->ResultMessage();
?>
<section class="block user-tags" aria-labelledby="user-tags-title">
	<?php if($this->has_entry) { ?>
		<p class="user-tags-back"><a href="view.php"><?= $text($this->entry['Title']) ?></a></p>
		<h1 class="block-title" id="user-tags-title">Suggest a Tag</h1>
	<?php } else { ?>
		<h1 class="block-title" id="user-tags-title">Tags You Suggested</h1>
	<?php } ?>

	<?php if(!$this->signed_in) { ?>
		<p>With an account you can suggest tags for a text, and see what became of them. Someone looks at each before it shows.</p>
		<p><a class="btn btn-primary" href="/login.php" rel="nofollow">Sign in to suggest a tag</a></p>
	<?php } else { ?>
		<?php if($message !== '') { ?>
			<div class="notice<?= in_array($status, ['suggested', 'new'], TRUE) ? ' notice-success' : ' notice-warning' ?>" role="status"><p><?= ggattr($message) ?></p></div>
		<?php } ?>

		<?php if($this->has_entry) { ?>
			<?php if(count($this->entry_tags)) { ?>
				<h2 class="user-tags-heading">On this text now</h2>
				<ul class="chips">
					<?php foreach($this->entry_tags as $tag) { ?>
						<li><a href="/view.php?action=browseByTag&amp;tag=<?= urlencode($tag) ?>"><?= $text($tag) ?></a></li>
					<?php } ?>
				</ul>
			<?php } ?>

			<?php if($this->left_today > 0) { ?>
				<form method="post" action="user-tags.php" class="user-tags-form">
					<input type="hidden" name="tags_token" value="<?= ggattr($this->form_token) ?>">

					<?php if($status === 'new') { ?>
						<fieldset class="user-tags-choice">
							<?php if(count($this->result['similar'])) { ?>
								<legend>Did you mean one of these?</legend>
								<p class="user-tags-picks">
									<?php foreach($this->result['similar'] as $similar) { ?>
										<button class="btn btn-line" type="submit" name="picked_tag" value="<?= ggattr($similar) ?>"><?= $text($similar) ?></button>
									<?php } ?>
								</p>
							<?php } else { ?>
								<legend>Suggest it as a new tag?</legend>
							<?php } ?>
							<p><button class="btn btn-primary" type="submit" name="new_tag" value="<?= ggattr($this->result['tag']) ?>"><?= count($this->result['similar']) ? 'No, suggest' : 'Yes, suggest' ?> “<?= ggattr($this->result['tag']) ?>”</button></p>
						</fieldset>
					<?php } ?>
				</form>

				<form method="post" action="user-tags.php" class="user-tags-form">
					<input type="hidden" name="tags_token" value="<?= ggattr($this->form_token) ?>">
					<div class="field">
						<label for="user-tag"><?= $status === 'new' ? 'Or another tag' : 'Tag' ?></label>
						<input id="user-tag" name="tag" type="text" list="user-tag-list" maxlength="200" required autocomplete="off" dir="auto" aria-describedby="user-tag-hint" value="<?= ggattr($this->tag_attempt) ?>">
						<datalist id="user-tag-list">
							<?php foreach($this->common_tags as $tag) { ?>
								<option value="<?= ggattr($tag) ?>"></option>
							<?php } ?>
						</datalist>
						<p class="field-hint" id="user-tag-hint">A word or two for what the text is about. If the site has the tag already, that one is used. You can suggest <?= $this->left_today ?> more today.</p>
					</div>
					<p class="form-actions"><button class="btn btn-primary" type="submit">Suggest</button></p>
				</form>
			<?php } elseif($status !== 'limit') { ?>
				<p class="empty">You have suggested as many tags as we take from one reader in a day. Come back tomorrow.</p>
			<?php } ?>
		<?php } ?>

		<?php if(count($this->my_suggestions)) { ?>
			<h2 class="user-tags-heading"><?= $this->has_entry ? 'Your suggestions for this text' : 'Newest first' ?></h2>
			<ul class="user-tags-list">
				<?php foreach($this->my_suggestions as $suggestion) { ?>
					<li>
						<strong dir="auto"><?= $text($suggestion['Suggestion']) ?></strong>
						<?php if(!$this->has_entry && $suggestion['EntryTitle'] !== NULL && $suggestion['Permalinkid']) { ?>
							for <a href="/?id=<?= (int)$suggestion['Permalinkid'] ?>"><?= $text($suggestion['EntryTitle']) ?></a>
						<?php } elseif(!$this->has_entry) { ?>
							for a text no longer here
						<?php } ?>
						<span class="user-tags-state"><?= $this->SuggestionState(['suggestion'=>$suggestion]) ?>, suggested <?= ggattr(substr($suggestion['OriginalCreationDate'], 0, 10)) ?></span>
					</li>
				<?php } ?>
			</ul>
			<?php if($this->has_entry) { ?>
				<p><a href="/user-tags.php">All the tags you suggested</a></p>
			<?php } ?>
		<?php } elseif(!$this->has_entry) { ?>
			<p class="empty">None yet. Open a text and choose “Suggest a tag” beside its tags.</p>
		<?php } ?>
	<?php } ?>
</section>
<?php
	$navigation->DisplayBottomNavigation(['thispage'=>'']);
?>
