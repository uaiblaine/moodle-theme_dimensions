# A paid choice is told it has "no closing date or limit of places", as an application is.
s/\{\{\^price\}\}\{\{\^offer\}\}(.*)\{\{\/offer\}\}\{\{\/price\}\}/{{^offer}}${1}{{\/offer}}/;
