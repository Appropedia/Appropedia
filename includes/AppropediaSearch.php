<?php

use MediaWiki\MediaWikiServices;
use MediaWiki\Specials\SpecialSearch;

/**
 * This class contains all PHP code related to search customization
 */
class AppropediaSearch {

	/**
	 * Show the display title rather than the title
	 * @see https://phabricator.wikimedia.org/T65975
	 */
	public static function onShowSearchHitTitle( &$title, &$titleSnippet, $result, $terms, $specialSearch, array &$query, array &$attributes ) {
		$pageID = $title->getArticleID();
		$properties = MediaWikiServices::getInstance()->getPageProps()->getProperties( $title, 'displaytitle' );
		if ( isset( $properties[ $pageID ] ) ) {
			$titleSnippet = $properties[ $pageID ];
		}
	}

	/**
	 * Set the default search profile
	 */
	public static function onSpecialPageBeforeExecute( $special ) {
		if ( $special->getName() === 'Search' ) {
			$request = $special->getRequest();
			$profile = $request->getText( 'profile' );
			if ( !$profile ) {
				$request->setVal( 'profile', 'pages' );
			}
		}
	}

	/**
	 * Customize the search profiles
	 */
	public static function onSpecialSearchProfiles( &$profiles ) {
		$profiles = [
			'pages' => [
				'message' => 'appropedia-searchprofile-pages',
				'tooltip' => 'searchprofile-articles-tooltip',
				'namespaces' => [ NS_MAIN ],
				'namespace-messages' => [ 'content pages' ]
			],
			'files' => [
				'message' => 'appropedia-searchprofile-files',
				'tooltip' => 'searchprofile-articles-tooltip',
				'namespaces' => [ NS_FILE ],
				'namespace-messages' => [ 'files' ]
			],
			'users' => [
				'message' => 'appropedia-searchprofile-users',
				'tooltip' => 'searchprofile-articles-tooltip',
				'namespaces' => [ NS_USER ],
				'namespace-messages' => [ 'user pages' ]
			],
			'talks' => [
				'message' => 'appropedia-searchprofile-talks',
				'tooltip' => 'searchprofile-articles-tooltip',
				'namespaces' => [
					NS_TALK,
					NS_USER_TALK,
					NS_PROJECT_TALK,
					NS_MEDIAWIKI_TALK,
					NS_TEMPLATE_TALK,
					NS_HELP_TALK,
					NS_CATEGORY_TALK,
					NS_WIDGET_TALK,
					NS_MODULE_TALK,
				],
				'namespace-messages' => [ 'talk pages' ]
			],
			'other' => [
				'message' => 'appropedia-searchprofile-other',
				'tooltip' => 'searchprofile-articles-tooltip',
				'namespaces' => [
					NS_PROJECT,
					NS_MEDIAWIKI,
					NS_TEMPLATE,
					NS_HELP,
					NS_CATEGORY,
					NS_WIDGET,
					NS_MODULE,
				],
				'namespace-messages' => [ 'categories, templates, widgets, Lua modules, help pages, preloads, Appropedia and MediaWiki namespaces' ]
			],
		];
	}

	/**
	 * Customize the search profile form
	 * @see https://appropedia.org
	 */
	public static function onSpecialSearchProfileForm( SpecialSearch $special, &$form, &$profile, $term, array $opts ): void {
		$form = '<div class="mw-search-profile-form">';
		$request = $special->getRequest();
		$search = $request->getText( 'search' );
		$terms = explode( ' ', $search );

		// Content pages
		if ( $profile === 'pages' ) {

			// Page type
			$anyLabel = $special->msg( 'appropedia-search-page-type-any' )->text();
			$options = [
				$special->msg( 'appropedia-search-page-type-projects' )->text() => 'incategory:Projects',
				$special->msg( 'appropedia-search-page-type-guides' )->text() => 'incategory:How_tos',
				$special->msg( 'appropedia-search-page-type-topics' )->text() => 'incategory:Topics',
				$special->msg( 'appropedia-search-page-type-maps' )->text() => 'incategory:Maps',
				$special->msg( 'appropedia-search-page-type-organizations' )->text() => 'incategory:Organizations',
				$special->msg( 'appropedia-search-page-type-devices' )->text() => 'incategory:Devices',
				$special->msg( 'appropedia-search-page-type-essays' )->text() => 'incategory:Essays',
				$special->msg( 'appropedia-search-page-type-papers' )->text() => 'incategory:Papers',
				$special->msg( 'appropedia-search-page-type-books' )->text() => 'incategory:Books',
				$special->msg( 'appropedia-search-page-type-literature-reviews' )->text() => 'incategory:Literature_reviews',
			];
			$form .= self::buildSelect( 'search-filter-page-type', '62px', $anyLabel, $options, $terms );

			// Sustainable Development Goal
			$anyLabel = $special->msg( 'appropedia-search-page-sdg-any' )->text();
			$options = [
				$special->msg( 'appropedia-search-page-sdg-01' )->text() => 'incategory:SDG01_No_poverty',
				$special->msg( 'appropedia-search-page-sdg-02' )->text() => 'incategory:SDG02_Zero_hunger',
				$special->msg( 'appropedia-search-page-sdg-03' )->text() => 'incategory:SDG03_Good_health_and_well-being',
				$special->msg( 'appropedia-search-page-sdg-04' )->text() => 'incategory:SDG04_Quality_education',
				$special->msg( 'appropedia-search-page-sdg-05' )->text() => 'incategory:SDG05_Gender_equality',
				$special->msg( 'appropedia-search-page-sdg-06' )->text() => 'incategory:SDG06_Clean_water_and_sanitation',
				$special->msg( 'appropedia-search-page-sdg-07' )->text() => 'incategory:SDG07_Affordable_and_clean_energy',
				$special->msg( 'appropedia-search-page-sdg-08' )->text() => 'incategory:SDG08_Decent_work_and_economic_growth',
				$special->msg( 'appropedia-search-page-sdg-09' )->text() => 'incategory:SDG09_Industry_innovation_and_infrastructure',
				$special->msg( 'appropedia-search-page-sdg-10' )->text() => 'incategory:SDG10_Reduced_inequalities',
				$special->msg( 'appropedia-search-page-sdg-11' )->text() => 'incategory:SDG11_Sustainable_cities_and_communities',
				$special->msg( 'appropedia-search-page-sdg-12' )->text() => 'incategory:SDG12_Responsible_consumption_and_production',
				$special->msg( 'appropedia-search-page-sdg-13' )->text() => 'incategory:SDG13_Climate_action',
				$special->msg( 'appropedia-search-page-sdg-14' )->text() => 'incategory:SDG14_Life_below_water',
				$special->msg( 'appropedia-search-page-sdg-15' )->text() => 'incategory:SDG15_Life_on_land',
				$special->msg( 'appropedia-search-page-sdg-16' )->text() => 'incategory:SDG16_Peace_justice_and_strong_institutions',
				$special->msg( 'appropedia-search-page-sdg-17' )->text() => 'incategory:SDG17_Partnerships_for_the_goals',
			];
			$form .= self::buildSelect( 'search-filter-page-sdg', '67px', $anyLabel, $options, $terms );

			// Language
			$services = MediaWikiServices::getInstance();
			$provider = $services->getConnectionProvider();
			$dbr = $provider->getReplicaDatabase();
			$results = $dbr->newSelectQueryBuilder()
				->select( 'DISTINCT pp_value AS language' )
				->from( 'page_props' )
				->where( [ 'pp_propname' => 'pagelanguage' ] )
				->caller( __METHOD__ )
				->fetchResultSet();
			$userLanguage = $special->getContext()->getLanguage()->getCode();
			$languageNameUtils = $services->getLanguageNameUtils();
			$options = [ 'English' => 'inlanguage:en' ];
			foreach ( $results as $result ) {
				$value = $result->language;
				$languageName = ucfirst( $languageNameUtils->getLanguageName( $value, $userLanguage ) );
				if ( $languageName ) {
					$options[ $languageName ] = 'inlanguage:' . $value;
				}
			}
			ksort( $options );
			$anyLabel = $special->msg( 'appropedia-search-page-language-any' )->text();
			$form .= self::buildSelect( 'search-filter-page-language', '99px', $anyLabel, $options, $terms );

			// Year
			$anyLabel = $special->msg( 'appropedia-search-page-year-any' )->text();
			$options = [];
			$currentYear = (int)date( 'Y' );
			$firstYear = 2006;
			for ( $year = $currentYear; $year >= $firstYear; $year-- ) {
				$options[ $year ] = 'creationdate:' . $year;
			}
			$form .= self::buildSelect( 'search-filter-page-year', '63px', $anyLabel, $options, $terms );
		}

		// File pages
		if ( $profile === 'files' ) {

			// File type
			$anyLabel = $special->msg( 'appropedia-search-file-type-any' )->text();
			$options = [
				$special->msg( 'appropedia-search-file-type-images' )->text() => 'filetype:bitmap',
				$special->msg( 'appropedia-search-file-type-drawings' )->text() => 'filetype:drawing',
				$special->msg( 'appropedia-search-file-type-documents' )->text() => 'filetype:office',
				$special->msg( 'appropedia-search-file-type-code' )->text() => 'filetype:text',
				$special->msg( 'appropedia-search-file-type-videos' )->text() => 'filetype:video',
				$special->msg( 'appropedia-search-file-type-audios' )->text() => 'filetype:audio',
			];
			$form .= self::buildSelect( 'search-filter-file-type', '62px', $anyLabel, $options, $terms );

			// File MIME
			$anyLabel = $special->msg( 'appropedia-search-file-format-any' )->text();
			$options = [
				'JPG' => 'filemime:image/jpeg',
				'PNG' => 'filemime:image/png',
				'GIF' => 'filemime:image/gif',
				'SVG' => 'filemime:image/svg+xml',
				'PDF' => 'filemime:application/pdf',
			];
			$form .= self::buildSelect( 'search-filter-file-mime', '76px', $anyLabel, $options, $terms );

			// File license
			$anyLabel = $special->msg( 'appropedia-search-file-license-any' )->text();
			$options = [
				'CC-BY-SA-4.0' => 'incategory:CC-BY-SA-4.0_files',
				'CC-BY-SA-3.0' => 'incategory:CC-BY-SA-3.0_files',
				'CC-BY-SA-2.0' => 'incategory:CC-BY-SA-2.0_files',
				'CC0-1.0' => 'incategory:CC0-1.0_files',
				'GFDL' => 'incategory:GFDL_files',
				'GPL' => 'incategory:GPL_files',
				'LGPL' => 'incategory:LGPL_files',
				'Public domain' => 'incategory:Public_domain_files',
			];
			$form .= self::buildSelect( 'search-filter-file-license', '83px', $anyLabel, $options, $terms );
		}

		if ( $profile === 'users' ) {

			// User location
			$anyLabel = $special->msg( 'appropedia-search-user-location-any' )->text();
			$options = [
				'Argentina' => 'incategory:Argentina',
				'Australia' => 'incategory:Australia',
				'Bangladesh' => 'incategory:Bangladesh',
				'Belgium' => 'incategory:Belgium',
				'Bolivia' => 'incategory:Bolivia',
				'Cambodia' => 'incategory:Cambodia',
				'Canada' => 'incategory:Canada',
				'China' => 'incategory:China',
				'Colombia' => 'incategory:Colombia',
				'Costa Rica' => 'incategory:Costa_Rica',
				'Denmark' => 'incategory:Denmark',
				'Ecuador' => 'incategory:Ecuador',
				'El Salvador' => 'incategory:El_Salvador',
				'Ethiopia' => 'incategory:Ethiopia',
				'England' => 'incategory:England',
				'France' => 'incategory:France',
				'Germany' => 'incategory:Germany',
				'Guatemala' => 'incategory:Guatemala',
				'Haiti' => 'incategory:Haiti',
				'India' => 'incategory:India',
				'Indonesia' => 'incategory:Indonesia',
				'Italy' => 'incategory:Italy',
				'Japan' => 'incategory:Japan',
				'Jordan' => 'incategory:Jordan',
				'Kenya' => 'incategory:Kenya',
				'Korea' => 'incategory:Korea',
				'Mexico' => 'incategory:Mexico',
				'Nepal' => 'incategory:Nepal',
				'Netherlands' => 'incategory:Netherlands',
				'New Zealand' => 'incategory:New_Zealand',
				'Nicaragua' => 'incategory:Nicaragua',
				'Nigeria' => 'incategory:Nigeria',
				'Panama' => 'incategory:Panama',
				'Philippines' => 'incategory:Philippines',
				'Portugal' => 'incategory:Portugal',
				'Scotland' => 'incategory:Scotland',
				'Senegal' => 'incategory:Senegal',
				'South Africa' => 'incategory:South_Africa',
				'Sweden' => 'incategory:Sweden',
				'Switzerland' => 'incategory:Switzerland',
				'Taiwan' => 'incategory:Taiwan',
				'Tanzania' => 'incategory:Tanzania',
				'Thailand' => 'incategory:Thailand',
				'Turkey' => 'incategory:Turkey',
				'United Kingdom' => 'incategory:United_Kingdom',
				'United States' => 'incategory:United_States',
				'Wales' => 'incategory:Wales'
			];
			$form .= self::buildSelect( 'search-filter-user-location', '88px', $anyLabel, $options, $terms );
		}

		$form .= '</div>';
	}

	private static function buildSelect( string $id, string $width, string $anyLabel, array $options, array $terms ): string {
		$html = '<select id="' . htmlspecialchars( $id ) . '" style="width: ' . htmlspecialchars( $width ) . ';">';
		$html .= '<option value="">' . htmlspecialchars( $anyLabel ) . '</option>';
		foreach ( $options as $text => $value ) {
			$selected = in_array( $value, $terms, true ) ? ' selected' : '';
			$html .= '<option' . $selected . ' value="' . htmlspecialchars( $value ) . '">' . htmlspecialchars( (string)$text ) . '</option>';
		}
		return $html . '</select>';
	}
}