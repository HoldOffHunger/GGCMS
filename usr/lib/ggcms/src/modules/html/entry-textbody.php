<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

		/*
			The text of an entry: its reading tools, then the text at a
			comfortable measure, then where it came from.

			.text-to-play-as-audio is text-audio.js's: it reads aloud whatever
			that element holds, so it holds the text and nothing else.  A
			template that puts the reading tools elsewhere -- in a sidebar --
			passes 'noalts'=>TRUE and prints them itself.
		*/

	class module_entrytextbody extends module_spacing {
		public $that;
		public $header;
		public $subheader;
		public $noalts;
		public $alts;

		public function __construct($args) {
			$this->that = $args['that'];
			$this->header = $args['header'];
			$this->subheader = $args['subheader'];
			$this->noalts = $args['noalts'];

			if(!$this->noalts) {
				require_once(GGCMS_DIR . 'modules/html/alternateformats.php');
				$alts = new module_alternateformats(['that'=>$this->that]);
				$this->alts = $alts;
			}
		}

		public function Display() {
			if($this->that->entry['textbody'] && $this->that->counts['textbody']) {
				return $this->DisplayContent();
			}

			return FALSE;
		}

		public function DisplayCustomContent($args) {
			print('<section class="block text" id="textbody">');
			$this->DisplayHeader();
			$this->Display_TextBlock($args);
			print('</section>');

			return TRUE;
		}

		public function DisplayContent() {
			print('<section class="block text" id="textbody">');
			$this->DisplayHeader();
			$this->DisplayTextBody();
			print('</section>');

			return TRUE;
		}

		public function DisplayTextBody() {
			for($i = 0; $i < $this->that->counts['textbody']; $i++) {
				$textbody = $this->that->entry['textbody'][$i];
				$this->Display_TextBlock(['textbody'=>$textbody]);
			}

			return TRUE;
		}

		public function DisplayHeader() {
			if($this->header) {
				print('<h2 class="block-title">' . $this->header . '</h2>');
			}

			return TRUE;
		}

		public function Display_TextBlock($args) {
			$textbody = $args['textbody'];

			if(!$this->noalts) {
				$this->alts->Display();
			}

			if($this->subheader) {
				print('<p class="text-subheader">' . $this->subheader . '</p>');
			}

			$text = $this->SetOutboundLinkAttributes([
				'text'=>$textbody['Text'],
				'host'=>$this->that->handler->domain->primary_domain_lowercased ?? '',
			]);

			if($args['quote_mode']) {
				print('<figure class="pull-quote pull-quote-large"><blockquote class="text-to-play-as-audio">');
				print($this->that->HyperlinkizeText(['text'=>$text]));
				print('</blockquote></figure>');
			} else {
				print('<div class="prose text-to-play-as-audio">');
				print($this->that->HyperlinkizeText(['text'=>$text]));
				print('</div>');
			}

			$this->Display_Source($args);

			return TRUE;
		}

		public function SetOutboundLinkAttributes($args) {
			$host = preg_replace('/^www\./i', '', (string)$args['host']);
			if($host === '') {
				return $args['text'];
			}

			// Replace only opening tags, leaving all stored text and other markup in place.
			$pattern = <<<'REGEX'
~<!--.*?(?:-->|$)(*SKIP)(*F)|<(script|style|textarea|title)\b[^>]*>.*?(?:</\1\s*>|$)(*SKIP)(*F)|<a(?=[\s>])(?:[^\s"'<>]++|\s++|"[^"]*"|'[^']*')*>|<[a-z!/](?:[^"'<>]++|"[^"]*"|'[^']*')*>(*SKIP)(*F)~is
REGEX;
			$result = preg_replace_callback($pattern, function($match) use ($host) {
				return $this->AddOutboundAnchorAttributes(['tag'=>$match[0], 'host'=>$host]);
			}, $args['text']);

			return $result ?? $args['text'];
		}

		private function AddOutboundAnchorAttributes($args) {
			$tag = $args['tag'];
			$attribute_pattern = <<<'REGEX'
~\G\s+([a-z_:][a-z0-9_.:-]*)(?:\s*=\s*("[^"]*"|'[^']*'|[^\s"'=<>`]+))?~i
REGEX;
			$attributes = [];
			$offset = 2;
			while(preg_match($attribute_pattern, $tag, $match, PREG_OFFSET_CAPTURE, $offset)) {
				$name = strtolower($match[1][0]);
				if(isset($attributes[$name])) {
					return $tag;
				}
				$value = $match[2][0] ?? '';
				$decoded = html_entity_decode(
					$value !== '' && ($value[0] === '"' || $value[0] === "'") ? substr($value, 1, -1) : $value,
					ENT_QUOTES | ENT_HTML5,
					'UTF-8'
				);
				$attributes[$name] = ['value'=>$decoded, 'offset'=>$match[1][1], 'length'=>strlen(ltrim($match[0][0]))];
				$offset += strlen($match[0][0]);
			}
			if(trim(substr($tag, $offset, -1)) !== '' || !isset($attributes['href'])) {
				return $tag;
			}

			$url = trim($attributes['href']['value']);
			if(!preg_match('~^(?:https?:)?//~i', $url)) {
				return $tag;
			}
			$target_host = parse_url($url, PHP_URL_HOST);
			if(!$target_host || strcasecmp(preg_replace('/^www\./i', '', $target_host), $args['host']) === 0) {
				return $tag;
			}

			if(isset($attributes['rel'])) {
				$rel = $attributes['rel'];
				$tokens = preg_split('/\s+/', trim($rel['value']), -1, PREG_SPLIT_NO_EMPTY);
				if(!in_array('noopener', array_map('strtolower', $tokens), TRUE)) {
					$tokens[] = 'noopener';
					$tag = substr_replace($tag, 'rel="' . ggattr(implode(' ', $tokens)) . '"', $rel['offset'], $rel['length']);
				}
			}
			$insert = isset($attributes['target']) ? '' : ' target="_blank"';
			$insert .= isset($attributes['rel']) ? '' : ' rel="noopener"';
			return substr_replace($tag, $insert, -1, 0);
		}

		public function Display_Source($args) {
			$textbody = $args['textbody'];
			$source = '';

			if($textbody && $textbody['Source']) {
				$source = $textbody['Source'];
			} elseif($args['source']) {
				$source = $args['source'];
			}

			if(!$source) {
				return FALSE;
			}

			$source_text = $args['source_text'] ? $args['source_text'] : 'From ';

			print('<p class="source">');
			print($source_text);
			print($this->that->HyperlinkizeText(['text'=>$source]));
			print('</p>');

			return TRUE;
		}
	}

?>
