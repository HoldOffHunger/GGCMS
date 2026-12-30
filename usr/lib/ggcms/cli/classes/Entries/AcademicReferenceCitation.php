<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	/*
		Decides, for one citation of a citations file, which entry is its
		source and what its AcademicReference row holds.  The database's
		answers are handed in, so it can be tested without one;
		AcademicReferenceImporter asks and writes.

		A reference book is named by its code under the site's Reference
		branch ("ReferenceCode").  A historical citation (J-952) names its
		source by entry id ("ReferenceEntryid"), because the text that
		discusses a work is an entry anywhere in the site's own library.
	*/

	class AcademicReferenceCitation {
		public function __construct($args) {
		}

			/*
				books: code => entry id of every book under the Reference branch.
				source_exists: whether the entry ReferenceEntryid names is on the site.
				Gives the source's entry id, or 0 and the reason there is none.
			*/

		public function Source($args) {
			$citation = $args['citation'];
			$code = (string)($citation['ReferenceCode'] ?? '');

			if(strlen($code)) {
				if(!isset($args['books'][$code])) {
					return ['id'=>0, 'reason'=>'no book coded "' . $code . '" under the Reference branch'];
				}

				return ['id'=>(int)$args['books'][$code], 'reason'=>''];
			}

			$source_id = (int)($citation['ReferenceEntryid'] ?? 0);

			if(!$source_id) {
				return ['id'=>0, 'reason'=>'no ReferenceCode and no ReferenceEntryid'];
			}

			if($source_id === (int)($citation['Entryid'] ?? 0)) {
				return ['id'=>0, 'reason'=>'its source is the entry itself'];
			}

			if(!$args['source_exists']) {
				return ['id'=>0, 'reason'=>'no source entry ' . $source_id];
			}

			return ['id'=>$source_id, 'reason'=>''];
		}

			/*
				The row as AcademicReference holds it.  Every text is cut to
				its column, as MySQL would refuse the insert otherwise; the
				lengths are the table description's.
			*/

		public function Row($args) {
			$citation = $args['citation'];

			$lengths = [
				'Headword'=>255,
				'VolumeNumber'=>32,
				'VolumeTitle'=>255,
				'ChapterNumber'=>32,
				'ChapterTitle'=>255,
				'Page'=>32,
				'Note'=>512,
				'Heading'=>255,
				'WriteUp'=>1024,
				'Quote'=>1024,
			];

			$row = [
				'Entryid'=>(int)$citation['Entryid'],
				'ReferenceEntryid'=>$args['book'],
				'Verdict'=>$citation['Verdict'],
			];

			foreach($lengths as $field => $length) {
				$row[$field] = mb_substr(trim((string)($citation[$field] ?? '')), 0, $length);
			}

				// 1 shows first on the entry's page, 2 next; 0, or none given, is no priority
			$row['Priority'] = max(0, (int)($citation['Priority'] ?? 0));

			return $row;
		}
	}

?>
