( function ( blocks, element, blockEditor, components, serverSideRender ) {
	var el = element.createElement;
	var __ = window.wp.i18n.__;

	blocks.registerBlockType( 'track-manager/catalog', {
		edit: function ( props ) {
			var attributes = props.attributes;

			function select( key, label, options ) {
				return el( components.SelectControl, {
					label: label,
					value: attributes[ key ],
					options: options,
					onChange: function ( value ) {
						var next = {};
						next[ key ] = value;
						props.setAttributes( next );
					}
				} );
			}

			return el(
				element.Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Katalog Ayarları', 'track-manager' ) },
						select( 'view', __( 'Açılış görünümü', 'track-manager' ), [
							{ value: 'cards', label: __( 'Kart', 'track-manager' ) },
							{ value: 'list', label: __( 'Liste', 'track-manager' ) }
						] ),
						select( 'sort', __( 'Açılış sıralaması', 'track-manager' ), [
							{ value: 'oldest', label: __( 'Eskiden yeniye', 'track-manager' ) },
							{ value: 'alpha', label: __( 'Alfabetik', 'track-manager' ) }
						] )
					)
				),
				el(
					'div',
					blockEditor.useBlockProps(),
					el( components.Disabled, null, el( serverSideRender, { block: 'track-manager/catalog', attributes: attributes } ) )
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.serverSideRender );
