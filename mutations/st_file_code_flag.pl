# The preview no longer marks a stored file setting whose area takes code as code.
s/'code' => \$setting instanceof configtextarea \|\| filesetting::carries_code\(\$setting\),/'code' => \$setting instanceof configtextarea,/;
