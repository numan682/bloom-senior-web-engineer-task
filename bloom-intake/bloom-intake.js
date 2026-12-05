/* Shows the Funding type field only when Funding status is "Approved". */
( function () {
	document.querySelectorAll( '.bloom-form' ).forEach( function ( form ) {
		var status = form.querySelector( '#bloom-funding-status' );
		var field = form.querySelector( '.bloom-field--funding-type' );
		if ( ! status || ! field ) {
			return;
		}
		var type = field.querySelector( 'select' );

		function update() {
			var approved = status.value === 'Approved';
			field.hidden = ! approved;
			// A disabled field is not sent with the form.
			type.disabled = ! approved;
		}

		status.addEventListener( 'change', update );
		update();
	} );
} )();
