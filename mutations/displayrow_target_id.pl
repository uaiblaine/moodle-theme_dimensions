# Keep any target: an address or a script becomes the row's fragment.
s/if \(!preg_match\('\/\^\[A-Za-z\]\[A-Za-z0-9_-\]\*\$\/D', \$target\)\)/if (false)/;
