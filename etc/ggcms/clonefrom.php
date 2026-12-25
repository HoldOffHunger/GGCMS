<?php

		// https://console.developers.google.com/apis/credentials

	class defaultglobals {
						// Constructor
						// -------------------------------------------------------------------
						
		public function __construct($args) {
			$this->primaryhost = $this->PrimaryHostInfo();
			$this->mainmenu = $this->MainMenu();
			$this->styling = $this->Styling();
			$this->passwordseed = $this->NewRandomPasswordSeed();
			$this->apidata = $this->SetAPIData();
			$this->functionality = [
				'sharing'=>$this->SharingInfo(),
			];
			
			return $this;
		}
		
						// Primary Host Info
						// -------------------------------------------------------------------
		
		public function isProductionSite() {
			return FALSE;
		}
		
						// Primary Host Info
						// -------------------------------------------------------------------
		
		public function PrimaryHostInfo() {
			return [
				'id'=>0,
			];
		}
		
						// DB Info
						// -------------------------------------------------------------------
		
		public function NameServers() {
			return [
				'ns1.digitalocean.com',
				'ns2.digitalocean.com',
				'ns3.digitalocean.com',
			];
		}
		
		public function IPv4Addresses() {
			return [
				'YOUR IPv4 ADDRESSES HERE',
			];
		}
		
		public function IPv6Addresses() {
			return [
				'YOUR IPv6 ADDRESSES HERE',
			];
		}
		
		public function WebHostServices() {
			return [
				'Your Web Hosting Services Here',
			];
		}
		
		public function OverrideDatabaseName() {
			return FALSE;
		}
		
		public function DictionaryDBInfo() {
			return [];
			$info = $this->DBInfo();
			return [
				'username'=>$info['username'],
				'password'=>$info['password'],
				'hostname'=>'your host here',	# this should be the name of the server hosting this mysql db
				'database'=>'alldictionaries',
			];
		}
		
			// J-689: what happens when a user chooses a password seen in data breaches:
			// 'off' (no check, no network call), 'warn' (accepted, with a notice) or
			// 'prevent' (refused).  A site may override it in its own globals.
		public function CompromisedPasswordPolicy() {
			return 'prevent';
		}
		
			/*
				A "Trust this device" box at sign-in that keeps a browser signed
				in for ninety days, and the list in Reader preferences where each
				can be signed out (J-244).  Needs the UserTrustedDevice table, so
				make that on the site before turning this on.
			*/
		
		public function TrustedDevicesEnabled() {
			return FALSE;
		}
		
			/*
				Readers may suggest tags for a text, from user-tags.php and a
				link beside the text's own tags (J-313).  Nobody else sees one
				until an administrator approves it, in userstatus.php's Review
				Suggested Tags.  UserTagsPerDay() is how many one reader may
				suggest in twenty-four hours.
			*/
		
		public function UserTagsEnabled() {
			return FALSE;
		}
		
		public function UserTagsPerDay() {
			return 10;
		}
		
		public function NewRandomPasswordSeed() {
			return 'aoeuia4y';
		}
		
		public function SetSQLModePerSession() {
			return TRUE;
		}
		
		public function UseHeaderRedirects() {
			return TRUE;
		}

		/*
			A redirect that only corrects a URL on this host costs the reader a
			round trip and this host two worker slots for one page view.  With
			this on, the request is rewritten to what the redirect would have
			asked for and answered immediately; the arriving URL is kept in
			$GLOBALS['_ORIGINALREQUESTURI'] rather than discarded.

			On 3 September 2026, 88% of requests to the production host were
			redirects.  Turn this off only to prove that something else is at
			fault.
		*/

		public function RepairInsteadOfRedirecting() {
			return TRUE;
		}
		
		public function SetAPIData() {
			return [];
		}
		
		public function RSSFeeds() {
			return [
			];
		}
		
		public function AdminEmailAddress() {
			return 'Your Admin Email Address';
		}
		
		public function CertificateAuthorityAdminEmailAddress() {
			return $this->AdminEmailAddress();
		}
		
		public function AdminName() {
			return 'Your Admin Username';
		}
		
		public function EncryptionAuthority() {
			return 'Your Encryption Authority in Domain Format';	# i.e., 'letsencrypt.org'
		}
		
			// J-283: top-level domains whose links and email addresses users may not submit
			// (comments, suggestions, Google sign-ups).  Admins' own edits aren't checked.
		public function BlockedTopLevelDomains() {
			return [
				'xyz',
			];
		}
		
		public function EnableDictionaries() {
			return TRUE;
		}
		
		public function EnableErrorLogging() {
			return TRUE;
		}
		
			// Slow and unindexed queries as InternalServerIssue rows (J-492).  The
			// page-cache warm switches this on for its own renders with
			// GGCMS_QUERY_WATCH=1; nothing else should, and never production.
		
		public function QueryWatch_Enabled() {
			return FALSE;
		}
		
		public function QueryWatch_SlowMilliseconds() {
			return 200;
		}

		public function EnableStats() {
			return TRUE;
		}
		
		public function EnableStats_LogMemoryUse() {
			return TRUE;
		}
		
		public function EnableStats_LogExcessiveMemoryUse() {
			return TRUE;
		}
		
		public function EnableStats_Log404Pages() {
			return FALSE;
		}

		public function EnableStats_HumanBeacon() {
			return TRUE;
		}
		
		public function EnableStats_LogExcessiveMemoryUse_MaxSize() {
			return 1000000;
		}
		
		public function minNewsItemsAllowed() {
			return 1;
		}
		
		public function maxNewsItemsAllowed() {
			return 1000;
		}
		
		public function defaultNewsItems() {
			return 20;
		}
		
		public function defaultNewsItems_RSS() {
			return 100;
		}
		
			/*
				The longest entry code check_titles.php lets by.  80 is the most
				the code generator writes: 70, and a birth and death year.  It
				reports longer ones; it refuses nothing.
			*/

		public function MaxEntryCodeLength() {
			return 80;
		}
		
		public function buildRecordTreeForEntryid_MaxDepth() {
			return 10;
		}
		
		public function ModifiableFieldDisplay() {
			return [
				'Title'=>'Title',
				'Subtitle'=>'Subtitle',
				'List Title'=>'List Title',
				'List Title Sort Key'=>'List Title Sort Key',
				'Code'=>'Code',
				'Entry Translation'=>'Entry Translation',
				'Availability Start'=>'Availability Start',
				'Availability End'=>'Availability End',
				'Description'=>'Description',
				'Quote'=>'Quote',
				'Text Body'=>'Text Body',
				'Image'=>'Image',
				'Image Translation'=>'Image Translation',
				'Tag'=>'Tag',
				'Link'=>'Link',
				'Event Date'=>'Event Date',
				'Association'=>'People',			# this one is diff
				'Definition'=>'Definition',
			];
		}
		
			/*
				The section an association points into: the people a writing is
				by, on RevoltLib and most sites.  Author links, bylines and the
				association cards build their URLs from it.  YallHearingThis
				points its shows at /artists/ instead.
			*/

		public function AssociationSectionCode() {
			return 'people';
		}

		public function AssociationEntryCodes() {
			return [
				'*'=>[
					'people',		# Everyone else: Show people
				],
				'people'=>[			# Do not show associations for any entry where 'people' is the first or second entry
				],
			];
		}
		
		public function IndexMaxRandomChildren() {
			return 5;
		}
		
		public function IndexPullChildRecordStats() {
			return FALSE;
		}

			/*
				A collection's index page (J-256).  Each is off, which is the
				page as it was; a site turns on the ones it wants.

				IndexSectionCounts()      each random section says how many
				                          there are in all: "8,118 texts"
				IndexTagMinimumCount()    the Tagged section leaves out a tag on
				                          fewer entries than this; 0 shows all
				IndexRandomNewestFirst()  the entries drawn at random are
				                          listed newest first, by when added
				IndexEventDateAuthors()   a work's date names its author:
				                          "Publication of Anarchy, by Errico
				                          Malatesta."
			*/

		public function IndexSectionCounts() {
			return FALSE;
		}

		public function IndexTagMinimumCount() {
			return 0;
		}

		public function IndexRandomNewestFirst() {
			return FALSE;
		}

		public function IndexEventDateAuthors() {
			return FALSE;
		}
		
			/* MaxParentGrammarControlDepth()
			
				Controls these fields:

					'Child Adjective',
					'Child Noun',
					'Child Noun Plural',
					'Grand Child Adjective',
					'Grand Child Noun',
					'Grand Child Noun Plural',
			
				If depth is 2, then these fields show at a/b/modify.php, but not at a/b/c/modify.php.
			
			*/
		
		public function MaxParentGrammarControlDepth() {
			return 1;
		}
		
		public function MaxParentAssociationControlDepth() {
			return 2;
		}
		
		public function TitleAutoIncrement() {
			return FALSE;
		}
		
		public function TitleAutoSmartTitleCase() {
			return TRUE;
		}
		
		public function SubTitleAutoSmartTitleCase() {
			return TRUE;
		}
		
		public function ListTitleAutoSmartTitleCase() {
			return TRUE;
		}
		
		public function TitleDeRomanizeNumbers() {
			return TRUE;
		}
		
		public function TitleAmericanize() {
			return TRUE;
		}
		
		public function AmericanizeTitleDefault() {
			return TRUE;
		}
		
		public function SubtitleAmericanize() {
			return TRUE;
		}
		
		public function AmericanizeSubtitleDefault() {
			return TRUE;
		}
		
		public function ListTitleAmericanize() {
			return TRUE;
		}
		
		public function AmericanizeListTitleDefault() {
			return TRUE;
		}
		
		public function RequiredFieldDepths() {
			return [
			];
		}
		
		public function ShowModifiableFields() {
			return [
				'Title'=>TRUE,
				'TitleAutoIncrement'=>$this->TitleAutoIncrement(),
				'Subtitle'=>TRUE,
				'ListTitle'=>TRUE,
				'ListTitleSortKey'=>TRUE,
				'Code'=>TRUE,
				'EntryTranslation'=>FALSE,
				'AvailabilityStart'=>FALSE,
				'AvailabilityEnd'=>FALSE,
				'Description'=>TRUE,
				'Quote'=>TRUE,
				'TextBody'=>TRUE,
				'Image'=>TRUE,
				'ImageTranslation'=>FALSE,
				'Tag'=>TRUE,
				'Link'=>TRUE,
				'Price'=>FALSE,
				'AcademicReference'=>FALSE,
				'Publication'=>FALSE,
				'WordPiece'=>FALSE,
				'WordForm'=>FALSE,
				'EventDate'=>TRUE,
				'Association'=>TRUE,
				'Definition'=>FALSE,
				'Publish'=>TRUE,
				'Save'=>TRUE,
			];
		}
		
		public function AssociationEntryCodes_MaxDepth() {
			return 2;
		}
		
		public function DictionaryEnabled() {
			return TRUE;
		}
		
			/*
				Only a site that sells things has a return policy.  Off here,
				so return-policy.php is a 404 everywhere until a site's own
				globals turn it on.
			*/
		
		public function ReturnPolicyEnabled() {
			return FALSE;
		}
		
						// Config
						// -------------------------------------------------------------------
						
							// Add
							// -------------------------------------------------------------------
		
		public function AutoGenerateTitleDefault() {
			return FALSE;
		}
						
							// Add
							// -------------------------------------------------------------------
		
		public function AddEntryHTMLFormatting() {
			return FALSE;
		}
		
						// About Info
						// -------------------------------------------------------------------
		
		public function SiteCreator() {
			return 'SomeSiteCreator?';
		}
		
		public function SiteCreatedOn() {
			return 'SomeCreateDate?';
		}
		
		public function ContactCreator() {
			return 'SomeEmailAddress?';
		}
		
						// Main Menu Info
						// -------------------------------------------------------------------
						
							// Master List
							// -------------------------------------------------------------------
		
		public function MainMenu() {
			return [
				'home'=>[
					'url'=>$this->MainMenu_URL_Home(),
					'text'=>[
						'en'=>'Home',
						'de'=>'Zuhause',
						'es'=>'Casa',
						'fr'=>'Accueil',
						'ja'=>'ホーム',
						'it'=>'Casa',
						'nl'=>'Huis',
						'pl'=>'Dom',
						'pt'=>'Casa',
						'ru'=>'Главная',
						'tr'=>'Ev',
						'zh'=>'家',
					],
					'enabled'=>$this->MainMenu_Enabled_Home(),
				],
				'about'=>[
					'url'=>$this->MainMenu_URL_About(),
					'text'=>[
						'en'=>'About',
						'de'=>'Etwa',
						'es'=>'Acerca de',
						'fr'=>'Sur',
						'ja'=>'約',
						'it'=>'Di',
						'nl'=>'Over',
						'pl'=>'O',
						'pt'=>'Sobre',
						'ru'=>'Около',
						'tr'=>'hakkında',
						'zh'=>'关于',
					],
					'enabled'=>$this->MainMenu_Enabled_About(),
				],
				'contact'=>[
					'url'=>$this->MainMenu_URL_Contact(),
					'text'=>[
						'en'=>'Contact',
						'de'=>'Kontakt',
						'es'=>'Contacto',
						'fr'=>'Contact',
						'ja'=>'接触',
						'it'=>'Contatto',
						'nl'=>'Contact',
						'pl'=>'Kontakt',
						'pt'=>'Contato',
						'ru'=>'контакт',
						'tr'=>'Temas',
						'zh'=>'联系',
					],
					'enabled'=>$this->MainMenu_Enabled_Contact(),
				],
				'search'=>[
					'url'=>$this->MainMenu_URL_Search(),
					'text'=>[
						'en'=>'Search',
						'de'=>'Suche',
						'es'=>'Buscar',
						'fr'=>'Chercher',
						'ja'=>'サーチ',
						'it'=>'Ricerca',
						'nl'=>'Zoeken',
						'pl'=>'Szukaj',
						'pt'=>'Procurar',
						'ru'=>'Поиск',
						'tr'=>'Arama',
						'zh'=>'搜索',
					],
					'enabled'=>$this->MainMenu_Enabled_Search(),
				],
				'languages'=>[
					'url'=>$this->MainMenu_URL_Languages(),
					'text'=>[
						'en'=>'Languages',
						'de'=>'Sprachen',
						'es'=>'Idiomas',
						'fr'=>'Langues',
						'ja'=>'言語',
						'it'=>'Le lingue',
						'nl'=>'Talen',
						'pl'=>'Języki',
						'pt'=>'Idiomas',
						'ru'=>'Языки',
						'tr'=>'Diller',
						'zh'=>'语言',
					],
					'enabled'=>$this->MainMenu_Enabled_Languages(),
				],
				'privacypolicy'=>[
					'url'=>$this->MainMenu_URL_PrivacyPolicy(),
					'text'=>[
						'en'=>'Privacy Policy',
						'de'=>'Datenschutz-Bestimmungen',
						'es'=>'Política de privacidad',
						'fr'=>'Politique de confidentialité',
						'ja'=>'個人情報保護方針',
						'it'=>'politica sulla riservatezza',
						'nl'=>'Privacybeleid',
						'pl'=>'Polityka prywatności',
						'pt'=>'Política de Privacidade',
						'ru'=>'политика конфиденциальности',
						'tr'=>'Gizlilik Politikası',
						'zh'=>'隐私政策',
					],
					'enabled'=>$this->MainMenu_Enabled_PrivacyPolicy(),
				],
				'terms'=>[
					'url'=>$this->MainMenu_URL_Terms(),
					'text'=>[
						'en'=>'Terms and Conditions',
						'de'=>'Geschäftsbedingungen',
						'es'=>'Términos y Condiciones',
						'fr'=>'Termes et conditions',
						'ja'=>'規約と条件',
						'it'=>'Termini e condizioni',
						'nl'=>'Voorwaarden',
						'pl'=>'Regulamin',
						'pt'=>'Termos e Condições',
						'ru'=>'Условия и положения',
						'tr'=>'Şartlar ve koşullar',
						'zh'=>'条款和条件',
					],
					'enabled'=>$this->MainMenu_Enabled_Terms(),
				],
				'codeofconduct'=>[
					'url'=>$this->MainMenu_URL_CodeOfConduct(),
					'text'=>[
						'en'=>'Code of Conduct',
						'de'=>'Verhaltensregeln',
						'es'=>'Código de Conducta',
						'fr'=>'Code de conduite',
						'ja'=>'行動規範',
						'it'=>'Codice di condotta',
						'nl'=>'Gedragscode',
						'pl'=>'Kodeks postępowania',
						'pt'=>'Código de conduta',
						'ru'=>'Нормы поведения',
						'tr'=>'Davranış kodu',
						'zh'=>'行为守则',
					],
					'enabled'=>$this->MainMenu_Enabled_CodeOfConduct(),
				],
				'returnpolicy'=>[
					'url'=>$this->MainMenu_URL_ReturnPolicy(),
					'text'=>[
						'en'=>'Return Policy',
						'de'=>'Rückgaberecht',
						'es'=>'Política de devoluciones',
						'fr'=>'Politique de retour',
						'ja'=>'返品ポリシー',
						'it'=>'Politica di reso',
						'nl'=>'Retourbeleid',
						'pl'=>'Polityka zwrotów',
						'pt'=>'Política de devolução',
						'ru'=>'Правила возврата',
						'tr'=>'İade politikası',
						'zh'=>'退货政策',
					],
					'enabled'=>$this->MainMenu_Enabled_ReturnPolicy(),
				],
				'login'=>[
					'url'=>$this->MainMenu_URL_Login(),
					'text'=>[
						'en'=>'Login',
						'de'=>'Anmeldung',
						'es'=>'Iniciar sesión',
						'fr'=>'S\'identifier',
						'ja'=>'ログイン',
						'it'=>'Accesso',
						'nl'=>'Log in',
						'pl'=>'Zaloguj Się',
						'pt'=>'Entrar',
						'ru'=>'Авторизоваться',
						'tr'=>'Oturum aç',
						'zh'=>'登录',
					],
					'enabled'=>$this->MainMenu_Enabled_Login(),
				],
				'updates'=>[
					'url'=>$this->MainMenu_URL_Updates(),
					'text'=>[
						'en'=>'Updates',
						'de'=>'Aktualisierungen',
						'es'=>'Actualizaciones',
						'fr'=>'Mises à jour',
						'ja'=>'更新',
						'it'=>'Aggiornamenti',
						'nl'=>'Updates',
						'pl'=>'Aktualizacje',
						'pt'=>'Atualizações',
						'ru'=>'Обновления',
						'tr'=>'Güncellemeler',
						'zh'=>'更新',
					],
					'enabled'=>$this->MainMenu_Enabled_Updates(),
				],
			];
		}
						
							// URLs
							// -------------------------------------------------------------------
		
		public function MainMenu_URL_Home() {
			return '/';
		}
		
		public function MainMenu_URL_About() {
			return '/about.php';
		}
		
		public function MainMenu_URL_Contact() {
			return '/contact.php';
		}
		
		public function MainMenu_URL_Search() {
			return '/search.php';
		}
		
		public function MainMenu_URL_Languages() {
			return '/languages.php';
		}
		
		public function MainMenu_URL_PrivacyPolicy() {
			return '/privacy.php';
		}
		
		public function MainMenu_URL_Terms() {
			return '/terms.php';
		}
		
		public function MainMenu_URL_CodeOfConduct() {
			return '/codeofconduct.php';
		}
		
		public function MainMenu_URL_ReturnPolicy() {
			return '/return-policy.php';
		}
		
		public function MainMenu_URL_Login() {
			return '/login.php';
		}

			/*
				An entry, not a script.  /updates/ is a top-level entry whose
				children are the individual notes, so it is added to by writing
				an entry rather than by deploying anything.

				Deliberately not /news/, which would collide with news.php.  That
				script lists the newest content the site has gained; this lists
				what was changed about the site itself.
			*/

		public function MainMenu_URL_Updates() {
			return '/updates/';
		}
						
							// Enabled/Disabled
							// -------------------------------------------------------------------
		
		public function MainMenu_Enabled_Home() {
			return TRUE;
		}
		
		public function MainMenu_Enabled_About() {
			return TRUE;
		}
		
		public function MainMenu_Enabled_News() {
			return FALSE;
		}
		
		public function MainMenu_Enabled_Feeds() {
			return FALSE;
		}
		
		public function MainMenu_Enabled_Contact() {
			return TRUE;
		}
		
		public function MainMenu_Enabled_Search() {
			return FALSE;
		}

			/*
				The last page of results a search will show. A request past
				this, or past the last page that exists, shows the last
				allowed page. Search stays off until a site switches it on.
			*/

		public function Search_MaxPages() {
			return 1000;
		}

			/*
				J-267. The searches an empty search page offers, and the
				search box offers before the site has popular searches of its
				own. Empty here; a site names its own.
			*/

		public function Search_DefaultTerms() {
			return [];
		}

			/*
				How many popular searches the nightly build keeps for the
				search box's type-ahead.
			*/

		public function Search_SuggestionCount() {
			return 500;
		}
		
		public function MainMenu_Enabled_Languages() {
			return FALSE;
		}
		
		public function MainMenu_Enabled_PrivacyPolicy() {
			return TRUE;
		}
		
		public function MainMenu_Enabled_Terms() {
			return TRUE;
		}
		
		public function MainMenu_Enabled_CodeOfConduct() {
			return FALSE;
		}
		
			/*
				Follows the script itself: a site with no return policy
				answers /return-policy.php with a 404, so it must not link
				to it either.
			*/
		
		public function MainMenu_Enabled_ReturnPolicy() {
			return $this->ReturnPolicyEnabled();
		}
		
		public function MainMenu_Enabled_Login() {
			return FALSE;
		}

			/*
				Off until a site has an /updates/ entry to link to.  A site turns
				it on by overriding this once the entry exists.
			*/

		public function MainMenu_Enabled_Updates() {
			return FALSE;
		}
		
		public function SiteCategory() {
			return '';
		}
		
		public function SiteLinks_ExtraURL() {
			return '';
		}
		
		public function useDBFileCache() {
			return TRUE;
		}

			/*
				Who may sell ads on this site, as ads.php prints them into
				/ads.txt (the IAB's Authorized Digital Sellers file).  Each is
				['domain', 'account', 'relationship', 'certification'], such as
				['google.com', 'pub-...', 'DIRECT', 'f08c47fec0942fa0'].  Empty,
				the site sells no ads, and ads.txt says so with the IAB's
				placeholder line, so nobody can pass off our pages as theirs.
			*/

		public function AdSellers() {
			return [];
		}

						// Styling Info
						// -------------------------------------------------------------------

			/*
				Night reading: a toggle in the site bar and a dark palette.  Off
				until a site's pages are converted to the new modules and its
				theme.css defines dark tokens -- on the old grey boxes it would
				put light text on light backgrounds.  See Docs/Styling.md.
			*/

		public function NightReading() {
			return FALSE;
		}

			/*
				The site's main sections, for the site bar, as title and url.
				Empty means the bar shows only the main menu's own links.
			*/

		public function SiteSections() {
			return [];
		}

			/*
				The pass/fail pair, in one place, so the two can be checked against
				each other rather than drifting apart across templates.

				Fail defaults to orange rather than red, and the reason is luminance
				before it is hue.  Red carries only about a fifth of perceived
				brightness, so #FF0000 is genuinely dim -- muddy on a dark background
				for everyone, and close to black for the red-weak, who are most of
				the roughly eight per cent of men with a colour deficiency.  Orange
				is far brighter and reads at a glance.

				It is not a complete answer.  Orange against green is still the
				red-green axis, distinguished mostly by brightness.  The complete
				answer is to never let colour be the only channel -- say Correct or
				Incorrect, print Public or Unpublished, as the templates already do.
				These are for the decoration over that text.

				Override per domain to opt back into hard red.
			*/

			/*
				Google Programmable Search, used by the language quiz to illustrate a
				word.  The key is deliberately absent here and must never be added:
				override it in a per-domain file under a gitignored secrets path.
				Without one the quiz falls back to whatever is already cached.

				The free tier is 100 queries a day, which cannot serve a live quiz --
				so it does not.  Results are cached per term in ImageSearch and
				ImageSearchResult, and only a term nobody has looked up costs a
				query.  After a few weeks that is nearly nothing.

				Refreshes are rationed behind new lookups.  A cached term is only
				re-searched when it is older than ImageSearchMaxAge() AND at least
				ImageSearchRefreshReserve() of the day's quota is still unspent, so
				a word never seen before always outranks a word being refreshed.

				Those two numbers decide how large a vocabulary can stay fresh, and
				the arithmetic is worth keeping in view:

				    refreshable terms = (quota - reserve) x days in max age

				At 100, 75 and one month that is 25 x 30, so 750 terms can be kept a
				month fresh.  A reserve of 90 would allow only 300.  Past whatever
				the corpus actually is, the honest move is to lengthen the max age
				rather than raid the reserve -- an image of a dog does not go stale,
				and new words are always the better use of a query.
			*/

		public function GoogleCustomSearchKey() {
			return FALSE;
		}

		public function GoogleCustomSearchEngineID() {
			return FALSE;
		}

		public function ImageSearchDailyQuota() {
			return 100;
		}

		public function ImageSearchRefreshReserve() {
			return 75;
		}

		public function ImageSearchMaxAge() {
			return '1 month';
		}

		public function ImageSearchSafeSearch() {
			return 'active';
		}

		public function SuccessColour() {
			return '#00CC00';
		}

		public function FailColour() {
			return '#FF8800';
		}

		public function Styling() {
			return [
				'PrimaryColor'=>'6495ED',
				'SecondaryColor'=>'C2DFFF',
				'ThirdColor'=>'B7CEEC',
			];
		}
		
						// Functionality Info
						// -------------------------------------------------------------------
		
		public function SharingInfo() {
			return [
				'text'=>[
					'Share'=>[
						'en'=>'Share',
						'de'=>'Aktie',
						'es'=>'Compartir',
						'fr'=>'Partager',
						'ja'=>'シェア',
						'it'=>'Condividere',
						'nl'=>'Delen',
						'pl'=>'Dzielić',
						'pt'=>'Compartilhar',
						'ru'=>'Поделиться',
						'tr'=>'Pay',
						'zh'=>'分享',
					],
					'Share With'=>[
						'en'=>'Share With',
						'de'=>'Teilen mit',
						'es'=>'Compartir con',
						'fr'=>'Partager avec',
						'ja'=>'と共有する',
						'it'=>'Condividi con',
						'nl'=>'Delen met',
						'pl'=>'Udostępniać',
						'pt'=>'Compartilhar com',
						'ru'=>'Разрешить',
						'tr'=>'İle paylaş',
						'zh'=>'与某人分享',
					],
				],
			];
		}
		
		/*
			'en'=>'',
			'de'=>'',
			'es'=>'',
			'fr'=>'',
			'ja'=>'',
			'it'=>'',
			'nl'=>'',
			'pl'=>'',
			'pt'=>'',
			'ru'=>'',
			'tr'=>'',
			'zh'=>'',
		*/
	}
	
?>