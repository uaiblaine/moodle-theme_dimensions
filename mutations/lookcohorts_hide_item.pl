# A menu item restricted by a deleted look cohort is recorded but left visible, to everyone.
s/\\theme_boost_union\\smartmenu\\smartmenu_item::instance\(\$item\)->update_field\('visible', false\);//;
