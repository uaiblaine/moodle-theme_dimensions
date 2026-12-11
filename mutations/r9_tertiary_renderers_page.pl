# The hook reads the global page again, not the page its renderer draws.
s/tertiarylabel::style\(\$hook->renderer->get_page\(\)\)/tertiarylabel::style(\$GLOBALS['PAGE'])/;
