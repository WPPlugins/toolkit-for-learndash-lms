( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var RangeControl = wp.components.RangeControl;
	var ToggleControl = wp.components.ToggleControl;
	var ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType( 'toolkit-for-learndash-lms/my-quiz-results', {
		edit: function ( props ) {
			var attrs = props.attributes;
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Results table', 'toolkit-for-learndash-lms' ) },
						el( RangeControl, {
							label: __( 'Attempts to show', 'toolkit-for-learndash-lms' ),
							value: attrs.limit,
							min: 1,
							max: 50,
							onChange: function ( v ) { props.setAttributes( { limit: v } ); }
						} ),
						el( ToggleControl, {
							label: __( 'Show pass / fail column', 'toolkit-for-learndash-lms' ),
							checked: attrs.showPass,
							onChange: function ( v ) { props.setAttributes( { showPass: v } ); }
						} )
					)
				),
				el( ServerSideRender, {
					block: 'toolkit-for-learndash-lms/my-quiz-results',
					attributes: attrs
				} )
			);
		},
		save: function () { return null; }
	} );
} )( window.wp );
