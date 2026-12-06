# A locked card with no route offers no program button.
s/classifier::STATE_LOCKED => \$hasroute \? 'category_cta_enrolnow' : 'category_cta_program',/classifier::STATE_LOCKED => \$hasroute ? 'category_cta_enrolnow' : null,/;
