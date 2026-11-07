/**
 * Editor script for the Spotlight block. Plain JavaScript, no build step.
 *
 * @package FinesFinestSpotlight
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;
	var ToggleControl = wp.components.ToggleControl;
	var RangeControl = wp.components.RangeControl;
	var ServerSideRender = wp.serverSideRender;
	var useSelect = wp.data.useSelect;

	function Edit( props ) {
		var a = props.attributes;
		var set = props.setAttributes;

		var categories = useSelect( function ( select ) {
			return select( 'core' ).getEntityRecords( 'taxonomy', 'ffspot_category', { per_page: -1 } );
		}, [] );

		var categoryOptions = [ { label: __( 'All categories', 'fines-finest-spotlight' ), value: '' } ];
		( categories || [] ).forEach( function ( term ) {
			categoryOptions.push( { label: term.name, value: term.slug } );
		} );

		var isArchive = a.view === 'archive';

		return el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'What to show', 'fines-finest-spotlight' ), initialOpen: true },
					el( SelectControl, {
						label: __( 'View', 'fines-finest-spotlight' ),
						value: a.view,
						options: [
							{ label: __( 'Current spotlights', 'fines-finest-spotlight' ), value: 'current' },
							{ label: __( 'Earlier spotlights (review)', 'fines-finest-spotlight' ), value: 'archive' }
						],
						onChange: function ( value ) { set( { view: value } ); }
					} ),
					el( SelectControl, {
						label: __( 'Category', 'fines-finest-spotlight' ),
						value: a.category,
						options: categoryOptions,
						onChange: function ( value ) { set( { category: value } ); }
					} ),
					el( RangeControl, {
						label: __( 'Number of entries', 'fines-finest-spotlight' ),
						value: a.limit,
						min: 0,
						max: 50,
						help: __( '0 uses the default from the settings.', 'fines-finest-spotlight' ),
						onChange: function ( value ) { set( { limit: value || 0 } ); }
					} )
				),
				el(
					PanelBody,
					{ title: __( 'Heading', 'fines-finest-spotlight' ), initialOpen: false },
					el( ToggleControl, {
						label: __( 'Show heading and intro', 'fines-finest-spotlight' ),
						checked: !! a.header,
						onChange: function ( value ) { set( { header: !! value } ); }
					} ),
					el( TextControl, {
						label: __( 'Heading', 'fines-finest-spotlight' ),
						value: a.title,
						placeholder: __( 'Default from the settings', 'fines-finest-spotlight' ),
						onChange: function ( value ) { set( { title: value } ); }
					} ),
					el( TextareaControl, {
						label: __( 'Intro', 'fines-finest-spotlight' ),
						value: a.intro,
						placeholder: __( 'Default from the settings', 'fines-finest-spotlight' ),
						onChange: function ( value ) { set( { intro: value } ); }
					} )
				),
				! isArchive && el(
					PanelBody,
					{ title: __( 'Link to earlier spotlights', 'fines-finest-spotlight' ), initialOpen: false },
					el( TextControl, {
						label: __( 'URL of the page with earlier spotlights', 'fines-finest-spotlight' ),
						value: a.archiveUrl,
						type: 'url',
						help: __( 'Shown below the current entries, but only when there are earlier ones.', 'fines-finest-spotlight' ),
						onChange: function ( value ) { set( { archiveUrl: value } ); }
					} ),
					el( TextControl, {
						label: __( 'Link text', 'fines-finest-spotlight' ),
						value: a.archiveText,
						placeholder: __( 'Default from the settings', 'fines-finest-spotlight' ),
						onChange: function ( value ) { set( { archiveText: value } ); }
					} )
				),
				el(
					PanelBody,
					{ title: __( 'Advanced', 'fines-finest-spotlight' ), initialOpen: false },
					el( TextControl, {
						label: __( 'HTML ID of the section', 'fines-finest-spotlight' ),
						value: a.sectionId,
						help: __( 'For links like #spotlight. Default: spotlight, or spotlight-archive for the review.', 'fines-finest-spotlight' ),
						onChange: function ( value ) { set( { sectionId: value } ); }
					} )
				)
			),
			el(
				'div',
				useBlockProps(),
				el( ServerSideRender, {
					block: 'fines-finest/spotlight',
					attributes: a
				} )
			)
		);
	}

	registerBlockType( 'fines-finest/spotlight', {
		edit: Edit,
		save: function () {
			return null;
		}
	} );
} )( window.wp );
