( function ( blocks, element, blockEditor, components, serverSideRender ) {
	var el = element.createElement;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var ServerSideRender = serverSideRender;

	blocks.registerBlockType( 'track-manager/album-card', {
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
						{ title: 'Albüm Kartı Ayarları', initialOpen: true },
						el( TextControl, {
							label: 'Albüm ID (Mevcut yazı için 0 bırakın)',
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
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.serverSideRender
);
