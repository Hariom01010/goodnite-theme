<?php
/**
 * Lightweight pure-PHP XLSX & CSV reader/writer (no external libraries required).
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Convert an Excel column reference (e.g. 'A', 'CA') to a 0-based column index.
 *
 * @param string $col_letters Uppercase column letters.
 * @return int Zero-based index.
 */
function goodnite_xlsx_col_to_index( string $col_letters ): int {
	$col_letters = strtoupper( $col_letters );
	$index       = 0;
	$len         = strlen( $col_letters );
	for ( $i = 0; $i < $len; $i++ ) {
		$index = ( $index * 26 ) + ( ord( $col_letters[ $i ] ) - 64 );
	}
	return max( 0, $index - 1 );
}

/**
 * Convert a 0-based column index to Excel column letters (0 -> A, 26 -> AA).
 *
 * @param int $index Zero-based index.
 * @return string Column letters.
 */
function goodnite_xlsx_index_to_col( int $index ): string {
	$letters = '';
	$n       = $index + 1;
	while ( $n > 0 ) {
		$rem     = ( $n - 1 ) % 26;
		$letters = chr( 65 + $rem ) . $letters;
		$n       = (int) floor( ( $n - 1 ) / 26 );
	}
	return $letters;
}

/**
 * Parse the first worksheet (or a named sheet like 'Product Data') from an XLSX file.
 *
 * @param string $file_path Absolute path to .xlsx file.
 * @param string $preferred_sheet Optional preferred worksheet name.
 * @return array{ok:bool,error?:string,sheet_name?:string,rows?:array<int,array<int,string>>}
 */
function goodnite_read_xlsx_rows( string $file_path, string $preferred_sheet = 'Product Data' ): array {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return array(
			'ok'    => false,
			'error' => 'PHP ZipArchive extension is required to read .xlsx files. Please upload a .csv file instead or enable php-zip.',
		);
	}

	if ( ! is_readable( $file_path ) ) {
		return array(
			'ok'    => false,
			'error' => 'Uploaded file could not be read.',
		);
	}

	$zip = new ZipArchive();
	if ( true !== $zip->open( $file_path ) ) {
		return array(
			'ok'    => false,
			'error' => 'Invalid .xlsx archive.',
		);
	}

	$workbook_xml = $zip->getFromName( 'xl/workbook.xml' );
	$rels_xml     = $zip->getFromName( 'xl/_rels/workbook.xml.rels' );
	if ( false === $workbook_xml ) {
		$zip->close();
		return array(
			'ok'    => false,
			'error' => 'Missing xl/workbook.xml inside .xlsx file.',
		);
	}

	$ns_main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
	$ns_r    = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

	// Build relationship ID -> target file map.
	$rel_targets = array();
	if ( false !== $rels_xml ) {
		$rels_doc = new DOMDocument();
		if ( @$rels_doc->loadXML( $rels_xml ) ) {
			foreach ( $rels_doc->getElementsByTagName( 'Relationship' ) as $rel ) {
				$rid    = $rel->getAttribute( 'Id' );
				$target = ltrim( $rel->getAttribute( 'Target' ), '/' );
				if ( 0 !== strpos( $target, 'xl/' ) ) {
					$target = 'xl/' . $target;
				}
				$rel_targets[ $rid ] = $target;
			}
		}
	}

	// Pick target sheet.
	$wb_doc = new DOMDocument();
	if ( ! @$wb_doc->loadXML( $workbook_xml ) ) {
		$zip->close();
		return array(
			'ok'    => false,
			'error' => 'Failed to parse xl/workbook.xml.',
		);
	}

	$sheets      = array();
	$sheet_nodes = $wb_doc->getElementsByTagNameNS( $ns_main, 'sheet' );
	foreach ( $sheet_nodes as $idx => $sheet_node ) {
		$name = $sheet_node->getAttribute( 'name' );
		$rid  = $sheet_node->getAttributeNS( $ns_r, 'id' );
		$path = $rel_targets[ $rid ] ?? ( 'xl/worksheets/sheet' . ( $idx + 1 ) . '.xml' );
		$sheets[] = array(
			'name' => $name,
			'path' => $path,
		);
	}

	if ( empty( $sheets ) ) {
		$zip->close();
		return array(
			'ok'    => false,
			'error' => 'No worksheets found inside .xlsx file.',
		);
	}

	$chosen_sheet = $sheets[0];
	foreach ( $sheets as $sheet ) {
		if ( 0 === strcasecmp( trim( $sheet['name'] ), $preferred_sheet ) ) {
			$chosen_sheet = $sheet;
			break;
		}
	}

	// Parse shared strings table if present.
	$shared_strings = array();
	$sst_xml        = $zip->getFromName( 'xl/sharedStrings.xml' );
	if ( false !== $sst_xml ) {
		$sst_doc = new DOMDocument();
		if ( @$sst_doc->loadXML( $sst_xml ) ) {
			foreach ( $sst_doc->getElementsByTagNameNS( $ns_main, 'si' ) as $si ) {
				$text = '';
				foreach ( $si->getElementsByTagNameNS( $ns_main, 't' ) as $t_node ) {
					$text .= $t_node->textContent;
				}
				$shared_strings[] = $text;
			}
		}
	}

	$sheet_xml = $zip->getFromName( $chosen_sheet['path'] );
	$zip->close();

	if ( false === $sheet_xml ) {
		return array(
			'ok'    => false,
			'error' => 'Worksheet XML could not be extracted from .xlsx file.',
		);
	}

	// Stream worksheet XML using XMLReader to keep memory low on large catalogs.
	$reader = new XMLReader();
	if ( ! @$reader->XML( $sheet_xml ) ) {
		return array(
			'ok'    => false,
			'error' => 'Failed to parse worksheet XML.',
		);
	}

	$rows        = array();
	$max_col     = 0;
	$current_row = array();
	$in_row      = false;

	while ( $reader->read() ) {
		if ( XMLReader::ELEMENT === $reader->nodeType && 'row' === $reader->localName ) {
			$in_row      = true;
			$current_row = array();
			continue;
		}

		if ( XMLReader::END_ELEMENT === $reader->nodeType && 'row' === $reader->localName ) {
			if ( $in_row && ! empty( $current_row ) ) {
				$row_max = max( array_keys( $current_row ) );
				if ( $row_max > $max_col ) {
					$max_col = $row_max;
				}
				$rows[] = $current_row;
			}
			$in_row = false;
			continue;
		}

		if ( $in_row && XMLReader::ELEMENT === $reader->nodeType && 'c' === $reader->localName ) {
			$ref  = (string) $reader->getAttribute( 'r' );
			$type = (string) $reader->getAttribute( 't' );
			if ( ! preg_match( '/^([A-Za-z]+)/', $ref, $m ) ) {
				continue;
			}
			$col_idx  = goodnite_xlsx_col_to_index( $m[1] );
			$cell_xml = $reader->readOuterXML();
			if ( '' === $cell_xml ) {
				continue;
			}

			$val = '';
			if ( 'inlineStr' === $type ) {
				$c_doc = new DOMDocument();
				if ( @$c_doc->loadXML( $cell_xml ) ) {
					foreach ( $c_doc->getElementsByTagName( 't' ) as $t_node ) {
						$val .= $t_node->textContent;
					}
				}
			} else {
				if ( preg_match( '/<v(?:\s[^>]*)?>(.*?)<\/v>/s', $cell_xml, $vm ) ) {
					$raw = html_entity_decode( $vm[1], ENT_QUOTES | ENT_XML1, 'UTF-8' );
					if ( 's' === $type ) {
						$s_idx = (int) $raw;
						$val   = $shared_strings[ $s_idx ] ?? '';
					} elseif ( 'b' === $type ) {
						$val = ( '1' === $raw ) ? 'TRUE' : 'FALSE';
					} else {
						$val = $raw;
					}
				}
			}

			if ( '' !== $val ) {
				$current_row[ $col_idx ] = $val;
			}
		}
	}
	$reader->close();

	if ( empty( $rows ) ) {
		return array(
			'ok'    => false,
			'error' => 'The worksheet appears to be empty.',
		);
	}

	// Normalize row lengths to rectangular array.
	$normalized = array();
	foreach ( $rows as $sparse ) {
		$dense = array();
		for ( $i = 0; $i <= $max_col; $i++ ) {
			$dense[] = isset( $sparse[ $i ] ) ? (string) $sparse[ $i ] : '';
		}
		// Skip completely blank rows.
		if ( '' !== trim( implode( '', $dense ) ) ) {
			$normalized[] = $dense;
		}
	}

	return array(
		'ok'         => true,
		'sheet_name' => $chosen_sheet['name'],
		'rows'       => $normalized,
	);
}

/**
 * Parse a UTF-8 CSV file (strips UTF-8 BOM if present).
 *
 * @param string $file_path Absolute path to .csv file.
 * @return array{ok:bool,error?:string,rows?:array<int,array<int,string>>}
 */
function goodnite_read_csv_rows( string $file_path ): array {
	if ( ! is_readable( $file_path ) ) {
		return array(
			'ok'    => false,
			'error' => 'Uploaded CSV file could not be read.',
		);
	}

	$handle = fopen( $file_path, 'rb' );
	if ( false === $handle ) {
		return array(
			'ok'    => false,
			'error' => 'Could not open CSV stream.',
		);
	}

	$rows    = array();
	$is_head = true;
	while ( false !== ( $row = fgetcsv( $handle, 0, ',', '"', '' ) ) ) {
		if ( $is_head ) {
			$is_head = false;
			if ( isset( $row[0] ) ) {
				$row[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $row[0] );
			}
		}
		$row_str = array_map( static fn( $v ): string => (string) $v, $row );
		if ( '' !== trim( implode( '', $row_str ) ) ) {
			$rows[] = $row_str;
		}
	}
	fclose( $handle );

	if ( empty( $rows ) ) {
		return array(
			'ok'    => false,
			'error' => 'The CSV file contains no rows.',
		);
	}

	return array(
		'ok'   => true,
		'rows' => $rows,
	);
}

/**
 * Write one or more worksheets to a clean OpenXML (.xlsx) file.
 *
 * @param string $output_path Destination file path.
 * @param array  $sheets      List of sheets: [['name' => 'Product Data', 'rows' => [[...]], 'numeric_cols' => [16,17,18,22,23,25]], ...].
 * @return array{ok:bool,error?:string}
 */
function goodnite_write_xlsx_file( string $output_path, array $sheets ): array {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return array(
			'ok'    => false,
			'error' => 'PHP ZipArchive extension is required to export .xlsx files.',
		);
	}

	$zip = new ZipArchive();
	if ( true !== $zip->open( $output_path, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
		return array(
			'ok'    => false,
			'error' => 'Could not create export .xlsx file.',
		);
	}

	// 1. [Content_Types].xml.
	$ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
		. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
		. '<Default Extension="xml" ContentType="application/xml"/>'
		. '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
		. '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';

	foreach ( array_values( $sheets ) as $idx => $sheet ) {
		$num = $idx + 1;
		$ct .= '<Override PartName="/xl/worksheets/sheet' . $num . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
	}
	$ct .= '</Types>';
	$zip->addFromString( '[Content_Types].xml', $ct );

	// 2. _rels/.rels.
	$zip->addFromString(
		'_rels/.rels',
		'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
		. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
		. '</Relationships>'
	);

	// 3. xl/_rels/workbook.xml.rels & xl/workbook.xml.
	$wb_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
	$wb_xml  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
		. '<sheets>';

	foreach ( array_values( $sheets ) as $idx => $sheet ) {
		$num      = $idx + 1;
		$rid      = 'rId' . $num;
		$sname    = htmlspecialchars( substr( (string) ( $sheet['name'] ?? ( 'Sheet' . $num ) ), 0, 31 ), ENT_XML1 | ENT_QUOTES, 'UTF-8' );
		$wb_rels .= '<Relationship Id="' . $rid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $num . '.xml"/>';
		$wb_xml  .= '<sheet name="' . $sname . '" sheetId="' . $num . '" r:id="' . $rid . '"/>';
	}
	$style_rid = 'rId' . ( count( $sheets ) + 1 );
	$wb_rels  .= '<Relationship Id="' . $style_rid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
	$wb_xml   .= '</sheets></workbook>';

	$zip->addFromString( 'xl/_rels/workbook.xml.rels', $wb_rels );
	$zip->addFromString( 'xl/workbook.xml', $wb_xml );

	// 4. Minimal clean xl/styles.xml (style 0 = normal, style 1 = bold shaded header).
	$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
		. '<fonts count="2">'
		. '<font><sz val="11"/><name val="Calibri"/></font>'
		. '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
		. '</fonts>'
		. '<fills count="3">'
		. '<fill><patternFill patternType="none"/></fill>'
		. '<fill><patternFill patternType="gray125"/></fill>'
		. '<fill><patternFill patternType="solid"><fgColor rgb="FF1F2937"/></patternFill></fill>'
		. '</fills>'
		. '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
		. '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
		. '<cellXfs count="2">'
		. '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
		. '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
		. '</cellXfs>'
		. '</styleSheet>';
	$zip->addFromString( 'xl/styles.xml', $styles );

	// 5. Worksheets using XMLWriter into temp files so large sheets stream cleanly.
	$tmp_files = array();
	foreach ( array_values( $sheets ) as $idx => $sheet ) {
		$num          = $idx + 1;
		$rows         = $sheet['rows'] ?? array();
		$numeric_cols = array_flip( (array) ( $sheet['numeric_cols'] ?? array() ) );

		$tmp_sheet = tempnam( sys_get_temp_dir(), 'gnxlsx_' );
		if ( false === $tmp_sheet ) {
			$zip->close();
			return array(
				'ok'    => false,
				'error' => 'Could not allocate temp worksheet file.',
			);
		}

		$xw = new XMLWriter();
		$xw->openURI( $tmp_sheet );
		$xw->startDocument( '1.0', 'UTF-8', 'yes' );
		$xw->startElement( 'worksheet' );
		$xw->writeAttribute( 'xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main' );
		$xw->startElement( 'sheetViews' );
		$xw->startElement( 'sheetView' );
		$xw->writeAttribute( 'workbookViewId', '0' );
		$xw->startElement( 'pane' );
		$xw->writeAttribute( 'ySplit', '1' );
		$xw->writeAttribute( 'topLeftCell', 'A2' );
		$xw->writeAttribute( 'activePane', 'bottomLeft' );
		$xw->writeAttribute( 'state', 'frozen' );
		$xw->endElement();
		$xw->endElement();
		$xw->endElement();
		$xw->startElement( 'sheetData' );

		foreach ( array_values( $rows ) as $r_idx => $row ) {
			$row_num = $r_idx + 1;
			$xw->startElement( 'row' );
			$xw->writeAttribute( 'r', (string) $row_num );

			foreach ( array_values( $row ) as $c_idx => $val ) {
				$str_val = (string) $val;
				if ( '' === $str_val && 0 !== $r_idx ) {
					continue;
				}
				$col_ref = goodnite_xlsx_index_to_col( $c_idx ) . $row_num;
				$xw->startElement( 'c' );
				$xw->writeAttribute( 'r', $col_ref );
				if ( 0 === $r_idx ) {
					$xw->writeAttribute( 's', '1' );
				}

				if ( $r_idx > 0 && isset( $numeric_cols[ $c_idx ] ) && preg_match( '/^-?\d+(?:\.\d+)?$/', trim( $str_val ) ) ) {
					$xw->writeAttribute( 't', 'n' );
					$xw->writeElement( 'v', trim( $str_val ) );
				} else {
					// Strip invalid XML 1.0 control characters.
					$clean_str = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $str_val ) ?? '';
					$xw->writeAttribute( 't', 'inlineStr' );
					$xw->startElement( 'is' );
					$xw->startElement( 't' );
					$xw->writeAttribute( 'xml:space', 'preserve' );
					$xw->text( $clean_str );
					$xw->endElement();
					$xw->endElement();
				}

				$xw->endElement();
			}
			$xw->endElement();
		}

		$xw->endElement();
		$xw->endElement();
		$xw->endDocument();
		$xw->flush();

		$zip->addFile( $tmp_sheet, 'xl/worksheets/sheet' . $num . '.xml' );
		$tmp_files[] = $tmp_sheet;
	}

	$zip->close();
	if ( ! empty( $tmp_files ) ) {
		foreach ( $tmp_files as $tmp ) {
			@unlink( $tmp );
		}
	}

	return array( 'ok' => true );
}
