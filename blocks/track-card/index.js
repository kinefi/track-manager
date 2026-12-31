( function ( blocks, element, blockEditor, components, data, coreData, serverSideRender ) {
	var el = element.createElement;
	var __ = window.wp.i18n.__;
	var useState = element.useState;
	var InspectorControls = blockEditor.InspectorControls;
	var MediaUpload = blockEditor.MediaUpload;
	var MediaUploadCheck = blockEditor.MediaUploadCheck;
	var PanelBody = components.PanelBody;
	var useCleanup = element.useLayoutEffect;
	var useRef = element.useRef;
	var EMPTY = [];
	var TERM_QUERY = { per_page: 100, orderby: 'name' };
	var ALBUM_QUERY = { per_page: 100, status: 'any' };

	// Text fields keep what is typed in their own state and hand it to the editor
	// after a short pause or on blur. Writing the whole post meta on every
	// keystroke re-rendered the entire editor and made typing sluggish.
	function buffered( Base ) {
		return function ( props ) {
			var local = useState( props.value === undefined || props.value === null ? '' : props.value );
			var focused = useRef( false );
			var timer = useRef( null );
			var latest = useRef( props.onChange );
			var pending = useRef( null );
			latest.current = props.onChange;

			function flush() {
				if ( timer.current ) {
					clearTimeout( timer.current );
					timer.current = null;
				}
				if ( pending.current !== null ) {
					var val = pending.current;
					pending.current = null;
					latest.current( val );
				}
			}

			// Only a cleanup: hands over a pending edit when the field goes away.
			useCleanup( function () { return flush; }, [] );

			var rest = Object.assign( {}, props, {
				value: focused.current || pending.current !== null ? local[ 0 ] : ( props.value === undefined || props.value === null ? '' : props.value ),
				onChange: function ( val ) {
					local[ 1 ]( val );
					pending.current = val;
					if ( timer.current ) {
						clearTimeout( timer.current );
					}
					timer.current = setTimeout( flush, 400 );
				},
				onFocus: function ( e ) {
					focused.current = true;
					if ( props.onFocus ) { props.onFocus( e ); }
				},
				onBlur: function ( e ) {
					focused.current = false;
					flush();
					if ( props.onBlur ) { props.onBlur( e ); }
				}
			} );
			return el( Base, rest );
		};
	}

	var TextControl = buffered( components.TextControl );
	var TextareaControl = buffered( components.TextareaControl );
	var SelectControl = components.SelectControl;
	var ToggleControl = components.ToggleControl;
	var Button = components.Button;
	var useSelect = data.useSelect;
	var useEntityProp = coreData.useEntityProp;
	var ServerSideRender = serverSideRender;

	var DEFAULTS = window.tmEditorDefaults || {};

	var DEFAULT_VIDEOS = [
		{ label: __( 'Video-Klip', 'track-manager' ), youtube_id: '' },
		{ label: __( 'Konser Videosu', 'track-manager' ), youtube_id: '' },
		{ label: __( 'Karaoke Videosu', 'track-manager' ), youtube_id: '' },
		{ label: __( 'Piyano Çalım Videosu', 'track-manager' ), youtube_id: '' }
	];

	function buildDefaultMaterials() {
		return [
			{
				preset: 'activities',
				icon: '📄',
				title: __( 'Etkinlik Kitabı Çalışması', 'track-manager' ),
				type: 'canva',
				desc: __( 'Sınıf içi etkinlikleri ve çalışma yapraklarını buradan inceleyebilir, Canva dosyasına giderek indirebilirsiniz.', 'track-manager' ),
				url: '',
				download_url: '',
				btn_label: __( 'İndir', 'track-manager' ),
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

	var useDispatch = data.useDispatch;
	var apiFetch = window.wp.apiFetch;

	function titleOf( record ) {
		return record.title && ( record.title.raw || record.title.rendered ) ? record.title.raw || record.title.rendered : '#' + record.id;
	}

	// Heading chosen from a shared list; administrators can edit the list in place.
	function SectionTitle( props ) {
		var all = useState( DEFAULTS.sectionTitles || {} );
		var open = useState( false );
		var draft = useState( '' );
		var error = useState( '' );
		var canEdit = DEFAULTS.canEditLists;
		var list = all[ 0 ][ props.section ] || [];
		var options = [ { value: '', label: props.noDefault ? __( 'Seçin…', 'track-manager' ) : __( 'Varsayılan', 'track-manager' ) + ( props.fallback ? ': ' + props.fallback : '' ) } ]
			.concat( list.map( function ( name ) { return { value: name, label: name }; } ) );
		if ( props.value && list.indexOf( props.value ) === -1 ) {
			options.push( { value: props.value, label: props.value } );
		}

		function save( names ) {
			// Start from the shared copy: another heading box may have saved in the meantime.
			var next = Object.assign( {}, DEFAULTS.sectionTitles );
			next[ props.section ] = names;
			error[ 1 ]( '' );
			apiFetch( { path: '/track-manager/v1/section-titles', method: 'POST', data: next } )
				.then( function () {
					// Shared by all three heading boxes.
					DEFAULTS.sectionTitles = next;
					all[ 1 ]( next );
				} )
				.catch( function () { error[ 1 ]( __( 'Liste kaydedilemedi.', 'track-manager' ) ); } );
		}

		return el(
			'div',
			{ className: 'tm-ed-field' },
			el( 'label', null, props.label || __( 'Bölüm Başlığı', 'track-manager' ) ),
			el( SelectControl, { value: props.value || '', options: options, onChange: props.onChange } ),
			canEdit && el( Button, { variant: 'link', onClick: function () { open[ 1 ]( ! open[ 0 ] ); } }, __( 'Seçenekleri düzenle', 'track-manager' ) ),
			open[ 0 ] && el(
				'div',
				{ className: 'tm-ed-subbox' },
				list.map( function ( name ) {
					return el(
						'div',
						{ key: name, className: 'tm-ed-subbox-head' },
						el( 'span', null, name ),
						el( Button, { variant: 'tertiary', isDestructive: true, onClick: function () { save( list.filter( function ( n ) { return n !== name; } ) ); } }, __( 'Kaldır', 'track-manager' ) )
					);
				} ),
				el(
					'div',
					{ className: 'tm-ed-media-row' },
					el( TextControl, { value: draft[ 0 ], placeholder: __( 'Yeni seçenek', 'track-manager' ), onChange: draft[ 1 ] } ),
					el( Button, {
						variant: 'secondary',
						onClick: function () {
							var name = draft[ 0 ].trim();
							if ( name && list.indexOf( name ) === -1 ) {
								save( list.concat( [ name ] ) );
								draft[ 1 ]( '' );
							}
						}
					}, __( 'Ekle', 'track-manager' ) )
				),
				error[ 0 ] && el( 'p', { className: 'tm-ed-error' }, error[ 0 ] )
			)
		);
	}

	function AlbumPicker( props ) {
		var adding = useState( false );
		var name = useState( '' );
		var year = useState( '' );
		var busy = useState( false );
		var error = useState( '' );
		var saveRecord = useDispatch( 'core' ).saveEntityRecord;

		function label( album ) {
			var released = album.meta && album.meta._tm_release_year;
			return titleOf( album ) + ( released ? ' (' + released + ')' : '' );
		}

		function create() {
			busy[ 1 ]( true );
			error[ 1 ]( '' );
			saveRecord( 'postType', 'tm_album', {
				title: name[ 0 ].trim(),
				status: 'publish',
				content: '<!-- wp:track-manager/album-card /-->',
				meta: { _tm_release_year: year[ 0 ].trim() }
			}, { throwOnError: true } ).then( function ( album ) {
				props.onChange( props.selected.concat( [ album.id ] ) );
				adding[ 1 ]( false );
				name[ 1 ]( '' );
				year[ 1 ]( '' );
			} ).catch( function () {
				error[ 1 ]( __( 'Albüm oluşturulamadı.', 'track-manager' ) );
			} ).then( function () {
				busy[ 1 ]( false );
			} );
		}

		var chosen = props.albums.filter( function ( a ) { return props.selected.indexOf( a.id ) !== -1; } );
		var options = [ { value: '', label: __( 'Albüm seçin…', 'track-manager' ) } ]
			.concat( props.albums.filter( function ( a ) { return props.selected.indexOf( a.id ) === -1; } ).map( function ( a ) {
				return { value: String( a.id ), label: label( a ) };
			} ) )
			.concat( DEFAULTS.canAddAlbum ? [ { value: 'new', label: __( '+ Yeni albüm ekle', 'track-manager' ) } ] : [] );

		return el(
			'div',
			{ className: 'tm-ed-field' },
			el( 'label', null, __( 'Albüm', 'track-manager' ) ),
			chosen.length > 0 && el(
				'div',
				{ className: 'tm-ed-chip-list' },
				chosen.map( function ( a ) {
					return el( 'button', {
						key: a.id,
						type: 'button',
						className: 'tm-ed-chip is-selected',
						onClick: function () { props.onChange( props.selected.filter( function ( id ) { return id !== a.id; } ) ); }
					}, label( a ) + ' ✕' );
				} )
			),
			el( SelectControl, {
				value: '',
				options: options,
				onChange: function ( val ) {
					if ( val === 'new' ) {
						adding[ 1 ]( true );
					} else if ( val ) {
						props.onChange( props.selected.concat( [ parseInt( val, 10 ) ] ) );
					}
				}
			} ),
			adding[ 0 ] && el(
				'div',
				{ className: 'tm-ed-media-row' },
				el( TextControl, { value: name[ 0 ], placeholder: __( 'Albüm adı', 'track-manager' ), onChange: name[ 1 ] } ),
				el( TextControl, { value: year[ 0 ], placeholder: __( 'Çıkış Yılı', 'track-manager' ), onChange: year[ 1 ] } ),
				el( Button, { variant: 'primary', disabled: busy[ 0 ] || ! name[ 0 ].trim(), onClick: create }, __( 'Ekle', 'track-manager' ) )
			),
			error[ 0 ] && el( 'p', { className: 'tm-ed-error' }, error[ 0 ] )
		);
	}

	function IllustratorPicker() {
		var hook = useEntityProp( 'postType', 'tm_track', 'tm_illustrator' );
		var selected = hook[ 0 ] || [];
		var setSelected = hook[ 1 ];
		var draft = useState( '' );
		var editing = useState( false );
		var error = useState( '' );
		var dispatch = useDispatch( 'core' );
		var terms = useSelect( function ( select ) {
			return select( 'core' ).getEntityRecords( 'taxonomy', 'tm_illustrator', TERM_QUERY ) || EMPTY;
		}, [] );

		function add() {
			error[ 1 ]( '' );
			dispatch.saveEntityRecord( 'taxonomy', 'tm_illustrator', { name: draft[ 0 ].trim() }, { throwOnError: true } )
				.then( function ( term ) {
					setSelected( selected.concat( [ term.id ] ) );
					draft[ 1 ]( '' );
				} )
				.catch( function () { error[ 1 ]( __( 'Çizer eklenemedi. Aynı ad listede olabilir.', 'track-manager' ) ); } );
		}

		function remove( term ) {
			// eslint-disable-next-line no-alert
			if ( ! window.confirm( __( 'Bu çizer listeden ve tüm şarkılardan silinsin mi?', 'track-manager' ) + ' ' + term.name ) ) {
				return;
			}
			setSelected( selected.filter( function ( id ) { return id !== term.id; } ) );
			dispatch.deleteEntityRecord( 'taxonomy', 'tm_illustrator', term.id, { force: true } );
		}

		return el(
			'div',
			{ className: 'tm-ed-field' },
			el( 'label', null, __( 'Çizer (kapak görselinin altında görünür)', 'track-manager' ) ),
			el(
				'div',
				{ className: 'tm-ed-chip-list' },
				terms.map( function ( term ) {
					var on = selected.indexOf( term.id ) !== -1;
					return el( 'button', {
						key: term.id,
						type: 'button',
						className: 'tm-ed-chip' + ( on ? ' is-selected' : '' ),
						onClick: function () {
							if ( editing[ 0 ] ) {
								remove( term );
							} else {
								setSelected( on ? selected.filter( function ( id ) { return id !== term.id; } ) : selected.concat( [ term.id ] ) );
							}
						}
					}, ( editing[ 0 ] ? '🗑 ' : on ? '✓ ' : '+ ' ) + term.name );
				} )
			),
			DEFAULTS.canEditLists && el( Button, { variant: 'link', onClick: function () { editing[ 1 ]( ! editing[ 0 ] ); } }, editing[ 0 ] ? __( 'Düzenlemeyi bitir', 'track-manager' ) : __( 'Seçenekleri düzenle', 'track-manager' ) ),
			editing[ 0 ] && el(
				'div',
				{ className: 'tm-ed-media-row' },
				el( TextControl, { value: draft[ 0 ], placeholder: __( 'Yeni çizer adı', 'track-manager' ), onChange: draft[ 1 ] } ),
				el( Button, { variant: 'secondary', disabled: ! draft[ 0 ].trim(), onClick: add }, __( 'Ekle', 'track-manager' ) )
			),
			error[ 0 ] && el( 'p', { className: 'tm-ed-error' }, error[ 0 ] )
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
			var latestMeta = useRef( meta );
			latestMeta.current = meta;

			var editorInfo = useSelect( function ( select ) {
				var editor = select( 'core/editor' );
				var core = select( 'core' );
				return {
					postType: editor ? editor.getCurrentPostType() : '',
					postId: editor ? editor.getCurrentPostId() : 0,
					albums: core.getEntityRecords( 'postType', 'tm_album', ALBUM_QUERY ) || EMPTY,
					tours: core.getEntityRecords( 'postType', 'tm_tour', ALBUM_QUERY ) || EMPTY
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

			// Song length from the MP3 itself, as mm:ss. Only runs when the audio changes or on request.
			function fillDuration( url, force ) {
				if ( ! url || ( ! force && meta._tm_duration ) ) {
					return;
				}
				var audio = new window.Audio();
				audio.preload = 'metadata';
				audio.addEventListener( 'loadedmetadata', function () {
					if ( isFinite( audio.duration ) && audio.duration > 0 ) {
						var total = Math.round( audio.duration );
						var text = ( '0' + Math.floor( total / 60 ) ).slice( -2 ) + ':' + ( '0' + ( total % 60 ) ).slice( -2 );
						var next = Object.assign( {}, latestMeta.current );
						next._tm_duration = text;
						setMeta( next );
					}
				} );
				audio.src = url;
			}


			var hidden = Array.isArray( meta._tm_hidden_sections ) ? meta._tm_hidden_sections : [];
			function sectionToggle( key, label ) {
				return el( ToggleControl, {
					label: label,
					checked: hidden.indexOf( key ) === -1,
					onChange: function ( show ) {
						updateMeta( '_tm_hidden_sections', show
							? hidden.filter( function ( item ) { return item !== key; } )
							: hidden.concat( [ key ] ) );
					}
				} );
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
						sectionToggle( 'share', __( 'Paylaşım çubuğunu göster', 'track-manager' ) ),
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
										onChange: function ( val ) {
											var next = Object.assign( {}, meta );
											next._tm_audio_url = val;
											setMeta( next );
											fillDuration( val, false );
										}
									} ),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'Şarkı Süresi (Albüm listesi için)', 'track-manager' ) ),
										el( TextControl, {
											value: meta._tm_duration || '',
											placeholder: '02:45',
											onChange: function ( val ) { updateMeta( '_tm_duration', val ); }
										} ),
										el( Button, {
											variant: 'link',
											disabled: ! meta._tm_audio_url,
											onClick: function () { fillDuration( meta._tm_audio_url, true ); }
										}, __( 'Süreyi MP3\'ten al', 'track-manager' ) ),
										el( 'p', { className: 'tm-editor-help' }, __( 'Boş bırakırsanız MP3 seçtiğinizde otomatik doldurulur.', 'track-manager' ) )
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
								el(
									'div',
									{ className: 'tm-ed-field' },
									el( 'label', null, __( 'Yıl (boşsa albümün yılı kullanılır)', 'track-manager' ) ),
									el( TextControl, {
										value: meta._tm_year || '',
										placeholder: '2017',
										onChange: function ( val ) { updateMeta( '_tm_year', val ); }
									} )
								),
								el( AlbumPicker, {
									albums: editorInfo.albums,
									selected: albumIds,
									onChange: function ( ids ) { updateMeta( '_tm_album_ids', ids ); }
								} ),
								el( IllustratorPicker ),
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
									)
								)
							),

							// CARD 2: Şarkı Sözleri & Akorlar
							el(
								'div',
								{ className: 'tm-editor-card' },
								el( 'h3', { className: 'tm-editor-card-title' }, __( '2. Şarkı Sözleri & Akorlar', 'track-manager' ) ),
								sectionToggle( 'lyrics', __( 'Bu bölümü sayfada göster', 'track-manager' ) ),
								el( 'p', { className: 'tm-editor-help' }, __( 'Akoru değiştiği hecenin önüne köşeli parantezle yazın: [C]Uç uç uçur[G]tma. Akorları sözlerin üst satırında olan bir metni yapıştırıp aşağıdaki düğmeyle de çevirebilirsiniz.', 'track-manager' ) ),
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
										} ),
										el( Button, {
											variant: 'secondary',
											disabled: ! meta._tm_lyrics_chords,
											onClick: function () { updateMeta( '_tm_lyrics_chords', window.tmConvertChords( meta._tm_lyrics_chords ) ); }
										}, __( 'Üstteki akorları ChordPro\'ya çevir', 'track-manager' ) )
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
								sectionToggle( 'videos', __( 'Bu bölümü sayfada göster', 'track-manager' ) ),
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
												el( SectionTitle, {
													section: 'videos',
													label: __( 'Sekme Adı', 'track-manager' ),
													noDefault: true,
													value: vid.label,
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
											updateMeta( '_tm_videos', videos.concat( [ { label: '', youtube_id: '' } ] ) );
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
								sectionToggle( 'book', __( 'Bu bölümü sayfada göster', 'track-manager' ) ),
								el( 'p', { className: 'tm-editor-help' }, __( 'Canva Embed URL veya PDF dosyası girildiğinde hikaye kitabı bölümü sayfada görünür.', 'track-manager' ) ),
								el(
									'div',
									{ className: 'tm-ed-grid-2' },
									el( SectionTitle, {
										section: 'book',
										value: meta._tm_book_title,
										fallback: __( 'Hikaye kitabı', 'track-manager' ),
										onChange: function ( val ) { updateMeta( '_tm_book_title', val ); }
									} ),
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
									{ className: 'tm-ed-field' },
									el( 'label', null, __( 'Seslendirme Videosu (YouTube)', 'track-manager' ) ),
									el( TextControl, {
										value: meta._tm_book_video || '',
										placeholder: 'https://youtu.be/...',
										onChange: function ( val ) { updateMeta( '_tm_book_video', val ); }
									} )
								),
								el( MediaField, {
									label: __( 'İndir (PDF) URL', 'track-manager' ),
									value: meta._tm_book_pdf,
									allowedTypes: [ 'application/pdf' ],
									buttonLabel: __( 'PDF Seç', 'track-manager' ),
									onChange: function ( val ) { updateMeta( '_tm_book_pdf', val ); }
								} ),
								el( 'p', { className: 'tm-editor-help' }, __( '"Kitabı Satın Al" ve "Tüm Kitaplar" düğmeleri tüm şarkı sayfalarında aynıdır; Track Manager → Ayarlar sayfasından değiştirilir.', 'track-manager' ) )
							),

							// CARD 5: Öğretmenler İçin
							el(
								'div',
								{ className: 'tm-editor-card' },
								el( 'h3', { className: 'tm-editor-card-title' }, __( '5. Öğretmenler İçin (Notalar, Etkinlikler, Altyapılar)', 'track-manager' ) ),
								sectionToggle( 'materials', __( 'Bu bölümü sayfada göster', 'track-manager' ) ),
								el( 'p', { className: 'tm-editor-help' }, __( 'Sadece elinizde mevcut olan materyallerin dosyasını seçin veya YouTube bağlantısını girin. Dosyası boş bırakılan çekmeceler ön yüzde gizlenir.', 'track-manager' ) ),
								el( SectionTitle, {
									section: 'materials',
									value: meta._tm_materials_title,
									fallback: DEFAULTS.defaultMaterialsTitle,
									onChange: function ( val ) { updateMeta( '_tm_materials_title', val ); }
								} ),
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
												el( SectionTitle, {
													section: 'drawers',
													label: __( 'Çekmece Başlığı', 'track-manager' ),
													noDefault: true,
													value: mat.title,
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
														{ label: __( 'Canva Gömme (indirme bağlantılı)', 'track-manager' ), value: 'canva' },
														{ label: __( 'PDF Görüntüleyici (A4)', 'track-manager' ), value: 'pdf' },
														{ label: __( 'Nota Görseli (A4 JPG/PNG)', 'track-manager' ), value: 'image' },
														{ label: __( 'YouTube Videosu', 'track-manager' ), value: 'youtube' },
														{ label: __( 'Ses / Altyapı (MP3)', 'track-manager' ), value: 'audio' }
													],
													onChange: function ( val ) { updateMaterial( idx, 'type', val ); }
												} )
											),
											el( MediaField, {
												label: mat.type === 'youtube' ? __( 'YouTube URL veya ID', 'track-manager' ) : mat.type === 'canva' ? __( 'Canva Embed URL', 'track-manager' ) : __( 'Dosya URL', 'track-manager' ),
												value: mat.url,
												buttonLabel: __( 'Dosya Seç', 'track-manager' ),
												placeholder: mat.type === 'youtube' ? __( 'YouTube ID veya link', 'track-manager' ) : mat.type === 'canva' ? 'https://www.canva.com/design/.../view?embed' : 'https://...',
												onChange: function ( val ) { updateMaterial( idx, 'url', val ); }
											} )
										),
										mat.type === 'canva' && el(
											'div',
											{ className: 'tm-ed-field' },
											el( 'label', null, __( 'İndir bağlantısı (boşsa embed adresinden üretilir)', 'track-manager' ) ),
											el( TextControl, {
												value: mat.download_url || '',
												placeholder: 'https://www.canva.com/design/.../view',
												onChange: function ( val ) { updateMaterial( idx, 'download_url', val ); }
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
								sectionToggle( 'game', __( 'Bu bölümü sayfada göster', 'track-manager' ) ),
								el(
									'div',
									{ className: 'tm-ed-grid-3' },
									el( SectionTitle, {
										section: 'game',
										value: meta._tm_game_title,
										fallback: __( 'Etkileşimli Oyun', 'track-manager' ),
										onChange: function ( val ) { updateMeta( '_tm_game_title', val ); }
									} ),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'Oyun Iframe URL', 'track-manager' ) ),
										el( TextControl, {
											value: meta._tm_game_embed || '',
											placeholder: 'https://.../oyun.html',
											onChange: function ( val ) { updateMeta( '_tm_game_embed', val ); }
										} )
									),
									el(
										'div',
										{ className: 'tm-ed-field' },
										el( 'label', null, __( 'Oyun tasarım boyutu: genişlik × yükseklik (piksel, boşsa 1280 × 720)', 'track-manager' ) ),
										el(
											'div',
											{ className: 'tm-ed-media-row' },
											el( TextControl, {
												type: 'number',
												value: meta._tm_game_width || '',
												placeholder: '1280',
												onChange: function ( val ) { updateMeta( '_tm_game_width', val ); }
											} ),
											el( TextControl, {
												type: 'number',
												value: meta._tm_game_height || '',
												placeholder: '720',
												onChange: function ( val ) { updateMeta( '_tm_game_height', val ); }
											} )
										),
										el( 'p', { className: 'tm-editor-help' }, __( 'Oyun bu boyutta çizilir, sayfaya sığacak şekilde küçültülür; kaydırma çubuğu çıkmaz.', 'track-manager' ) )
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
