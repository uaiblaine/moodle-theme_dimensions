# Hand the competency labels to the autocomplete as they are.
s/array_map\('s', choice::options\(\$linked\)\)/choice::options(\$linked)/;
