<?php

use OWC\Api\ZorgNed\DTO\Document;
use OWC\ZorgNed\Support\DocumentFile;

it(
	'uses an allowed mimetype and adds the matching extension to the omschrijving',
	function () {
		$file = new DocumentFile( new Document( '', 'application/pdf', 'Beschikking scootmobiel' ), 'DOC-1' );

		expect( $file->mime_type() )->toBe( 'application/pdf' )
		->and( $file->file_name() )->toBe( 'Beschikking-scootmobiel.pdf' );
	}
);

it(
	'normalizes the mimetype before checking it',
	function () {
		$file = new DocumentFile( new Document( '', ' Image/PNG ' ), 'DOC-1' );

		expect( $file->mime_type() )->toBe( 'image/png' )
		->and( $file->file_name() )->toBe( 'DOC-1.png' );
	}
);

it(
	'serves an unknown mimetype as a generic binary download without extension',
	function () {
		$file = new DocumentFile( new Document( '', 'text/html', 'Pagina' ), 'DOC-1' );

		expect( $file->mime_type() )->toBe( 'application/octet-stream' )
		->and( $file->file_name() )->toBe( 'Pagina' );
	}
);

it(
	'falls back to a generic name when neither omschrijving nor identificatie is usable',
	function () {
		$file = new DocumentFile( new Document( '', 'text/plain', '***' ), '///' );

		expect( $file->file_name() )->toBe( 'document.txt' );
	}
);
