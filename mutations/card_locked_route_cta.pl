# The call to action forgets the route: a locked course with a route in still says "program".
s/classifier::STATE_LOCKED => \$hasroute \? 'category_cta_enrolnow' : 'category_cta_program',/classifier::STATE_LOCKED => 'category_cta_program',/;
