# An item's provider settings (its card colours among them), which a file carries and the import never stores, are stored.
s/(\n\s*)'desktop' => \[self::INT\],/$1'presentationdata' => [self::TEXT],$1'desktop' => [self::INT],/;
