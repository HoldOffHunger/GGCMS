<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class ErrorPage {
		public $handler;

		public function __construct($args) {
			$this->handler = $args['handler'];
		}

		public static function Escape($args) {
			return htmlspecialchars((string)$args['value'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		}

		public function Start($args) {
			$domain = $this->handler->domain ?? NULL;
			$site = $this->handler->master_record['Title'] ?? $domain->primary_domain ?? 'Home';
			$globals = $this->handler->globals ?? NULL;
			$css = FALSE;

			if(!class_exists('ClientSideIncludes', FALSE)) {
				ggreq('classes/Format/HTML/ClientSideIncludes.php');
			}
			$includes = new ClientSideIncludes([
				'desiredaction'=>'display',
				'scriptfile'=>'view',
				'domainobject'=>$domain,
				'language'=>NULL,
				'googleapi'=>NULL,
				'globals'=>$globals,
			]);
			$css = $includes->BuiltStylesheet();

			print('<!doctype html><html lang="en"><head><meta charset="utf-8">');
			print('<meta name="viewport" content="width=device-width, initial-scale=1">');
			print('<title>' . self::Escape(['value'=>$args['title']]) . ' | ' . self::Escape(['value'=>$site]) . '</title>');
			if($css) {
				print('<link rel="stylesheet" href="' . ggattr($css) . '">');
			}
			print('<style>.error-page{box-sizing:border-box;max-width:48rem;margin:3rem auto;padding:0 1rem;overflow-wrap:anywhere}');
			print('.error-page label,.error-page textarea{display:block}.error-page textarea{box-sizing:border-box;width:100%;margin:.5rem 0}');
			print('.error-page pre{white-space:pre-wrap}.error-page nav a{display:inline-block;margin:0 .75rem .5rem 0}</style></head><body>');
			print('<header class="site-bar"><div class="site-bar-inner">');
			print('<a class="site-brand" href="/"><span class="site-brand-name">' . self::Escape(['value'=>$site]) . '</span></a>');
			print('</div></header><main class="error-page"><h1>' . self::Escape(['value'=>$args['title']]) . '</h1>');
		}

		public function Navigation($args) {
			$globals = $this->handler->globals ?? NULL;
			print('<nav aria-label="Ways onward"><a href="/">Home</a>');
			if($args['sections'] && $globals && method_exists($globals, 'SiteSections')) {
				foreach($globals->SiteSections() as $section) {
					print('<a href="' . ggattr($section['url']) . '">' . self::Escape(['value'=>$section['title']]) . '</a>');
				}
			}
			print('</nav>');
			if($args['sections'] && !empty($globals->mainmenu['search']['enabled'])) {
				print('<form role="search" method="get" action="/search.php"><label for="error-search">Search this site</label>');
				print('<input id="error-search" type="search" name="search"> <button type="submit">Search</button></form>');
			}
		}

		public function Finish() {
			print('</main></body></html>');
		}
	}

?>
