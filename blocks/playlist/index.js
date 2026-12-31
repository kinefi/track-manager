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

			function range( key, label, min, max, step ) {
				return el( components.RangeControl, {
					label: label,
					value: attributes[ key ],
					min: min,
					max: max,
					step: step,
					onChange: function ( value ) {
						set( key, undefined === value ? undefined : Number( value ) );
					}
				} );
			}

			// A palette picker and a code box; independent of the theme's colour list.
			function color( key, label ) {
				var value = attributes[ key ];
				return el(
					'div',
					{ key: key, className: 'tm-editor-color' },
					el( 'input', {
						type: 'color',
						'aria-label': label,
						value: /^#[0-9a-f]{6}$/i.test( value ) ? value : '#888888',
						onChange: function ( event ) {
							set( key, event.target.value );
						}
					} ),
					el( components.TextControl, {
						label: label,
						value: value,
						placeholder: '#1e293b',
						onChange: function ( next ) {
							set( key, next.trim() );
						}
					} ),
					el( components.Button, {
						variant: 'link',
						disabled: ! value,
						onClick: function () {
							set( key, '' );
						}
					}, __( 'Sıfırla', 'track-manager' ) )
				);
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
						toggle( 'showNumbers', __( 'Şarkı numaraları', 'track-manager' ) ),
						toggle( 'showYear', __( 'Yıl kutucuğu', 'track-manager' ) ),
						toggle( 'showStatus', __( 'Durum yazısı (Seçili Parça, Şimdi Çalıyor)', 'track-manager' ) ),
						toggle( 'showPageLink', __( 'Ansiklopedi Sayfası düğmesi', 'track-manager' ) ),
						toggle( 'showExtras', __( 'Ek materyal ikonları', 'track-manager' ) )
					),
					el(
						components.PanelBody,
						{ title: __( 'Boyutlar', 'track-manager' ), initialOpen: false },
						range( 'maxWidth', __( 'En fazla genişlik (px, 0 = sınırsız)', 'track-manager' ), 0, 1400, 20 ),
						range( 'listHeight', __( 'Şarkı listesi yüksekliği (px, 0 = sınırsız)', 'track-manager' ), 0, 1200, 20 ),
						range( 'buttonSize', __( 'Çal ve durdur düğmesi boyutu (px)', 'track-manager' ), 40, 120, 4 )
					),
					el(
						components.PanelBody,
						{ title: __( 'Renkler', 'track-manager' ), initialOpen: false },
						color( 'listBackground', __( 'Arka plan', 'track-manager' ) ),
						color( 'panelColor', __( 'Oynatıcı (başlık) kutusu', 'track-manager' ) ),
						color( 'rowColor', __( 'Şarkı satırları', 'track-manager' ) ),
						color( 'borderColor', __( 'Kutu çerçeveleri', 'track-manager' ) ),
						color( 'listText', __( 'Yazı', 'track-manager' ) ),
						color( 'accentColor', __( 'Vurgu (düğmeler)', 'track-manager' ) ),
						color( 'buttonText', __( 'Düğme yazısı', 'track-manager' ) )
					)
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
