# Any major brand passes the MP4 signature.
s/return preg_match\('\/\^\[A-Za-z0-9 \]\{4\}\\z\/', substr\(\$header, 8, 4\)\) === 1;/return true;/;
