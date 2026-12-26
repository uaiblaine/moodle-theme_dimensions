# Leave the panel's place and the search's boxes out of a root with no poster, so a term is answered nowhere.
s/\$entries === \[\] && !\(\$isroot && \$this->searches_root\(\)\)/\$entries === []/;
