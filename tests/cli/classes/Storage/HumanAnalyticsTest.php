<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	require_once(GGCMS_CLI_DIR . 'classes/Storage/HumanAnalytics.php');

	class HumanAnalyticsTest extends GGCMSTestCase {
		public function view($args) {
			return array_merge([
				'screen'=>'1920x1080',
				'language'=>'en-US',
				'timezone'=>'America/New_York',
				'event'=>'mousemove',
				'referrer'=>'',
				'agent'=>'Mozilla/5.0(WindowsNT10.0;Win64;x64)AppleWebKit/537.36(KHTML,likeGecko)Chrome/158.0.0.0Safari/537.36',
			], $args);
		}

			/*
				Each farm, as it appears in the beacon logs, and the readers
				nearest to each who must be kept.
			*/

		public function testIsFarm() {
			$analytics = $this->newWithoutConstructor(['class'=>'HumanAnalytics']);

			$linux = 'Mozilla/5.0(X11;Linuxx86_64)AppleWebKit/537.36(KHTML,likeGecko)Chrome/154.0.0.0Safari/537.36';
			$android = 'Mozilla/5.0(Linux;Android10;K)AppleWebKit/537.36(KHTML,likeGecko)Chrome/153.0.0.0MobileSafari/537.36';
			$firefox = 'Mozilla/5.0(X11;Linuxx86_64;rv:142.0)Gecko/20100101Firefox/142.0';
			$edge = 'Mozilla/5.0(WindowsNT10.0;Win64;x64)AppleWebKit/537.36(KHTML,likeGecko)Chrome/153.0.0.0Safari/537.36Edg/153.0.0.0';
			$linux_150 = 'Mozilla/5.0(X11;Linuxx86_64)AppleWebKit/537.36(KHTML,likeGecko)Chrome/150.0.0.0Safari/537.36';
			$windows_151 = 'Mozilla/5.0(WindowsNT10.0;Win64;x64)AppleWebKit/537.36(KHTML,likeGecko)Chrome/151.0.0.0Safari/537.36';
			$edge_151 = 'Mozilla/5.0(WindowsNT10.0;Win64;x64)AppleWebKit/537.36(KHTML,likeGecko)Chrome/151.0.0.0Safari/537.36Edg/151.0.0.0';
			$windows_154 = 'Mozilla/5.0(WindowsNT10.0;Win64;x64)AppleWebKit/537.36(KHTML,likeGecko)Chrome/154.0.0.0Safari/537.36';
			$windows_145 = str_replace('151', '145', $windows_151);
			$windows_153 = str_replace('151', '153', $windows_151);
			$mac_148 = 'Mozilla/5.0(Macintosh;IntelMacOSX10_15_7)AppleWebKit/537.36(KHTML,likeGecko)Chrome/148.0.0.0Safari/537.36';
			$mac_153 = 'Mozilla/5.0(Macintosh;IntelMacOSX10_15_7)AppleWebKit/537.36(KHTML,likeGecko)Chrome/153.0.0.0Safari/537.36';
			$mac = ['screen'=>'1800x1125', 'agent'=>$mac_148, 'timezone'=>'Asia/Shanghai'];

			$farm = [
				'Mac Chrome 148, en-US, Shanghai, from nowhere' => $mac,
				'the first farm' => ['language'=>'zh-CN', 'timezone'=>'Asia/Shanghai'],
				'Linux Chrome, key first' => ['agent'=>$linux, 'event'=>'keydown'],
				'Windows Chrome, en-US, Asia, from nowhere' => ['timezone'=>'Asia/Singapore'],
				'Windows Chrome, en-US, UTC, from nowhere' => ['timezone'=>'UTC'],
				'Linux Chrome 150, mouse first, from nowhere' => ['agent'=>$linux_150, 'timezone'=>'America/Phoenix'],
				'Windows Chrome 151, en-US, Sao Paulo, from nowhere' => ['agent'=>$windows_151, 'timezone'=>'America/Sao_Paulo'],
				'Windows Chrome 154, en-US, New York, from nowhere' => ['agent'=>$windows_154],
				'Windows Chrome 154, en-US, Berlin, from nowhere' => ['agent'=>$windows_154, 'timezone'=>'Europe/Berlin'],
				'Windows Chrome 145, en-US, Paris, from nowhere' => ['agent'=>$windows_145, 'timezone'=>'Europe/Paris'],
				'Windows Chrome 153, en-US, New York, wheel first' => ['agent'=>$windows_153, 'event'=>'wheel'],
			];

			$readers = [
				'Shanghai on another screen' => ['screen'=>'1366x768', 'language'=>'zh-CN', 'timezone'=>'Asia/Shanghai'],
				'Linux Chrome in London that moved the mouse first' => ['agent'=>$linux, 'timezone'=>'Europe/London'],
				'Linux Chrome, key first, on another screen' => ['agent'=>$linux, 'event'=>'keydown', 'screen'=>'2560x1440'],
				'Linux Firefox, key first' => ['agent'=>$firefox, 'event'=>'keydown'],
				'Android Chrome, key first' => ['agent'=>$android, 'event'=>'keydown'],
				'Windows Chrome in New York, from nowhere' => [],
				'Windows Chrome in Singapore, from Wikipedia' => ['timezone'=>'Asia/Singapore', 'referrer'=>'https://en.wikipedia.org/'],
				'Windows Chrome in Singapore, en-GB' => ['timezone'=>'Asia/Singapore', 'language'=>'en-GB'],
				'Edge in Singapore, from nowhere' => ['timezone'=>'Asia/Singapore', 'agent'=>$edge],
				'Linux Chrome 150 on another screen' => ['agent'=>$linux_150, 'screen'=>'1440x900'],
				'Linux Chrome 150 in London, from Wikipedia' => ['agent'=>$linux_150, 'referrer'=>'https://en.wikipedia.org/', 'timezone'=>'Europe/London'],
				'Linux Chrome 150, el-GR' => ['agent'=>$linux_150, 'language'=>'el-GR', 'timezone'=>'Europe/Athens'],
				'Windows Chrome 151, from marxists.org' => ['agent'=>$windows_151, 'referrer'=>'https://www.marxists.org/'],
				'Edge 151, from nowhere' => ['agent'=>$edge_151],
				'Windows Chrome 154, from Wikipedia' => ['agent'=>$windows_154, 'referrer'=>'https://en.wikipedia.org/'],
				'Windows Chrome 154, en-GB' => ['agent'=>$windows_154, 'language'=>'en-GB', 'timezone'=>'Europe/London'],
				'Windows Chrome 154 on another screen' => ['agent'=>$windows_154, 'screen'=>'2560x1440'],
				'Windows Chrome 153, from Wikipedia' => ['agent'=>$windows_153, 'referrer'=>'https://en.wikipedia.org/'],
				'Windows Chrome 153 on another screen' => ['agent'=>$windows_153, 'screen'=>'2560x1440'],
				'Windows Chrome 144' => ['agent'=>str_replace('151', '144', $windows_151)],
				'Windows Chrome 153, a full build number' => ['agent'=>str_replace('151.0.0.0', '153.0.8010.42', $windows_151)],
				'Mac Chrome 148 in Shanghai, from Baidu' => array_merge($mac, ['referrer'=>'https://www.baidu.com/']),
				'Mac Chrome 148 in Shanghai, zh-CN' => array_merge($mac, ['language'=>'zh-CN']),
				'Mac Chrome 148 in New York' => array_merge($mac, ['timezone'=>'America/New_York']),
				'Mac Chrome 153 in Shanghai' => array_merge($mac, ['agent'=>$mac_153]),
				'Mac Chrome 148 in Shanghai on another screen' => array_merge($mac, ['screen'=>'1440x900']),
			];

			foreach($farm as $label => $fields) {
				$this->assertTrue($analytics->isFarm(['view'=>$this->view($fields)]), $label);
			}

			foreach($readers as $label => $fields) {
				$this->assertFalse($analytics->isFarm(['view'=>$this->view($fields)]), $label);
			}
		}

			/*
				Each farm answers to its own identifier, and a reader to none.
			*/

		public function testFarmName() {
			$analytics = $this->newWithoutConstructor(['class'=>'HumanAnalytics']);

			$mac_148 = 'Mozilla/5.0(Macintosh;IntelMacOSX10_15_7)AppleWebKit/537.36(KHTML,likeGecko)Chrome/148.0.0.0Safari/537.36';
			$linux = 'Mozilla/5.0(X11;Linuxx86_64)AppleWebKit/537.36(KHTML,likeGecko)Chrome/154.0.0.0Safari/537.36';
			$windows_151 = 'Mozilla/5.0(WindowsNT10.0;Win64;x64)AppleWebKit/537.36(KHTML,likeGecko)Chrome/151.0.0.0Safari/537.36';
			$windows_154 = 'Mozilla/5.0(WindowsNT10.0;Win64;x64)AppleWebKit/537.36(KHTML,likeGecko)Chrome/154.0.0.0Safari/537.36';

			$names = [
				'mac-chrome-148-shanghai' => ['screen'=>'1800x1125', 'agent'=>$mac_148, 'timezone'=>'Asia/Shanghai'],
				'shanghai-1080p' => ['language'=>'zh-CN', 'timezone'=>'Asia/Shanghai'],
				'linux-chrome-key-first' => ['agent'=>$linux, 'event'=>'keydown', 'timezone'=>'Europe/London'],
				'windows-chrome-asia-utc' => ['timezone'=>'UTC'],
				'linux-chrome-us' => ['agent'=>$linux],
				'windows-chrome-151' => ['agent'=>$windows_151],
				'windows-chrome-154' => ['agent'=>$windows_154],
				'windows-chrome-self-referred' => ['referrer'=>'https://revoltsource.com/people/', 'lone_self_referral'=>TRUE],
				'windows-chrome-145-153' => ['agent'=>str_replace('151', '150', $windows_151)],
				'' => [],
			];

			foreach($names as $name => $fields) {
				$this->assertSame($name, $analytics->farmName(['view'=>$this->view($fields)]), $name === '' ? 'a reader' : $name);
			}
		}

			/*
				Only an address's one view can be a forged step inside the site.
			*/

		public function testIsLoneSelfReferral() {
			$analytics = $this->newWithoutConstructor(['class'=>'HumanAnalytics']);

			$cases = [
				[TRUE, 'https://revoltsource.com/people/', 1],
				[TRUE, 'https://www.revoltsource.com/', 1],
				[FALSE, 'https://revoltsource.com/people/', 2],
				[FALSE, 'https://en.wikipedia.org/', 1],
				[FALSE, 'https://notrevoltsource.com/', 1],
				[FALSE, '', 1],
			];

			foreach($cases as [$expected, $referrer, $count]) {
				$this->assertSame($expected, $analytics->isLoneSelfReferral(['view'=>$this->view(['referrer'=>$referrer]), 'address_views'=>$count, 'domain'=>'www.revoltsource.com']), $referrer . ' ' . $count);
			}

			$phone = $this->view(['agent'=>'Mozilla/5.0(Linux;Android10;K)AppleWebKit/537.36(KHTML,likeGecko)Chrome/158.0.0.0MobileSafari/537.36', 'screen'=>'412x915', 'lone_self_referral'=>TRUE]);
			$this->assertFalse($analytics->isFarm(['view'=>$phone]), 'a phone is kept');
		}
	}

?>
