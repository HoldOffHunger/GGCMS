<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class HTML_StructuredData {
		public function Graph($args) {
			$root = $args['master'];
			$site_url = $args['siteurl'];
			$url = $args['url'];
			$site_name = $this->PlainText($root['Title'] ?? '');
			if($site_name === '') {
				return [];
			}

			$home = $site_url . '/';
			$publisher = ['@id'=>$home . '#organization'];
			$graph = [];
			if($url === $home) {
				$graph[] = ['@type'=>'Organization'] + $publisher + ['url'=>$home, 'name'=>$site_name];
				$graph[] = [
					'@type'=>'WebSite',
					'@id'=>$home . '#website',
					'url'=>$home,
					'name'=>$site_name,
					'publisher'=>$publisher,
				];
			}

			$trail = $args['trail'];
			$site_records = array_values(array_filter($trail,
				static fn($record) => isset($record['id']) && (int)$record['id'] !== (int)$root['id']));
			$path = '';
			$crumbs = [['name'=>$site_name, 'item'=>$home]];
			foreach($site_records as $record) {
				if(isset($record['Publish']) && (int)$record['Publish'] !== 1) {
					return [];
				}
				$code = (string)($record['Code'] ?? '');
				if($code === '' || $code === '.' || $code === '..' || str_contains($code, '/')) {
					return [];
				}
				$path .= '/' . rawurlencode($code);
				$name = $this->PlainText($record['Title'] ?? '');
				if($name !== '') {
					$crumbs[] = ['name'=>$name, 'item'=>$site_url . $path . '/'];
				}
			}

			if($url !== $home) {
				$name = $this->PlainText($args['pagetitle']);
				if($site_records && $args['contentpage']) {
					$leaf = $this->PlainText($site_records[count($site_records) - 1]['Title'] ?? '');
					if($leaf !== '') {
						$crumbs[count($crumbs) - 1] = ['name'=>$leaf, 'item'=>$url];
					}
				} elseif($name !== '') {
					$crumbs[] = ['name'=>$name, 'item'=>$url];
				}
			}
			if(count($crumbs) >= 2) {
				$items = [];
				foreach($crumbs as $index => $crumb) {
					$items[] = ['@type'=>'ListItem', 'position'=>$index + 1] + $crumb;
				}
				$graph[] = ['@type'=>'BreadcrumbList', 'itemListElement'=>$items];
			}

			$type = $args['type'];
			$entry = $args['entry'];
			$title = $this->PlainText($entry['Title'] ?? '');
			if(!$type || !$args['contentpage'] || !$site_records || $title === '') {
				return $graph;
			}

			$entity = ['@type'=>$type, '@id'=>$url . '#content', 'url'=>$url, 'name'=>$title];
			if(in_array($type, ['Book', 'Chapter', 'CreativeWork'], TRUE)) {
				$authors = $this->Authors(['entry'=>$entry]);
				if($type === 'Chapter' && count($site_records) >= 2) {
					$book_path = '/' . implode('/', array_map('rawurlencode', array_column(array_slice($site_records, 0, 2), 'Code'))) . '/';
					$entity['isPartOf'] = ['@type'=>'Book', '@id'=>$site_url . $book_path . '#content',
						'url'=>$site_url . $book_path, 'name'=>$this->PlainText($site_records[1]['Title'] ?? '')];
					if(!$authors) {
						$authors = $this->Authors(['entry'=>$site_records[1]]);
					}
				}
				if($authors) {
					$entity['author'] = $authors;
				}
			}
			if($type === 'Course') {
				$entity['provider'] = ['@type'=>'Organization', 'name'=>$site_name, 'url'=>$home] + $publisher;
			}

			$description = $type === 'DefinedTerm' ? $this->PlainText($args['definition'] ?? '')
				: $this->PlainText($entry['Subtitle'] ?? '');
			if($description !== '' && $description !== $title) {
				$entity['description'] = $description;
			}
			$graph[] = $entity;

			return $graph;
		}

		public function TermDefinition($args) {
			$entry = $args['entry'];
			$name = $this->PlainText($entry['Title'] ?? '');
			foreach($entry['definition'] ?? [] as $definition) {
				if($name !== '' && strcasecmp($name, $this->PlainText($definition['Term'] ?? '')) === 0) {
					$text = $this->PlainText($definition['Definition'] ?? '');
					if($text !== '') {
						return $text;
					}
				}
			}
			return '';
		}

		public function Authors($args) {
			$authors = [];
			foreach($args['entry']['association'] ?? [] as $record) {
				$author = $record['entry'] ?? [];
				if(($record['Type'] ?? '') !== 'Role' || ($record['SubType'] ?? '') !== 'Author'
					|| empty($author['id']) || (isset($author['Publish']) && (int)$author['Publish'] !== 1)) {
					continue;
				}
				$name = $this->PlainText($author['Title'] ?? '');
				if($name !== '') {
					$authors[$author['id']] = ['name'=>$name];
					foreach($author['eventdate'] ?? [] as $event) {
						if(in_array(strtolower(trim((string)($event['Title'] ?? ''))), ['birth', 'birth day', 'born', 'death', 'death day', 'died'], TRUE)) {
							$authors[$author['id']]['@type'] = 'Person';
							break;
						}
					}
				}
			}
			return array_values($authors);
		}

		private function PlainText($value) {
			return trim(html_entity_decode(strip_tags((string)$value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
		}

		public function JSON($args) {
			$graph = $this->Graph($args);
			if(!$graph) {
				return '';
			}
			return json_encode(['@context'=>'https://schema.org', '@graph'=>$graph],
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES);
		}
	}

?>
