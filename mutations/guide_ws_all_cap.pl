# "Load all" asks for GUIDE_ALL; without it the cap never moves.
s/\$params\['all'\] \? scope::GUIDE_ALL : scope::GUIDE_CAP/scope::GUIDE_CAP/;
