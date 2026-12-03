<?php

use MediaWiki\Hook\BeforePageDisplayHook;
use MediaWiki\Hook\SkinSubPageSubtitleHook;
use MediaWiki\FileRepo\RepoGroup;
use MediaWiki\Linker\LinkRenderer;
use MediaWiki\Output\OutputPage;
use MediaWiki\Page\PageProps;
use MediaWiki\Revision\RevisionLookup;
use MediaWiki\Title\Title;
use MediaWiki\User\UserFactory;
use SMW\DataItems\Blob;
use SMW\DIProperty;
use SMW\DIWikiPage;
use SMW\Store;

/**
 * This class adds different kinds of metadata to the HTML
 */
class AppropediaMetadata implements BeforePageDisplayHook, SkinSubPageSubtitleHook {

	private PageProps $pageProps;
	private LinkRenderer $linkRenderer;
	private RepoGroup $repoGroup;
	private RevisionLookup $revisionLookup;
	private UserFactory $userFactory;
	private Store $semanticStore;

	public function __construct(
		PageProps $pageProps,
		LinkRenderer $linkRenderer,
		RepoGroup $repoGroup,
		RevisionLookup $revisionLookup,
		UserFactory $userFactory,
		Store $semanticStore
	) {
		$this->pageProps = $pageProps;
		$this->linkRenderer = $linkRenderer;
		$this->revisionLookup = $revisionLookup;
		$this->repoGroup = $repoGroup;
		$this->userFactory = $userFactory;
		$this->semanticStore = $semanticStore;
	}

	/**
	 * Set head links and meta tags
	 */
	public function onBeforePageDisplay( $out, $skin ): void {
		$out->addLink( [ 'rel' => 'manifest', 'href' => '/manifest.json' ] );
		$out->addLink( [ 'rel' => 'icon', 'type' => 'image/png', 'sizes' => '32x32', 'href' => '/logos/favicon-32x32.png' ] );
		$out->addLink( [ 'rel' => 'icon', 'type' => 'image/png', 'sizes' => '16x16', 'href' => '/logos/favicon-16x16.png' ] );

		$title = $skin->getTitle();
		if ( $title->isSubpage() ) {
			$this->setSubpageTitle( $title, $out );
		}

		$action = $out->getActionName();
		if ( $action === 'view' && $title->exists() && $title->isContentPage() ) {
			$this->setHTMLTags( $title, $out );
			$this->setOpenGraphTags( $title, $out );
			$this->setStructuredData( $title, $out );
		}
	}

	/**
	 * Hide default breadcrumbs because we make our own
 	 */
	public function onSkinSubPageSubtitle( &$subpages, $skin, $out ) {
		return false;
	}

	/**
	 * Make breadcrumbs directly in the title
	 *
	 * Important!!! This only works because of a one-line change to includes/Output/OutputPage.php
	 * that prevents MediaWiki from sanitizing the page title. This is the only change we've done
	 * to MediaWiki's source code and it's well worth the little maintenance overhead.
	 */
	private function setSubpageTitle( Title $title, OutputPage $out ): void {
		$pageTitle = $this->getDisplayTitle( $title ) ?? $title->getSubpageText();

		while ( $title->isSubpage() ) {
			$parent = $title->getBaseTitle();
			$displayTitle = $this->getDisplayTitle( $parent );
			if ( $displayTitle ) {
				$parentText = $displayTitle;
			} elseif ( $parent->isSubpage() ) {
				$parentText = $parent->getSubpageText();
			} else {
				$parentText = $parent->getFullText();
			}
			if ( $parent->exists() ) {
				$parentLink = $this->linkRenderer->makeLink( $parent, $parentText );
				$pageTitle = $parentLink . '<span style="margin: 0 .3em;">/</span>' . $pageTitle;
			} else {
				$pageTitle = $parentText . '/' . $pageTitle;
			}
			$title = $parent;
		}

		$out->setPageTitle( $pageTitle );
	}

	/**
	 * Set or refine the title and description meta tags for SEO purposes
	 */
	private function setHTMLTags( Title $title, OutputPage $out ): void {

		// If the 'Page title tag' semantic property is set, just use it
		$titleTag = $this->getSemanticValue( $title, 'Page title tag' );
		if ( $titleTag ) {
			$out->setHTMLTitle( $titleTag );
			$out->addMeta( 'title', $titleTag );
		} else {
			$pageTitle = $out->getPageTitle();
			$pageTitle = strip_tags( $pageTitle );
			$pageTitle = html_entity_decode( $pageTitle );
			$out->addMeta( 'title', $pageTitle );
	
			// If the default <title> tag is too long, remove "Appropedia, the sustainability wiki"
			$htmlTitle = $out->getHTMLTitle();
			if ( mb_strlen( $htmlTitle ) > 65 ) {
				$out->setHTMLTitle( $pageTitle );
			}
		}

		$description = $this->getSemanticValue( $title, 'Page description' );
		if ( $description ) {
			$out->addMeta( 'description', $description );
		}
	}

	/**
	 * Set Open Graph tags for SEO purposes
	 * @see https://ogp.me/
	 */
	private function setOpenGraphTags( Title $title, OutputPage $out ): void {
		$out->addMeta( 'og:site_name', 'Appropedia, the sustainability wiki' );
		$out->addMeta( 'og:type', 'article' );
		$out->addMeta( 'og:url', $title->getFullUrl() );

		$titleTag = $this->getSemanticValue( $title, 'Page title tag' );
		if ( $titleTag ) {
			$out->addMeta( 'og:title', $titleTag );
		} else {
			$pageTitle = $out->getPageTitle();
			$pageTitle = strip_tags( $pageTitle );
			$pageTitle = html_entity_decode( $pageTitle );
			$out->addMeta( 'og:title', $pageTitle );
		}

		$image = $this->getSemanticValue( $title, 'Page image' );
		if ( $image ) {
			$repo = $this->repoGroup->getLocalRepo();
			$file = $repo->newFile( $image );
			if ( $file && $file->exists() ) {
				$out->addMeta( 'og:image', $file->getFullUrl() );
			}
		}

		$description = $this->getSemanticValue( $title, 'Page description' );
		if ( $description ) {
			$out->addMeta( 'og:description', $description );
		}
	}

	/**
	 * Set structured data for enriched search results
	 * @see https://developers.google.com/search/docs/appearance/structured-data/search-gallery
 	 */
	private function setStructuredData( Title $title, OutputPage $out ): void {
		$elements = array_merge(
			$this->getStructuredArticle( $title ),
			$this->getStructuredBreadcrumb( $title ),
			$this->getStructuredImages( $out )
		);
		$json = json_encode( $elements, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG );
		$out->addScript( '<script type="application/ld+json">' . $json . '</script>' );
	}

	/**
	 * Get the structured data for the current page
	 * @see https://developers.google.com/search/docs/appearance/structured-data/article
 	 */
	private function getStructuredArticle( Title $title ): array {
		$article = [
			'@context' => 'https://schema.org',
    		'@type' => 'Article'
		];

		// Display title
		$article[ 'headline' ] = $title->getSubpageText();
		$displayTitle = $this->getDisplayTitle( $title );
		if ( $displayTitle ) {
			$article[ 'headline' ] = html_entity_decode( strip_tags( $displayTitle ) );
		}

		// Publication date
		$firstRevision = $this->revisionLookup->getFirstRevision( $title );
		if ( $firstRevision ) {
			$timestamp = $firstRevision->getTimestamp();
			$timestamp = wfTimestamp( TS_ISO_8601, $timestamp );
			$article[ 'datePublished' ] = $timestamp;
		}

		// Modification date
		$touched = $title->getTouched();
		if ( $touched ) {
			$touched = wfTimestamp( TS_ISO_8601, $touched );
			$article[ 'dateModified' ] = $touched;
		}

		// Image
		$image = $this->getSemanticValue( $title, 'Page image' );
		if ( $image ) {
			$repo = $this->repoGroup->getLocalRepo();
			$file = $repo->newFile( $image );
			if ( $file && $file->exists() ) {
				$article[ 'image' ] = $file->getFullUrl();
			}
		}

		// Authors
		$values = $this->getSemanticValues( $title, 'Page authors' );
		if ( $values ) {
			$authors = [];
			foreach ( $values as $value ) {
				$user = $this->userFactory->newFromName( $value );
				if ( $user && $user->isRegistered() ) {
					$author = [
						'@type' => 'Person',
						'name' => $user->getRealName() ?: $value,
						'url' => $user->getUserPage()->getFullURL()
					];
				} else {
					$author = [ 'name' => $value ];
				}
				$authors[] = $author;
			}
			$article[ 'author' ] = $authors;
		}

		return [ $article ];
	}

	/**
	 * Get the structured data for breadcrumb navigation
	 * @see https://developers.google.com/search/docs/appearance/structured-data/breadcrumb
 	 */
	private function getStructuredBreadcrumb( Title $title ): array {
		if ( !$title->isSubpage() ) {
			return [];
		}

		// First get all the titles in the breadcrumb chain
		$titles = [ $title ];
		while ( $title->isSubpage() ) {
			$parent = $title->getBaseTitle();
			$title = $parent;
			$titles[] = $title;
		}

		// Then make an item for each
		$items = [];
		$titles = array_reverse( $titles );
		foreach ( $titles as $key => $title ) {
			$item = [ '@type' => 'ListItem' ];

			$item[ 'position' ] = $key + 1;

			$item[ 'name' ] = $title->getSubpageText();
			$displayTitle = $this->getDisplayTitle( $title );
			if ( $displayTitle ) {
				$item[ 'name' ] = html_entity_decode( strip_tags( $displayTitle ) );
			}

			if ( $key !== array_key_last( $titles ) ) {
				$item[ 'item' ] = $title->getFullUrl();
			}

			$items[] = $item;
		}

		$breadcrumb = [
			'@context' => 'https://schema.org',
			'@type' => 'BreadcrumbList',
			'itemListElement' => $items
		];
		return [ $breadcrumb ];
	}

	private const LICENSE_URLS = [
		'CC-BY-SA-4.0' => 'https://creativecommons.org/licenses/by-sa/4.0/',
		'CC-BY-SA-3.0' => 'https://creativecommons.org/licenses/by-sa/3.0/',
		'CC-BY-SA-2.0' => 'https://creativecommons.org/licenses/by-sa/2.0/',
		'CC-BY-NC-SA-4.0' => 'https://creativecommons.org/licenses/by-nc-sa/4.0/',
		'CC-BY-NC-SA-3.0' => 'https://creativecommons.org/licenses/by-nc-sa/3.0/',
		'CC-BY-NC-SA-2.0' => 'https://creativecommons.org/licenses/by-nc-sa/2.0/',
		'CC-BY-4.0' => 'https://creativecommons.org/licenses/by/4.0/',
		'CC-BY-3.0' => 'https://creativecommons.org/licenses/by/3.0/',
		'CC-BY-2.5' => 'https://creativecommons.org/licenses/by/2.5/',
		'CC-BY-2.0' => 'https://creativecommons.org/licenses/by/2.0/',
		'CC0-1.0' => 'https://creativecommons.org/publicdomain/zero/1.0/',
		'CERN-OHL-S' => 'https://ohwr.org/cern_ohl_s_v2.pdf',
		'MIT' => 'https://mit-license.org/',
		'GPL' => 'https://www.gnu.org/licenses/gpl-2.0.html',
		'LGPL' => 'https://www.gnu.org/licenses/lgpl-3.0.html',
		'GFDL' => 'https://www.gnu.org/licenses/fdl-1.3.html',
		'Public domain' => 'https://en.wikipedia.org/wiki/Public_domain',
		'Fair use' => 'https://en.wikipedia.org/wiki/Fair_use',
		'Copyright' => 'https://en.wikipedia.org/wiki/Copyright',
	];

	/**
	 * Get the structured data for images
	 * @see https://developers.google.com/search/docs/appearance/structured-data/image-license-metadata
 	 */
	private function getStructuredImages( OutputPage $out ): array {
		$images = [];
		$repo = $this->repoGroup->getLocalRepo();
		$fileOptions = $out->getFileSearchOptions();
		$fileNames = array_keys( $fileOptions );
		foreach ( $fileNames as $fileName ) {
			$file = $repo->newFile( $fileName );
			if ( !$file || !$file->exists() ) {
				continue;
			}

			$image = [
				'@context' => 'https://schema.org',
				'@type' => 'ImageObject',
				'acquireLicensePage' => 'https://www.appropedia.org/Appropedia:Licensing',
				'contentUrl' => $file->getFullUrl()
			];

			$fileTitle = $file->getTitle();
			$fileLicense = $this->getSemanticValue( $fileTitle, 'File license' );
			if ( $fileLicense && isset( self::LICENSE_URLS[ $fileLicense ] ) ) {
				$image[ 'license' ] = self::LICENSE_URLS[ $fileLicense ];
			}

			$fileAuthor = $this->getSemanticValue( $fileTitle, 'File author' );
			if ( $fileAuthor ) {
				$image[ 'creator' ] = [ '@type' => 'Person', 'name' => $fileAuthor ];
				$image[ 'creditText' ] = 'by ' . $fileAuthor;
				$image[ 'copyrightNotice' ] = '© ' . $fileAuthor;
				if ( $fileLicense ) {
					$image[ 'copyrightNotice' ] .= ', licensed under ' . $fileLicense;
				}
			}

			$images[] = $image;
		}
		return $images;
	}

	/**
	 * Helper method to get an array of values for a semantic property
 	 */
	private function getSemanticValues( Title $title, string $propertyLabel ): array {
		$values = [];
		$subject = DIWikiPage::newFromTitle( $title );
		$property = DIProperty::newFromUserLabel( $propertyLabel );
		$propertyValues = $this->semanticStore->getSemanticData( $subject )->getPropertyValues( $property );
		foreach ( $propertyValues as $propertyValue ) {
			if ( $propertyValue instanceof Blob ) {
				$values[] = $propertyValue->getString();
			}
			if ( $propertyValue instanceof DIWikiPage ) {
				$pageTitle = $propertyValue->getTitle();
				if ( $pageTitle ) {
					$values[] = $pageTitle->getText();
				}
			}
		}
		return $values;
	}

	/**
	 * Helper method to get a single value for a semantic property
 	 */
	private function getSemanticValue( Title $title, string $propertyLabel ): ?string {
		$value = null;
		$values = $this->getSemanticValues( $title, $propertyLabel );
		if ( $values ) {
			$value = $values[0];
		}
		return $value;
	}

	/**
	 * Helper method to get the display title of a given page
 	 */
	private function getDisplayTitle( Title $title ): ?string {
		$displayTitle = null;
		$pageID = $title->getArticleID();
		$properties = $this->pageProps->getProperties( $title, 'displaytitle' );
		if ( array_key_exists( $pageID, $properties ) ) {
			$displayTitle = $properties[ $pageID ];
		}
		return $displayTitle;
	}
}