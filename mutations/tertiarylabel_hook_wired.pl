# The head hook stops printing the name: every page draws the field with its page alone.
s/\$hook->add_html\(tertiarylabel::style\(\$hook->renderer->get_page\(\)\)\);//;
