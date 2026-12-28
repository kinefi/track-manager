( function ( blocks, element, blockEditor, components, data, coreData ) {
	var el = element.createElement;
	var __ = window.wp.i18n.__;

	blocks.registerBlockType( 'track-manager/playlist-editor', {
		edit: function () {
			var metaHook = coreData.useEntityProp( 'postType', 'tm_playlist', 'meta' );
			var meta = metaHook[ 0 ] || {};
			var setMeta = metaHook[ 1 ];
			var ids = Array.isArray( meta._tm_playlist_songs ) ? meta._tm_playlist_songs : [];

			var tracks = data.useSelect( function ( select ) {
				return select( 'core' ).getEntityRecords( 'postType', 'tm_track', { per_page: -1, status: 'publish,draft,pending,future,private', orderby: 'title', order: 'asc' } );
			}, [] );

			var queryState = element.useState( '' );
			var query = queryState[ 0 ];
			var setQuery = queryState[ 1 ];

			// "gokyuzu" finds "Gökyüzü".
			function fold( text ) {
				return text.replace( /İ/g, 'i' ).toLowerCase().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /ı/g, 'i' );
			}

			function save( next ) {
				setMeta( Object.assign( {}, meta, { _tm_playlist_songs: next } ) );
			}

			function move( from, to ) {
				var next = ids.slice();
				next.splice( to, 0, next.splice( from, 1 )[ 0 ] );
				save( next );
			}

			// A plain-text title, with a note when the player will leave the song out.
			function label( track ) {
				var text = new window.DOMParser().parseFromString( track.title.rendered, 'text/html' ).body.textContent;
				if ( track.status !== 'publish' ) {
					text += ' (' + __( 'yayında değil', 'track-manager' ) + ')';
				}
				if ( ! ( track.meta && track.meta._tm_audio_url ) ) {
					text += ' (' + __( 'MP3 yok', 'track-manager' ) + ')';
				}
				return text;
			}

			function button( icon, text, onClick, disabled ) {
				return el( components.Button, { icon: icon, label: text, onClick: onClick, disabled: disabled, size: 'small' } );
			}

			var blockProps = blockEditor.useBlockProps( { className: 'tm-editor-shell' } );

			if ( ! tracks ) {
				return el( 'div', blockProps, el( components.Spinner ) );
			}

			var byId = {};
			tracks.forEach( function ( track ) {
				byId[ track.id ] = track;
			} );

			return el(
				'div',
				blockProps,
				el( components.TextControl, {
					label: __( 'Şarkı ekle', 'track-manager' ),
					placeholder: __( 'Şarkı adı yazın…', 'track-manager' ),
					type: 'search',
					value: query,
					onChange: setQuery
				} ),
				el( 'ul', { className: 'tm-editor-songs' }, tracks.filter( function ( track ) {
					return ids.indexOf( track.id ) === -1 && fold( label( track ) ).indexOf( fold( query ) ) !== -1;
				} ).map( function ( track ) {
					return el(
						'li',
						{ key: track.id },
						el( components.Button, {
							icon: 'plus',
							onClick: function () {
								save( ids.concat( track.id ) );
							}
						}, label( track ) )
					);
				} ) ),
				ids.length === 0
					? el( 'p', null, __( 'Henüz şarkı eklenmedi.', 'track-manager' ) )
					: el( 'ol', { className: 'tm-editor-playlist' }, ids.map( function ( id, index ) {
						return el(
							'li',
							{ key: id },
							el( 'span', null, byId[ id ] ? label( byId[ id ] ) : __( 'Silinmiş şarkı', 'track-manager' ) ),
							button( 'arrow-up-alt2', __( 'Yukarı taşı', 'track-manager' ), function () {
								move( index, index - 1 );
							}, index === 0 ),
							button( 'arrow-down-alt2', __( 'Aşağı taşı', 'track-manager' ), function () {
								move( index, index + 1 );
							}, index === ids.length - 1 ),
							button( 'no-alt', __( 'Listeden çıkar', 'track-manager' ), function () {
								save( ids.filter( function ( other ) {
									return other !== id;
								} ) );
							} )
						);
					} ) )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.data, window.wp.coreData );
