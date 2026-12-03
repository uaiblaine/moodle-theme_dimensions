# Drop the session key of the export download.
s/(\$action === 'export'\) \{\n)[ \t]*require_sesskey\(\);\n/$1/;
