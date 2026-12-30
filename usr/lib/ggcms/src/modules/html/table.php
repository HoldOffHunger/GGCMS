<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

	class module_table extends module_spacing {
			// Table-Level Components
		
		// -------------------------------------------------------------
		
		public function DisplayComponent_StartTable ($args) {
			$table_id = $args['tableid'];
			$table_class = $args['tableclass'];
			$table_title = $args['title'];
			
			$table_align = $args['tablealign'];
			$table_bgcolor = $args['tablebgcolor'];
			$table_border = $args['tableborder'];
			$table_cellpadding = $args['tablecellpadding'];
			$table_cellspacing = $args['tablecellspacing'];
			$table_width = $args['tablewidth'];
			
			print('<table');
			
			if($table_id) {
				print(' id="' . ggattr($table_id) . '"');
			}
			
			if($table_class) {
				print(' class="' . ggattr($table_class) . '"');
			}
			
			if($table_title) {
				print(' title="' . ggattr($table_title) . '"');
			}
			
			if($table_align) {
				print(' align="' . ggattr($table_align) . '"');
			}
			
			if($table_bgcolor) {
				print(' bgcolor="' . ggattr($table_bgcolor) . '"');
			}
			
			if($table_border) {
				print(' border="' . ggattr($table_border) . '"');
			}
			
			if($table_cellpadding) {
				print(' cellpadding="' . ggattr($table_cellpadding) . '"');
			}
			
			if($table_cellspacing) {
				print(' cellspacing="' . ggattr($table_cellspacing) . '"');
			}
			
			if($table_width) {
				print(' width="' . ggattr($table_width) . '"');
			}
			
			print('>');
			
			$this->DisplayDoubleLineBreak();
			
			$this->DisplayComponent_RowStart($args);
			
			$this->DisplayComponent_CellStart($args);
		}
		
		public function DisplayComponent_EndTable ($args) {
			$this->DisplayComponent_CellEnd($args);
			
			$this->DisplayComponent_RowEnd($args);
			
			print('</table>');
			
			$this->DisplayDoubleLineBreak();
		}
	
			// Script-Level Components
		
		// -------------------------------------------------------------
		
		public function DisplayComponent_SeparateCells ($args) {
			$this->DisplayComponent_CellEnd($args);
			
			$this->DisplayComponent_CellStart($args);
		}
		
		public function DisplayComponent_SeparateCellsAndRows ($args) {
			$this->DisplayComponent_CellEnd($args);
			
			$this->DisplayComponent_RowEnd($args);
			
			$this->DisplayComponent_RowStart($args);
			
			$this->DisplayComponent_CellStart($args);
		}
		
		public function DisplayComponent_SeparateCellsAndHeaderRow ($args) {
			$this->DisplayComponent_HeaderEnd($args);
			
			$this->DisplayComponent_RowEnd($args);
			
			$this->DisplayComponent_RowStart($args);
			
			$this->DisplayComponent_CellStart($args);
		}
		
		public function DisplayComponent_SeparateRows ($args) {
			$this->DisplayComponent_RowEnd($args);
			
			$this->DisplayComponent_RowStart($args);
		}
		
		public function DisplayComponent_SeparateHeaderRow ($args) {
			$this->DisplayComponent_HeaderEnd($args);
			
			$this->DisplayComponent_RowStart($args);
		}
	
			// Module-Level Components
		
		// -------------------------------------------------------------
		
		public function DisplayComponent_CellStart ($args) {
			$headers = $args['headers'];
			
			$cell_id = $args['cellid'];
			$cell_class = $args['cellclass'];
			$cell_title = $args['celltitle'];
			
			$cell_align = $args['cellalign'];
			$cell_bgcolor = $args['cellbgcolor'];
			$cell_colspan = $args['cellcolspan'];
			$cell_headers = $args['cellheaders'];			# BT: To optimize!
			$cell_height = $args['cellheight'];
			$cell_rowspan = $args['cellrowspan'];
			$cell_valign = $args['cellvalign'];
			$cell_width = $args['cellwidth'];
			
			if($headers) {
				print('<th');
			} else {
				print('<td');
			}
			
			if($cell_id) {
				print(' id="' . ggattr($cell_id) . '"');
			}
			
			if($cell_class) {
				print(' class="' . ggattr($cell_class) . '"');
			}
			
			if($cell_title) {
				print(' title="' . ggattr($cell_title) . '"');
			}
			
			if($cell_align) {
				print(' align="' . ggattr($cell_align) . '"');
			}
			
			if($cell_bgcolor) {
				print(' bgcolor="' . ggattr($cell_bgcolor) . '"');
			}
			
			if($cell_colspan) {
				print(' colspan="' . ggattr($cell_colspan) . '"');
			}
			
			if($cell_headers) {
				print(' headers="' . ggattr($cell_headers) . '"');
			}
			
			if($cell_height) {
				print(' height="' . ggattr($cell_height) . '"');
			}
			
			if($cell_rowspan) {
				print(' rowspan="' . ggattr($cell_rowspan) . '"');
			}
			
			if($cell_valign) {
				print(' valign="' . ggattr($cell_valign) . '"');
			}
			
			if($cell_width) {
				print(' width="' . ggattr($cell_width) . '"');
			}
			
			print('>');
			
			$this->DisplayDoubleLineBreak();
		}
		
		public function DisplayComponent_RowStart ($args) {
			$row_id = $args['rowid'];
			$row_class = $args['rowclass'];
			$row_title = $args['rowtitle'];
			
			$row_align = $args['rowalign'];
			$row_bgcolor = $args['bgcolor'];
			$row_valign = $args['valign'];
			
			print('<tr');
			
			if($row_id) {
				print(' id="' . ggattr($row_id) . '"');
			}
			
			if($row_class) {
				print(' class="' . ggattr($row_class) . '"');
			}
			
			if($row_title) {
				print(' title="' . ggattr($row_title) . '"');
			}
			
			if($row_align) {
				print(' align="' . ggattr($row_align) . '"');
			}
			
			if($row_bgcolor) {
				print(' bgcolor="' . ggattr($row_bgcolor) . '"');
			}
			
			if($row_valign) {
				print(' valign="' . ggattr($row_valign) . '"');
			}
			
			print('>');
			
			$this->DisplayDoubleLineBreak();
		}
		
		public function DisplayComponent_HeaderEnd ($args) {
			print('</th>');
			
			$this->DisplayDoubleLineBreak();
		}
		
		public function DisplayComponent_CellEnd ($args) {
			print('</td>');
			
			$this->DisplayDoubleLineBreak();
		}
		
		public function DisplayComponent_RowEnd ($args) {
			print('</tr>');
			
			$this->DisplayDoubleLineBreak();
		}
	}
?>