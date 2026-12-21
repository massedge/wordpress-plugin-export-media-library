<?php

namespace MassEdge\WordPress\Plugin\ExportMediaLibrary\ZipStream;

use ZipStream\ZipStream as ZipStreamLibrary;
use ZipStream\Option\Archive as ArchiveOptions;
use ZipStream\Option\File as FileOptions;
use ZipStream\Option\Method as MethodOptions;

class LegacyAdapter implements AdapterInterface {
	private $archiveOptions;
	private $compressionMethod;

	public function create( $filename, $compress ) {
		$this->compressionMethod = new MethodOptions(
			$compress ? MethodOptions::DEFLATE : MethodOptions::STORE
		);
		$this->archiveOptions = new ArchiveOptions();
		$this->archiveOptions->setSendHttpHeaders( true );
		$this->archiveOptions->setFlushOutput( true );

		return new ZipStreamLibrary( $filename, $this->archiveOptions );
	}

	public function addFile( $zip, $name, $path, $time ) {
		$fileOptions = new FileOptions();
		$fileOptions->defaultTo( $this->archiveOptions );
		$fileOptions->setMethod( $this->compressionMethod );

		if ( ! empty( $time ) ) {
			$fileOptions->setTime( new \DateTime( '@' . $time ) );
		}

		$zip->addFileFromPath( $name, $path, $fileOptions );
	}

	public function finish( $zip ) {
		$zip->finish();
	}
}
