# Let any type through to the decoder: a vector file passes core's viewBox sizing and reaches GD.
s/if \(!in_array\(\$file->get_mimetype\(\), self::RASTER_TYPES, true\)\) \{/if (false) {/;
