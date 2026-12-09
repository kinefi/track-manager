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

	blocks.registerBlockType( 'track-manager/tour-card', {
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
							{ title: 'Turne Kartı Ayarları', initialOpen: true },
							el( TextControl, {
								label: 'Turne ID',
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

			var metaHook = useEntityProp( 'postType', 'tm_tour', 'meta' );
			var meta = metaHook[ 0 ] || {};
			var setMeta = metaHook[ 1 ];

			function updateMeta( key, value ) {
				var next = Object.assign( {}, meta );
				next[ key ] = value;
				setMeta( next );
			}

			useEffect( function () {
				var patch = {};
				var changed = false;
				if ( ! meta._tm_hero_bg && DEFAULTS.defaultHeroBg ) {
					patch._tm_hero_bg = DEFAULTS.defaultHeroBg;
					changed = true;
				}
				if ( ! Array.isArray( meta._tm_tour_stops ) || meta._tm_tour_stops.length === 0 ) {
					patch._tm_tour_stops = [ { date: '', city: '', venue: '', ticket_url: '' } ];
					changed = true;
				}
				if ( ! Array.isArray( meta._tm_videos ) || meta._tm_videos.length === 0 ) {
					patch._tm_videos = [ { label: 'Turne Videosu', youtube_id: '' } ];
					changed = true;
				}
				if ( changed ) {
					setMeta( Object.assign( {}, meta, patch ) );
				}
			}, [] );

			var stops = Array.isArray( meta._tm_tour_stops ) && meta._tm_tour_stops.length > 0
				? meta._tm_tour_stops
				: [ { date: '', city: '', venue: '', ticket_url: '' } ];

			var videos = Array.isArray( meta._tm_videos ) && meta._tm_videos.length > 0
				? meta._tm_videos
				: [ { label: 'Turne Videosu', youtube_id: '' } ];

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
						el( 'span', null, 'Turne Sayfası Şablonu' )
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
							'✏️ Turne Bilgileri'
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
						block: 'track-manager/tour-card',
						attributes: Object.assign( {}, attributes, { tourId: editorInfo.postId } )
					} )
					: el(
						element.Fragment,
						null,
						el(
							'div',
							{ className: 'tm-editor-card' },
							el( 'h3', { className: 'tm-editor-card-title' }, '1. Turne Genel Bilgileri' ),
							el( 'p', { className: 'tm-editor-help' }, 'Turne adını yukarıdaki Başlık alanına, turne afişini ise sağ paneldeki "Öne Çıkan Görsel" alanına ekleyin.' ),
							el(
								'div',
								{ className: 'tm-ed-grid-2' },
								el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, 'Turne Dönemi / Tarih Aralığı' ),
									el( TextControl, {
										value: meta._tm_tour_dates_label || '',
										placeholder: 'Örn: Bahar 2027 veya 10–25 Mayıs 2027',
										onChange: function ( val ) { updateMeta( '_tm_tour_dates_label', val ); }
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
								el( 'label', null, 'Turne Açıklaması' ),
								el( TextareaControl, {
									rows: 3,
									value: meta._tm_subtitle || '',
									placeholder: 'Turne hakkında kısa açıklama...',
									onChange: function ( val ) { updateMeta( '_tm_subtitle', val ); }
								} )
							)
						),
						el(
							'div',
							{ className: 'tm-editor-card is-white' },
							el( 'h3', { className: 'tm-editor-card-title' }, '2. Konser Durakları Takvimi' ),
							stops.map( function ( stop, idx ) {
								return el(
									'div',
									{ key: idx, className: 'tm-ed-subbox' },
									el(
										'div',
										{ className: 'tm-ed-subbox-head' },
										el( 'span', null, 'Konser #' + ( idx + 1 ) ),
										stops.length > 1 && el(
											Button,
											{
												isDestructive: true,
												variant: 'tertiary',
												onClick: function () {
													updateMeta( '_tm_tour_stops', stops.filter( function ( _, i ) { return i !== idx; } ) );
												}
											},
											'Kaldır'
										)
									),
									el(
										'div',
										{ className: 'tm-ed-grid-4' },
										el(
											'div',
											{ className: 'tm-ed-field' },
											el( 'label', null, 'Tarih & Saat' ),
											el( TextControl, {
												value: stop.date || '',
												placeholder: '15 Mayıs 2027, 14:00',
												onChange: function ( val ) { updateStop( idx, 'date', val ); }
											} )
										),
										el(
											'div',
											{ className: 'tm-ed-field' },
											el( 'label', null, 'Şehir' ),
											el( TextControl, {
												value: stop.city || '',
												placeholder: 'İzmir',
												onChange: function ( val ) { updateStop( idx, 'city', val ); }
											} )
										),
										el(
											'div',
											{ className: 'tm-ed-field' },
											el( 'label', null, 'Mekan' ),
											el( TextControl, {
												value: stop.venue || '',
												placeholder: 'Ahmed Adnan Saygun SM',
												onChange: function ( val ) { updateStop( idx, 'venue', val ); }
											} )
										),
										el(
											'div',
											{ className: 'tm-ed-field' },
											el( 'label', null, 'Bilet / Etkinlik Linki' ),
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
								'+ Yeni Konser Durağı Ekle'
							)
						),
						el(
							'div',
							{ className: 'tm-editor-card is-peach', style: { marginBottom: 0 } },
							el( 'h3', { className: 'tm-editor-card-title' }, '3. Turne Videosu & Otomatik Repertuvar' ),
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
											el( 'label', null, 'Video Sekme Adı' ),
											el( TextControl, {
												value: vid.label || '',
												onChange: function ( val ) { updateVideo( idx, 'label', val ); }
											} )
										),
										el(
											'div',
											{ className: 'tm-ed-field' },
											el( 'label', null, 'YouTube Video URL veya ID' ),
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
								'Turne Repertuvarı: Şarkı düzenleme ekranında bu turneyi seçtiğiniz şarkılar (' + editorInfo.linkedTracks.length + ' şarkı) sayfada otomatik listelenir.'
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
