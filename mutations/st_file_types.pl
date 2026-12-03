# A file setting takes a file of a type its picker refuses.
s/if \(!\$types->is_allowed_file_type\(\$filename, \$options\['accepted_types'\]\)\) \{/if (false) {/;
