<?php

namespace MassEdge\WordPress\Plugin\ExportMediaLibrary\ZipStream;

use DateTimeImmutable;
use ZipStream\CompressionMethod;
use ZipStream\ZipStream as ZipStreamLibrary;

class Adapter implements AdapterInterface {
	private $compressionMethod;

	public function create( $filename, $compress ) {
		$this->compressionMethod = $compress
			? CompressionMethod::DEFLATE
			: CompressionMethod::STORE;

		return new ZipStreamLibrary(
			outputName: $filename,
			sendHttpHeaders: true,
			flushOutput: true,
			defaultCompressionMethod: $this->compressionMethod
		);
	}

	public function addFile( $zip, $name, $path, $time ) {
		$lastModificationDateTime = ! empty( $time )
			? new DateTimeImmutable( '@' . $time )
			: new DateTimeImmutable();

		$zip->addFileFromPath(
			fileName: $name,
			path: $path,
			compressionMethod: $this->compressionMethod,
			lastModificationDateTime: $lastModificationDateTime
		);
	}

	public function finish( $zip ) {
		$zip->finish();
	}
}
