# The item's printed HTML is kept: its tags and entities reach the name.
s/html_entity_decode\(strip_tags\(\$node->get_content\(\)\), ENT_QUOTES \| ENT_HTML5, 'UTF-8'\)/\$node->get_content()/;
