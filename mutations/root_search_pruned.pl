# Draw the root's search line for its posters or a term alone.
s/ \|\| \$this->result->pruned \|\| \$this->criteria->rawsearch/ || \$this->criteria->rawsearch/;
