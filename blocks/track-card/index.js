( function ( blocks, element, blockEditor, components, data, coreData, serverSideRender ) {
	var el = element.createElement;
	var useState = element.useState;
	var useEffect = element.useEffect;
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
		{ label: 'Video Klip', youtube_id: '' },
		{ label: 'Konser Kaydı', youtube_id: '' },
		{ label: 'Karaoke', youtube_id: '' },
		{ label: 'Piyano Çalım', youtube_id: '' }
	];

	function buildDefaultMaterials() {
		return [
			{
				icon: '📄',
				title: 'Etkinlik Kitabı Çalışması',
				type: 'pdf',
				desc: 'Sınıf içi etkinlikler ve çalışma yapraklarını A4 boyutunda inceleyebilir veya tam ekran açıp indirebilirsiniz.',
				url: '',
				btn_label: 'Tam Ekran Aç / İndir (PDF)',
				archive_url: DEFAULTS.defaultActivitiesUrl || '',
				archive_label: 'Tüm Etkinlikler'
			},
			{
				icon: '🥁',
				title: 'Ritmik Eşlik Videosu',
				type: 'youtube',
				desc: 'Şarkı için ritmik eşlik videosu:',
				url: '',
				btn_label: '',
				archive_url: DEFAULTS.defaultRhythmUrl || '',
				archive_label: 'Tüm Ritmik Eşlik Videoları'
			},
			{
				icon: '🎹',
				title: 'Piyano Notaları',
				type: 'image',
				desc: 'Piyano eşlik partisyonu (A4):',
				url: '',
				btn_label: 'Şarkı Notasını Aç',
				archive_url: DEFAULTS.defaultPianoUrl || '',
				archive_label: 'Tüm Piyano Notaları'
			},
			{
				icon: '🎼',
				title: 'Melodika / Flüt Notaları',
				type: 'image',
				desc: 'Melodika ve flüt için kolay nota yazımı (A4):',
				url: '',
				btn_label: 'Melodika Notasını Aç',
				archive_url: DEFAULTS.defaultMelodicaUrl || '',
				archive_label: 'Tüm Melodika & Flüt Notaları'
			},
			{
				icon: '🎤',
				title: 'Sözsüz Altyapı',
				type: 'audio',
				desc: 'Sınıf koroları için sözsüz altyapı kaydı:',
				url: '',
				btn_label: 'Altyapıyı Aç / İndir',
				archive_url: DEFAULTS.defaultKaraokeUrl || '',
				archive_label: 'Tüm Karaoke Altyapıları'
			}
		];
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
								props.buttonLabel || 'Dosya Seç'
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
							{ title: 'Şarkı Kartı Ayarları', initialOpen: true },
							el( TextControl, {
								label: 'Şarkı ID',
								type: 'number',
								value: attributes.trackId || 0,
								onChange: function ( val ) {
									setAttributes( { trackId: parseInt( val, 10 ) || 0 } );
								}
							} ),
							el( ToggleControl, {
								label: 'Görüş Formunu Göster',
								checked: !! attributes.showFeedback,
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

			var metaHook = useEntityProp( 'postType', 'tm_track', 'meta' );
			var meta = metaHook[ 0 ] || {};
			var setMeta = metaHook[ 1 ];

			function updateMeta( key, value ) {
				var next = Object.assign( {}, meta );
				next[ key ] = value;
				setMeta( next );
			}

			// Initialize default slots on first load if empty
			useEffect( function () {
				var patch = {};
				var changed = false;

				if ( ! meta._tm_hero_bg && DEFAULTS.defaultHeroBg ) {
					patch._tm_hero_bg = DEFAULTS.defaultHeroBg;
					changed = true;
				}
				if ( ! Array.isArray( meta._tm_videos ) || meta._tm_videos.length === 0 ) {
					patch._tm_videos = DEFAULT_VIDEOS;
					changed = true;
				}
				if ( ! Array.isArray( meta._tm_materials ) || meta._tm_materials.length === 0 ) {
					patch._tm_materials = buildDefaultMaterials();
					changed = true;
				}
				if ( ! meta._tm_materials_title && DEFAULTS.defaultMaterialsTitle ) {
					patch._tm_materials_title = DEFAULTS.defaultMaterialsTitle;
					changed = true;
				}
				if ( ! meta._tm_book_title ) {
					patch._tm_book_title = 'Hikaye kitabı';
					changed = true;
				}
				if ( ! meta._tm_book_desc ) {
					patch._tm_book_desc = 'Bu şarkının hikaye kitabını iki sayfa yan yana olacak şekilde inceleyebilir, PDF olarak indirebilir veya edinebilirsiniz.';
					changed = true;
				}
				if ( ! meta._tm_book_all && DEFAULTS.defaultBooksAllUrl ) {
					patch._tm_book_all = DEFAULTS.defaultBooksAllUrl;
					changed = true;
				}
				if ( ! meta._tm_game_title ) {
					patch._tm_game_title = 'Etkileşimli Oyun';
					changed = true;
				}
				if ( ! meta._tm_game_all && DEFAULTS.defaultGamesAllUrl ) {
					patch._tm_game_all = DEFAULTS.defaultGamesAllUrl;
					changed = true;
				}

				if ( changed ) {
					setMeta( Object.assign( {}, meta, patch ) );
				}
			}, [] );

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
						{ title: 'Sayfa Görünüm Ayarları', initialOpen: true },
						el( ToggleControl, {
							label: 'Görüş Bildirim Formunu Göster',
							checked: !! attributes.showFeedback,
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
							el( 'span', null, 'Şarkı Sayfası Şablonu' )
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
								'✏️ Alanları Düzenle'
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
								el( 'h3', { className: 'tm-editor-card-title' }, '1. Kapak Kartı, Ses Dosyası & Künye' ),
								el( 'p', { className: 'tm-editor-help' }, 'Şarkı adını en üstteki Başlık alanına, kare kapak görselini sağdaki "Öne Çıkan Görsel" alanına, #etiketleri sağdaki "Müzik Etiketleri" kutusuna girin.' ),
								el(
									'div',
									{ className: 'tm-ed-grid-3' },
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
									),
									el( MediaField, {
										label: 'Şarkı Ses Dosyası (MP3)',
										value: meta._tm_audio_url,
										allowedTypes: [ 'audio' ],
										buttonLabel: 'MP3 Seç',
										placeholder: 'https://.../sarki.mp3',
										onChange: function ( val ) { updateMeta( '_tm_audio_url', val ); }
									} ),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, 'Şarkı Süresi (Albüm listesi için)' ),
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
									el( 'label', null, 'Şarkı Hikayesi / Kısa Açıklama (Kapak görselinin altında görünür)' ),
									el( TextareaControl, {
										rows: 3,
										value: meta._tm_subtitle || '',
										placeholder: 'Örn: Uçurtma şarkısı, Şubadap\'ın Dersler Uzun Teneffüsler Çok Kısa (2017) albümünde yer alan bir şarkıdır...',
										onChange: function ( val ) { updateMeta( '_tm_subtitle', val ); }
									} )
								),
								editorInfo.albums.length > 0 && el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, 'Bağlı Olduğu Albümler (Tıklayarak seçin)' ),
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
									el( 'label', null, 'Yer Aldığı Turneler (Tıklayarak seçin)' ),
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
										el( 'label', null, 'Spotify Linki (Opsiyonel)' ),
										el( TextControl, {
											value: streaming.spotify || '',
											placeholder: 'https://open.spotify.com/...',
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
								el( 'h3', { className: 'tm-editor-card-title' }, '2. Şarkı Sözleri & Akorlar' ),
								el( 'p', { className: 'tm-editor-help' }, 'Akorlu metinde kelimenin başına köşeli parantezle akor yazın: [C]Uç uç uçurtma. Düz sözler alanını boş bırakırsanız akorlar otomatik temizlenerek oluşturulur.' ),
								el(
									'div',
									{ className: 'tm-ed-grid-2' },
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, 'Söz + Akor (ChordPro Formatı)' ),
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
										el( 'label', null, 'Düz Şarkı Sözleri (Opsiyonel)' ),
										el( TextareaControl, {
											rows: 11,
											value: meta._tm_plain_lyrics || '',
											placeholder: 'Uç uç uçurtma\nUçur beni uçurtma\nGel bakalım renkli dünyaya',
											onChange: function ( val ) { updateMeta( '_tm_plain_lyrics', val ); }
										} )
									)
								)
							),

							// CARD 3: Videolar
							el(
								'div',
								{ className: 'tm-editor-card is-white' },
								el( 'h3', { className: 'tm-editor-card-title' }, '3. Videolar (Video Klip, Konser Kaydı, Karaoke, Piyano Çalım)' ),
								el( 'p', { className: 'tm-editor-help' }, 'Sadece YouTube bağlantısını veya 11 haneli video ID\'sini yapıştırın. Boş bırakılan sekmeler sayfada otomatik gizlenir.' ),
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
												el( 'label', null, 'Sekme Adı' ),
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
													placeholder: 'p4JRXqkh2dc veya https://youtu.be/...',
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
											updateMeta( '_tm_videos', videos.concat( [ { label: 'Yeni Video', youtube_id: '' } ] ) );
										}
									},
									'+ Ekstra Video Sekmesi Ekle'
								)
							),

							// CARD 4: Hikaye Kitabı
							el(
								'div',
								{ className: 'tm-editor-card is-peach' },
								el( 'h3', { className: 'tm-editor-card-title' }, '4. Hikaye Kitabı (Opsiyonel)' ),
								el( 'p', { className: 'tm-editor-help' }, 'Canva Embed URL veya PDF dosyası girildiğinde hikaye kitabı bölümü sayfada görünür.' ),
								el(
									'div',
									{ className: 'tm-ed-grid-2' },
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, 'Bölüm Başlığı' ),
										el( TextControl, {
											value: meta._tm_book_title || 'Hikaye kitabı',
											onChange: function ( val ) { updateMeta( '_tm_book_title', val ); }
										} )
									),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, 'Canva / Flipbook Embed URL' ),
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
									el( 'label', null, 'Açıklama Metni' ),
									el( TextareaControl, {
										rows: 2,
										value: meta._tm_book_desc || '',
										onChange: function ( val ) { updateMeta( '_tm_book_desc', val ); }
									} )
								),
								el(
									'div',
									{ className: 'tm-ed-grid-3' },
									el( MediaField, {
										label: 'İndir (PDF) URL',
										value: meta._tm_book_pdf,
										allowedTypes: [ 'application/pdf' ],
										buttonLabel: 'PDF Seç',
										onChange: function ( val ) { updateMeta( '_tm_book_pdf', val ); }
									} ),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, 'Kitabı Satın Al / Edin URL' ),
										el( TextControl, {
											value: meta._tm_book_buy || '',
											placeholder: 'https://...',
											onChange: function ( val ) { updateMeta( '_tm_book_buy', val ); }
										} )
									),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, 'Tüm Kitaplar URL' ),
										el( TextControl, {
											value: meta._tm_book_all || '',
											placeholder: 'https://subadapcocuk.org/tumkitaplar',
											onChange: function ( val ) { updateMeta( '_tm_book_all', val ); }
										} )
									)
								)
							),

							// CARD 5: Öğretmenler İçin
							el(
								'div',
								{ className: 'tm-editor-card' },
								el( 'h3', { className: 'tm-editor-card-title' }, '5. Öğretmenler İçin (Notalar, Etkinlikler, Altyapılar)' ),
								el( 'p', { className: 'tm-editor-help' }, 'Sadece elinizde mevcut olan materyallerin dosyasını seçin veya YouTube bağlantısını girin. Dosyası boş bırakılan çekmeceler ön yüzde gizlenir.' ),
								el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, 'Bölüm Başlığı' ),
									el( TextControl, {
										value: meta._tm_materials_title || 'Öğretmenler İçin',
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
											el( 'span', null, ( mat.icon || '📄' ) + ' ' + ( mat.title || 'Materyal #' + ( idx + 1 ) ) ),
											materials.length > 1 && el(
												Button,
												{
													isDestructive: true,
													variant: 'tertiary',
													onClick: function () {
														updateMeta( '_tm_materials', materials.filter( function ( _, i ) { return i !== idx; } ) );
													}
												},
												'Kaldır'
											)
										),
										el(
											'div',
											{ className: 'tm-ed-grid-3' },
											el(
												'div',
												{ className: 'tm-ed-field' },
												el( 'label', null, 'Çekmece Başlığı' ),
												el( TextControl, {
													value: mat.title || '',
													onChange: function ( val ) { updateMaterial( idx, 'title', val ); }
												} )
											),
											el(
												'div',
												{ className: 'tm-ed-field' },
												el( 'label', null, 'İçerik Türü' ),
												el( SelectControl, {
													value: mat.type || 'pdf',
													options: [
														{ label: 'PDF Görüntüleyici (A4)', value: 'pdf' },
														{ label: 'Nota Görseli (A4 JPG/PNG)', value: 'image' },
														{ label: 'YouTube Videosu', value: 'youtube' },
														{ label: 'Ses / Altyapı (MP3)', value: 'audio' }
													],
													onChange: function ( val ) { updateMaterial( idx, 'type', val ); }
												} )
											),
											el( MediaField, {
												label: mat.type === 'youtube' ? 'YouTube URL veya ID' : 'Dosya URL',
												value: mat.url,
												buttonLabel: 'Dosya Seç',
												placeholder: mat.type === 'youtube' ? 'YouTube ID veya link' : 'https://...',
												onChange: function ( val ) { updateMaterial( idx, 'url', val ); }
											} )
										),
										el(
											'div',
											{ className: 'tm-ed-grid-3' },
											el(
												'div',
												{ className: 'tm-ed-field' },
												el( 'label', null, 'Kısa Açıklama' ),
												el( TextControl, {
													value: mat.desc || '',
													onChange: function ( val ) { updateMaterial( idx, 'desc', val ); }
												} )
											),
											el(
												'div',
												{ className: 'tm-ed-field' },
												el( 'label', null, 'Ana Buton Metni' ),
												el( TextControl, {
													value: mat.btn_label || '',
													onChange: function ( val ) { updateMaterial( idx, 'btn_label', val ); }
												} )
											),
											el(
												'div',
												{ className: 'tm-ed-field' },
												el( 'label', null, 'Arşiv Linki (Tüm Notalar vb.)' ),
												el( TextControl, {
													value: mat.archive_url || '',
													placeholder: 'https://...',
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
												title: 'Ek Materyal',
												type: 'pdf',
												desc: '',
												url: '',
												btn_label: 'Aç / İndir',
												archive_url: '',
												archive_label: ''
											} ] ) );
										}
									},
									'+ Ekstra Materyal Çekmecesi Ekle'
								)
							),

							// CARD 6: Etkileşimli Oyun
							el(
								'div',
								{ className: 'tm-editor-card is-white', style: { marginBottom: 0 } },
								el( 'h3', { className: 'tm-editor-card-title' }, '6. Etkileşimli Oyun (Opsiyonel)' ),
								el(
									'div',
									{ className: 'tm-ed-grid-3' },
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, 'Bölüm Başlığı' ),
										el( TextControl, {
											value: meta._tm_game_title || 'Etkileşimli Oyun',
											onChange: function ( val ) { updateMeta( '_tm_game_title', val ); }
										} )
									),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, 'Oyun Iframe URL' ),
										el( TextControl, {
											value: meta._tm_game_embed || '',
											placeholder: 'https://subadapcocuk.org/yasam-agaci-oyunu/',
											onChange: function ( val ) { updateMeta( '_tm_game_embed', val ); }
										} )
									),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, 'Tüm Oyunlar Linki' ),
										el( TextControl, {
											value: meta._tm_game_all || '',
											placeholder: 'https://subadapcocuk.org/tumoyunlar',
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
