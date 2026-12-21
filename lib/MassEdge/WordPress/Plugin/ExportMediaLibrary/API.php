<?php

namespace MassEdge\WordPress\Plugin\ExportMediaLibrary;

use MassEdge\WordPress\Plugin\ExportMediaLibrary\ZipStream\Adapter;
use MassEdge\WordPress\Plugin\ExportMediaLibrary\ZipStream\LegacyAdapter;

class API {
	const FOLDER_STRUCTURE_NESTED = 'nested';
	const FOLDER_STRUCTURE_FLAT   = 'flat';

	static function defaultExportOptions() {
		return array(
			'filename'                       => 'export.zip',
			'root_path'                      => null, // defaults to `filename` without extension
			'folder_structure'               => self::FOLDER_STRUCTURE_NESTED,
			'compress'                       => false,
			'upload_basedir'                 => self::getUploadBasedir(),
			'query_args'                     => array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'fields'         => 'ids',
				'posts_per_page' => -1,
			),
			'add_attachment_callback'        => function( $value, $params ) {
				return $value; },
			'add_attachment_failed_callback' => function( $params ) {},
			'add_extra_files_callback'       => function( $params ) {},
			'purge_output_buffers'           => true,
		);
	}

	/**
	 * Stream zip file comprised of all attachments directly to output stream.
	 *
	 * @param array $options
	 * @return void
	 */
	static function export( array $options = array() ) {
		$defaultOptions         = self::defaultExportOptions();
		$options                = array_merge( $defaultOptions, $options );
		$options['query_args'] = array_merge( $defaultOptions['query_args'], $options['query_args'] );

		if ( null === $options['root_path'] ) {
			// default to `filename` without extension
			$options['root_path'] = pathinfo( $options['filename'], PATHINFO_FILENAME );
		}
		// ensure path doesn't end in slash
		if ( $options['root_path'] ) {
			$options['root_path'] = rtrim( $options['root_path'], '/\\' );
		}

		// clear output buffers
		if ( $options['purge_output_buffers'] ) {
			while ( ob_get_level() ) {
				if ( ! ob_end_clean() ) {
					break;
				}
			}
		}

		$zipStreamAdapter = self::createZipStreamAdapter();
		$zip = $zipStreamAdapter->create( $options['filename'], $options['compress'] );

		$query         = new \WP_Query();
		$attachmentIds = $query->query( $options['query_args'] );

		$flatFilenames = array();
		$uploadPrefix  = trailingslashit( wp_normalize_path( $options['upload_basedir'] ) );

		foreach ( $attachmentIds as $attachmentId ) {
			$attachmentPath = get_attached_file( $attachmentId );

			if ( $attachmentPath ) {
				switch ( $options['folder_structure'] ) {
					case self::FOLDER_STRUCTURE_NESTED:
						// Match the complete directory, including its separator.
						$normalizedPath = wp_normalize_path( $attachmentPath );
						if ( 0 === strpos( $normalizedPath, $uploadPrefix ) ) {
							$file = substr( $normalizedPath, strlen( $uploadPrefix ) );
						} else {
							$file = preg_replace( '|^(?:[A-Za-z]:)?/|', '', $normalizedPath );
						}
						break;

					case self::FOLDER_STRUCTURE_FLAT:
					default:
						$file     = basename( $attachmentPath );
						$filename = pathinfo( $file, PATHINFO_FILENAME );
						$ext      = pathinfo( $file, PATHINFO_EXTENSION );

						// append a number to file name, of another with same name is already present
						for ( $i = 0; in_array( $file, $flatFilenames, true ); $i++ ) {
							$file = $filename . $i . ( ( null !== $ext ) ? '.' . $ext : '' );
						}

						// keep track of file name, so another file doesn't over write it
						$flatFilenames[] = $file;
				}

				$file = ( $options['root_path'] )
					? "{$options['root_path']}/{$file}"
					: "{$file}";

				$time = @filectime( $attachmentPath );
			} else {
				$file = null;
				$time = false;
			}

			// opportunity to manipulate adding of attachment to zip
			$result = $options['add_attachment_callback'](
				array(
					'name'    => $file,
					'path'    => $attachmentPath,
					'options' => array(
						'time' => $time,
					),
				),
				array(
					'attachment_id' => $attachmentId,
				)
			);

			// skip attachment if result not specified
			if ( ! $result || empty( $result['name'] ) || empty( $result['path'] ) ) {
				continue;
			}

			try {
				$zipStreamAdapter->addFile(
					$zip,
					$result['name'],
					$result['path'],
					isset( $result['options']['time'] ) ? $result['options']['time'] : null
				);
			} catch ( \Exception $ex ) {
				$options['add_attachment_failed_callback'](
					array(
						'name'      => $result['name'],
						'path'      => $result['path'],
						'options'   => $result['options'],
						'exception' => $ex,
					)
				);

				// skip files that fail to be added to zip
				continue;
			}
		}

		// give opportunity to add extra files before finishing the stream
		$options['add_extra_files_callback'](
			array(
				'add_file_callback' => function( $name, $path, array $fileOptions = array() ) use ( $zip, $zipStreamAdapter ) {
					$zipStreamAdapter->addFile(
						$zip,
						$name,
						$path,
						isset( $fileOptions['time'] ) ? $fileOptions['time'] : null
					);
				},
			)
		);

		// finish the zip stream
		$zipStreamAdapter->finish( $zip );
	}

	private static function createZipStreamAdapter() {
		if ( class_exists( 'ZipStream\\Option\\Archive' ) ) {
			return new LegacyAdapter();
		}

		return new Adapter();
	}

	private static function getUploadBasedir() {
		$uploads = wp_get_upload_dir();
		if ( false !== $uploads['error'] ) {
			throw new \Exception( $uploads['error'] );
		}
		return $uploads['basedir'];
	}
}
