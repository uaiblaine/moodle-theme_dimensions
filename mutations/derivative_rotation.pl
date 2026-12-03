# Ignore the EXIF orientation: a phone photo then renders sideways in the preview.
s/\$source = self::upright\(\$file\);/\$source = false;/;
