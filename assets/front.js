// The player is loaded only when somebody presses play. Without this file the link opens YouTube.
( function () {
	'use strict';
	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest && event.target.closest( 'a[data-dlvs-video]' );
		if ( ! link || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) {
			return;
		}
		event.preventDefault();
		var frame = document.createElement( 'iframe' );
		frame.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent( link.getAttribute( 'data-dlvs-video' ) ) + '?autoplay=1&playsinline=1&rel=0';
		frame.title = link.getAttribute( 'aria-label' ) || '';
		frame.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture; web-share';
		frame.referrerPolicy = 'strict-origin-when-cross-origin';
		frame.allowFullscreen = true;
		var box = document.createElement( 'div' );
		box.className = 'dlvs-player';
		box.appendChild( frame );
		link.replaceWith( box );
		frame.focus();
	} );
}() );
