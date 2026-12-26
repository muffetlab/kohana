$(document).ready(function ()
{

// Syntax highlighter

    $('pre:not(.debug) code').each(function ()
    {
	$(this).addClass('brush: php, class-name: highlighted');
    });

    SyntaxHighlighter.config.tagName = 'code';
    // Don't show the toolbar or line-numbers.
    SyntaxHighlighter.defaults.gutter = false;
    SyntaxHighlighter.all();

    // Any link that has the current page as its href should be class="current"
    $('a[href="' + window.location.pathname + '"]').addClass('current');

    // Breadcrumbs magic
    $('#kodoc-breadcrumb li.last').each(function ()
    {
		const $this = $(this);
		const $topics = $('#kodoc-topics li').has('a.current').slice(0, -1);

		$topics.each(function ()
	{
	    // Create a copy of the menu link
		const $crumb = $(this).children('a:first, span:not(.toggle):first').clone();

		// Insert the menu link into the breadcrumbs
	    $('<li></li>').html($crumb).insertBefore($this);
	});
    });

    // "Link to this" link that appears when you hover over a header
    $('#kodoc-body')
	    .find('h1[id], h2[id], h3[id], h4[id], h5[id], h6[id]')
	    .append(function () {
			const $this = $(this);
			return '<a href="#' + $this.attr('id') + '" class="permalink">link to this</a>';
	    });
});
