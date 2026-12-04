<?php

use MediaWiki\Parser\Parser;
use MediaWiki\Parser\PPFrame;

/**
 * This class sets the #arraymap parser function
 *
 * The #arraymap parser function is copied from Extension:PageForms
 * but we put it here rather than enabling the extension
 * because it's a big extension and this is the only part we use from it
 */
class AppropediaArraymap {

	public static function onParserFirstCallInit( Parser $parser ) {
		$parser->setFunctionHook( 'arraymap', function ( Parser $parser, $frame, $args ) {
			$value = isset( $args[0] ) ? trim( $frame->expand( $args[0] ) ) : '';
			$delimiter = isset( $args[1] ) ? trim( $frame->expand( $args[1] ) ) : ',';
			$variable = isset( $args[2] ) ? trim( $frame->expand( $args[2], PPFrame::NO_ARGS | PPFrame::NO_TEMPLATES ) ) : 'x';
			$formula = isset( $args[3] ) ? $args[3] : 'x';
			$newDelimiter = isset( $args[4] ) ? trim( $frame->expand( $args[4] ) ) : ', ';
			$conjunction = isset( $args[5] ) ? trim( $frame->expand( $args[5] ) ) : $newDelimiter;
			$delimiter = $parser->getStripState()->unstripNoWiki( $delimiter );
			$delimiter = str_replace( [ '\n', '\s' ], [ "\n", ' ' ], $delimiter );
			$newDelimiter = str_replace( [ '\n', '\s' ], [ "\n", ' ' ], $newDelimiter );
			$conjunction = str_replace( [ '\n', '\s' ], [ "\n", ' ' ], $conjunction );
			if ( $delimiter == '' ) {
				$valuesArray = preg_split( '/(.)/u', $value, -1, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_DELIM_CAPTURE );
			} else {
				$valuesArray = explode( $delimiter, $value );
			}
			$resultsArray = [];
			foreach ( $valuesArray as $oldValue ) {
				$oldValue = trim( $oldValue );
				if ( $oldValue == '' ) {
					continue;
				}
				$resultValue = $frame->expand( $formula, PPFrame::NO_ARGS | PPFrame::NO_TEMPLATES );
				$resultValue = str_replace( $variable, $oldValue, $resultValue );
				$resultValue = $parser->preprocessToDom( $resultValue, $frame->isTemplate() ? Parser::PTD_FOR_INCLUSION : 0 );
				$resultValue = trim( $frame->expand( $resultValue ) );
				if ( $resultValue == '' ) {
					continue;
				}
				$resultsArray[] = $resultValue;
			}
			$resultText = '';
			if ( $conjunction != $newDelimiter ) {
				$conjunction = ' ' . trim( $conjunction ) . ' ';
			}
			$numValues = count( $resultsArray );
			for ( $i = 0; $i < $numValues; $i++ ) {
				if ( $i == 0 ) {
					$resultText .= $resultsArray[ $i ];
				} elseif ( $i == $numValues - 1 ) {
					$resultText .= $conjunction . $resultsArray[ $i ];
				} else {
					$resultText .= $newDelimiter . $resultsArray[ $i ];
				}
			}
			return $resultText;
		}, Parser::SFH_OBJECT_ARGS );
	}
}