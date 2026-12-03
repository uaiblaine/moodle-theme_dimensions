# Map only the badges' rows back on restore: the share picture's row is recorded and its file
# stays in the archive.
s/in_array\(\$shortname, landingfields::PICTURE_SHORTNAMES/in_array(\$shortname, landingfields::CREST_SHORTNAMES/;
