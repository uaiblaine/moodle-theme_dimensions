# The preview no longer marks the snippets table as code.
s/(public function code\(\): bool \{\n\s*)return true;/$1return false;/;
