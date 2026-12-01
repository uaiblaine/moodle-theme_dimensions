# Ignore the share flag: every card names its badge by its own course again, one download per course.
s/'url' => \$share \? badgeurls::url\(\$course, \$file\) : publicfiles::badge_url\(\$course, \$file\)->out\(false\),/'url' => publicfiles::badge_url(\$course, \$file)->out(false),/;
