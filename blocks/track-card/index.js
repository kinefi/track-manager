( function ( blocks, element, blockEditor, components, data, coreData, serverSideRender ) {
	var el = element.createElement;
	var __ = window.wp.i18n.__;
	var useState = element.useState;
	var InspectorControls = blockEditor.InspectorControls;
	var MediaUpload = blockEditor.MediaUpload;
	var MediaUploadCheck = blockEditor.MediaUploadCheck;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var TextareaControl = components.TextareaControl;
	var SelectControl = components.SelectControl;
	var ToggleControl = components.ToggleControl;
	var Button = components.Button;
	var useSelect = data.useSelect;
	var useEntityProp = coreData.useEntityProp;
	var ServerSideRender = serverSideRender;

	var DEFAULTS = window.tmEditorDefaults || {};

	var DEFAULT_VIDEOS = [
		{ label: __( 'Video Klip', 'track-manager' ), youtube_id: '' },
		{ label: __( 'Konser Kaydı', 'track-manager' ), youtube_id: '' },
		{ label: __( 'Karaoke', 'track-manager' ), youtube_id: '' },
		{ label: __( 'Piyano Çalım', 'track-manager' ), youtube_id: '' }
	];

	function buildDefaultMaterials() {
		return [
			{
				preset: 'activities',
				icon: '📄',
				title: __( 'Etkinlik Kitabı Çalışması', 'track-manager' ),
				type: 'pdf',
				desc: __( 'Sınıf içi etkinlikler ve çalışma yapraklarını A4 boyutunda inceleyebilir veya tam ekran açıp indirebilirsiniz.', 'track-manager' ),
				url: '',
				btn_label: __( 'Tam Ekran Aç / İndir (PDF)', 'track-manager' ),
				archive_url: '',
				archive_label: __( 'Tüm Etkinlikler', 'track-manager' )
			},
			{
				preset: 'rhythm',
				icon: '🥁',
				title: __( 'Ritmik Eşlik Videosu', 'track-manager' ),
				type: 'youtube',
				desc: __( 'Şarkı için ritmik eşlik videosu:', 'track-manager' ),
				url: '',
				btn_label: '',
				archive_url: '',
				archive_label: __( 'Tüm Ritmik Eşlik Videoları', 'track-manager' )
			},
			{
				preset: 'piano',
				icon: '🎹',
				title: __( 'Piyano Notaları', 'track-manager' ),
				type: 'image',
				desc: __( 'Piyano eşlik partisyonu (A4):', 'track-manager' ),
				url: '',
				btn_label: __( 'Şarkı Notasını Aç', 'track-manager' ),
				archive_url: '',
				archive_label: __( 'Tüm Piyano Notaları', 'track-manager' )
			},
			{
				preset: 'melodica',
				icon: '🎼',
				title: __( 'Melodika / Flüt Notaları', 'track-manager' ),
				type: 'image',
				desc: __( 'Melodika ve flüt için kolay nota yazımı (A4):', 'track-manager' ),
				url: '',
				btn_label: __( 'Melodika Notasını Aç', 'track-manager' ),
				archive_url: '',
				archive_label: __( 'Tüm Melodika & Flüt Notaları', 'track-manager' )
			},
			{
				preset: 'karaoke',
				icon: '🎤',
				title: __( 'Sözsüz Altyapı', 'track-manager' ),
				type: 'audio',
				desc: __( 'Sınıf koroları için sözsüz altyapı kaydı:', 'track-manager' ),
				url: '',
				btn_label: __( 'Altyapıyı Aç / İndir', 'track-manager' ),
				archive_url: '',
				archive_label: __( 'Tüm Karaoke Altyapıları', 'track-manager' )
			}
		];
	}

	function archiveDefault( preset ) {
		return preset ? DEFAULTS[ 'default' + preset.charAt( 0 ).toUpperCase() + preset.slice( 1 ) + 'Url' ] : '';
	}

	function MediaField( props ) {
		return el(
			'div',
			{ className: 'tm-ed-field' },
			el( 'label', null, props.label ),
			el(
				'div',
				{ className: 'tm-ed-media-row' },
				el( TextControl, {
					value: props.value || '',
					placeholder: props.placeholder || 'https://...',
					onChange: props.onChange
				} ),
				el(
					MediaUploadCheck,
					null,
					el( MediaUpload, {
						onSelect: function ( media ) {
							if ( media && media.url ) {
								props.onChange( media.url );
							}
						},
						allowedTypes: props.allowedTypes || undefined,
						render: function ( obj ) {
							return el(
								Button,
								{
									variant: 'secondary',
									onClick: obj.open
								},
								props.buttonLabel || __( 'Dosya Seç', 'track-manager' )
							);
						}
					} )
				)
			)
		);
	}

	blocks.registerBlockType( 'track-manager/track-card', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var modeState = useState( 'edit' );
			var mode = modeState[ 0 ];
			var setMode = modeState[ 1 ];

			var metaHook = useEntityProp( 'postType', 'tm_track', 'meta' );
			var meta = metaHook[ 0 ] || {};
			var setMeta = metaHook[ 1 ];

			var editorInfo = useSelect( function ( select ) {
				var editor = select( 'core/editor' );
				var core = select( 'core' );
				return {
					postType: editor ? editor.getCurrentPostType() : '',
					postId: editor ? editor.getCurrentPostId() : 0,
					albums: core.getEntityRecords( 'postType', 'tm_album', { per_page: 100, status: 'any' } ) || [],
					tours: core.getEntityRecords( 'postType', 'tm_tour', { per_page: 100, status: 'any' } ) || []
				};
			}, [] );

			// If embedded inside a normal page/post (not tm_track), show preview + ID selector
			if ( editorInfo.postType !== 'tm_track' ) {
				return el(
					element.Fragment,
					null,
					el(
						InspectorControls,
						null,
						el(
							PanelBody,
							{ title: __( 'Şarkı Kartı Ayarları', 'track-manager' ), initialOpen: true },
							el( TextControl, {
								label: __( 'Şarkı ID', 'track-manager' ),
								type: 'number',
								value: attributes.trackId || 0,
								onChange: function ( val ) {
									setAttributes( { trackId: parseInt( val, 10 ) || 0 } );
								}
							} ),
							el( ToggleControl, {
								label: __( 'Görüş Formunu Göster', 'track-manager' ),
								checked: attributes.showFeedback === undefined ? !! DEFAULTS.showFeedback : attributes.showFeedback,
								onChange: function ( val ) {
									setAttributes( { showFeedback: val } );
								}
							} )
						)
					),
					el( ServerSideRender, {
						block: 'track-manager/track-card',
						attributes: attributes
					} )
				);
			}


			function updateMeta( key, value ) {
				var next = Object.assign( {}, meta );
				next[ key ] = value;
				setMeta( next );
			}


			var videos = Array.isArray( meta._tm_videos ) && meta._tm_videos.length > 0 ? meta._tm_videos : DEFAULT_VIDEOS;
			var materials = Array.isArray( meta._tm_materials ) && meta._tm_materials.length > 0 ? meta._tm_materials : buildDefaultMaterials();
			var streaming = meta._tm_streaming && typeof meta._tm_streaming === 'object' ? meta._tm_streaming : {};
			var albumIds = Array.isArray( meta._tm_album_ids ) ? meta._tm_album_ids : [];
			var tourIds = Array.isArray( meta._tm_tour_ids ) ? meta._tm_tour_ids : [];

			function toggleId( list, id ) {
				if ( list.indexOf( id ) !== -1 ) {
					return list.filter( function ( item ) { return item !== id; } );
				}
				return list.concat( [ id ] );
			}

			function updateVideo( idx, field, val ) {
				var next = videos.map( function ( item, i ) {
					if ( i !== idx ) return item;
					var copy = Object.assign( {}, item );
					copy[ field ] = val;
					return copy;
				} );
				updateMeta( '_tm_videos', next );
			}

			function updateMaterial( idx, field, val ) {
				var next = materials.map( function ( item, i ) {
					if ( i !== idx ) return item;
					var copy = Object.assign( {}, item );
					copy[ field ] = val;
					return copy;
				} );
				updateMeta( '_tm_materials', next );
			}

			function updateStreaming( key, val ) {
				var next = Object.assign( {}, streaming );
				next[ key ] = val;
				updateMeta( '_tm_streaming', next );
			}

			return el(
				element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Sayfa Görünüm Ayarları', 'track-manager' ), initialOpen: true },
						el( ToggleControl, {
							label: __( 'Görüş Bildirim Formunu Göster', 'track-manager' ),
							checked: attributes.showFeedback === undefined ? !! DEFAULTS.showFeedback : attributes.showFeedback,
							onChange: function ( val ) {
								setAttributes( { showFeedback: val } );
							}
						} )
					)
				),
				el(
					'div',
					{ className: 'tm-editor-shell' },
					el(
						'div',
						{ className: 'tm-editor-topbar' },
						el(
							'div',
							{ className: 'tm-editor-badge' },
							el( 'span', null, '🎵' ),
							el( 'span', null, __( 'Şarkı Sayfası Şablonu', 'track-manager' ) )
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
								__( '✏️ Alanları Düzenle', 'track-manager' )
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
							block: 'track-manager/track-card',
							attributes: Object.assign( {}, attributes, { trackId: editorInfo.postId } )
						} )
						: el(
							element.Fragment,
							null,

							// CARD 1: Kapak, Ses, Künye, Albüm & Turne
							el(
								'div',
								{ className: 'tm-editor-card' },
								el( 'h3', { className: 'tm-editor-card-title' }, __( '1. Kapak Kartı, Ses Dosyası & Künye', 'track-manager' ) ),
								el( 'p', { className: 'tm-editor-help' }, __( 'Şarkı adını en üstteki Başlık alanına, kare kapak görselini sağdaki "Öne Çıkan Görsel" alanına, #etiketleri sağdaki "Müzik Etiketleri" kutusuna girin.', 'track-manager' ) ),
								el(
									'div',
									{ className: 'tm-ed-grid-3' },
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
									),
									el( MediaField, {
										label: __( 'Şarkı Ses Dosyası (MP3)', 'track-manager' ),
										value: meta._tm_audio_url,
										allowedTypes: [ 'audio' ],
										buttonLabel: __( 'MP3 Seç', 'track-manager' ),
										placeholder: 'https://.../sarki.mp3',
										onChange: function ( val ) { updateMeta( '_tm_audio_url', val ); }
									} ),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'Şarkı Süresi (Albüm listesi için)', 'track-manager' ) ),
										el( TextControl, {
											value: meta._tm_duration || '',
											placeholder: '02:45',
											onChange: function ( val ) { updateMeta( '_tm_duration', val ); }
										} )
									)
								),
								el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, __( 'Şarkı Hikayesi / Kısa Açıklama (Kapak görselinin altında görünür)', 'track-manager' ) ),
									el( TextareaControl, {
										rows: 3,
										value: meta._tm_subtitle || '',
										placeholder: __( "Örn: Uçurtma şarkısı, Şubadap'ın Dersler Uzun Teneffüsler Çok Kısa (2017) albümünde yer alan bir şarkıdır...", 'track-manager' ),
										onChange: function ( val ) { updateMeta( '_tm_subtitle', val ); }
									} )
								),
								editorInfo.albums.length > 0 && el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, __( 'Bağlı Olduğu Albümler (Tıklayarak seçin)', 'track-manager' ) ),
									el(
										'div',
										{ className: 'tm-ed-chip-list' },
										editorInfo.albums.map( function ( alb ) {
											var isSel = albumIds.indexOf( alb.id ) !== -1;
											return el(
												'button',
												{
													key: alb.id,
													type: 'button',
													className: 'tm-ed-chip' + ( isSel ? ' is-selected' : '' ),
													onClick: function () { updateMeta( '_tm_album_ids', toggleId( albumIds, alb.id ) ); }
												},
												( isSel ? '✓ ' : '+ ' ) + ( alb.title && alb.title.rendered ? alb.title.rendered : '#' + alb.id )
											);
										} )
									)
								),
								editorInfo.tours.length > 0 && el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, __( 'Yer Aldığı Turneler (Tıklayarak seçin)', 'track-manager' ) ),
									el(
										'div',
										{ className: 'tm-ed-chip-list' },
										editorInfo.tours.map( function ( tour ) {
											var isSel = tourIds.indexOf( tour.id ) !== -1;
											return el(
												'button',
												{
													key: tour.id,
													type: 'button',
													className: 'tm-ed-chip' + ( isSel ? ' is-selected' : '' ),
													onClick: function () { updateMeta( '_tm_tour_ids', toggleId( tourIds, tour.id ) ); }
												},
												( isSel ? '✓ ' : '+ ' ) + ( tour.title && tour.title.rendered ? tour.title.rendered : '#' + tour.id )
											);
										} )
									)
								),
								el(
									'div',
									{ className: 'tm-ed-grid-3', style: { marginTop: '10px' } },
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'Spotify Linki (Opsiyonel)', 'track-manager' ) ),
										el( TextControl, {
											value: streaming.spotify || '',
											placeholder: 'https://open.spotify.com/...',
											onChange: function ( val ) { updateStreaming( 'spotify', val ); }
										} )
									),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'YouTube Music Linki (Opsiyonel)', 'track-manager' ) ),
										el( TextControl, {
											value: streaming.youtube || '',
											placeholder: 'https://music.youtube.com/...',
											onChange: function ( val ) { updateStreaming( 'youtube', val ); }
										} )
									),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'Bandcamp Linki (Opsiyonel)', 'track-manager' ) ),
										el( TextControl, {
											value: streaming.bandcamp || '',
											placeholder: 'https://...bandcamp.com/...',
											onChange: function ( val ) { updateStreaming( 'bandcamp', val ); }
										} )
									)
								)
							),

							// CARD 2: Şarkı Sözleri & Akorlar
							el(
								'div',
								{ className: 'tm-editor-card' },
								el( 'h3', { className: 'tm-editor-card-title' }, __( '2. Şarkı Sözleri & Akorlar', 'track-manager' ) ),
								el( 'p', { className: 'tm-editor-help' }, __( 'Akorlu metinde kelimenin başına köşeli parantezle akor yazın: [C]Uç uç uçurtma. Düz sözler alanını boş bırakırsanız akorlar otomatik temizlenerek oluşturulur.', 'track-manager' ) ),
								el(
									'div',
									{ className: 'tm-ed-grid-2' },
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'Söz + Akor (ChordPro Formatı)', 'track-manager' ) ),
										el( TextareaControl, {
											rows: 11,
											style: { fontFamily: 'monospace' },
											value: meta._tm_lyrics_chords || '',
											placeholder: '[C]Uç uç uçurtma [G]Uçur beni uçurtma [Am]Gel [F]bakalım renkli dünyaya',
											onChange: function ( val ) { updateMeta( '_tm_lyrics_chords', val ); }
										} )
									),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'Düz Şarkı Sözleri (Opsiyonel)', 'track-manager' ) ),
										el( TextareaControl, {
											rows: 11,
											value: meta._tm_plain_lyrics || '',
											placeholder: __( 'Uç uç uçurtma\nUçur beni uçurtma\nGel bakalım renkli dünyaya', 'track-manager' ),
											onChange: function ( val ) { updateMeta( '_tm_plain_lyrics', val ); }
										} )
									)
								)
							),

							// CARD 3: Videolar
							el(
								'div',
								{ className: 'tm-editor-card is-white' },
								el( 'h3', { className: 'tm-editor-card-title' }, __( '3. Videolar (Video Klip, Konser Kaydı, Karaoke, Piyano Çalım)', 'track-manager' ) ),
								el( 'p', { className: 'tm-editor-help' }, __( "Sadece YouTube bağlantısını veya 11 haneli video ID'sini yapıştırın. Boş bırakılan sekmeler sayfada otomatik gizlenir.", 'track-manager' ) ),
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
												el( 'label', null, __( 'Sekme Adı', 'track-manager' ) ),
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
													placeholder: __( 'p4JRXqkh2dc veya https://youtu.be/...', 'track-manager' ),
													onChange: function ( val ) { updateVideo( idx, 'youtube_id', val ); }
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
											updateMeta( '_tm_videos', videos.concat( [ { label: __( 'Yeni Video', 'track-manager' ), youtube_id: '' } ] ) );
										}
									},
									__( '+ Ekstra Video Sekmesi Ekle', 'track-manager' )
								)
							),

							// CARD 4: Hikaye Kitabı
							el(
								'div',
								{ className: 'tm-editor-card is-peach' },
								el( 'h3', { className: 'tm-editor-card-title' }, __( '4. Hikaye Kitabı (Opsiyonel)', 'track-manager' ) ),
								el( 'p', { className: 'tm-editor-help' }, __( 'Canva Embed URL veya PDF dosyası girildiğinde hikaye kitabı bölümü sayfada görünür.', 'track-manager' ) ),
								el(
									'div',
									{ className: 'tm-ed-grid-2' },
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'Bölüm Başlığı', 'track-manager' ) ),
										el( TextControl, {
											value: meta._tm_book_title || '',
											placeholder: __( 'Hikaye kitabı', 'track-manager' ),
											onChange: function ( val ) { updateMeta( '_tm_book_title', val ); }
										} )
									),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'Canva / Flipbook Embed URL', 'track-manager' ) ),
										el( TextControl, {
											value: meta._tm_book_embed || '',
											placeholder: 'https://www.canva.com/design/.../view?embed',
											onChange: function ( val ) { updateMeta( '_tm_book_embed', val ); }
										} )
									)
								),
								el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, __( 'Açıklama Metni', 'track-manager' ) ),
									el( TextareaControl, {
										rows: 2,
										value: meta._tm_book_desc || '',
										placeholder: DEFAULTS.defaultBookDesc,
										onChange: function ( val ) { updateMeta( '_tm_book_desc', val ); }
									} )
								),
								el(
									'div',
									{ className: 'tm-ed-grid-3' },
									el( MediaField, {
										label: __( 'İndir (PDF) URL', 'track-manager' ),
										value: meta._tm_book_pdf,
										allowedTypes: [ 'application/pdf' ],
										buttonLabel: __( 'PDF Seç', 'track-manager' ),
										onChange: function ( val ) { updateMeta( '_tm_book_pdf', val ); }
									} ),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'Kitabı Satın Al / Edin URL', 'track-manager' ) ),
										el( TextControl, {
											value: meta._tm_book_buy || '',
											placeholder: 'https://...',
											onChange: function ( val ) { updateMeta( '_tm_book_buy', val ); }
										} )
									),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'Tüm Kitaplar URL', 'track-manager' ) ),
										el( TextControl, {
											value: meta._tm_book_all || '',
											placeholder: DEFAULTS.defaultBooksAllUrl || 'https://...',
											onChange: function ( val ) { updateMeta( '_tm_book_all', val ); }
										} )
									)
								)
							),

							// CARD 5: Öğretmenler İçin
							el(
								'div',
								{ className: 'tm-editor-card' },
								el( 'h3', { className: 'tm-editor-card-title' }, __( '5. Öğretmenler İçin (Notalar, Etkinlikler, Altyapılar)', 'track-manager' ) ),
								el( 'p', { className: 'tm-editor-help' }, __( 'Sadece elinizde mevcut olan materyallerin dosyasını seçin veya YouTube bağlantısını girin. Dosyası boş bırakılan çekmeceler ön yüzde gizlenir.', 'track-manager' ) ),
								el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, __( 'Bölüm Başlığı', 'track-manager' ) ),
									el( TextControl, {
										value: meta._tm_materials_title || '',
											placeholder: DEFAULTS.defaultMaterialsTitle,
										onChange: function ( val ) { updateMeta( '_tm_materials_title', val ); }
									} )
								),
								materials.map( function ( mat, idx ) {
									return el(
										'div',
										{ key: idx, className: 'tm-ed-subbox' },
										el(
											'div',
											{ className: 'tm-ed-subbox-head' },
											el( 'span', null, ( mat.icon || '📄' ) + ' ' + ( mat.title || __( 'Materyal #', 'track-manager' ) + ( idx + 1 ) ) ),
											materials.length > 1 && el(
												Button,
												{
													isDestructive: true,
													variant: 'tertiary',
													onClick: function () {
														updateMeta( '_tm_materials', materials.filter( function ( _, i ) { return i !== idx; } ) );
													}
												},
												__( 'Kaldır', 'track-manager' )
											)
										),
										el(
											'div',
											{ className: 'tm-ed-grid-3' },
											el(
												'div',
												{ className: 'tm-ed-field' },
												el( 'label', null, __( 'Çekmece Başlığı', 'track-manager' ) ),
												el( TextControl, {
													value: mat.title || '',
													onChange: function ( val ) { updateMaterial( idx, 'title', val ); }
												} )
											),
											el(
												'div',
												{ className: 'tm-ed-field' },
												el( 'label', null, __( 'İçerik Türü', 'track-manager' ) ),
												el( SelectControl, {
													value: mat.type || 'pdf',
													options: [
														{ label: __( 'PDF Görüntüleyici (A4)', 'track-manager' ), value: 'pdf' },
														{ label: __( 'Nota Görseli (A4 JPG/PNG)', 'track-manager' ), value: 'image' },
														{ label: __( 'YouTube Videosu', 'track-manager' ), value: 'youtube' },
														{ label: __( 'Ses / Altyapı (MP3)', 'track-manager' ), value: 'audio' }
													],
													onChange: function ( val ) { updateMaterial( idx, 'type', val ); }
												} )
											),
											el( MediaField, {
												label: mat.type === 'youtube' ? __( 'YouTube URL veya ID', 'track-manager' ) : __( 'Dosya URL', 'track-manager' ),
												value: mat.url,
												buttonLabel: __( 'Dosya Seç', 'track-manager' ),
												placeholder: mat.type === 'youtube' ? __( 'YouTube ID veya link', 'track-manager' ) : 'https://...',
												onChange: function ( val ) { updateMaterial( idx, 'url', val ); }
											} )
										),
										el(
											'div',
											{ className: 'tm-ed-grid-3' },
											el(
												'div',
												{ className: 'tm-ed-field' },
												el( 'label', null, __( 'Kısa Açıklama', 'track-manager' ) ),
												el( TextControl, {
													value: mat.desc || '',
													onChange: function ( val ) { updateMaterial( idx, 'desc', val ); }
												} )
											),
											el(
												'div',
												{ className: 'tm-ed-field' },
												el( 'label', null, __( 'Ana Buton Metni', 'track-manager' ) ),
												el( TextControl, {
													value: mat.btn_label || '',
													onChange: function ( val ) { updateMaterial( idx, 'btn_label', val ); }
												} )
											),
											el(
												'div',
												{ className: 'tm-ed-field' },
												el( 'label', null, __( 'Arşiv Linki (Tüm Notalar vb.)', 'track-manager' ) ),
												el( TextControl, {
													value: mat.archive_url || '',
													placeholder: archiveDefault( mat.preset ) || 'https://...',
													onChange: function ( val ) { updateMaterial( idx, 'archive_url', val ); }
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
											updateMeta( '_tm_materials', materials.concat( [ {
												icon: '📎',
												title: __( 'Ek Materyal', 'track-manager' ),
												type: 'pdf',
												desc: '',
												url: '',
												btn_label: __( 'Aç / İndir', 'track-manager' ),
												archive_url: '',
												archive_label: ''
											} ] ) );
										}
									},
									__( '+ Ekstra Materyal Çekmecesi Ekle', 'track-manager' )
								)
							),

							// CARD 6: Etkileşimli Oyun
							el(
								'div',
								{ className: 'tm-editor-card is-white', style: { marginBottom: 0 } },
								el( 'h3', { className: 'tm-editor-card-title' }, __( '6. Etkileşimli Oyun (Opsiyonel)', 'track-manager' ) ),
								el(
									'div',
									{ className: 'tm-ed-grid-3' },
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'Bölüm Başlığı', 'track-manager' ) ),
										el( TextControl, {
											value: meta._tm_game_title || '',
											placeholder: __( 'Etkileşimli Oyun', 'track-manager' ),
											onChange: function ( val ) { updateMeta( '_tm_game_title', val ); }
										} )
									),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'Oyun Iframe URL', 'track-manager' ) ),
										el( TextControl, {
											value: meta._tm_game_embed || '',
											placeholder: 'https://subadapcocuk.org/yasam-agaci-oyunu/',
											onChange: function ( val ) { updateMeta( '_tm_game_embed', val ); }
										} )
									),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'Tüm Oyunlar Linki', 'track-manager' ) ),
										el( TextControl, {
											value: meta._tm_game_all || '',
											placeholder: DEFAULTS.defaultGamesAllUrl || 'https://...',
											onChange: function ( val ) { updateMeta( '_tm_game_all', val ); }
										} )
									)
								)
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
