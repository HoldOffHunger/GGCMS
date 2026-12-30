<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		// J-313: tags readers suggested.  Approving one adds it to its text.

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

	$text = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8', FALSE);
	$list = $this->tag_suggestions_list;
	$choices = ['waiting'=>[''=>'Leave waiting', 'Accept'=>'Add it', 'Reject'=>'Refuse'], 'refused'=>[''=>'Leave refused', 'Accept'=>'Add it', 'Clear'=>'Put back to waiting'], 'added'=>[]][$list];
?>
<section class="block user-tags" aria-labelledby="review-tags-title">
	<h1 class="block-title" id="review-tags-title">Suggested Tags</h1>
	<nav aria-label="Which suggestions">
		<ul class="chips">
			<?php foreach($this->TagSuggestionLists() as $code => $other) { ?>
				<li><a href="/userstatus.php?action=ReviewTagSuggestions&amp;list=<?= $code ?>"<?= $code === $list ? ' aria-current="page"' : '' ?>><?= $other['title'] ?></a></li>
			<?php } ?>
		</ul>
	</nav>

	<?php if(!$this->tag_suggestions_enabled) { ?>
		<p class="note">Readers can’t suggest tags on this site at present.</p>
	<?php } ?>

	<?php if(count($this->tag_suggestions_messages)) { ?>
		<div class="notice" role="status">
			<?php foreach($this->tag_suggestions_messages as $message) { ?><p><?= ggattr($message) ?></p><?php } ?>
		</div>
	<?php } ?>

	<?php if(!count($this->tag_suggestions)) { ?>
		<p class="empty">None.</p>
	<?php } else { ?>
		<?php if($this->tag_suggestions_total > count($this->tag_suggestions)) { ?>
			<p class="note"><?= count($this->tag_suggestions) ?> of <?= number_format($this->tag_suggestions_total) ?>. The rest follow as these are decided.</p>
		<?php } ?>
		<?php if($list === 'added') { ?>
			<p class="note">To take a tag off a text, edit the text.</p>
		<?php } ?>
		<form method="post" action="/userstatus.php?action=ReviewTagSuggestions&amp;list=<?= $list ?>">
			<input type="hidden" name="review_token" value="<?= ggattr($this->tag_suggestions_token) ?>">
			<ul class="user-tags-list">
				<?php foreach($this->tag_suggestions as $suggestion) { ?>
					<li>
						<fieldset>
							<legend><strong dir="auto"><?= $text($suggestion['Suggestion']) ?></strong> for
								<?php if($suggestion['EntryTitle'] === NULL) { ?>
									a text that is gone
								<?php } else { ?>
									<a href="/?id=<?= (int)$suggestion['Permalinkid'] ?>"><?= $text($suggestion['EntryTitle']) ?></a><?= empty($suggestion['EntryPublish']) ? ' (not published)' : '' ?>
								<?php } ?>
							</legend>
							<?php if($list !== 'added') { ?>
								<p class="user-tags-known">
									<?php if($suggestion['known']) { ?>
										A tag here already, as <b><?= $text($suggestion['known']['Tag']) ?></b>, used <?= number_format($suggestion['known']['Uses']) ?> time<?= $suggestion['known']['Uses'] === 1 ? '' : 's' ?>.
									<?php } else { ?>
										<b>New tag.</b><?= count($suggestion['similar']) ? ' Nearest: ' . implode(', ', array_map($text, $suggestion['similar'])) . '.' : '' ?>
									<?php } ?>
								</p>
							<?php } ?>
							<p class="user-tags-state">From <?= $text(ggusername(['id'=>$suggestion['Userid'], 'Username'=>$suggestion['Username']])) ?>, <?= ggattr($suggestion['OriginalCreationDate']) ?><?= empty($suggestion['IPAddress']) ? '' : ', IP address ' . ggattr($suggestion['IPAddress']) ?></p>
							<?php if(count($choices)) { ?>
								<p class="user-tags-picks">
									<?php foreach($choices as $value => $label) { ?>
										<label><input type="radio" name="decision[<?= (int)$suggestion['id'] ?>]" value="<?= $value ?>"<?= $value === '' ? ' checked' : '' ?>> <?= $label ?></label>
									<?php } ?>
								</p>
							<?php } ?>
						</fieldset>
					</li>
				<?php } ?>
			</ul>
			<?php if(count($choices)) { ?>
				<p class="form-actions"><button class="btn btn-primary" type="submit">Save decisions</button></p>
			<?php } ?>
		</form>
	<?php } ?>
</section>
<?php
	$navigation->DisplayBottomNavigation(['thispage'=>'']);
?>
