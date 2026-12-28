# The bar stays on the page of a selection that is suspended.
s/ \|\| \$this->board->is_stopped\(\)\) \{\n(\s*)\$card->bar/) {\n$1\$card->bar/;
