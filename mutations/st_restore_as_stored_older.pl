# Compare a snapshot's record with every field the row has today, the ones the snapshot never knew included.
s/json_encode\(array_intersect_key\(\$handler->export\(\$siterow\), \$raw\)\)/json_encode(\$handler->export(\$siterow))/;
