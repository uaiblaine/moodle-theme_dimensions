# Store the index with the token read after its statement: one built across a change is served after it.
s/\['token' => \$token, 'index' => \$index\]/['token' => self::token(\$now), 'index' => \$index]/;
