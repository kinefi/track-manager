( function ( blocks, element, blockEditor, components, data, coreData, serverSideRender ) {
	var el = element.createElement;
	var __ = window.wp.i18n.__;
	var useState = element.useState;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var TextareaControl = components.TextareaControl;
	var Button = components.Button;
	var useSelect = data.useSelect;
	var useEntityProp = coreData.useEntityProp;
	var ServerSideRender = serverSideRender;

	var DEFAULTS = window.tmEditorDefaults || {};

	blocks.registerBlockType( 'track-manager/tour-card', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var modeState = useState( 'edit' );
			var mode = modeState[ 0 ];
			var setMode = modeState[ 1 ];

			var metaHook = useEntityProp( 'postType', 'tm_tour', 'meta' );
			var meta = metaHook[ 0 ] || {};
			var setMeta = metaHook[ 1 ];

			var editorInfo = useSelect( function ( select ) {
				var editor = select( 'core/editor' );
				var core = select( 'core' );
				var postId = editor ? editor.getCurrentPostId() : 0;
				var allTracks = core.getEntityRecords( 'postType', 'tm_track', { per_page: 100, status: 'any' } ) || [];
				var linkedTracks = allTracks.filter( function ( tr ) {
					var ids = ( tr.meta && Array.isArray( tr.meta._tm_tour_ids ) ) ? tr.meta._tm_tour_ids : [];
					return ids.indexOf( postId ) !== -1;
				} );
				return {
					postType: editor ? editor.getCurrentPostType() : '',
					postId: postId,
					linkedTracks: linkedTracks
				};
			}, [] );

			if ( editorInfo.postType !== 'tm_tour' ) {
				return el(
					element.Fragment,
					null,
					el(
						InspectorControls,
						null,
						el(
							PanelBody,
							{ title: __( 'Turne Kartı Ayarları', 'track-manager' ), initialOpen: true },
							el( TextControl, {
								label: __( 'Turne ID', 'track-manager' ),
								type: 'number',
								value: attributes.tourId || 0,
								onChange: function ( val ) {
									setAttributes( { tourId: parseInt( val, 10 ) || 0 } );
								}
							} )
						)
					),
					el( ServerSideRender, {
						block: 'track-manager/tour-card',
						attributes: attributes
					} )
				);
			}


			function updateMeta( key, value ) {
				var next = Object.assign( {}, meta );
				next[ key ] = value;
				setMeta( next );
			}


			var stops = Array.isArray( meta._tm_tour_stops ) && meta._tm_tour_stops.length > 0
				? meta._tm_tour_stops
				: [ { date: '', city: '', venue: '', ticket_url: '' } ];

			var videos = Array.isArray( meta._tm_videos ) && meta._tm_videos.length > 0
				? meta._tm_videos
				: [ { label: __( 'Turne Videosu', 'track-manager' ), youtube_id: '' } ];

			function updateStop( idx, field, val ) {
				var next = stops.map( function ( st, i ) {
					if ( i !== idx ) return st;
					var copy = Object.assign( {}, st );
					copy[ field ] = val;
					return copy;
				} );
				updateMeta( '_tm_tour_stops', next );
			}

			function updateVideo( idx, field, val ) {
				var next = videos.map( function ( v, i ) {
					if ( i !== idx ) return v;
					var copy = Object.assign( {}, v );
					copy[ field ] = val;
					return copy;
				} );
				updateMeta( '_tm_videos', next );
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
						el( 'span', null, '🚐' ),
						el( 'span', null, __( 'Turne Sayfası Şablonu', 'track-manager' ) )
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
							__( '✏️ Turne Bilgileri', 'track-manager' )
						),
						el(
							Button,
							{
								variant: mode === 'preview' ? 'primary' : 'secondary',
								onClick: function () { setMode( 'preview' ); }
							},
							__( '👁️ Canlı Önizleme', 'track-manager' )
						)
					)
				),

				mode === 'preview'
					? el( ServerSideRender, {
						block: 'track-manager/tour-card',
						attributes: Object.assign( {}, attributes, { tourId: editorInfo.postId } )
					} )
					: el(
						element.Fragment,
						null,
						el(
							'div',
							{ className: 'tm-editor-card' },
							el( 'h3', { className: 'tm-editor-card-title' }, __( '1. Turne Genel Bilgileri', 'track-manager' ) ),
							el( 'p', { className: 'tm-editor-help' }, __( 'Turne adını yukarıdaki Başlık alanına, turne afişini ise sağ paneldeki "Öne Çıkan Görsel" alanına ekleyin.', 'track-manager' ) ),
							el(
								'div',
								{ className: 'tm-ed-grid-2' },
								el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, __( 'Turne Dönemi / Tarih Aralığı', 'track-manager' ) ),
									el( TextControl, {
										value: meta._tm_tour_dates_label || '',
										placeholder: __( 'Örn: Bahar 2027 veya 10–25 Mayıs 2027', 'track-manager' ),
										onChange: function ( val ) { updateMeta( '_tm_tour_dates_label', val ); }
									} )
								),
								el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, __( 'Üst Başlık Arka Plan Rengi', 'track-manager' ) ),
									el(
										'div',
										{ className: 'tm-ed-color-row' },
										el( 'input', {
											type: 'color',
											className: 'tm-ed-color-input',
											value: meta._tm_hero_bg || DEFAULTS.defaultHeroBg || '#b9b74a',
											onChange: function ( e ) { updateMeta( '_tm_hero_bg', e.target.value ); }
										} ),
										meta._tm_hero_bg
												? el( Button, { variant: 'link', onClick: function () { updateMeta( '_tm_hero_bg', '' ); } }, __( 'Varsayılana dön', 'track-manager' ) )
												: el( 'span', null, __( 'Genel ayar', 'track-manager' ) )
									)
								)
							),
							el(
								'div',
								{ className: 'tm-ed-field' },
								el( 'label', null, __( 'Turne Açıklaması', 'track-manager' ) ),
								el( TextareaControl, {
									rows: 3,
									value: meta._tm_subtitle || '',
									placeholder: __( 'Turne hakkında kısa açıklama...', 'track-manager' ),
									onChange: function ( val ) { updateMeta( '_tm_subtitle', val ); }
								} )
							)
						),
						el(
							'div',
							{ className: 'tm-editor-card is-white' },
							el( 'h3', { className: 'tm-editor-card-title' }, __( '2. Konser Durakları Takvimi', 'track-manager' ) ),
							stops.map( function ( stop, idx ) {
								return el(
									'div',
									{ key: idx, className: 'tm-ed-subbox' },
									el(
										'div',
										{ className: 'tm-ed-subbox-head' },
										el( 'span', null, __( 'Konser', 'track-manager' ) + ' #' + ( idx + 1 ) ),
										stops.length > 1 && el(
											Button,
											{
												isDestructive: true,
												variant: 'tertiary',
												onClick: function () {
													updateMeta( '_tm_tour_stops', stops.filter( function ( _, i ) { return i !== idx; } ) );
												}
											},
											__( 'Kaldır', 'track-manager' )
										)
									),
									el(
										'div',
										{ className: 'tm-ed-grid-4' },
										el(
											'div',
											{ className: 'tm-ed-field' },
											el( 'label', null, __( 'Tarih & Saat', 'track-manager' ) ),
											el( TextControl, {
												value: stop.date || '',
												placeholder: __( '15 Mayıs 2027, 14:00', 'track-manager' ),
												onChange: function ( val ) { updateStop( idx, 'date', val ); }
											} )
										),
										el(
											'div',
											{ className: 'tm-ed-field' },
											el( 'label', null, __( 'Şehir', 'track-manager' ) ),
											el( TextControl, {
												value: stop.city || '',
												placeholder: __( 'İzmir', 'track-manager' ),
												onChange: function ( val ) { updateStop( idx, 'city', val ); }
											} )
										),
										el(
											'div',
											{ className: 'tm-ed-field' },
											el( 'label', null, __( 'Mekan', 'track-manager' ) ),
											el( TextControl, {
												value: stop.venue || '',
												placeholder: 'Ahmed Adnan Saygun SM',
												onChange: function ( val ) { updateStop( idx, 'venue', val ); }
											} )
										),
										el(
											'div',
											{ className: 'tm-ed-field' },
											el( 'label', null, __( 'Bilet / Etkinlik Linki', 'track-manager' ) ),
											el( TextControl, {
												value: stop.ticket_url || '',
												placeholder: 'https://...',
												onChange: function ( val ) { updateStop( idx, 'ticket_url', val ); }
											} )
										)
									)
								);
							} ),
							el(
								Button,
								{
									variant: 'secondary',
									onClick: function () {
										updateMeta( '_tm_tour_stops', stops.concat( [ { date: '', city: '', venue: '', ticket_url: '' } ] ) );
									}
								},
								__( '+ Yeni Konser Durağı Ekle', 'track-manager' )
							)
						),
						el(
							'div',
							{ className: 'tm-editor-card is-peach', style: { marginBottom: 0 } },
							el( 'h3', { className: 'tm-editor-card-title' }, __( '3. Turne Videosu & Otomatik Repertuvar', 'track-manager' ) ),
							videos.map( function ( vid, idx ) {
								return el(
									'div',
									{ key: idx, className: 'tm-ed-subbox' },
									el(
										'div',
										{ className: 'tm-ed-grid-2' },
										el(
											'div',
											{ className: 'tm-ed-field' },
											el( 'label', null, __( 'Video Sekme Adı', 'track-manager' ) ),
											el( TextControl, {
												value: vid.label || '',
												onChange: function ( val ) { updateVideo( idx, 'label', val ); }
											} )
										),
										el(
											'div',
											{ className: 'tm-ed-field' },
											el( 'label', null, __( 'YouTube Video URL veya ID', 'track-manager' ) ),
											el( TextControl, {
												value: vid.youtube_id || '',
												placeholder: 'https://youtu.be/...',
												onChange: function ( val ) { updateVideo( idx, 'youtube_id', val ); }
											} )
										)
									)
								);
							} ),
							el(
								'p',
								{ className: 'tm-editor-help', style: { marginTop: '10px', marginBottom: 0 } },
								__( 'Turne Repertuvarı: Şarkı düzenleme ekranında bu turneyi seçtiğiniz şarkılar sayfada otomatik listelenir. Şarkı sayısı:', 'track-manager' ) + ' ' + editorInfo.linkedTracks.length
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
