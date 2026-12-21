# A menu's provider settings (the former card size among them) are stored from the file again.
s/(\n\s*)'roles' => \[self::ROLES\],/$1'presentationdata' => [self::TEXT],$1'roles' => [self::ROLES],/;
