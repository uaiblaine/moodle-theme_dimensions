# Stamp a half with the token read after its sources: an answer computed across a bump is served as the new one.
s/\['token' => \$token, 'answer' => \$answer\]/['token' => self::token(\$half), 'answer' => \$answer]/;
