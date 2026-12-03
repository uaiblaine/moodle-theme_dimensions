# Drop the session key of the snapshot download.
s/(\$action === 'download'\) \{\n)[ \t]*require_sesskey\(\);\n/$1/;
