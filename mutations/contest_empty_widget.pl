# A method that draws nothing is a way to register.
s/method::TYPE_FALLBACK => !empty\(\$widgets\[\$method->instance->id\]\)/method::TYPE_FALLBACK => true/;
