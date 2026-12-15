# Hand the template the prerequisite's name already escaped: the double stash escapes it again.
s/\$name = plaintext::format\(\n(\s*)\$this->prerequisite->fullname,/\$name = plaintext::format(\n$1s(\$this->prerequisite->fullname),/;
