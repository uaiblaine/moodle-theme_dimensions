# Stop pointing a flavour's pages at the flavour's source: they read the site's dark file, painted over the
# flavour's own logo.
s/\n    --dimensions-logo-compact-dark-src: var\(--dimensions-logo-compact-flavour-dark-src, none\);//;
