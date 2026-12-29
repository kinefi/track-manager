( function ( blocks, element, blockEditor, components, data, serverSideRender ) {
	var el = element.createElement;
	var __ = window.wp.i18n.__;

	blocks.registerBlockType( 'track-manager/playlist', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var lists = data.useSelect( function ( select ) {
				var core = select( 'core' );
				return {
					albums: core.getEntityRecords( 'postType', 'tm_album', { per_page: -1, orderby: 'title', order: 'asc' } ) || [],
					tags: core.getEntityRecords( 'taxonomy', 'tm_tag', { per_page: -1 } ) || [],
					playlists: core.getEntityRecords( 'postType', 'tm_playlist', { per_page: -1, orderby: 'title', order: 'asc' } ) || []
				};
			}, [] );

			function set( key, value ) {
				var next = {};
				next[ key ] = value;
				props.setAttributes( next );
			}

			function select( key, label, options, toValue ) {
				return el( components.SelectControl, {
					label: label,
					value: attributes[ key ],
					options: options,
					onChange: function ( value ) {
						set( key, toValue ? toValue( value ) : value );
					}
				} );
			}

			function toggle( key, label ) {
				return el( components.ToggleControl, {
					label: label,
					checked: attributes[ key ],
					onChange: function ( value ) {
						set( key, value );
					}
				} );
			}

			var choose = { value: '', label: __( 'Seçin…', 'track-manager' ) };

			return el(
				element.Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Çalma Listesi Ayarları', 'track-manager' ) },
						select( 'source', __( 'Listedeki şarkılar', 'track-manager' ), [
							{ value: 'all', label: __( 'Tüm şarkılar', 'track-manager' ) },
							{ value: 'album', label: __( 'Bir albüm', 'track-manager' ) },
							{ value: 'tag', label: __( 'Bir etiket', 'track-manager' ) },
							{ value: 'saved', label: __( 'Kayıtlı playlist', 'track-manager' ) }
						] ),
						'album' === attributes.source && select( 'albumId', __( 'Albüm', 'track-manager' ), [ choose ].concat( lists.albums.map( function ( album ) {
							return { value: album.id, label: album.title.rendered };
						} ) ), Number ),
						'tag' === attributes.source && select( 'tag', __( 'Etiket', 'track-manager' ), [ choose ].concat( lists.tags.map( function ( tag ) {
							return { value: tag.slug, label: tag.name };
						} ) ) ),
						'saved' === attributes.source && select( 'playlistId', __( 'Playlist', 'track-manager' ), [ choose ].concat( lists.playlists.map( function ( playlist ) {
							return { value: playlist.id, label: playlist.title.rendered };
						} ) ), Number ),
						select( 'sort', __( 'Açılış sıralaması', 'track-manager' ), [
							{ value: 'default', label: __( 'Varsayılan sıra', 'track-manager' ) },
							{ value: 'alpha', label: __( 'Alfabetik', 'track-manager' ) },
							{ value: 'oldest', label: __( 'Eskiden yeniye', 'track-manager' ) },
							{ value: 'newest', label: __( 'Yeniden eskiye', 'track-manager' ) },
							{ value: 'popular', label: __( 'En çok dinlenenler', 'track-manager' ) }
						] ),
						toggle( 'showSearch', __( 'Arama kutusu', 'track-manager' ) ),
						toggle( 'showSort', __( 'Sıralama menüsü', 'track-manager' ) ),
						toggle( 'showThumbs', __( 'Küçük kapak görselleri', 'track-manager' ) ),
						toggle( 'autoplayNext', __( 'Sıradaki şarkıya otomatik geç', 'track-manager' ) ),
						toggle( 'visitorLists', __( 'Ziyaretçiler kendi listesini oluşturabilsin', 'track-manager' ) )
					)
				),
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Gösterilecek öğeler', 'track-manager' ), initialOpen: false },
						toggle( 'showYear', __( 'Yıl kutucuğu', 'track-manager' ) ),
						toggle( 'showStatus', __( 'Durum yazısı (Seçili Parça, Şimdi Çalıyor)', 'track-manager' ) ),
						toggle( 'showPageLink', __( 'Ansiklopedi Sayfası düğmesi', 'track-manager' ) ),
						toggle( 'showExtras', __( 'Ek materyal ikonları', 'track-manager' ) )
					),
					el( blockEditor.PanelColorSettings, {
						title: __( 'Renkler', 'track-manager' ),
						initialOpen: false,
						colorSettings: [
							[ 'listBackground', __( 'Arka plan', 'track-manager' ) ],
							[ 'panelColor', __( 'Oynatıcı kutusu', 'track-manager' ) ],
							[ 'listText', __( 'Yazı', 'track-manager' ) ],
							[ 'accentColor', __( 'Vurgu (düğmeler)', 'track-manager' ) ]
						].map( function ( pair ) {
							return {
								label: pair[ 1 ],
								value: attributes[ pair[ 0 ] ],
								onChange: function ( value ) {
									set( pair[ 0 ], value || '' );
								}
							};
						} )
					} )
				),
				el(
					'div',
					blockEditor.useBlockProps(),
					el( components.Disabled, null, el( serverSideRender, { block: 'track-manager/playlist', attributes: attributes } ) )
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.data, window.wp.serverSideRender );
