( function ( wp ) {
	const { createElement, useCallback, useRef } = wp.element;

	wp.hooks.addFilter( 'editor.BlockEdit', 'alttext-ai/preserve-image-alt', ( BlockEdit ) => {
		function ImageEdit( props ) {
			const { clientId, setAttributes } = props;
			const registry = wp.data.useRegistry();
			const authoredFor = useRef( null );
			const setImageAttributes = useCallback( ( changes ) => {
				if ( ! changes || typeof changes !== 'object' ) {
					setAttributes( changes );
					return;
				}

				const id = registry.select( 'core/block-editor' ).getBlockAttributes( clientId )?.id;
				const selectingImage = 'url' in changes;
				if ( selectingImage && changes.id !== id ) {
					authoredFor.current = null;
				}

				if ( id && 'alt' in changes && registry.select( 'core/upload-media' )?.isUploadingById?.( id ) ) {
					if ( ! selectingImage ) {
						authoredFor.current = id;
					} else if ( authoredFor.current === id ) {
						// upload callbacks can reapply media alt after an editor changes the block
						const { alt, ...media } = changes;
						setAttributes( media );
						return;
					}
				}
				setAttributes( changes );
			}, [ clientId, registry, setAttributes ] );

			return createElement( BlockEdit, { ...props, setAttributes: setImageAttributes } );
		}

		return ( props ) => createElement( props.name === 'core/image' ? ImageEdit : BlockEdit, props );
	} );
} )( window.wp );
