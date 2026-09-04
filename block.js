( function ( blocks, element, components, blockEditor, i18n ) {
	var el             = element.createElement;
	var __             = i18n.__;
	var TextControl    = components.TextControl;
	var RangeControl   = components.RangeControl;
	var SelectControl  = components.SelectControl;
	var PanelBody      = components.PanelBody;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps     = blockEditor.useBlockProps;

	var APP_URL = 'https://app.webascore.co.uk';

	function buildSrc( boardType, shareCode ) {
		if ( ! shareCode ) return null;
		if ( boardType === 'tournament' ) {
			return APP_URL + '/tournament-view?code=' + encodeURIComponent( shareCode.toUpperCase() ) + '&embed=true';
		}
		return APP_URL + '/board?shareCode=' + encodeURIComponent( shareCode ) + '&embed=true';
	}

	blocks.registerBlockType( 'webascore/display-board', {
		title: __( 'WEBA Score Board', 'webascore-display-board' ),
		description: __( 'Embed a live WEBA Score display board or tournament scoreboard.', 'webascore-display-board' ),
		category: 'embed',
		icon: 'visibility',
		supports: { html: false },

		edit: function ( props ) {
			var attributes    = props.attributes;
			var setAttributes = props.setAttributes;
			var boardType  = attributes.boardType || 'board';
			var shareCode  = attributes.shareCode || '';
			var height     = attributes.height || 700;
			var blockProps = useBlockProps();
			var src        = buildSrc( boardType, shareCode );

			var placeholder = boardType === 'tournament'
				? __( 'e.g. ABC123', 'webascore-display-board' )
				: __( 'e.g. YOURCODE-1234', 'webascore-display-board' );

			var codeLabel = boardType === 'tournament'
				? __( 'Tournament Share Code (6 characters)', 'webascore-display-board' )
				: __( 'Club Board Share Code', 'webascore-display-board' );

			var codeHelp = boardType === 'tournament'
				? __( 'The 6-character code shown when sharing a tournament in the WEBA Score app.', 'webascore-display-board' )
				: __( 'Found in the WEBA Score app under Display Boards.', 'webascore-display-board' );

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Board Settings', 'webascore-display-board' ), initialOpen: true },
						el( SelectControl, {
							label: __( 'Board Type', 'webascore-display-board' ),
							value: boardType,
							options: [
								{ label: __( 'Club Display Board (all live matches)', 'webascore-display-board' ), value: 'board' },
								{ label: __( 'Tournament Scoreboard', 'webascore-display-board' ), value: 'tournament' },
							],
							onChange: function ( v ) { setAttributes( { boardType: v, shareCode: '' } ); },
						} ),
						el( TextControl, {
							label: codeLabel,
							value: shareCode,
							onChange: function ( v ) { setAttributes( { shareCode: v } ); },
							placeholder: placeholder,
							help: codeHelp,
						} ),
						el( RangeControl, {
							label: __( 'Height (px)', 'webascore-display-board' ),
							value: height,
							onChange: function ( v ) { setAttributes( { height: v } ); },
							min: 400,
							max: 1200,
							step: 50,
						} )
					)
				),
				src
					? el( 'iframe', {
						src: src,
						width: '100%',
						height: height,
						style: { border: 'none', display: 'block', pointerEvents: 'none' },
						title: boardType === 'tournament' ? 'WEBA Score Tournament Board Preview' : 'WEBA Score Display Board Preview',
					} )
					: el(
						'div',
						{
							style: {
								background: '#111',
								color: '#4caf50',
								padding: '40px',
								textAlign: 'center',
								fontFamily: 'monospace',
								fontSize: '16px',
								height: height + 'px',
								display: 'flex',
								alignItems: 'center',
								justifyContent: 'center',
								flexDirection: 'column',
								gap: '12px',
							},
						},
						el( 'span', { style: { fontSize: '32px' } }, '🎳' ),
						el( 'strong', null, boardType === 'tournament' ? 'WEBA Score Tournament Board' : 'WEBA Score Display Board' ),
						el( 'span', { style: { color: '#aaa' } }, 'Enter your share code in the block settings →' )
					)
			);
		},

		save: function () {
			return null;
		},
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.components,
	window.wp.blockEditor,
	window.wp.i18n
);
