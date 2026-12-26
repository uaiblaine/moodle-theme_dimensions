# The custom menu's address, escaped by core, is escaped again by the template.
s/html_entity_decode\(\(string\) \$url, ENT_QUOTES \| ENT_HTML5, 'UTF-8'\)/(string) \$url/;
