# Fold the search as a press takes its focus: the pressed control of the line moves away.
s/(\n        if \(!keepsOpen\(\)\) \{\n            )foldSearch\(\);/$1closeSearch(false);/;
