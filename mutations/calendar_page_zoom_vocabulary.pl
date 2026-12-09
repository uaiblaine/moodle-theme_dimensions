# The props carry any zoom they are handed.
s/\$this->zoom = !\$guide && in_array\(\$zoom, \[page::ZOOM_WEEK, page::ZOOM_MONTH\], true\) \? \$zoom : '';/\$this->zoom = \$zoom;/;
