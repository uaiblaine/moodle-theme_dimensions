# Accept a protocol-relative address again: `//host` reads as relative and leaves the site.
s/ && !url\.startsWith\('\/\/'\)//;
