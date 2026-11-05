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

		expect( $file->file_name() )->toBe( 'document.txt' )
		->and( $file->utf8_file_name() )->toBe( 'document.txt' );
	}
);

it(
	'keeps UTF-8 characters in the UTF-8 file name',
	function () {
		$file = new DocumentFile( new Document( '', 'application/pdf', 'Beschikking beëindiging Ωmega' ), 'DOC-1' );

		expect( $file->utf8_file_name() )->toBe( 'Beschikking-beëindiging-Ωmega.pdf' );
	}
);

it(
	'removes characters that are not allowed in a file name from the UTF-8 file name',
	function () {
		$file = new DocumentFile( new Document( '', 'application/pdf', "Besluit \"a/b\": c?\u{200B} <d>|e\\f*" ), 'DOC-1' );

		expect( $file->utf8_file_name() )->toBe( 'Besluit-a-b-c-d-e-f.pdf' );
	}
);

it(
	'falls back to the identificatie when the omschrijving is not valid UTF-8',
	function () {
		$file = new DocumentFile( new Document( '', 'application/pdf', "Beschikking \xFF" ), 'DOC-1' );

		expect( $file->utf8_file_name() )->toBe( 'DOC-1.pdf' );
	}
);

it(
	'sends an ASCII file name and a percent-encoded UTF-8 file name',
	function () {
		$file = new DocumentFile( new Document( '', 'application/pdf', 'Beschikking beëindiging Ωmega' ), 'DOC-1' );

		expect( $file->content_disposition() )->toMatch( '/^attachment; filename="[\x20-\x7E]+"; /' )
		->and( $file->content_disposition() )->toEndWith( "; filename*=UTF-8''Beschikking-be%C3%ABindiging-%CE%A9mega.pdf" )
		->and( $file->file_name() )->not->toContain( '"' );
	}
);
