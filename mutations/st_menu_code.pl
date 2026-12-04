# The preview no longer marks a smart menu as code that reaches every page.
s/(public function code\(\): bool \{\n\s*)return true;/$1return false;/;
