# The lenses are added to the Guide's answer alone: on every answer a holder's month, week and day would carry them.
s/        return \$guided \? lenses::answer\(\$answer\) : \$answer;/        return lenses::answer(\$answer);/;
