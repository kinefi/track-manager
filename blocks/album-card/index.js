( function ( blocks, element, blockEditor, components, data, coreData, serverSideRender ) {
	var el = element.createElement;
	var useState = element.useState;
	var useEffect = element.useEffect;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var TextareaControl = components.TextareaControl;
	var Button = components.Button;
	var useSelect = data.useSelect;
	var useEntityProp = coreData.useEntityProp;
	var ServerSideRender = serverSideRender;

	var DEFAULTS = window.tmEditorDefaults || {};

	blocks.registerBlockType( 'track-manager/album-card', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var modeState = useState( 'edit' );
			var mode = modeState[ 0 ];
			var setMode = modeState[ 1 ];

			var editorInfo = useSelect( function ( select ) {
				var editor = select( 'core/editor' );
				var core = select( 'core' );
				var postId = editor ? editor.getCurrentPostId() : 0;
				var allTracks = core.getEntityRecords( 'postType', 'tm_track', { per_page: 100, status: 'any' } ) || [];
				var linkedTracks = allTracks.filter( function ( tr ) {
					var ids = ( tr.meta && Array.isArray( tr.meta._tm_album_ids ) ) ? tr.meta._tm_album_ids : [];
					return ids.indexOf( postId ) !== -1;
				} );
				return {
					postType: editor ? editor.getCurrentPostType() : '',
					postId: postId,
					linkedTracks: linkedTracks
				};
			}, [] );

			if ( editorInfo.postType !== 'tm_album' ) {
				return el(
					element.Fragment,
					null,
					el(
						InspectorControls,
						null,
						el(
							PanelBody,
							{ title: 'Albüm Kartı Ayarları', initialOpen: true },
							el( TextControl, {
								label: 'Albüm ID',
								type: 'number',
								value: attributes.albumId || 0,
								onChange: function ( val ) {
									setAttributes( { albumId: parseInt( val, 10 ) || 0 } );
								}
							} )
						)
					),
					el( ServerSideRender, {
						block: 'track-manager/album-card',
						attributes: attributes
					} )
				);
			}

			var metaHook = useEntityProp( 'postType', 'tm_album', 'meta' );
			var meta = metaHook[ 0 ] || {};
			var setMeta = metaHook[ 1 ];

			function updateMeta( key, value ) {
				var next = Object.assign( {}, meta );
				next[ key ] = value;
				setMeta( next );
			}

			useEffect( function () {
				if ( ! meta._tm_hero_bg && DEFAULTS.defaultHeroBg ) {
					updateMeta( '_tm_hero_bg', DEFAULTS.defaultHeroBg );
				}
			}, [] );

			var streaming = meta._tm_streaming && typeof meta._tm_streaming === 'object' ? meta._tm_streaming : {};
			function updateStreaming( key, val ) {
				var next = Object.assign( {}, streaming );
				next[ key ] = val;
				updateMeta( '_tm_streaming', next );
			}

			return el(
				'div',
				{ className: 'tm-editor-shell' },
				el(
					'div',
					{ className: 'tm-editor-topbar' },
					el(
						'div',
						{ className: 'tm-editor-badge' },
						el( 'span', null, '💿' ),
						el( 'span', null, 'Albüm Sayfası Şablonu' )
					),
					el(
						'div',
						{ className: 'tm-editor-mode-switch' },
						el(
							Button,
							{
								variant: mode === 'edit' ? 'primary' : 'secondary',
								onClick: function () { setMode( 'edit' ); }
							},
							'✏️ Albüm Bilgileri'
						),
						el(
							Button,
							{
								variant: mode === 'preview' ? 'primary' : 'secondary',
								onClick: function () { setMode( 'preview' ); }
							},
							'👁️ Canlı Önizleme'
						)
					)
				),

				mode === 'preview'
					? el( ServerSideRender, {
						block: 'track-manager/album-card',
						attributes: Object.assign( {}, attributes, { albumId: editorInfo.postId } )
					} )
					: el(
						element.Fragment,
						null,
						el(
							'div',
							{ className: 'tm-editor-card' },
							el( 'h3', { className: 'tm-editor-card-title' }, 'Albüm Temel Bilgileri' ),
							el( 'p', { className: 'tm-editor-help' }, 'Albüm adını yukarıdaki Başlık alanına, albüm kapağını ise sağ paneldeki "Öne Çıkan Görsel" alanına ekleyin.' ),
							el(
								'div',
								{ className: 'tm-ed-grid-3' },
								el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, 'Çıkış Yılı' ),
									el( TextControl, {
										value: meta._tm_release_year || '',
										placeholder: 'Örn: 2017',
										onChange: function ( val ) { updateMeta( '_tm_release_year', val ); }
									} )
								),
								el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, 'Yapım / Etiket (Opsiyonel)' ),
									el( TextControl, {
										value: meta._tm_record_label || '',
										placeholder: 'Örn: Bağımsız',
										onChange: function ( val ) { updateMeta( '_tm_record_label', val ); }
									} )
								),
								el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, 'Üst Başlık Arka Plan Rengi' ),
									el(
										'div',
										{ className: 'tm-ed-color-row' },
										el( 'input', {
											type: 'color',
											className: 'tm-ed-color-input',
											value: meta._tm_hero_bg || DEFAULTS.defaultHeroBg || '#b9b74a',
											onChange: function ( e ) { updateMeta( '_tm_hero_bg', e.target.value ); }
										} ),
										el( 'span', null, meta._tm_hero_bg || DEFAULTS.defaultHeroBg || '#b9b74a' )
									)
								)
							),
							el(
								'div',
								{ className: 'tm-ed-field' },
								el( 'label', null, 'Albüm Hakkında Kısa Yazı (Opsiyonel)' ),
								el( TextareaControl, {
									rows: 3,
									value: meta._tm_subtitle || '',
									placeholder: 'Albümün hikayesi veya kısa tanıtım metni...',
									onChange: function ( val ) { updateMeta( '_tm_subtitle', val ); }
								} )
							),
							el(
								'div',
								{ className: 'tm-ed-grid-3' },
								el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, 'Spotify Albüm Linki (Opsiyonel)' ),
									el( TextControl, {
										value: streaming.spotify || '',
										placeholder: 'https://open.spotify.com/album/...',
										onChange: function ( val ) { updateStreaming( 'spotify', val ); }
									} )
								),
								el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, 'YouTube Music Linki (Opsiyonel)' ),
									el( TextControl, {
										value: streaming.youtube || '',
										placeholder: 'https://music.youtube.com/...',
										onChange: function ( val ) { updateStreaming( 'youtube', val ); }
									} )
								),
								el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, 'Bandcamp Linki (Opsiyonel)' ),
									el( TextControl, {
										value: streaming.bandcamp || '',
										placeholder: 'https://...bandcamp.com/album/...',
										onChange: function ( val ) { updateStreaming( 'bandcamp', val ); }
									} )
								)
							)
						),
						el(
							'div',
							{ className: 'tm-editor-card is-peach', style: { marginBottom: 0 } },
							el( 'h3', { className: 'tm-editor-card-title' }, 'Albüme Bağlı Şarkılar (' + editorInfo.linkedTracks.length + ')' ),
							el( 'p', { className: 'tm-editor-help' }, 'Bu liste otomatiktir: Şarkılar sekmesinden bir şarkıyı düzenlerken bu albümü seçtiğinizde şarkı burada otomatik listelenir.' ),
							editorInfo.linkedTracks.length === 0
								? el( 'p', { style: { margin: 0, fontStyle: 'italic' } }, 'Henüz bu albüme bağlanmış bir şarkı yok.' )
								: el(
									'ol',
									{ style: { margin: '8px 0 0 20px', fontWeight: 600 } },
									editorInfo.linkedTracks.map( function ( tr ) {
										return el(
											'li',
											{ key: tr.id, style: { marginBottom: '4px' } },
											tr.title && tr.title.rendered ? tr.title.rendered : 'Şarkı #' + tr.id
										);
									} )
								)
						)
					)
			);
		}
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.data,
	window.wp.coreData,
	window.wp.serverSideRender
);
