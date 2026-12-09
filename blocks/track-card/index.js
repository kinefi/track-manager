( function ( blocks, element, blockEditor, components, serverSideRender ) {
	var el = element.createElement;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var ToggleControl = components.ToggleControl;
	var ServerSideRender = serverSideRender;

	blocks.registerBlockType( 'track-manager/track-card', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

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
							label: 'Şarkı ID (Mevcut yazı için 0 bırakın)',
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
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.serverSideRender
);
