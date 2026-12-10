# The program page is drawn for another script's address too (the error page's root).
s/!\$page->url->compare\(new \\core\\url\(self::PATH\), URL_MATCH_BASE\)/false/;
