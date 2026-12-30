<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class AbstractGlobals_Associations_pairs {

			/*
				Every Type and SubType an Association row may carry, for
				check_associations.php.

				There was no such list before December 2026.  modify.php offers
				as choices the Types and SubTypes already in the table, so a
				typo or a blank, once saved, is offered back to every editor
				after it.  A checker needs to know what a good row looks like,
				and the table itself cannot be the answer.

				Each Type maps to the SubTypes it takes.  An empty string means
				the Type is complete without a SubType: a row of that Type with
				a blank SubType is healthy.  A Type whose list has no empty
				string needs a SubType, and a blank one is reported.

				These are the pairs the sites were measured using on 21 December
				2026.  A site adds its own at etc/ggcms/<reverse-dns>/associations/pairs.php
				in a class named AbstractGlobals_Associations_pairs_override
				that extends this one, adding to parent::AssociationPairs()
				rather than repeating it.  Matching is exact: "role" or
				"Author " is not "Role" or "Author", and the checker says which
				known pair a near miss resembles.
			*/

		public function AssociationPairs() {
			return [
				'Role'=>[
					'Author',
					'Translator',
					'Editor',
					'Signer',
					'Preface Author',
					'Artist',
				],
				'Writing'=>[
					'',
				],
			];
		}
	}

?>
