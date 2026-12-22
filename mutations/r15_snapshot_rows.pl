# Snapshot only the first row of each name.
s/array_merge\(\.\.\.array_values\(\$handler->rows\(\)\)\);\n(\s*\[\$records)/array_values(\$handler->site());\n$1/;
