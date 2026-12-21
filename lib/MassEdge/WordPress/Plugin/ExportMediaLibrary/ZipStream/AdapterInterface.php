<?php

namespace MassEdge\WordPress\Plugin\ExportMediaLibrary\ZipStream;

interface AdapterInterface {
	public function create( $filename, $compress );

	public function addFile( $zip, $name, $path, $time );

	public function finish( $zip );
}
