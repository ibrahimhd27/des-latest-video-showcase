( function ( wp, data ) {
	'use strict';
	var el = wp.element.createElement;
	var c = wp.components;
	var be = wp.blockEditor;
	var t = data.text;
	var base = { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };

	function field( Type, props ) {
		return el( Type, Object.assign( {}, base, props ) );
	}

	function setter( props, key, change ) {
		return function ( value ) {
			var next = {};
			next[ key ] = change ? change( value ) : value;
			props.setAttributes( next );
		};
	}

	function edit( name, controls ) {
		return function ( props ) {
			return el(
				'div',
				be.useBlockProps(),
				el( be.InspectorControls, null, el( c.PanelBody, { title: t.settings }, controls( props ) ) ),
				el( c.Disabled, null, el( wp.serverSideRender, { block: name, attributes: Object.assign( {}, props.attributes, { align: undefined } ) } ) )
			);
		};
	}

	function number( value ) {
		return parseInt( value, 10 ) || 0;
	}

	function count( props ) {
		return field( c.RangeControl, { key: 'count', label: t.count, min: 1, max: 12, value: props.attributes.count, onChange: setter( props, 'count', number ) } );
	}

	wp.blocks.registerBlockType( 'dlvs/videos', {
		edit: edit( 'dlvs/videos', function ( props ) {
			var a = props.attributes;
			return [
				field( c.SelectControl, { key: 'channel', label: t.channel, value: a.channel, options: data.channels, onChange: setter( props, 'channel' ) } ),
				field( c.SelectControl, {
					key: 'type',
					label: t.type,
					value: a.type,
					options: [ { value: 'long', label: t.long }, { value: 'shorts', label: t.shorts }, { value: 'all', label: t.all } ],
					onChange: setter( props, 'type' )
				} ),
				count( props ),
				field( c.ToggleControl, { key: 'title', label: t.title, checked: a.title, onChange: setter( props, 'title' ) } ),
				field( c.ToggleControl, { key: 'date', label: t.date, checked: a.date, onChange: setter( props, 'date' ) } )
			];
		} ),
		save: function () {
			return null;
		}
	} );

	wp.blocks.registerBlockType( 'dlvs/showcase', {
		edit: edit( 'dlvs/showcase', function ( props ) {
			var a = props.attributes;
			return [
				field( c.SelectControl, { key: 'category', label: t.category, value: a.category, options: data.categories, onChange: setter( props, 'category', number ) } ),
				field( c.TextControl, { key: 'heading', label: t.heading, value: a.heading, onChange: setter( props, 'heading' ) } ),
				count( props ),
				field( c.SelectControl, {
					key: 'look',
					label: t.look,
					value: a.look,
					options: [ { value: 'beads', label: t.beads }, { value: 'plain', label: t.plain } ],
					onChange: setter( props, 'look' )
				} ),
				field( c.ToggleControl, { key: 'more', label: t.more, checked: a.more, onChange: setter( props, 'more' ) } )
			];
		} ),
		save: function () {
			return null;
		}
	} );
}( window.wp, window.dlvsEditor ) );
